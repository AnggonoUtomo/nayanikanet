<?php

namespace Tests\Feature;

use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Payment;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageCustomer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Subscription;
use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionVerifier;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\NusaNet\ReportingOperations\Infrastructure\Seeders\LifecycleExampleSeeder;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use LogicException;
use Tests\TestCase;

class LifecycleExampleSeederTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-27 12:00:00', 'Asia/Jakarta'));
        $operator = Operator::factory()->create(['code' => 'LATIHAN-NUSANET', 'name' => 'Operator Pelatihan', 'status' => 'ACTIVE']);
        $owner = User::factory()->create(['is_active' => true, 'email_verified_at' => now()]);
        $membership = OperatorMembership::create(['operator_id' => $operator->id, 'user_id' => $owner->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);

        return [$operator, $owner, $membership];
    }

    private function seedExample(string $code = 'LATIHAN-NUSANET', bool $confirmed = true): array
    {
        return app(LifecycleExampleSeeder::class)->run($code, $confirmed);
    }

    private function fingerprints(array $tables): array
    {
        return collect($tables)->mapWithKeys(fn ($table) => [$table => hash('sha256', DB::table($table)->orderByRaw('1')->get()->toJson())])->all();
    }

    private function rejected(callable $action, string $message): void
    {
        try {
            $action();
            $this->fail('Pengisian yang tidak aman wajib ditolak.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString($message, $exception->getMessage());
        }
    }

    public function test_complete_story_preserves_access_settings_other_operators_and_network(): void
    {
        [$operator, $owner] = $this->fixture();
        $other = Operator::factory()->create(['status' => 'ACTIVE']);
        OperatorSetting::create(['operator_id' => $operator->id, 'key' => 'billing.invoice_prefix', 'type' => 'string', 'value' => 'LAT', 'updated_by' => $owner->id]);
        Customer::create(['operator_id' => $other->id, 'customer_number' => 'PEMBANDING-001', 'name' => 'Pelanggan fiktif pembanding', 'phone' => '080000000002', 'status' => 'ACTIVE']);
        $otherCustomerBefore = Customer::where('operator_id', $other->id)->sole()->getAttributes();
        $protected = ['users', 'operator_memberships', 'roles', 'permissions', 'role_has_permissions', 'model_has_roles', 'model_has_permissions', 'operators', 'operator_settings', 'routers', 'network_connections', 'connectors', 'connector_jobs', 'router_read_jobs', 'router_observations', 'network_accounts', 'network_jobs', 'network_decisions', 'network_emergency_controls'];
        $before = $this->fingerprints($protected);
        Http::preventStrayRequests();
        Queue::fake();
        Bus::fake();
        Mail::fake();
        Notification::fake();
        $this->mock(RouterAccessGateway::class);
        $this->mock(ConnectionVerifier::class);
        $paymentStates = [];
        Event::listen('eloquent.created: '.Payment::class, function (Payment $payment) use (&$paymentStates, $operator) {
            if ($payment->operator_id === $operator->id) {
                $paymentStates[] = [$payment->amount, Subscription::where('operator_id', $operator->id)->sole()->status];
            }
        });

        $result = $this->seedExample();

        $customer = Customer::where('operator_id', $operator->id)->sole();
        $service = Subscription::where('operator_id', $operator->id)->sole();
        $invoice = Invoice::where('operator_id', $operator->id)->sole();
        $payments = Payment::where('operator_id', $operator->id)->orderBy('id')->get();
        $this->assertFalse($result['reused']);
        $this->assertSame('LATIHAN-001', $customer->customer_number);
        $this->assertSame('ARCHIVED', $customer->status);
        $this->assertSame('TERMINATED', $service->status);
        $this->assertSame($customer->id, $service->customer_id);
        $this->assertSame($service->id, $invoice->subscription_id);
        $this->assertSame('PAID', $invoice->status);
        $this->assertSame(150000, $invoice->total);
        $this->assertSame(0, $invoice->outstanding);
        $this->assertSame('2026-12', $result['period']);
        $this->assertSame('2026-12-01', $service->billing_start_at->toDateString());
        $this->assertSame([100000, 50000], $payments->pluck('amount')->all());
        $this->assertSame(['CONFIRMED', 'CONFIRMED'], $payments->pluck('status')->all());
        $this->assertSame([50000, 0], $payments->map(fn ($payment) => $payment->receipt_snapshot['outstanding_after'])->all());
        $this->assertSame([[100000, 'ACTIVE'], [50000, 'SUSPENDED']], $paymentStates);
        $this->assertCount(2, $payments->pluck('receipt_number')->unique());
        $this->assertTrue($payments->every(fn ($payment) => $payment->customer_id === $customer->id && $payment->received_by === $owner->id));
        $transitions = DB::table('audit_logs')->where('subject_id', $service->id)->where('event', 'subscription.status_changed')->orderBy('id')->get()->map(fn ($row) => json_decode($row->context, true)['to_status'])->all();
        $this->assertSame(['ACTIVE', 'SUSPENDED', 'ACTIVE', 'TERMINATED'], $transitions);
        $this->assertSame($otherCustomerBefore, Customer::where('operator_id', $other->id)->sole()->getAttributes());
        $ctx = app(ResolveOperatorContext::class)->resolve($owner, $operator->id);
        $this->assertSame(0, app(ManageInvoices::class)->preview($owner, $ctx, ['period' => '2027-01'])['eligible']);
        $this->assertSame($before, $this->fingerprints($protected));
        Http::assertNothingSent();
        Queue::assertNothingPushed();
        Bus::assertNothingDispatched();
        Mail::assertNothingOutgoing();
        Notification::assertNothingSent();
    }

    public function test_repeat_preserves_every_row_sequence_audit_and_original_month(): void
    {
        $this->fixture();
        $first = $this->seedExample();
        $tables = ['customers', 'service_locations', 'internet_packages', 'subscriptions', 'invoices', 'invoice_items', 'payments', 'invoice_sequences', 'receipt_sequences', 'audit_logs'];
        $before = $this->fingerprints($tables);
        $this->travelTo(CarbonImmutable::parse('2027-01-12 12:00:00', 'Asia/Jakarta'));
        $again = $this->seedExample();

        $this->assertTrue($again['reused']);
        $this->assertSame($first['customer_id'], $again['customer_id']);
        $this->assertSame('2026-12', $again['period']);
        $this->assertSame($before, $this->fingerprints($tables));
    }

    public function test_command_requires_confirmation_and_prints_human_readable_result(): void
    {
        [$operator] = $this->fixture();
        $this->artisan('nusanet:seed-lifecycle', ['--operator' => $operator->code])
            ->expectsOutputToContain('--confirm-training')->assertFailed();
        $this->assertSame(0, Customer::where('operator_id', $operator->id)->count());
        $this->artisan('nusanet:seed-lifecycle', ['--operator' => $operator->code, '--confirm-training' => true])
            ->expectsOutputToContain('Rp150.000')->expectsOutputToContain('Desember 2026')
            ->expectsOutputToContain('Diarsipkan')->expectsOutputToContain('Diakhiri')->assertSuccessful();
    }

    public function test_preconditions_do_not_write_or_change_access(): void
    {
        [$operator, $owner, $membership] = $this->fixture();
        $before = $this->fingerprints(['customers', 'subscriptions', 'invoices', 'payments', 'audit_logs']);
        $this->rejected(fn () => $this->seedExample(confirmed: false), '--confirm-training');
        $this->rejected(fn () => $this->seedExample('DEMO-NUSANET'), 'LATIHAN-NUSANET');
        $operator->update(['status' => 'SUSPENDED']);
        $this->rejected(fn () => $this->seedExample(), 'aktif');
        $operator->update(['status' => 'ACTIVE']);
        $membership->update(['role_key' => 'admin']);
        $this->rejected(fn () => $this->seedExample(), 'Owner');
        $membership->update(['role_key' => 'owner']);
        $owner->forceFill(['is_active' => false])->save();
        $this->rejected(fn () => $this->seedExample(), 'Owner');
        $owner->forceFill(['is_active' => true, 'email_verification_required' => true, 'email_verified_at' => null])->save();
        $this->rejected(fn () => $this->seedExample(), 'Owner');
        $this->assertSame($before, $this->fingerprints(['customers', 'subscriptions', 'invoices', 'payments', 'audit_logs']));
    }

    public function test_production_environment_is_rejected_even_when_confirmed(): void
    {
        $this->fixture();
        $before = $this->fingerprints(['customers', 'invoices', 'payments', 'audit_logs']);
        $this->app->instance('env', 'production');
        try {
            $this->rejected(fn () => $this->seedExample(), 'lokal/testing');
        } finally {
            $this->app->instance('env', 'testing');
        }
        $this->assertSame($before, $this->fingerprints(['customers', 'invoices', 'payments', 'audit_logs']));
    }

    public function test_modified_example_is_rejected_without_overwriting_it(): void
    {
        [$operator] = $this->fixture();
        $this->seedExample();
        Customer::where('operator_id', $operator->id)->sole()->update(['name' => 'Nama yang diubah pembina']);
        $before = $this->fingerprints(['customers', 'subscriptions', 'invoices', 'payments', 'audit_logs']);
        $this->rejected(fn () => $this->seedExample(), 'berubah');
        $this->assertSame($before, $this->fingerprints(['customers', 'subscriptions', 'invoices', 'payments', 'audit_logs']));
    }

    public function test_failure_at_final_stage_rolls_back_business_data_sequences_and_audit(): void
    {
        [$operator] = $this->fixture();
        $before = $this->fingerprints(['customers', 'service_locations', 'internet_packages', 'subscriptions', 'invoices', 'invoice_items', 'payments', 'invoice_sequences', 'receipt_sequences', 'audit_logs']);
        $this->partialMock(ManageCustomer::class, function ($mock) {
            $mock->shouldReceive('update')->once()->andThrow(new LogicException('Gagal akhir latihan untuk pengujian.'));
        });
        $this->rejected(fn () => $this->seedExample(), 'Gagal akhir latihan');
        $this->assertSame($before, $this->fingerprints(['customers', 'service_locations', 'internet_packages', 'subscriptions', 'invoices', 'invoice_items', 'payments', 'invoice_sequences', 'receipt_sequences', 'audit_logs']));
        $this->assertSame(0, Customer::where('operator_id', $operator->id)->count());
    }

    public function test_completed_data_and_receipts_are_visible_in_existing_pages(): void
    {
        [$operator, $owner] = $this->fixture();
        $result = $this->seedExample();
        $this->actingAs($owner)->withSession(['current_operator_id' => $operator->id]);
        $this->get('/tenant/customers?filters[status]=ARCHIVED')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('table.data.0.customer_number', 'LATIHAN-001'));
        $this->get('/tenant/customers/'.$result['customer_id'])->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('customer.status', 'ARCHIVED'));
        $this->get('/tenant/subscriptions/'.$result['subscription_id'])->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('subscription.status', 'TERMINATED'));
        $this->get('/tenant/invoices/'.$result['invoice_id'])->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('invoice.status', 'PAID')->where('invoice.outstanding', 0));
        $this->get('/tenant/billing-report?filters[period]=2026-12&filters[balance]=paid')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('table.summary.paid', 150000)->where('table.summary.outstanding', 0));
        foreach (Payment::where('operator_id', $operator->id)->get() as $payment) {
            $this->get('/tenant/payments/'.$payment->id.'/receipt')->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page->component('NusaNet/Payments/Receipt')->where('payment.receipt_number', $payment->receipt_number));
        }
    }

    public function test_existing_business_data_and_soft_deleted_collisions_are_never_overwritten(): void
    {
        [$operator] = $this->fixture();
        $customer = Customer::create(['operator_id' => $operator->id, 'customer_number' => 'LATIHAN-001', 'name' => 'Contoh milik pembina', 'phone' => '080000000001', 'status' => 'ACTIVE']);
        $customer->delete();
        $before = $this->fingerprints(['customers', 'subscriptions', 'invoices', 'payments', 'audit_logs']);
        $this->rejected(fn () => $this->seedExample(), 'sudah berisi');
        $this->assertSame($before, $this->fingerprints(['customers', 'subscriptions', 'invoices', 'payments', 'audit_logs']));
    }

    public function test_operator_with_network_configuration_is_rejected(): void
    {
        [$operator] = $this->fixture();
        NetworkConnection::create(['operator_id' => $operator->id, 'name' => 'Draf latihan', 'name_key' => hash('sha256', 'draf'), 'mode' => 'local_connector', 'status' => 'DRAFT', 'requirements' => [], 'checklist' => []]);
        $before = $this->fingerprints(['network_connections', 'customers', 'invoices', 'payments', 'audit_logs']);
        $this->rejected(fn () => $this->seedExample(), 'sudah berisi');
        $this->assertSame($before, $this->fingerprints(['network_connections', 'customers', 'invoices', 'payments', 'audit_logs']));
    }

    public function test_disabled_cash_method_is_explained_without_changing_settings(): void
    {
        [$operator, $owner] = $this->fixture();
        OperatorSetting::create(['operator_id' => $operator->id, 'key' => 'payment.methods', 'type' => 'string_array', 'value' => ['bank_transfer'], 'updated_by' => $owner->id]);
        $before = $this->fingerprints(['operator_settings', 'customers', 'invoices', 'payments', 'audit_logs']);
        $this->rejected(fn () => $this->seedExample(), 'metode Tunai');
        $this->assertSame($before, $this->fingerprints(['operator_settings', 'customers', 'invoices', 'payments', 'audit_logs']));
    }

    public function test_a_denied_policy_is_not_bypassed_or_repaired(): void
    {
        $this->fixture();
        $before = $this->fingerprints(['customers', 'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'operator_memberships', 'audit_logs']);
        Gate::before(fn ($actor, $ability) => $ability === 'publish' ? false : null);
        try {
            $this->seedExample();
            $this->fail('Policy yang menolak harus tetap berlaku.');
        } catch (AuthorizationException) {
            $this->assertSame($before, $this->fingerprints(['customers', 'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'operator_memberships', 'audit_logs']));
        }
    }

    public function test_first_day_at_year_boundary_uses_operator_timezone(): void
    {
        [$operator] = $this->fixture();
        $operator->update(['timezone' => 'Asia/Jayapura']);
        $this->travelTo(CarbonImmutable::parse('2026-12-31 16:30:00', 'UTC'));
        $result = $this->seedExample();
        $this->assertSame('2027-01', $result['period']);
        $this->assertSame('2027-01-01', Invoice::where('operator_id', $operator->id)->sole()->issue_at->toDateString());
        $this->assertSame(['2027-01-01'], Payment::where('operator_id', $operator->id)->get()->map(fn ($payment) => $payment->paid_at->toDateString())->unique()->values()->all());
    }

    public function test_plain_seeder_invocation_without_explicit_confirmation_is_rejected(): void
    {
        [$operator] = $this->fixture();
        $this->rejected(fn () => app(LifecycleExampleSeeder::class)->run(), '--confirm-training');
        $this->assertSame(0, Customer::where('operator_id', $operator->id)->count());
    }
}
