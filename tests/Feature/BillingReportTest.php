<?php

namespace Tests\Feature;

use App\Modules\NusaNet\Billing\Application\Actions\ExportBillingReport;
use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\Billing\Application\Actions\ManagePayments;
use App\Modules\NusaNet\Billing\Application\Queries\BillingEligibility;
use App\Modules\NusaNet\Billing\Application\Queries\BillingReport;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\BillingFixture;
use Tests\TestCase;

class BillingReportTest extends TestCase
{
    use BillingFixture, DatabaseTransactions;

    private function fixture(string $name = ''): array
    {
        $f = $this->billingFixture();
        if ($name !== '') {
            $f['customer']->forceFill(['name' => $name])->save();
        }
        app(ManageInvoices::class)->generate($f['actor'], $f['ctx'], ['period' => '2026-12', 'mode' => 'publish']);

        return [...$f, 'invoice' => Invoice::where('operator_id', $f['op']->id)->firstOrFail()];
    }

    private function pay(array $f, int $amount)
    {
        return app(ManagePayments::class)->confirm($f['actor'], $f['ctx'], $f['invoice']->id, ['amount' => $amount, 'method' => 'cash', 'paid_at' => '2026-12-01', 'reference' => '', 'idempotency_key' => (string) Str::uuid()]);
    }

