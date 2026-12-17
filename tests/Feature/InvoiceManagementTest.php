<?php

namespace Tests\Feature;

use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\Billing\Application\Queries\InvoiceData;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageSubscription;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Tests\Support\BillingFixture;
use Tests\TestCase;

class InvoiceManagementTest extends TestCase
{
    use BillingFixture, DatabaseTransactions;

    private function invalid(\Closure $callback): void
    {
        try {
            $callback();
            $this->fail('Perubahan wajib ditolak.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
    }

    public function test_preview_retry_and_fixed_snapshot_with_no_network_effects(): void
    {
        extract($this->billingFixture());
        Http::preventStrayRequests();
        Queue::fake();
        $action = app(ManageInvoices::class);
        $auditBefore = DB::table('audit_logs')->count();
        $preview = $action->preview($actor, $ctx, ['period' => '2026-12']);
        $this->assertSame($auditBefore, DB::table('audit_logs')->count());
        $this->assertSame(0, DB::table('invoice_sequences')->count());
        $this->assertSame(1, $preview['eligible']);
        $this->assertSame(0, Invoice::count());
        $first = $action->generate($actor, $ctx, ['period' => '2026-12', 'mode' => 'draft']);
        $again = $action->generate($actor, $ctx, ['period' => '2026-12', 'mode' => 'publish']);
        $this->assertSame(1, $first['created']);
        $this->assertSame(0, $again['created']);
        $invoice = Invoice::where('operator_id', $op->id)->firstOrFail();
        $this->assertSame('DRAFT', $invoice->status);
        $this->assertSame(150000, $invoice->total);
        $package->update(['monthly_price' => 175000]);
        $customer->update(['name' => 'Nama baru']);
        $action->transition($actor, $ctx, $invoice->id, ['action' => 'publish', 'revision' => 1, 'reason' => 'Terbitkan draf diperiksa']);
        $invoice->refresh();
        $this->assertSame('UNPAID', $invoice->status);
        $this->assertSame(150000, $invoice->total);
        $this->assertSame('Pelanggan tagihan', $invoice->snapshot['customer_name']);
        $this->assertSame('2026-12-10', $invoice->due_at->format('Y-m-d'));
        $action->transition($actor, $ctx, $invoice->id, ['action' => 'publish', 'revision' => 1, 'reason' => 'Percobaan ulang terbit']);
        $this->assertSame(2, DB::table('audit_logs')->where('subject_id', $invoice->id)->count());
        Http::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_eligibility_period_dates_zero_and_void_obligation(): void
    {
        extract($this->billingFixture());
        $action = app(ManageInvoices::class);
        $this->assertSame(0, $action->preview($actor, $ctx, ['period' => '2026-11'])['eligible']);
        $this->invalid(fn () => $action->generate($actor, $ctx, ['period' => '2026-13', 'mode' => 'draft']));
        OperatorSetting::create(['operator_id' => $op->id, 'key' => 'billing.issue_day', 'type' => 'integer', 'value' => 28, 'updated_by' => $actor->id]);
        OperatorSetting::create(['operator_id' => $op->id, 'key' => 'billing.due_day', 'type' => 'integer', 'value' => 28, 'updated_by' => $actor->id]);
        DB::table('subscriptions')->where('id', $service->id)->update(['monthly_price' => 0]);
        $action->generate($actor, $ctx, ['period' => '2028-02', 'mode' => 'publish']);
        $invoice = Invoice::firstOrFail();
        $this->assertSame('PAID', $invoice->status);
        $this->assertSame('2028-02-28', $invoice->due_at->format('Y-m-d'));
        $this->invalid(fn () => $action->transition($actor, $ctx, $invoice->id, ['action' => 'void', 'revision' => 1, 'reason' => 'Tidak boleh batalkan lunas']));
        $action->generate($actor, $ctx, ['period' => '2027-01', 'mode' => 'draft']);
        $draft = Invoice::where('period', '2027-01-01')->firstOrFail();
        $action->transition($actor, $ctx, $draft->id, ['action' => 'void', 'revision' => 1, 'reason' => 'Draf keliru diperiksa']);
        $this->assertSame(0, $action->generate($actor, $ctx, ['period' => '2027-01', 'mode' => 'draft'])['created']);
        DB::table('subscriptions')->where('id', $service->id)->update(['status' => 'SUSPENDED']);
        $this->assertSame(0, $action->preview($actor, $ctx, ['period' => '2027-03'])['eligible']);
    }

    public function test_database_blocks_cross_tenant_snapshot_changes_and_deletion(): void
    {
        extract($this->billingFixture());
        $action = app(ManageInvoices::class);
        $action->generate($actor, $ctx, ['period' => '2026-12', 'mode' => 'publish']);
        $invoice = Invoice::firstOrFail();
        $foreign = $this->billingFixture();
        foreach ([fn () => DB::table('invoices')->where('id', $invoice->id)->update(['total' => 2]), fn () => DB::table('invoices')->where('id', $invoice->id)->update(['operator_id' => $foreign['op']->id]), fn () => DB::table('invoice_items')->where('invoice_id', $invoice->id)->update(['amount' => 2]), fn () => DB::table('invoices')->where('id', $invoice->id)->delete(), fn () => DB::table('invoice_items')->where('invoice_id', $invoice->id)->delete()] as $write) {
            try {
                DB::transaction($write);
                $this->fail('DB wajib menolak.');
            } catch (QueryException $e) {
                $this->assertContains($e->errorInfo[0], ['23503', '23514', 'P0001']);
            }
        }
        $this->expectException(ModelNotFoundException::class);
        $action->transition($foreign['actor'], $foreign['ctx'], $invoice->id, ['action' => 'void', 'revision' => 1, 'reason' => 'Tidak boleh lintas operator']);
    }

    public function test_four_roles_context_and_foreign_saved_views(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        extract($this->billingFixture());
        $action = app(ManageInvoices::class);
        $action->generate($actor, $ctx, ['period' => '2026-12', 'mode' => 'draft']);
        $invoice = Invoice::firstOrFail();
        $foreign = $this->billingFixture();
        foreach (['owner', 'admin', 'cashier', 'network-admin'] as $role) {
            $user = User::factory()->create();
            OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $user->id, 'role_key' => $role, 'status' => 'ACTIVE']);
            $this->flushSession();
            $this->actingAs($user)->withSession(['current_operator_id' => $op->id]);
            if ($role === 'network-admin') {
                $this->get('/tenant/invoices')->assertForbidden();
                $this->get('/tenant/invoices/'.$invoice->id)->assertForbidden();
                $this->postJson('/tenant/invoices/preview', ['period' => '2026-12'])->assertForbidden();
                $this->post('/tenant/invoices', ['period' => '2026-12', 'mode' => 'publish'])->assertForbidden();
            } else {
                $this->get('/tenant/invoices')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->where('table.data.0.total', 150000));
                $this->get('/tenant/invoices/'.$invoice->id)->assertOk();
                $this->postJson('/tenant/invoices/preview', ['period' => '2026-12'])->assertOk()->assertJsonPath('new', 0);
                $this->post('/account/tables/tenant.invoices.'.$foreign['op']->id.'/views', ['name' => 'Asing', 'definition' => [], 'is_default' => false])->assertForbidden();
                if ($role === 'cashier') {
                    $this->post('/tenant/invoices/'.$invoice->id.'/transition', ['action' => 'void', 'revision' => 1, 'reason' => 'Akses kasir ditolak'])->assertForbidden();
                    $this->post('/tenant/invoices/'.$invoice->id.'/transition', ['action' => 'publish', 'revision' => 1, 'reason' => 'Akses kasir ditolak'])->assertForbidden();
                    $this->post('/tenant/invoices', ['period' => '2027-02', 'mode' => 'draft'])->assertRedirect('/tenant/invoices');
                }
            }
        }
        $this->flushSession();
        $this->actingAs($foreign['actor'])->withSession(['current_operator_id' => $foreign['op']->id]);
        $this->get('/tenant/invoices/'.$invoice->id)->assertNotFound();
        OperatorMembership::where('operator_id', $op->id)->where('user_id', $actor->id)->update(['status' => 'SUSPENDED']);
        $this->expectException(AuthorizationException::class);
        $action->generate($actor, $ctx, ['period' => '2027-01', 'mode' => 'draft']);
    }

