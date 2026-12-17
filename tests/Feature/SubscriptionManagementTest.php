<?php

namespace Tests\Feature;

use App\Modules\NusaNet\CustomerService\Application\Actions\ManageCustomer;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageInternetPackage;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageServiceLocation;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageSubscription;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Subscription;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SubscriptionManagementTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        $actor = User::factory()->create();
        OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $actor->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $ctx = app(ResolveOperatorContext::class)->resolve($actor, $op->id);
        $customer = app(ManageCustomer::class)->create($actor, $ctx, ['number' => 'PLG-001', 'name' => 'Pelanggan contoh', 'phone' => '081234567890', 'notes' => '', 'status' => 'ACTIVE']);
        $location = app(ManageServiceLocation::class)->create($actor, $ctx, $customer->id, ['address' => 'Alamat contoh']);
        $package = app(ManageInternetPackage::class)->create($actor, $ctx, ['code' => 'NET20', 'name' => 'Rumah 20', 'speed_label' => '20 Mbps', 'monthly_price' => 150000, 'active' => true, 'description' => '']);

        return [$actor, $ctx, $customer, $location, $package];
    }

    private function input($customer, $location, $package): array
    {
        return ['customer_id' => $customer->id, 'location_id' => $location->id, 'package_id' => $package->id, 'billing_start_at' => '2026-12-01', 'request_key' => (string) Str::uuid()];
    }

    private function invalid(\Closure $callback, string $field): void
    {
        try {
            $callback();
            $this->fail('Masukan tidak sah harus ditolak: '.$field);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    public function test_multiple_services_retry_and_snapshot_remain_independent(): void
    {
        [$actor, $ctx, $customer, $location, $package] = $this->fixture();
        $action = app(ManageSubscription::class);
        $input = $this->input($customer, $location, $package);
        $first = $action->create($actor, $ctx, $input);
        $this->assertSame('PENDING', $first->status);
        $this->assertSame(150000, $first->monthly_price);
        $this->assertSame($first->id, $action->create($actor, $ctx, $input)->id);
        $this->invalid(fn () => $action->create($actor, $ctx, [...$input, 'billing_start_at' => '2027-01-01']), 'request_key');
        $action->create($actor, $ctx, $this->input($customer, $location, $package));
        $this->assertSame(2, Subscription::where('customer_id', $customer->id)->count());
        $package->update(['monthly_price' => 175000, 'active' => false]);
        $this->assertSame(150000, $first->fresh()->monthly_price);
        $this->assertSame($first->id, $action->create($actor, $ctx, $input)->id);
        $this->invalid(fn () => $action->create($actor, $ctx, $this->input($customer, $location, $package)), 'package_id');
    }

    public function test_business_lifecycle_revision_and_terminal_state(): void
    {
        [$actor, $ctx, $customer, $location, $package] = $this->fixture();
        $action = app(ManageSubscription::class);
        $service = $action->create($actor, $ctx, $this->input($customer, $location, $package));
        $this->invalid(fn () => $action->changeStatus($actor, $ctx, $service->id, ['status' => 'SUSPENDED', 'revision' => 1, 'reason' => 'Pemeriksaan lokal']), 'status');
        foreach (['ACTIVE', 'SUSPENDED', 'ACTIVE', 'TERMINATED'] as $target) {
            $action->changeStatus($actor, $ctx, $service->id, ['status' => $target, 'revision' => $service->fresh()->revision, 'reason' => 'Pemeriksaan lokal']);
            $this->assertSame($target, $service->fresh()->status);
        }
        $this->invalid(fn () => $action->changeStatus($actor, $ctx, $service->id, ['status' => 'ACTIVE', 'revision' => $service->fresh()->revision, 'reason' => 'Pemeriksaan lokal']), 'status');
        $this->invalid(fn () => $action->changeStatus($actor, $ctx, $service->id, ['status' => 'ACTIVE', 'revision' => 1, 'reason' => 'Pemeriksaan lokal']), 'revision');
    }

    public function test_complete_transition_matrix_has_no_network_side_effects(): void
    {
        Http::preventStrayRequests();
        Queue::fake();
        [$actor, $ctx, $customer, $location, $package] = $this->fixture();
        $action = app(ManageSubscription::class);
        $matrix = ['PENDING' => ['ACTIVE', 'TERMINATED'], 'ACTIVE' => ['SUSPENDED', 'TERMINATED'], 'SUSPENDED' => ['ACTIVE', 'TERMINATED'], 'TERMINATED' => []];
        foreach ($matrix as $from => $allowed) {
            foreach (array_keys($matrix) as $to) {
                $service = $action->create($actor, $ctx, $this->input($customer, $location, $package));
                DB::table('subscriptions')->where('id', $service->id)->update(['status' => $from]);
                $input = ['status' => $to, 'revision' => 1, 'reason' => 'Uji perpindahan status'];
                if (in_array($to, $allowed)) {
                    $action->changeStatus($actor, $ctx, $service->id, $input);
                    $this->assertSame($to, $service->fresh()->status);
                } else {
                    $this->invalid(fn () => $action->changeStatus($actor, $ctx, $service->id, $input), 'status');
                    $this->assertSame($from, $service->fresh()->status);
                }
            }
        }
        Http::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_pending_edit_preserves_old_price_and_only_new_package_resnapshots(): void
    {
        [$actor, $ctx, $customer, $location, $package] = $this->fixture();
        $action = app(ManageSubscription::class);
        $service = $action->create($actor, $ctx, $this->input($customer, $location, $package));
        $package->update(['monthly_price' => 175000, 'active' => false]);
        $details = ['location_id' => $location->id, 'package_id' => $package->id, 'billing_start_at' => '2027-01-01', 'revision' => 1];
        $action->update($actor, $ctx, $service->id, $details);
        $this->assertSame(150000, $service->fresh()->monthly_price);
        $otherPackage = app(ManageInternetPackage::class)->create($actor, $ctx, ['code' => 'NET50', 'name' => 'Rumah 50', 'speed_label' => '50 Mbps', 'monthly_price' => 250000, 'active' => true]);
        $action->update($actor, $ctx, $service->id, [...$details, 'package_id' => $otherPackage->id, 'revision' => 2]);
        $this->assertSame(250000, $service->fresh()->monthly_price);
        $this->invalid(fn () => $action->update($actor, $ctx, $service->id, [...$details, 'revision' => 1]), 'revision');
        $action->changeStatus($actor, $ctx, $service->id, ['status' => 'ACTIVE', 'revision' => 3, 'reason' => 'Aktivasi bisnis lokal']);
        $this->invalid(fn () => $action->update($actor, $ctx, $service->id, [...$details, 'revision' => 4]), 'form');
    }

    public function test_foreign_customer_location_package_and_database_constraints(): void
    {
        [$actor, $ctx, $customer, $location, $package] = $this->fixture();
        [, $otherCtx, $foreignCustomer, $foreignLocation, $foreignPackage] = $this->fixture();
        $action = app(ManageSubscription::class);
        $input = $this->input($customer, $location, $package);
        foreach (['customer_id' => $foreignCustomer->id, 'location_id' => $foreignLocation->id, 'package_id' => $foreignPackage->id] as $field => $id) {
            $this->invalid(fn () => $action->create($actor, $ctx, [...$input, $field => $id]), $field);
        }
        $secondCustomer = app(ManageCustomer::class)->create($actor, $ctx, ['number' => 'PLG-002', 'name' => 'Pelanggan kedua', 'phone' => '081234567890', 'status' => 'ACTIVE']);
        $secondLocation = app(ManageServiceLocation::class)->create($actor, $ctx, $secondCustomer->id, ['address' => 'Alamat kedua']);
        $this->invalid(fn () => $action->create($actor, $ctx, [...$input, 'location_id' => $secondLocation->id]), 'location_id');
        $service = $action->create($actor, $ctx, $input);
        foreach ([['operator_id' => $otherCtx->operatorId], ['location_id' => $secondLocation->id], ['package_id' => $foreignPackage->id]] as $patch) {
            try {
                DB::transaction(fn () => DB::table('subscriptions')->where('id', $service->id)->update($patch));
                $this->fail('Referensi silang harus ditolak DB.');
            } catch (QueryException $e) {
                $this->assertSame('23503', $e->errorInfo[0]);
            }
        }
        foreach ([['monthly_price' => -1], ['billing_start_at' => '2026-12-15']] as $patch) {
            try {
                DB::transaction(fn () => DB::table('subscriptions')->where('id', $service->id)->update($patch));
                $this->fail('Batas nilai harus ditolak DB.');
            } catch (QueryException $e) {
                $this->assertSame('23514', $e->errorInfo[0]);
            }
        }
    }

    public function test_real_service_references_guard_archive_delete_and_inactive_choices(): void
    {
        [$actor, $ctx, $customer, $location, $package] = $this->fixture();
        $action = app(ManageSubscription::class);
        $input = $this->input($customer, $location, $package);
        $this->invalid(fn () => $action->create($actor, $ctx, [...$input, 'monthly_price' => 1]), 'form');
        $this->invalid(fn () => $action->create($actor, $ctx, [...$input, 'billing_start_at' => '2026-12-15']), 'billing_start_at');
        $service = $action->create($actor, $ctx, $input);
        $archive = ['number' => $customer->customer_number, 'name' => $customer->name, 'phone' => $customer->phone, 'status' => 'ARCHIVED', 'revision' => 1];
        $this->invalid(fn () => app(ManageCustomer::class)->update($actor, $ctx, $customer->id, $archive), 'status');
        $this->invalid(fn () => app(ManageServiceLocation::class)->delete($actor, $ctx, $customer->id, $location->id, ['revision' => 1, 'confirmation' => true]), 'location');
        $package->update(['active' => false]);
        $action->changeStatus($actor, $ctx, $service->id, ['status' => 'ACTIVE', 'revision' => 1, 'reason' => 'Paket lama dipertahankan']);
        $this->assertSame('ACTIVE', $service->fresh()->status);
        $action->changeStatus($actor, $ctx, $service->id, ['status' => 'TERMINATED', 'revision' => 2, 'reason' => 'Layanan telah selesai']);
        app(ManageCustomer::class)->update($actor, $ctx, $customer->id, $archive);
        $this->invalid(fn () => $action->create($actor, $ctx, $this->input($customer, $location, $package)), 'customer_id');
        $this->invalid(fn () => app(ManageServiceLocation::class)->delete($actor, $ctx, $customer->id, $location->id, ['revision' => 1, 'confirmation' => true]), 'location');
        $this->invalid(fn () => app(ManageCustomer::class)->delete($actor, $ctx, $customer->id, ['revision' => 2, 'confirmation' => true]), 'customer');
        $customer->fresh()->update(['status' => 'ACTIVE']);
        $location->delete();
        $package->update(['active' => true]);
        $this->invalid(fn () => $action->create($actor, $ctx, $this->input($customer, $location, $package)), 'location_id');
    }

    public function test_four_roles_payload_redaction_and_foreign_saved_view(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        [$owner, $ctx, $customer, $location, $package] = $this->fixture();
        $service = app(ManageSubscription::class)->create($owner, $ctx, $this->input($customer, $location, $package));
        [, $foreignCtx] = $this->fixture();
        foreach (['owner', 'admin', 'cashier', 'network-admin'] as $role) {
            $actor = User::factory()->create();
            OperatorMembership::create(['operator_id' => $ctx->operatorId, 'user_id' => $actor->id, 'role_key' => $role, 'status' => 'ACTIVE']);
            $this->flushSession();
            $this->actingAs($actor)->withSession(['current_operator_id' => $ctx->operatorId]);
            if ($role === 'cashier') {
                $this->get('/tenant/subscriptions')->assertForbidden();
                $this->get('/tenant/subscriptions/'.$service->id)->assertForbidden();
            } else {
                $response = $this->get('/tenant/subscriptions')->assertOk();
                if ($role === 'network-admin') {
                    $response->assertInertia(fn (Assert $page) => $page->missing('table.data.0.monthly_price')->missing('table.data.0.status_reason')->where('auth.permissions', fn ($p) => ! collect($p)->contains('tenant.subscriptions.create') && ! collect($p)->contains('tenant.subscriptions.view_sensitive')));
                    $this->get('/tenant/subscriptions/'.$service->id)->assertOk()->assertInertia(fn (Assert $page) => $page->missing('subscription.monthly_price')->missing('subscription.status_reason')->where('options', null));
                    $this->get('/tenant/subscriptions?columns[]=monthly_price')->assertSessionHasErrors('columns.0');
                } else {
                    $response->assertInertia(fn (Assert $page) => $page->where('table.data.0.monthly_price', 150000));
                }
                $this->post('/account/tables/tenant.subscriptions.'.$foreignCtx->operatorId.'/views', ['name' => 'Asing', 'definition' => [], 'is_default' => false])->assertForbidden();
            }
            if (in_array($role, ['cashier', 'network-admin'])) {
                $this->post('/tenant/subscriptions', $this->input($customer, $location, $package))->assertForbidden();
                $this->post('/tenant/subscriptions/'.$service->id.'/status', ['status' => 'ACTIVE', 'revision' => 1, 'reason' => 'Tidak diizinkan'])->assertForbidden();
            }
        }
        [$foreignActor, $foreignContext] = $this->fixture();
        $this->flushSession();
        $this->actingAs($foreignActor)->withSession(['current_operator_id' => $foreignContext->operatorId]);
        $this->get('/tenant/subscriptions/'.$service->id)->assertNotFound();
        $this->post('/tenant/subscriptions/'.$service->id.'/status', ['status' => 'ACTIVE', 'revision' => 1, 'reason' => 'ID operator lain'])->assertNotFound();
    }

    public function test_audit_failure_rolls_back_and_free_reason_is_not_logged(): void
    {
        [$actor, $ctx, $customer, $location, $package] = $this->fixture();
        $action = app(ManageSubscription::class);
        $service = $action->create($actor, $ctx, $this->input($customer, $location, $package));
        $action->changeStatus($actor, $ctx, $service->id, ['status' => 'ACTIVE', 'revision' => 1, 'reason' => 'ALASAN-PRIVAT-LOKAL']);
        $audit = DB::table('audit_logs')->where('subject_id', $service->id)->get()->toJson();
        $this->assertStringNotContainsString('ALASAN-PRIVAT-LOKAL', $audit);
        $this->assertStringContainsString('from_status', $audit);
        $this->mock(RecordAudit::class)->shouldReceive('execute')->andThrow(new \RuntimeException('Audit gagal'));
        foreach ([fn () => $action->create($actor, $ctx, $this->input($customer, $location, $package)), fn () => $action->changeStatus($actor, $ctx, $service->id, ['status' => 'SUSPENDED', 'revision' => 2, 'reason' => 'Uji transaksi audit'])] as $write) {
            try {
                $write();
                $this->fail('Audit wajib berhasil.');
            } catch (\RuntimeException $e) {
                $this->assertSame('Audit gagal', $e->getMessage());
            }
        }
        $this->assertSame('ACTIVE', $service->fresh()->status);
        $this->assertSame(1, Subscription::where('operator_id', $ctx->operatorId)->count());
    }

    public function test_revoked_membership_cannot_use_old_context(): void
    {
        [$actor, $ctx, $customer, $location, $package] = $this->fixture();
        OperatorMembership::where('operator_id', $ctx->operatorId)->where('user_id', $actor->id)->update(['status' => 'SUSPENDED']);
        $this->expectException(AuthorizationException::class);
        app(ManageSubscription::class)->create($actor, $ctx, $this->input($customer, $location, $package));
    }
}