    public function test_actual_balance_aging_void_and_tenant_scope(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 17));
        $f = $this->fixture();
        $other = $this->fixture();
        Http::preventStrayRequests();
        Queue::fake();
        $payment = $this->pay($f, 50000);
        $query = app(BillingReport::class)->query($f['actor'], $f['ctx'], '2026-12-17');
        $row = $query->first();
        $this->assertSame(1, $query->count());
        $this->assertSame(100000, (int) $row->outstanding);
        $this->assertSame(50000, (int) $row->paid);
        $this->assertSame(7, (int) $row->age);
        $this->assertSame('HAS_BALANCE', app(BillingEligibility::class)->one($f['actor'], $f['ctx'], $f['service']->id)['state']);
        $this->pay($f, 100000);
        $this->assertSame('CLEAR', app(BillingEligibility::class)->one($f['actor'], $f['ctx'], $f['service']->id)['state']);
        app(ManagePayments::class)->void($f['actor'], $f['ctx'], $payment->id, ['revision' => 1, 'reason' => 'Koreksi pengujian laporan']);
        $this->assertSame(50000, (int) app(BillingReport::class)->query($f['actor'], $f['ctx'], '2026-12-17')->first()->outstanding);
        $this->assertNotSame($f['op']->id, $other['op']->id);
        Http::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_report_http_export_filters_staleness_and_aging_boundary(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 17));
        $f = $this->fixture();
        $other = $this->fixture();
        $this->pay($f, 50000);
        $this->actingAs($f['actor'])->withSession(['current_operator_id' => $f['op']->id]);
        $response = $this->get('/tenant/billing-report?as_of=2026-12-10&filters[balance]=outstanding');
        $response->assertOk();
        $props = $response->viewData('page')['props'];
        $this->assertSame(100000, $props['table']['summary']['outstanding']);
        $this->assertSame(0, $props['table']['summary']['overdue']);
        $this->assertCount(1, $props['table']['data']);
        $token = $props['exportToken'];
        $csv = $this->post('/tenant/billing-report/export', ['token' => $token])->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $csv->assertSee('100000')->assertSee('50000');
        $this->pay($f, 100000);
        $this->post('/tenant/billing-report/export', ['token' => $token])->assertStatus(409);
        $this->get('/tenant/billing-report?as_of=2099-01-01')->assertSessionHasErrors('as_of');
        $this->get('/tenant/billing-report?filters[balance]=overdue')->assertOk();
    }

    public function test_roles_do_not_receive_financial_props_on_network_dashboard(): void
    {
        $f = $this->fixture();
        foreach (['owner', 'admin', 'cashier', 'network-admin'] as $role) {
            $user = User::factory()->create();
            OperatorMembership::create(['operator_id' => $f['op']->id, 'user_id' => $user->id, 'role_key' => $role, 'status' => 'ACTIVE']);
            $this->flushSession();
            $this->actingAs($user)->withSession(['current_operator_id' => $f['op']->id]);
            $response = $this->get('/tenant');
            $response->assertOk();
            $overview = $response->viewData('page')['props']['overview'];
            $this->assertSame($role !== 'network-admin', isset($overview['finance']));
            $report = $this->get('/tenant/billing-report');
            $report->assertStatus($role === 'network-admin' ? 403 : 200);
            if ($role !== 'network-admin') {
                $this->assertNotEmpty($report->viewData('page')['props']['exportToken']);
            } else {
                $this->post('/tenant/billing-report/export', ['token' => 'invalid'])->assertForbidden();
            }
        }
    }

    public function test_aging_buckets_all_period_eligibility_and_no_invoice(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 10));
        $f = $this->fixture();
        $report = app(BillingReport::class);
        foreach (['2026-12-09' => 0, '2026-12-10' => 0, '2026-12-11' => 1, '2026-12-17' => 7, '2026-12-18' => 8, '2027-01-09' => 30, '2027-01-10' => 31] as $date => $days) {
            $row = $report->query($f['actor'], $f['ctx'], $date)->first();
            $this->assertSame($days, (int) $row->age);
            $summary = $report->summary($report->query($f['actor'], $f['ctx'], $date));
            $this->assertSame(150000, array_sum(array_column($summary['aging'], 'amount')));
        }
        $this->pay($f, 150000);
        app(ManageInvoices::class)->generate($f['actor'], $f['ctx'], ['period' => '2027-01', 'mode' => 'publish']);
        $this->assertSame('HAS_BALANCE', app(BillingEligibility::class)->one($f['actor'], $f['ctx'], $f['service']->id)['state']);
        $new = $this->billingFixture();
        $this->assertSame('NO_INVOICE', app(BillingEligibility::class)->one($new['actor'], $new['ctx'], $new['service']->id)['state']);
        $f['op']->forceFill(['timezone' => 'Asia/Jayapura'])->save();
        $this->travelTo(CarbonImmutable::parse('2027-01-10 16:00:00', 'UTC'));
        $this->assertSame('2027-01-11', $report->asOf($f['ctx'], []));
    }

    public function test_export_formula_columns_expiry_foreign_actor_and_tampered_token(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 17));
        $f = $this->fixture('=SUM(1,2)');
        $this->actingAs($f['actor'])->withSession(['current_operator_id' => $f['op']->id]);
        $response = $this->get('/tenant/billing-report?columns[]=number&columns[]=customer_name&filters[period]=2026-12');
        $token = $response->viewData('page')['props']['exportToken'];
        $csv = $this->post('/tenant/billing-report/export', ['token' => $token])->assertOk();
        $csv->assertSee("'=SUM(1,2)", false)->assertDontSee('150000');
        $other = $this->fixture();
        $this->flushSession();
        $this->actingAs($other['actor'])->withSession(['current_operator_id' => $other['op']->id]);
        $this->post('/tenant/billing-report/export', ['token' => $token])->assertForbidden();
        $this->flushSession();
        $this->actingAs($f['actor'])->withSession(['current_operator_id' => $f['op']->id]);
        $this->post('/tenant/billing-report/export', ['token' => 'invalid'])->assertStatus(409);
        $this->travel(11)->minutes();
        $this->post('/tenant/billing-report/export', ['token' => $token])->assertStatus(409);
    }

    public function test_summary_not_page_and_export_all_filtered_rows_with_rejected_sort_and_foreign_view(): void
    {
        $f = $this->fixture();
        foreach (array_map(fn ($m) => '2027-'.str_pad((string) $m, 2, '0', STR_PAD_LEFT), range(1, 12)) as $period) {
            app(ManageInvoices::class)->generate($f['actor'], $f['ctx'], ['period' => $period, 'mode' => 'publish']);
        }
        $this->actingAs($f['actor'])->withSession(['current_operator_id' => $f['op']->id]);
        $response = $this->get('/tenant/billing-report?filters[period]=2027-02');
        $props = $response->viewData('page')['props'];
        $this->assertSame(1, $props['table']['summary']['count']);
        $this->assertSame(150000, $props['table']['summary']['total']);
        $all = $this->get('/tenant/billing-report?reset=1');
        $props = $all->viewData('page')['props'];
        $this->assertSame(13, $props['table']['summary']['count']);
        $this->assertCount(10, $props['table']['data']);
        $pageTwo = $this->get('/tenant/billing-report?page=2')->viewData('page')['props']['table'];
        $this->assertSame(13, $pageTwo['summary']['count']);
        $this->assertCount(3, $pageTwo['data']);
        $csv = $this->post('/tenant/billing-report/export', ['token' => $props['exportToken']])->assertOk()->getContent();
        $this->assertCount(14, array_filter(explode("\r\n", $csv)));
        $this->get('/tenant/billing-report?sort=outstanding;DROP%20TABLE%20payments')->assertSessionHasErrors();
        $this->get('/tenant/billing-report?view='.(string) Str::ulid())->assertNotFound();
        $this->get('/tenant/billing-report?search=%25%25%25')->assertOk()->assertInertia(fn ($page) => $page->has('table.data', 0));
        $service = app(ExportBillingReport::class);
        $this->assertNull($service->snapshot(Request::create('/'), ['meta' => ['total' => 10001]]));
    }

    public function test_inconsistent_source_is_flagged_and_export_requires_audit(): void
    {
        $f = $this->fixture();
        $f['invoice']->forceFill(['outstanding' => 0])->save();
        $summary = app(BillingReport::class)->summary(app(BillingReport::class)->query($f['actor'], $f['ctx'], '2026-12-17'));
        $this->assertSame(1, $summary['inconsistent']);
        $this->assertSame(150000, $summary['outstanding']);
        $this->assertSame('CHECK', app(BillingEligibility::class)->one($f['actor'], $f['ctx'], $f['service']->id)['state']);
        $this->actingAs($f['actor'])->withSession(['current_operator_id' => $f['op']->id]);
        $response = $this->get('/tenant/billing-report');
        $token = $response->viewData('page')['props']['exportToken'];
        $this->mock(RecordAudit::class)->shouldReceive('execute')->once()->andThrow(new \RuntimeException('Audit uji gagal'));
        $this->post('/tenant/billing-report/export', ['token' => $token])->assertStatus(500);
        $this->assertSame(0, $f['invoice']->fresh()->outstanding);
    }

    public function test_export_rechecks_membership_and_binds_actor_even_in_same_operator(): void
    {
        $f = $this->fixture();
        $this->actingAs($f['actor'])->withSession(['current_operator_id' => $f['op']->id]);
        $token = $this->get('/tenant/billing-report')->viewData('page')['props']['exportToken'];
        $this->post('/tenant/billing-report/export', ['token' => $token, 'filters' => ['period' => 'all']])->assertStatus(422);
        $user = User::factory()->create();
        OperatorMembership::create(['operator_id' => $f['op']->id, 'user_id' => $user->id, 'role_key' => 'cashier', 'status' => 'ACTIVE']);
        $this->flushSession();
        $this->actingAs($user)->withSession(['current_operator_id' => $f['op']->id]);
        $this->get('/tenant/billing-report')->assertOk();
        $this->post('/tenant/billing-report/export', ['token' => $token])->assertForbidden();
        OperatorMembership::where('operator_id', $f['op']->id)->where('user_id', $f['actor']->id)->update(['status' => 'SUSPENDED']);
        $this->flushSession();
        $this->actingAs($f['actor'])->withSession(['current_operator_id' => $f['op']->id]);
        $this->get('/tenant/billing-report')->assertForbidden();
        $this->post('/tenant/billing-report/export', ['token' => $token])->assertForbidden();
    }
}
