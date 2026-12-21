<?php

namespace Tests\Feature;

use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\Billing\Application\Actions\ManagePayments;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\CustomerAccess\Application\Actions\ManageCustomerAccess;
use App\Modules\NusaNet\CustomerAccess\Infrastructure\Persistence\Models\CustomerAccount;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageCustomer;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\Identity\Domain\TokenCapabilities;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Support\BillingFixture;
use Tests\TestCase;

class CustomerMobileApiTest extends TestCase
{
    use BillingFixture, DatabaseTransactions;

    private const PASSWORD = 'Sandi-Uji-Pelanggan-2026';

    private function fixture(): array
    {
        $this->assertSame('nayanikanet_testing', DB::connection()->getDatabaseName());
        $f = $this->billingFixture();
        $account = app(ManageCustomerAccess::class)->execute($f['actor'], $f['ctx'], $f['customer']->id, [
            'action' => 'enable', 'revision' => 0, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ]);

        return [...$f, 'account' => $account];
    }

    private function login(array $f, array $extra = [])
    {
        Auth::forgetGuards();

        return $this->postJson('/api/customer/v1/auth/login', [...[
            'operator_code' => $f['op']->code, 'customer_number' => $f['customer']->customer_number,
            'password' => self::PASSWORD, 'device_name' => 'Android pengujian',
        ], ...$extra]);
    }

    private function api(string $token, string $path)
    {
        Auth::forgetGuards();

        return $this->withToken($token)->getJson('/api/customer/v1'.$path);
    }

    public function test_customer_login_has_separate_identity_expiry_and_no_internal_fields(): void
    {
        $f = $this->fixture();
        $this->assertTrue(Hash::check(self::PASSWORD, $f['account']->password));
        $this->assertFalse($f['account']->relationLoaded('roles'));
        $response = $this->login($f)->assertOk()->assertJsonPath('data.token_type', 'Bearer');
        $token = $response->json('data.token');
        $this->assertIsString($token);
        $this->assertEqualsWithDelta(now()->addDay()->timestamp, strtotime($response->json('data.expires_at')), 3);
        $this->api($token, '/me')->assertOk()->assertJsonPath('data.customer.id', $f['customer']->id)
            ->assertJsonPath('data.operator.code', $f['op']->code)->assertJsonMissingPath('data.customer.notes')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame(['customer:self:read'], $f['account']->tokens()->firstOrFail()->abilities);
        foreach (['/api/v1/me', '/api/v1/auth/tokens', '/api/v1/users', '/api/v1/health'] as $path) {
            Auth::forgetGuards();
            $this->withToken($token)->getJson($path)->assertUnauthorized();
        }
        $staff = $f['actor']->createToken('Staf uji', ['*'], now()->addDay())->plainTextToken;
        $this->api($staff, '/me')->assertUnauthorized();
        $this->withHeaders(['Authorization' => ''])->getJson('/api/customer/v1/me')->assertUnauthorized();
    }

    public function test_login_failure_is_generic_scoped_and_throttled(): void
    {
        $f = $this->fixture();
        $a = $this->login($f, ['password' => 'Salah-untuk-uji'])->assertUnauthorized()->json();
        $b = $this->login($f, ['customer_number' => 'TIDAK-ADA'])->assertUnauthorized()->json();
        $this->assertSame($a, $b);
        $this->login($f, ['operator_id' => $f['op']->id])->assertUnprocessable();
        for ($i = 0; $i < 3; $i++) {
            $this->login($f, ['password' => 'Salah-untuk-uji'])->assertUnauthorized();
        }
        $this->login($f)->assertTooManyRequests();
    }

