<?php

namespace Tests\Feature;

use App\Core\Tables\TableExports;
use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\Billing\Application\Actions\ManagePayments;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\ReportingOperations\Application\Actions\RecordPilotReview;
use App\Modules\NusaNet\ReportingOperations\Application\Queries\OperationsOverview;
use App\Modules\NusaNet\ReportingOperations\Policies\OperationsPolicy;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\BillingFixture;
use Tests\TestCase;

class ReportingOperationsTest extends TestCase
{
    use BillingFixture;
    use DatabaseTransactions;

    private function reviewInput(string $status = 'PASS'): array
    {
        $gates = [];
        foreach (range(1, 15) as $n) {
            $gates[sprintf('G%02d', $n)] = ['status' => $status, 'evidence' => 'tasks/plans/TASK-NN-024/evidence/synthetique.json'];
        }

        return ['decision' => 'BERSYARAT', 'reason' => 'Catatan sintetis; bukan persetujuan pemilik nyata.', 'commit' => str_repeat('a', 40), 'gates' => $gates, 'confirmed' => true];
    }

    public function test_platform_navigation_route_is_available_to_the_browser(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        $actor = User::factory()->create();
        $actor->assignRole('super-system');
        $response = $this->actingAs($actor)->get('/platform/operations')->assertOk();
        $this->assertArrayHasKey('platform.operations.index', $response->viewData('page')['props']['ziggy']['routes']);
    }

    public function test_export_is_scoped_formula_safe_and_revocation_prevents_download(): void
    {
        $f = (new NetworkJobsTest('test_request_is_managed_scoped_idempotent_and_owner_read_only'))->fixture();
        Storage::fake('local');
        $table = 'tenant.customers.'.$f['ctx']->operatorId;
        DB::table('customers')->where('operator_id', $f['ctx']->operatorId)->update(['name' => '=SUM(A1)']);
        $exports = app(TableExports::class);
        $id = $exports->start($f['owner'], $table, ['format' => 'csv']);
        $this->assertSame('ready', $exports->status($f['owner'], $id)['status']);
        $csv = file_get_contents($exports->safePath($f['owner']->id, $id));
        $this->assertStringNotContainsString('password', $csv);
        $this->assertStringContainsString("'=SUM(A1)", $csv);
        DB::table('operator_memberships')->where('user_id', $f['owner']->id)->update(['status' => 'SUSPENDED']);
        $this->expectException(AuthorizationException::class);
        $exports->status($f['owner'], $id);
    }

    public function test_invoice_and_payment_exports_use_snapshots_integer_rupiah_and_readable_dates(): void
    {
        $f = $this->billingFixture();
        app(ManageInvoices::class)->generate($f['actor'], $f['ctx'], ['period' => '2026-12', 'mode' => 'publish']);
        $invoice = Invoice::where('operator_id', $f['op']->id)->firstOrFail();
        $payment = app(ManagePayments::class)->confirm($f['actor'], $f['ctx'], $invoice->id, ['amount' => 50000, 'method' => 'cash', 'paid_at' => '2026-12-01', 'reference' => '', 'idempotency_key' => (string) Str::uuid()]);
        Storage::fake('local');
        foreach (['invoices' => ['Rp 150.000', 'Rp 100.000', 'Desember 2026'], 'payments' => ['Rp 50.000', '01 Desember 2026', $invoice->number]] as $kind => $expected) {
            $exports = app(TableExports::class);
            $id = $exports->start($f['actor'], 'tenant.'.$kind.'.'.$f['op']->id, ['format' => 'csv']);
            $this->assertSame('ready', $exports->status($f['actor'], $id)['status']);
            $csv = file_get_contents($exports->safePath($f['actor']->id, $id));
            foreach (['Pelanggan tagihan', ...$expected] as $value) {
                $this->assertStringContainsString($value, $csv);
            }
            $this->assertStringNotContainsString('password', $csv);
        }
        app(ManagePayments::class)->void($f['actor'], $f['ctx'], $payment->id, ['revision' => 1, 'reason' => 'Pembatalan sintetis untuk pemeriksaan ekspor']);
        $id = $exports->start($f['actor'], 'tenant.payments.'.$f['op']->id, ['format' => 'csv']);
        $this->assertSame('ready', $exports->status($f['actor'], $id)['status']);
        $csv = file_get_contents($exports->safePath($f['actor']->id, $id));
        $this->assertStringContainsString('Dibatalkan', $csv);
        $this->assertStringNotContainsString('VOIDED', $csv);
    }