    public function test_two_services_get_distinct_numbers_and_publication_keeps_draft_configuration(): void
    {
        extract($this->billingFixture());
        $subscriptions = app(ManageSubscription::class);
        $second = $subscriptions->create($actor, $ctx, ['customer_id' => $customer->id, 'location_id' => $location->id, 'package_id' => $package->id, 'billing_start_at' => '2026-12-01', 'request_key' => (string) Str::uuid()]);
        $subscriptions->changeStatus($actor, $ctx, $second->id, ['status' => 'ACTIVE', 'revision' => 1, 'reason' => 'Layanan kedua untuk pengujian']);
        $action = app(ManageInvoices::class);
        $this->assertSame(2, $action->generate($actor, $ctx, ['period' => '2026-12', 'mode' => 'draft'])['created']);
        $this->assertSame(['INV/202612/000001', 'INV/202612/000002'], Invoice::orderBy('number')->pluck('number')->all());
        $invoice = Invoice::where('subscription_id', $service->id)->firstOrFail();
        DB::table('subscriptions')->where('id', $service->id)->update(['monthly_price' => 200000]);
        OperatorSetting::create(['operator_id' => $op->id, 'key' => 'billing.due_day', 'type' => 'integer', 'value' => 28, 'updated_by' => $actor->id]);
        $action->transition($actor, $ctx, $invoice->id, ['action' => 'publish', 'revision' => 1, 'reason' => 'Draf lama dipertahankan']);
        $this->assertSame(150000, $invoice->fresh()->total);
        $this->assertSame('2026-12-10', $invoice->fresh()->due_at->toDateString());
        $this->assertSame(0, $action->generate($actor, $ctx, ['period' => '2026-12', 'mode' => 'publish'])['created']);
    }

