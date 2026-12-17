<?php

namespace Tests\Feature;

use App\Modules\NusaNet\CustomerService\Application\Actions\CommitCustomerImport;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageCustomer;
use App\Modules\NusaNet\CustomerService\Application\Queries\CustomerCsv;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\CustomerImport;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CustomerImportTest extends TestCase
{
    use DatabaseTransactions;

    private function member(): array
    {
        $operator = Operator::factory()->create(['status' => 'ACTIVE']);
        $user = User::factory()->create();
        OperatorMembership::create(['operator_id' => $operator->id, 'user_id' => $user->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);

        return [$user, app(ResolveOperatorContext::class)->resolve($user, $operator->id)];
    }

    private function csv(string $rows = "IMP-001,Pelanggan CSV,081234567890,Contoh,ACTIVE,\n"): string
    {
        return "number,name,phone,notes,status,package_code\n".$rows;
    }

    public function test_preview_has_no_database_writes_and_partial_import_is_idempotent(): void
    {
        [$actor, $ctx] = $this->member();
        $csv = $this->csv("IMP-001,Nama sah,081234567890,Contoh,ACTIVE,\nIMP-002,Nama salah,bukan-telepon,,ACTIVE,\n");
        $preview = app(CustomerCsv::class)->preview($actor, $ctx, $csv);
        $this->assertSame(0, Customer::count());
        $this->assertSame(0, CustomerImport::count());
        $this->assertCount(2, $preview['rows']);
        $this->assertTrue($preview['rows'][0]['valid']);
        $this->assertFalse($preview['rows'][1]['valid']);
        $action = app(CommitCustomerImport::class);
        $result = $action->execute($actor, $ctx, ['token' => $preview['token']]);
        $this->assertSame(1, $result['created']);
        $this->assertSame(1, $result['failed']);
        $this->assertSame($result, $action->execute($actor, $ctx, ['token' => $preview['token']]));
        $again = app(CustomerCsv::class)->preview($actor, $ctx, $csv);
        $this->assertSame($result, $again['completed']);
        $this->assertSame($result, $action->execute($actor, $ctx, ['token' => $again['token']]));
        $this->assertSame(1, Customer::count());
        $this->assertSame(1, CustomerImport::count());
    }

    public function test_headers_encoding_limits_duplicates_and_package_rows_are_checked(): void
    {
        [$actor, $ctx] = $this->member();
        $csv = app(CustomerCsv::class);
        foreach (["name,phone\nNama,08123456789", str_repeat('x', 1048577), $this->csv("IMP-001,Nama,08123456789,\xFF,ACTIVE,\n"), $this->csv(str_repeat("PLG,Nama,08123456789,,ACTIVE,\n", 1001))] as $invalid) {
            try {
                $csv->preview($actor, $ctx, $invalid);
                $this->fail('Berkas tidak sah harus ditolak.');
            } catch (ValidationException) {
            }
        }
        $p = $csv->preview($actor, $ctx, $this->csv("PLG,Nama,08123456789,,ACTIVE,\nplg,Nama,08123456789,,ACTIVE,\nPKT,Nama,08123456789,,ACTIVE,PAKET\n"));
        $this->assertFalse($p['rows'][1]['valid']);
        $this->assertFalse($p['rows'][2]['valid']);
        $this->assertSame(0, Customer::count());
    }

    public function test_token_is_bound_to_actor_operator_expiry_and_data(): void
    {
        [$actor, $ctx] = $this->member();
        [$other, $otherCtx] = $this->member();
        $p = app(CustomerCsv::class)->preview($actor, $ctx, $this->csv());
        foreach ([[$actor, $ctx, substr($p['token'], 0, -5).'salah'], [$other, $otherCtx, $p['token']]] as [$a, $c, $token]) {
            try {
                app(CommitCustomerImport::class)->execute($a, $c, ['token' => $token]);
                $this->fail('Token tidak sah harus ditolak.');
            } catch (ValidationException) {
            }
        }
        $this->travel(16)->minutes();
        try {
            app(CommitCustomerImport::class)->execute($actor, $ctx, ['token' => $p['token']]);
            $this->fail('Token kedaluwarsa harus ditolak.');
        } catch (ValidationException) {
        }
        $this->assertSame(0, Customer::count());
    }

    public function test_changed_data_after_preview_and_revoked_membership_are_rechecked(): void
    {
        [$actor, $ctx] = $this->member();
        $p = app(CustomerCsv::class)->preview($actor, $ctx, $this->csv());
        app(ManageCustomer::class)->create($actor, $ctx, ['number' => 'IMP-001', 'name' => 'Pelanggan dahulu', 'phone' => '08123456789', 'notes' => '', 'status' => 'ACTIVE']);
        $result = app(CommitCustomerImport::class)->execute($actor, $ctx, ['token' => $p['token']]);
        $this->assertSame(0, $result['created']);
        $this->assertSame(1, $result['failed']);
        OperatorMembership::where('user_id', $actor->id)->update(['status' => 'SUSPENDED']);
        $this->expectException(AuthorizationException::class);
        app(CommitCustomerImport::class)->execute($actor, $ctx, ['token' => $p['token']]);
    }

    public function test_http_upload_json_confirmation_and_same_actor_other_operator_are_scoped(): void
    {
        [$actor, $ctx] = $this->member();
        $this->actingAs($actor)->withSession(['current_operator_id' => $ctx->operatorId]);
        $response = $this->postJson('/tenant/customers/preview', ['file' => UploadedFile::fake()->createWithContent('pelanggan.csv', $this->csv())])->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $preview = $response->json();
        $this->assertSame(0, Customer::count());
        [$other, $otherCtx] = $this->member();
        OperatorMembership::create(['operator_id' => $otherCtx->operatorId, 'user_id' => $actor->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $this->withSession(['current_operator_id' => $otherCtx->operatorId])->postJson('/tenant/customers/commit', ['token' => $preview['token']])->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->withSession(['current_operator_id' => $ctx->operatorId])->postJson('/tenant/customers/commit', ['token' => $preview['token']])->assertOk()->assertJsonPath('created', 1);
    }

    public function test_import_audit_failure_rolls_back_customers_and_result(): void
    {
        [$actor, $ctx] = $this->member();
        $preview = app(CustomerCsv::class)->preview($actor, $ctx, $this->csv());
        $this->mock(RecordAudit::class)->shouldReceive('execute')->andThrow(new \RuntimeException('Audit gagal'));
        try {
            app(CommitCustomerImport::class)->execute($actor, $ctx, ['token' => $preview['token']]);
            $this->fail('Audit wajib berhasil.');
        } catch (\RuntimeException) {
        }
        $this->assertSame(0, Customer::count());
        $this->assertSame(0, CustomerImport::count());
    }

    public function test_utf8_file_near_size_limit_produces_a_token_that_can_be_submitted(): void
    {
        [$actor, $ctx] = $this->member();
        $rows = '';
        for ($index = 1; $index <= 800; $index++) {
            $rows .= 'UTF-'.$index.',Nama,081234567890,'.str_repeat('é', 600).",ACTIVE,\n";
        }
        $content = $this->csv($rows);
        $this->assertLessThanOrEqual(1048576, strlen($content));
        $preview = app(CustomerCsv::class)->preview($actor, $ctx, $content);
        $this->assertSame(800, $preview['valid']);
        $this->assertLessThanOrEqual(4194304, strlen($preview['token']));
        $this->assertSame(0, Customer::count());
    }
}