    public function test_dashboard_preserves_unknown_router_state_and_never_infers_it_from_connector(): void
    {
        $f = (new NetworkJobsTest('test_request_is_managed_scoped_idempotent_and_owner_read_only'))->fixture();
        $r = app(OperationsOverview::class)->read($f['owner'], $f['ctx']);
        $this->assertArrayHasKey('observed_at', $r);
        $this->assertArrayHasKey('stale_at', $r);
        $this->assertSame('UNKNOWN', $r['network']['reachability']);
        $this->assertGreaterThanOrEqual(1, $r['customers']['total']);
    }

    public function test_missing_evidence_cannot_be_recorded_as_production_approval(): void
    {
        $f = (new NetworkJobsTest('test_request_is_managed_scoped_idempotent_and_owner_read_only'))->fixture();
        $this->expectException(ValidationException::class);
        app(RecordPilotReview::class)->execute($f['owner'], $f['ctx'], ['decision' => 'LANJUT', 'reason' => 'Uji penolakan bukti kosong', 'commit' => str_repeat('a', 40), 'gates' => [], 'confirmed' => true]);
    }

    public function test_platform_review_rechecks_permission_after_it_is_revoked(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        $actor = User::factory()->create();
        $actor->assignRole('super-admin');
        $actor->roles()->firstOrFail()->syncPermissions(['platform.operations.view']);
        $actor->givePermissionTo('platform.operations.review');
        $policy = app(OperationsPolicy::class);
        $this->assertTrue($policy->platformReview($actor));
        $actor->fresh()->revokePermissionTo('platform.operations.review');
        $this->assertFalse($policy->platformReview($actor));
    }

    public function test_two_distinct_authorized_signers_must_review_same_operator_commit_and_evidence(): void
    {
        $f = (new NetworkJobsTest('test_request_is_managed_scoped_idempotent_and_owner_read_only'))->fixture();
        $action = app(RecordPilotReview::class);
        $input = $this->reviewInput();
        $action->execute($f['system'], null, [...$input, 'operator_id' => $f['ctx']->operatorId]);
        $id = $action->execute($f['owner'], $f['ctx'], [...$input, 'decision' => 'LANJUT']);
        $this->assertDatabaseHas('pilot_reviews', ['id' => $id, 'scope' => 'operator', 'actor_id' => $f['owner']->id, 'decision' => 'LANJUT']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'pilot.reviewed', 'subject_id' => $id]);
        $this->expectException(ValidationException::class);
        $action->execute($f['owner'], $f['ctx'], [...$input, 'decision' => 'LANJUT', 'commit' => str_repeat('b', 40)]);
    }

    public function test_cashier_has_no_export_or_signoff_controls_and_cannot_submit_directly(): void
    {
        $f = (new NetworkJobsTest('test_request_is_managed_scoped_idempotent_and_owner_read_only'))->fixture();
        $user = User::factory()->create();
        OperatorMembership::create(['operator_id' => $f['ctx']->operatorId, 'user_id' => $user->id, 'role_key' => 'cashier', 'status' => 'ACTIVE']);
        $ctx = app(ResolveOperatorContext::class)->resolve($user, $f['ctx']->operatorId);
        $this->assertFalse(app(OperationsOverview::class)->read($user, $ctx)['can_review']);
        $this->expectException(AuthorizationException::class);
        app(TableExports::class)->start($user, 'tenant.customers.'.$ctx->operatorId, ['format' => 'csv']);
    }

    public function test_cannot_export_another_operators_table_or_revive_expired_download(): void
    {
        $fixture = new NetworkJobsTest('test_request_is_managed_scoped_idempotent_and_owner_read_only');
        $f = $fixture->fixture();
        $table = 'tenant.customers.'.$f['ctx']->operatorId;
        Storage::fake('local');
        $e = app(TableExports::class);
        $id = $e->start($f['owner'], $table, ['format' => 'csv']);
        $this->travel(61)->minutes();
        $this->assertSame('expired', $e->status($f['owner'], $id, $table)['status']);
        $this->expectException(AuthorizationException::class);
        $other = $this->billingFixture();
        $e->start($f['owner'], 'tenant.customers.'.$other['op']->id, ['format' => 'csv']);
    }
}