    public function test_overdue_uses_operator_calendar_and_ignores_grace_for_label(): void
    {
        extract($this->billingFixture());
        $op->update(['timezone' => 'Asia/Jayapura']);
        app(ManageInvoices::class)->generate($actor, $ctx, ['period' => '2026-12', 'mode' => 'publish']);
        $invoice = Invoice::firstOrFail();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 14:59:00', 'UTC'));
        try {
            $query = app(InvoiceData::class);
            $this->assertFalse($query->present($actor, $ctx, $invoice)['overdue']);
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 15:00:00', 'UTC'));
            $this->assertTrue($query->present($actor, $ctx, $invoice)['overdue']);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_payment_state_guard_stale_revision_and_audit_rollback(): void
    {
        extract($this->billingFixture());
        $action = app(ManageInvoices::class);
        $action->generate($actor, $ctx, ['period' => '2026-12', 'mode' => 'publish']);
        $invoice = Invoice::firstOrFail();
        $this->invalid(fn () => $action->transition($actor, $ctx, $invoice->id, ['action' => 'void', 'revision' => 99, 'reason' => 'Versi lama ditolak']));
        DB::table('invoices')->where('id', $invoice->id)->update(['status' => 'PARTIAL', 'outstanding' => 100000]);
        $this->invalid(fn () => $action->transition($actor, $ctx, $invoice->id, ['action' => 'void', 'revision' => 1, 'reason' => 'Pembayaran masih terkonfirmasi']));
        $this->mock(RecordAudit::class)->shouldReceive('execute')->andThrow(new \RuntimeException('Audit gagal'));
        try {
            $action->generate($actor, $ctx, ['period' => '2027-01', 'mode' => 'draft']);
            $this->fail('Audit wajib.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Audit gagal', $e->getMessage());
        }
        $this->assertSame(1, Invoice::count());
    }
}