    public function test_data_is_scoped_on_every_detail_and_excludes_drafts_voids_and_sensitive_fields(): void
    {
        $f = $this->fixture();
        $other = $this->fixture();
        $same = app(ManageCustomer::class)->create($f['actor'], $f['ctx'], ['number' => 'TAG-002', 'name' => 'Pelanggan lain', 'phone' => '081234560002', 'status' => 'ACTIVE']);
        $sameAccount = app(ManageCustomerAccess::class)->execute($f['actor'], $f['ctx'], $same->id, ['action' => 'enable', 'revision' => 0, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD]);
        app(ManageInvoices::class)->generate($f['actor'], $f['ctx'], ['period' => '2026-12', 'mode' => 'publish']);
        app(ManageInvoices::class)->generate($other['actor'], $other['ctx'], ['period' => '2026-12', 'mode' => 'publish']);
        app(ManageInvoices::class)->generate($f['actor'], $f['ctx'], ['period' => '2027-01', 'mode' => 'draft']);
        $invoice = Invoice::where('operator_id', $f['op']->id)->where('status', 'UNPAID')->firstOrFail();
        $foreign = Invoice::where('operator_id', $other['op']->id)->firstOrFail();
        $payment = app(ManagePayments::class)->confirm($f['actor'], $f['ctx'], $invoice->id, ['amount' => 50000, 'method' => 'cash', 'paid_at' => '2026-12-01', 'reference' => '', 'idempotency_key' => (string) Str::uuid()]);
        $token = $this->login($f)->assertOk()->json('data.token');
        $this->api($token, '/subscriptions')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $f['service']->id);
        $this->api($token, '/invoices')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.total', 150000)->assertJsonPath('data.0.outstanding', 100000);
        $this->api($token, '/invoices/'.$invoice->id)->assertOk()->assertJsonPath('data.paid', 50000)->assertJsonMissingPath('data.snapshot')->assertJsonMissingPath('data.void_reason');
        $this->api($token, '/payments/'.$payment->id)->assertOk()->assertJsonPath('data.amount', 50000)->assertJsonMissingPath('data.proof_path')->assertJsonMissingPath('data.receipt_snapshot');
        foreach (['/subscriptions/'.$other['service']->id, '/invoices/'.$foreign->id, '/payments/'.Str::ulid()] as $path) {
            $this->api($token, $path)->assertNotFound();
        }
        $sameToken = $this->login([...$f, 'customer' => $same])->assertOk()->json('data.token');
        foreach (['/subscriptions/'.$f['service']->id, '/invoices/'.$invoice->id, '/payments/'.$payment->id] as $path) {
            $this->api($sameToken, $path)->assertNotFound();
        }
        $this->api($sameToken, '/invoices')->assertOk()->assertJsonCount(0, 'data');
        $this->api($token, '/invoices?per_page=101')->assertUnprocessable();
        $this->api($token, '/invoices?operator_id='.$other['op']->id)->assertUnprocessable();
        app(ManagePayments::class)->void($f['actor'], $f['ctx'], $payment->id, ['revision' => 1, 'reason' => 'Pembatalan uji perangkat lunak']);
        $this->api($token, '/payments')->assertOk()->assertJsonCount(0, 'data');
        $this->api($token, '/payments/'.$payment->id)->assertNotFound();
        $this->api($token, '/invoices/'.$invoice->id)->assertOk()->assertJsonPath('data.outstanding', 150000);
        $this->assertTrue($sameAccount->is_active);
    }

    public function test_reset_disable_password_change_logout_and_fresh_status_revoke_access(): void
    {
        $f = $this->fixture();
        $token = $this->login($f)->assertOk()->json('data.token');
        $next = 'Sandi-Pengganti-Uji-2026';
        Auth::forgetGuards();
        $this->withToken($token)->putJson('/api/customer/v1/auth/password', ['current_password' => self::PASSWORD, 'password' => $next, 'password_confirmation' => $next])->assertNoContent();
        $this->api($token, '/me')->assertUnauthorized();
        $newToken = $this->login($f, ['password' => $next])->assertOk()->json('data.token');
        $f['op']->update(['status' => 'SUSPENDED']);
        $this->api($newToken, '/me')->assertForbidden();
        $f['op']->update(['status' => 'ACTIVE']);
        app(ManageCustomerAccess::class)->execute($f['actor'], $f['ctx'], $f['customer']->id, ['action' => 'disable', 'revision' => $f['account']->fresh()->revision]);
        $this->api($newToken, '/me')->assertUnauthorized();
    }

    public function test_web_management_checks_role_revision_and_never_flashes_password(): void
    {
        $f = $this->fixture();
        $this->actingAs($f['actor'])->withSession(['current_operator_id' => $f['op']->id]);
        $path = '/tenant/customers/'.$f['customer']->id.'/access';
        $this->post($path, ['action' => 'reset', 'revision' => 999, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])->assertSessionHasErrors('revision')->assertSessionMissing('_old_input.password');
        foreach (['cashier', 'network-admin'] as $role) {
            $u = User::factory()->create();
            OperatorMembership::create(['operator_id' => $f['op']->id, 'user_id' => $u->id, 'role_key' => $role, 'status' => 'ACTIVE']);
            $this->actingAs($u)->post($path, ['action' => 'disable', 'revision' => 1])->assertForbidden();
        }
        $this->assertTrue($f['account']->fresh()->is_active);
        $this->assertFalse(str_contains(DB::table('audit_logs')->where('module', 'CustomerAccess')->get()->toJson(), self::PASSWORD));
    }

    public function test_failed_security_audit_rolls_back_account_and_token_mutations(): void
    {
        $f = $this->fixture();
        $this->mock(RecordAudit::class)->shouldReceive('execute')->andThrow(new \RuntimeException('Kegagalan audit sintetis'));
        try {
            app(ManageCustomerAccess::class)->execute($f['actor'], $f['ctx'], $f['customer']->id, ['action' => 'disable', 'revision' => 1]);
            $this->fail('Audit gagal seharusnya menggagalkan perubahan akun.');
        } catch (\RuntimeException) {
            $this->assertTrue(CustomerAccount::findOrFail($f['account']->id)->is_active);
        }
    }

    public function test_logout_is_per_device_and_expired_or_missing_ability_tokens_are_rejected(): void
    {
        $f = $this->fixture();
        $first = $this->login($f)->assertOk()->json('data.token');
        $second = $this->login($f)->assertOk()->json('data.token');
        Auth::forgetGuards();
        $this->withToken($first)->postJson('/api/customer/v1/auth/logout', [])->assertNoContent();
        $this->api($first, '/me')->assertUnauthorized();
        $this->api($second, '/me')->assertOk();
        $f['account']->tokens()->update(['expires_at' => now()->subMinute()]);
        $this->api($second, '/me')->assertUnauthorized();
        $noAbility = $f['account']->createToken('Tanpa kemampuan', [], now()->addHour())->plainTextToken;
        $this->api($noAbility, '/me')->assertForbidden();
        $f['customer']->update(['status' => 'ARCHIVED']);
        $fresh = $f['account']->createToken('Status usang', ['customer:self:read'], now()->addHour())->plainTextToken;
        $this->api($fresh, '/me')->assertForbidden();
    }

    public function test_admin_can_manage_account_and_reset_rejects_old_tokens_and_password(): void
    {
        $f = $this->fixture();
        $token = $this->login($f)->assertOk()->json('data.token');
        $admin = User::factory()->create();
        OperatorMembership::create(['operator_id' => $f['op']->id, 'user_id' => $admin->id, 'role_key' => 'admin', 'status' => 'ACTIVE']);
        $this->actingAs($admin, 'web')->withSession(['current_operator_id' => $f['op']->id]);
        $this->get('/tenant/customers/'.$f['customer']->id)->assertInertia(fn ($page) => $page
            ->component('NusaNet/Customers/Show')->where('customerAccess.is_active', true)->missing('customerAccess.password'));
        $next = 'Sandi-Reset-Pelanggan-2026';
        $this->post('/tenant/customers/'.$f['customer']->id.'/access', ['action' => 'reset', 'revision' => 1,
            'password' => $next, 'password_confirmation' => $next])->assertRedirect();
        $this->api($token, '/me')->assertUnauthorized();
        $this->login($f)->assertUnauthorized();
        $this->login($f, ['password' => $next])->assertOk();
        $this->assertSame(2, $f['account']->fresh()->revision);
        $this->assertSame(0, DB::table('operator_memberships')->where('user_id', $f['account']->id)->count());
    }

    public function test_login_audit_failure_leaves_no_device_token_and_password_is_never_returned(): void
    {
        $f = $this->fixture();
        $this->mock(RecordAudit::class)->shouldReceive('execute')->andThrow(new \RuntimeException('Audit gagal sintetis'));
        $response = $this->login($f)->assertStatus(500);
        $this->assertSame(['message' => 'Permintaan tidak dapat diproses.', 'code' => 'server_error'], $response->json());
        $this->assertSame(0, $f['account']->tokens()->count());
        $this->assertStringNotContainsString(self::PASSWORD, $response->getContent());
    }

    public function test_pagination_keeps_filters_and_draft_or_void_details_remain_hidden(): void
    {
        $f = $this->fixture();
        $action = app(ManageInvoices::class);
        $action->generate($f['actor'], $f['ctx'], ['period' => '2026-12', 'mode' => 'publish']);
        $action->generate($f['actor'], $f['ctx'], ['period' => '2027-01', 'mode' => 'draft']);
        $action->generate($f['actor'], $f['ctx'], ['period' => '2027-02', 'mode' => 'publish']);
        $void = Invoice::where('operator_id', $f['op']->id)->where('period', '2027-02-01')->firstOrFail();
        $action->transition($f['actor'], $f['ctx'], $void->id, ['action' => 'void', 'revision' => $void->revision, 'reason' => 'Tagihan contoh dibatalkan']);
        $token = $this->login($f)->assertOk()->json('data.token');
        $response = $this->api($token, '/invoices?status=UNPAID&period=2026-12&per_page=1')->assertOk()->assertJsonPath('meta.total', 1);
        parse_str(parse_url($response->json('links.first'), PHP_URL_QUERY), $query);
        $this->assertSame('UNPAID', $query['status']);
        $this->assertSame('2026-12', $query['period']);
        $this->assertSame('1', $query['per_page']);
        foreach (Invoice::where('operator_id', $f['op']->id)->whereIn('status', ['DRAFT', 'VOID'])->pluck('id') as $id) {
            $this->api($token, '/invoices/'.$id)->assertNotFound();
        }
        $this->api($token, '/invoices?period=2026-13')->assertUnprocessable();
        $this->api($token, '/subscriptions?status=INVALID')->assertUnprocessable();
    }

    public function test_ten_customer_operations_match_openapi_and_do_not_create_staff_capabilities(): void
    {
        $spec = json_decode(file_get_contents(base_path('docs/api/customer-openapi.json')), true, flags: JSON_THROW_ON_ERROR);
        $runtime = collect(Route::getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'api/customer/v1/'));
        $this->assertCount(10, $runtime);
        $operations = [];
        foreach ($runtime as $route) {
            $path = substr($route->uri(), strlen('api/customer/v1'));
            $operation = $spec['paths'][$path][strtolower($route->methods()[0])] ?? null;
            $this->assertNotNull($operation);
            $operations[] = $operation['operationId'];
            if ($path !== '/auth/login') {
                $this->assertContains('auth:customer', $route->middleware());
            }
        }
        $this->assertCount(10, array_unique($operations));
        $this->assertNotContains('customer:self:read', array_keys(TokenCapabilities::PERMISSIONS));
    }
}
