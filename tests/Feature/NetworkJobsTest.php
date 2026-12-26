<?php

namespace Tests\Feature;

use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\Billing\Application\Actions\ManagePayments;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageCustomer;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageInternetPackage;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageServiceLocation;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageSubscription;
use App\Modules\NusaNet\LocalConnector\Application\Actions\ConnectorRequests;
use App\Modules\NusaNet\LocalConnector\Application\Actions\PairInstallation;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\DirectProvisioning;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\TunnelProvisioning;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\DirectRuntime;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Jobs\VerifyDirectConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Jobs\VerifyTunnelConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\TunnelRuntime;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\RouterOperations\Application\Actions\ManageNetworkAccounts;
use App\Modules\NusaNet\RouterOperations\Application\Actions\ManageRouters;
use App\Modules\NusaNet\RouterOperations\Application\Actions\NetworkJobProtocol;
use App\Modules\NusaNet\RouterOperations\Application\Actions\NetworkJobs;
use App\Modules\NusaNet\RouterOperations\Application\Actions\RunDirectRead;
use App\Modules\NusaNet\RouterOperations\Application\Actions\RunTunnelRead;
use App\Modules\NusaNet\RouterOperations\Application\Queries\NetworkAccountEvidence;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;
use App\Modules\NusaNet\RouterOperations\Infrastructure\NetworkJobRunner;
use App\Modules\NusaNet\RouterOperations\Infrastructure\NetworkWriterRegistry;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkDecision;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJob;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJobAttempt;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkWriteAccess;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NetworkJobsTest extends TestCase
{
    use DatabaseTransactions;

    public function fixture(): array
    {
        $old = new NetworkAccountMappingTest('test_lifecycle_retry_release_history_and_no_router_or_billing_side_effects');
        $f = (new \ReflectionMethod($old, 'fixture'))->invoke($old);
        $f['subscription'] = app(ManageSubscription::class)->changeStatus($f['owner'], $f['ctx'], $f['subscription']->id, ['status' => 'ACTIVE', 'revision' => 1, 'reason' => 'Aktivasi pengujian jaringan']);
        $input = (new \ReflectionMethod($old, 'input'))->invoke($old, $f);
        $m = app(ManageNetworkAccounts::class)->match($f['network'], $f['networkContext'], $input);
        foreach (['approve', 'manage'] as $action) {
            $m = (new \ReflectionMethod($old, 'transition'))->invoke($old, $f, $m, $action);
        }
        $f['account'] = $m;
        DB::table('connectors')->where('id', $f['r']['connector_id'])->update(['version' => '0.5.0']);
        app(SyncPermissionRegistry::class)->execute();
        Queue::fake();

        return $f;
    }

    public function input(array $extra = []): array
    {
        return ['operation' => 'SUSPEND', 'reason' => 'Penghentian manual untuk pengujian', 'confirmed' => true, 'request_key' => (string) Str::uuid(), ...$extra];
    }

    public function test_request_is_managed_scoped_idempotent_and_owner_read_only(): void
    {
        $f = $this->fixture();
        $action = app(NetworkJobs::class);
        $input = $this->input();
        $j = $action->request($f['network'], $f['networkContext'], $f['account']->id, $input);
        $this->assertSame('PENDING', $j->status);
        $this->assertSame($j->id, $action->request($f['network'], $f['networkContext'], $f['account']->id, $input)->id);
        $this->assertSame('PREPARE', $j->phase);
        $this->assertDatabaseHas('network_job_events', ['network_job_id' => $j->id, 'event' => 'requested']);
        $this->expectException(AuthorizationException::class);
        $action->request($f['owner'], $f['ctx'], $f['account']->id, $this->input());
    }

    public function test_suspension_and_restore_use_separate_readback_phases(): void
    {
        $f = $this->fixture();
        $calls = [];
        $disabled = false;
        $sessions = 1;
        $runner = $this->createStub(NetworkJobRunner::class);
        $runner->method('run')->willReturnCallback(function ($job, $attempt) use (&$calls, &$disabled, &$sessions) {
            $calls[] = $job->phase;
            if ($job->phase === 'DISABLE') {
                $disabled = true;
            }
            if ($job->phase === 'DISCONNECT') {
                $sessions = 0;
            }
            if ($job->phase === 'ENABLE') {
                $disabled = false;
            }

            return ['code' => 'COMPLETED', 'before' => null, 'after' => ['disabled' => $disabled, 'sessions' => $sessions, 'version' => '7.25.3', 'model' => 'CHR'], 'write_attempted' => in_array($job->phase, ['DISABLE', 'ENABLE', 'DISCONNECT'], true)];
        });
        app()->instance(NetworkJobRunner::class, $runner);
        $action = app(NetworkJobs::class);
        $j = $action->request($f['network'], $f['networkContext'], $f['account']->id, $this->input());
        $action->execute($j->id, true);
        $this->assertSame('SUCCEEDED', $j->fresh()->status);
        $this->assertSame(['PREPARE', 'DISABLE', 'DISCONNECT'], $calls);
        $e = ['ready' => true, 'fingerprint' => $f['router']->fingerprint, 'rows' => [['name' => 'pelanggan', 'profile' => 'paket', 'service' => 'pppoe', 'disabled' => 'true']]];
        $evidence = app(NetworkAccountEvidence::class);
        $target = $evidence->target($e, 'pelanggan');
        $this->assertTrue($evidence->matchesManaged($f['account'], $e, $target), 'Perubahan disabled sah tidak merusak pemetaan');
        $target['profile'] = 'profil-manual-baru';
        $this->assertFalse($evidence->matchesManaged($f['account'], $e, $target));
        $calls = [];
        $j = $action->request($f['network'], $f['networkContext'], $f['account']->id, $this->input(['operation' => 'RESTORE']));
        $action->execute($j->id, true);
        $this->assertSame('SUCCEEDED', $j->fresh()->status);
        $this->assertSame(['PREPARE', 'ENABLE'], $calls);
        $this->assertFalse($disabled);
    }

    private function lease(array $f, NetworkJob $j): ?NetworkJobAttempt
    {
        return DB::transaction(function () use ($f, $j) {
            [$p,$c,$t] = app(RouterAccessGateway::class)->lock($f['op']->id, $f['p']->id, $f['r']['connector_id']);

            return app(NetworkJobs::class)->lease($j, $p, $c, $t);
        });
    }

    private function ack(array $f, NetworkJob $j, NetworkJobAttempt $a): bool
    {
        return DB::transaction(function () use ($f, $j, $a) {
            [$p,$c,$t] = app(RouterAccessGateway::class)->lock($f['op']->id, $f['p']->id, $f['r']['connector_id']);

            return app(NetworkJobs::class)->acknowledge($j, $a, $p, $c, $t);
        });
    }

    private function reject(\Closure $fn): void
    {
        try {
            $fn();
            $this->fail('Operasi harus ditahan');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
    }

    public function test_uncertain_attempt_is_never_released_again_and_reconcile_is_read_only(): void
    {
        $f = $this->fixture();
        $jobs = app(NetworkJobs::class);
        $j = $jobs->request($f['network'], $f['networkContext'], $f['account']->id, $this->input());
        $a = $this->lease($f, $j);
        $this->assertTrue($this->ack($f, $j, $a));
        $this->assertNull($this->lease($f, $j));
        $this->travel(45)->seconds();
        $this->assertNull($this->lease($f, $j));
        $this->assertSame('VERIFYING', $j->fresh()->status);
        $this->reject(fn () => $jobs->request($f['network'], $f['networkContext'], $f['account']->id, $this->input(['operation' => 'RESTORE'])));
        $verify = $jobs->request($f['network'], $f['networkContext'], $f['account']->id, $this->input(['operation' => 'VERIFY']));
        $this->assertSame('VERIFY', $verify->phase);
        $this->assertSame('SUPERSEDED', $j->fresh()->status);
        $this->assertFalse($this->ack($f, $j, $a));

    }

    public function test_new_decision_emergency_role_revocation_and_cancel_stop_old_work(): void
    {
        $f = $this->fixture();
        $a = app(NetworkJobs::class);
        $one = $a->request($f['network'], $f['networkContext'], $f['account']->id, $this->input());
        $two = $a->request($f['network'], $f['networkContext'], $f['account']->id, $this->input(['operation' => 'RESTORE']));
        $this->assertSame('SUPERSEDED', $one->fresh()->status);
        $this->assertNull($this->lease($f, $one));
        $a->cancel($f['network'], $f['networkContext'], $two->id);
        $this->assertSame('CANCELLED', $two->fresh()->status);
        $j = $a->request($f['network'], $f['networkContext'], $f['account']->id, $this->input());
        $lease = $this->lease($f, $j);
        DB::table('network_emergency_controls')->where('id', 1)->update(['enabled' => true]);
        $this->assertFalse($this->ack($f, $j, $lease));
        $this->reject(fn () => $a->request($f['network'], $f['networkContext'], $f['account']->id, $this->input()));
        DB::table('network_emergency_controls')->where('id', 1)->update(['enabled' => false]);
        DB::table('operator_memberships')->where('user_id', $f['network']->id)->where('operator_id', $f['op']->id)->update(['status' => 'SUSPENDED']);
        $this->assertNull($this->lease($f, $j));
        $this->assertSame('SUPERSEDED', $j->fresh()->status);
    }

    public function test_payment_change_rechecks_old_decision_without_rolling_back_payment(): void
    {
        $f = $this->fixture();
        $a = app(NetworkJobs::class);
        $j = $a->request($f['network'], $f['networkContext'], $f['account']->id, $this->input());
        app(ManageInvoices::class)->generate($f['owner'], $f['ctx'], ['period' => '2026-12', 'mode' => 'publish']);
        $invoice = Invoice::where('subscription_id', $f['subscription']->id)->firstOrFail();
        $this->reject(fn () => $a->request($f['network'], $f['networkContext'], $f['account']->id, $this->input(['operation' => 'RESTORE'])));
        $payment = app(ManagePayments::class)->confirm($f['owner'], $f['ctx'], $invoice->id, ['amount' => 150000, 'method' => 'cash', 'paid_at' => '2026-12-26', 'reference' => '', 'idempotency_key' => (string) Str::uuid()]);
        $this->assertNull($this->lease($f, $j));
        $this->assertSame('SUPERSEDED', $j->fresh()->status);
        $this->assertSame('CONFIRMED', $payment->fresh()->status);
        $this->assertSame('PAID', $invoice->fresh()->status);
        $restore = $a->request($f['network'], $f['networkContext'], $f['account']->id, $this->input(['operation' => 'RESTORE']));
        $this->assertSame('PENDING', $restore->status);
        $this->assertSame(2, NetworkJob::where('network_account_id', $f['account']->id)->count(), 'Pembayaran tidak membuat tugas jaringan otomatis');
    }

    private function send(array $f, string $op, array $payload = []): array
    {
        $d = [...array_intersect_key($f['enrollment'], array_flip(PairInstallation::FIELDS)), 'connector_id' => $f['r']['connector_id'], 'version' => '0.5.0', 'request_id' => (string) Str::uuid(), 'timestamp' => now()->format('Y-m-d\TH:i:sP'), 'payload' => $payload];
        $d['signature'] = base64_encode(sodium_crypto_sign_detached(ConnectorRequests::message('network-'.$op, $d, $f['r']['credential']), $f['key']));

        return app(NetworkJobProtocol::class)->execute($op, $d, $f['r']['credential']);
    }

    public function test_signed_connector_protocol_phases_replay_and_no_secret_payload(): void
    {
        $f = $this->fixture();
        $a = app(NetworkJobs::class);
        $j = $a->request($f['network'], $f['networkContext'], $f['account']->id, $this->input());
        $offer = $this->send($f, 'lease')['job'];
        $this->assertSame('PREPARE', $offer['phase']);
        $this->assertArrayNotHasKey('password', $offer);
        $this->assertTrue($this->send($f, 'ack', ['job_id' => $j->id, 'lease_id' => $offer['lease_id']])['accepted']);
        $this->assertFalse($this->send($f, 'ack', ['job_id' => $j->id, 'lease_id' => $offer['lease_id']])['accepted']);
        $result = ['code' => 'COMPLETED', 'before' => ['disabled' => false, 'sessions' => 1, 'version' => '7.25.3', 'model' => 'CHR'], 'after' => ['disabled' => false, 'sessions' => 1, 'version' => '7.25.3', 'model' => 'CHR'], 'write_attempted' => false];
        $d = ['job_id' => $j->id, 'lease_id' => $offer['lease_id'], 'result' => $result];
        $this->send($f, 'result', $d);
        $this->send($f, 'result', $d);
        $this->assertSame('DISABLE', $j->fresh()->phase);
        $offer = $this->send($f, 'lease')['job'];
        $this->assertSame('DISABLE', $offer['phase']);
    }

    public static function databaseZones(): array
    {
        return [['Asia/Jakarta'], ['UTC']];
    }

    #[DataProvider('databaseZones')]
    public function test_superseded_inflight_permit_still_requires_read_only_reconciliation(string $zone): void
    {
        DB::statement("SET LOCAL TIME ZONE '".$zone."'");
        $f = $this->fixture();
        $jobs = app(NetworkJobs::class);
        $j = $jobs->request($f['network'], $f['networkContext'], $f['account']->id, $this->input());
        $a = $this->lease($f, $j);
        $this->assertTrue($this->ack($f, $j, $a));
        $this->reject(fn () => $jobs->cancel($f['network'], $f['networkContext'], $j->id));
        NetworkDecision::whereKey($j->network_decision_id)->update(['observed_at' => $a->fresh()->acknowledged_at->toIso8601String()]);
        $verify = $jobs->request($f['network'], $f['networkContext'], $f['account']->id, $this->input(['operation' => 'VERIFY']));
        $this->assertSame('SUPERSEDED', $j->fresh()->status);
        $this->reject(fn () => $jobs->request($f['network'], $f['networkContext'], $f['account']->id, $this->input(['operation' => 'RESTORE'])));
        $this->assertNull($this->lease($f, $verify));
        $this->travel(26)->seconds();
        $runner = $this->createStub(NetworkJobRunner::class);
        $runner->method('run')->willReturn(['code' => 'COMPLETED', 'before' => null, 'after' => ['disabled' => false, 'sessions' => 1, 'version' => '7.25.3', 'model' => 'CHR'], 'write_attempted' => false]);
        app()->instance(NetworkJobRunner::class, $runner);
        $jobs->execute($verify->id, true);
        $this->assertSame('FAILED', $verify->fresh()->status);
        $this->assertSame('STATE_DIFFERS', $verify->fresh()->code);
        $restore = $jobs->request($f['network'], $f['networkContext'], $f['account']->id, $this->input(['operation' => 'RESTORE']));
        $this->assertSame('PENDING', $restore->status);
    }

    public function test_old_connector_released_mapping_and_conflicting_replay_cannot_write(): void
    {
        $f = $this->fixture();
        $a = app(NetworkJobs::class);
        DB::table('connectors')->where('id', $f['r']['connector_id'])->update(['version' => '0.4.1']);
        $this->reject(fn () => $a->request($f['network'], $f['networkContext'], $f['account']->id, $this->input()));
        DB::table('connectors')->where('id', $f['r']['connector_id'])->update(['version' => '0.5.0']);
        $input = $this->input();
        $j = $a->request($f['network'], $f['networkContext'], $f['account']->id, $input);
        $this->reject(fn () => $a->request($f['network'], $f['networkContext'], $f['account']->id, [...$input, 'reason' => 'Isi berbeda dengan kunci sama']));
        $this->reject(fn () => app(ManageNetworkAccounts::class)->transition($f['network'], $f['networkContext'], $f['account']->id, ['action' => 'release', 'revision' => $f['account']->revision, 'reason' => 'Lepas saat tugas masih aktif', 'request_key' => (string) Str::uuid()]));
        $a->cancel($f['network'], $f['networkContext'], $j->id);
        $m = app(ManageNetworkAccounts::class)->transition($f['network'], $f['networkContext'], $f['account']->id, ['action' => 'release', 'revision' => $f['account']->revision, 'reason' => 'Lepas setelah pembatalan tugas', 'request_key' => (string) Str::uuid()]);
        $this->assertSame('RELEASED', $m->status);
        $this->reject(fn () => $a->request($f['network'], $f['networkContext'], $m->id, $this->input()));
    }

    public function test_http_selection_context_and_unauthorized_roles(): void
    {
        $f = $this->fixture();
        $this->actingAs($f['network'])->withSession(['current_operator_id' => $f['op']->id])->get(route('tenant.network-jobs.index', ['subscription' => $f['subscription']->id]))->assertOk()->assertInertia(fn ($page) => $page->component('NusaNet/NetworkJobs/Index')->where('selectedAccountId', $f['account']->id));
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $f['network']->id, 'role_key' => 'network-admin', 'status' => 'ACTIVE']);
        $ctx = app(ResolveOperatorContext::class)->resolve($f['network'], $op->id);
        try {
            app(NetworkJobs::class)->request($f['network'], $ctx, $f['account']->id, $this->input());
            $this->fail('Target lintas operator diterima');
        } catch (ModelNotFoundException) {
            $this->assertTrue(true);
        }
        foreach (['admin', 'cashier'] as $role) {
            $u = User::factory()->create();
            OperatorMembership::create(['operator_id' => $f['op']->id, 'user_id' => $u->id, 'role_key' => $role, 'status' => 'ACTIVE']);
            $this->actingAs($u)->withSession(['current_operator_id' => $f['op']->id])->get(route('tenant.network-jobs.index'))->assertForbidden();
        }
    }

    public function test_same_username_on_two_routers_and_late_result_cannot_replace_latest_decision(): void
    {
        $one = $this->fixture();
        $two = $this->fixture();
        $jobs = app(NetworkJobs::class);
        $j = $jobs->request($one['network'], $one['networkContext'], $one['account']->id, $this->input());
        $other = $jobs->request($two['network'], $two['networkContext'], $two['account']->id, $this->input());
        $this->assertSame($j->snapshot['target']['ppp_username'], $other->snapshot['target']['ppp_username']);
        $this->assertNotSame($j->router_id, $other->router_id);
        $this->assertNotSame($j->snapshot['target']['fingerprint'], $other->snapshot['target']['fingerprint']);
        $a = $this->lease($one, $j);
        $this->assertTrue($this->ack($one, $j, $a));
        $verify = $jobs->request($one['network'], $one['networkContext'], $one['account']->id, $this->input(['operation' => 'VERIFY']));
        DB::transaction(function () use ($one, $jobs, $j, $a) {
            [$p,$c,$t] = app(RouterAccessGateway::class)->lock($one['op']->id, $one['p']->id, $one['r']['connector_id']);
            $jobs->accept($j->fresh(), $a->fresh(), ['code' => 'COMPLETED', 'before' => null, 'after' => ['disabled' => true, 'sessions' => 0, 'version' => '7.25.3', 'model' => 'CHR'], 'write_attempted' => true], $p, $c, $t);
        });
        $d = NetworkDecision::findOrFail($verify->network_decision_id);
        $this->assertSame($verify->id, $d->last_job_id);
        $this->assertNull($d->observed);
        $this->assertSame('PENDING', $verify->fresh()->status);
        $this->assertSame('PENDING', $other->fresh()->status);
    }

    public function test_central_emergency_is_authorized_audited_and_does_not_mutate_router(): void
    {
        $f = $this->fixture();
        $jobs = app(NetworkJobs::class);
        $this->assertFalse($jobs->emergencyEnabled());
        $this->actingAs($f['network'])->post(route('platform.network-jobs.emergency'), ['enabled' => true, 'reason' => 'Tidak mempunyai hak pusat'])->assertForbidden();
        $this->assertFalse($jobs->emergencyEnabled());
        $this->actingAs($f['system'])->post(route('platform.network-jobs.emergency'), ['enabled' => true, 'reason' => 'Penahanan uji terpusat'])->assertRedirect();
        $this->assertTrue($jobs->emergencyEnabled());
        $this->assertDatabaseHas('audit_logs', ['event' => 'network.emergency', 'actor_id' => $f['system']->id]);
        $this->assertSame(0, NetworkJob::where('network_account_id', $f['account']->id)->count());
        $this->reject(fn () => $jobs->request($f['network'], $f['networkContext'], $f['account']->id, $this->input()));
        $restore = $jobs->request($f['network'], $f['networkContext'], $f['account']->id, $this->input(['operation' => 'RESTORE']));
        $this->assertSame('PENDING', $restore->status);
    }

    public function test_disabled_profile_stops_worker_before_network_and_records_superseded(): void
    {
        $f = $this->fixture();
        $jobs = app(NetworkJobs::class);
        $j = $jobs->request($f['network'], $f['networkContext'], $f['account']->id, $this->input());
        app(ManageConnections::class)->transition($f['system'], null, $f['p']->id, ['action' => 'disable', 'revision' => $f['p']->fresh()->revision, 'reason' => 'Profil dinonaktifkan sebelum worker', 'request_key' => (string) Str::uuid()]);
        $runner = $this->createMock(NetworkJobRunner::class);
        $runner->expects($this->never())->method('run');
        app()->instance(NetworkJobRunner::class, $runner);
        $jobs->execute($j->id, true);
        $this->assertSame('SUPERSEDED', $j->fresh()->status);
        $this->assertSame('DECISION_CHANGED', $j->fresh()->code);
    }

    public function test_crash_before_ack_releases_unpermitted_attempt_without_late_ack_or_duplicate_write(): void
    {
        $f = $this->fixture();
        $jobs = app(NetworkJobs::class);
        $j = $jobs->request($f['network'], $f['networkContext'], $f['account']->id, $this->input());
        $offer = $this->send($f, 'lease')['job'];
        $this->assertTrue($this->send($f, 'result', ['job_id' => $j->id, 'lease_id' => $offer['lease_id'], 'result' => ['code' => 'EXECUTION_UNKNOWN', 'before' => null, 'after' => null, 'write_attempted' => true]])['accepted']);
        $this->assertSame('PENDING', $j->fresh()->status);
        $this->assertFalse($this->send($f, 'ack', ['job_id' => $j->id, 'lease_id' => $offer['lease_id']])['accepted']);
        $next = $this->send($f, 'lease')['job'];
        $this->assertNotSame($offer['lease_id'], $next['lease_id']);
        $this->assertSame('PREPARE', $next['phase']);
    }

    public function test_writer_secrets_are_removed_from_html_and_json_validation_input(): void
    {
        $f = $this->fixture();
        $url = route('tenant.network-jobs.writer', $f['router']->id);
        $input = ['writer_key' => '', 'username' => 'writer-synthetic-only', 'password' => 'secret-synthetic-only'];
        $this->actingAs($f['system'])->withSession(['current_operator_id' => $f['op']->id])->from(route('tenant.network-jobs.index'))->post($url, $input)->assertRedirect()->assertSessionHasErrors('writer_key');
        $this->assertNull(session('_old_input.username'));
        $this->assertNull(session('_old_input.password'));
        $response = $this->postJson($url, $input)->assertUnprocessable();
        $this->assertStringNotContainsString('secret-synthetic-only', $response->getContent());
        $this->assertStringNotContainsString('writer-synthetic-only', $response->getContent());
    }

    /** Uji aplikasi memakai respons sintetis; bukan bukti endpoint publik. */
    public static function serverModes(): array
    {
        return [['secure_tunnel'], ['direct_api_ssl']];
    }

    #[DataProvider('serverModes')]
    public function test_server_transports_follow_same_state_machine_and_encrypt_separate_writer(string $mode): void
    {
        $old = $mode === 'secure_tunnel' ? new SecureTunnelTest('test_provision_requires_central_permission_and_encrypts_credentials') : new DirectApiSslTest('test_direct_jobs_require_fresh_binding_and_do_not_duplicate_observations');
        $f = (new \ReflectionMethod($old, 'fixture'))->invoke($old);
        extract($f);
        $provision = $mode === 'secure_tunnel' ? TunnelProvisioning::class : DirectProvisioning::class;
        app($provision)->save($system, $p->id, ['revision' => $p->revision, ...($mode === 'secure_tunnel' ? ['gateway_key' => 'lab', 'peer_id' => 'peer-test'] : ['reader_key' => 'lab', 'target_key' => 'target-test']), 'username' => 'reader', 'password' => 'synthetic-reader-only']);
        $o = ['identity' => 'Fixture', 'version' => '7.25.3', 'model' => 'CHR', 'architecture' => 'x86_64', 'uptime' => '1h', 'fingerprint' => str_repeat('a', 64), 'client' => 'native-read/1', 'permissions' => 'read,api', 'capabilities' => ['profile' => true, 'secret' => true, 'active' => true], 'profiles' => [['.id' => '*1', 'name' => 'paket']], 'secrets' => [['.id' => '*2', 'name' => 'pelanggan', 'profile' => 'paket', 'service' => 'pppoe', 'disabled' => 'false']], 'active' => []];
        $runtime = $this->createStub($mode === 'secure_tunnel' ? TunnelRuntime::class : DirectRuntime::class);
        $runtime->method('inspect')->willReturn(['code' => 'COMPLETED', 'observation' => $o, 'gateway_verified' => true, 'direct_verified' => true, 'observed_at' => now()->toIso8601String()]);
        app()->instance(get_parent_class($runtime), $runtime);
        foreach (['prepare', 'verify', 'activate'] as $step) {
            $p = app(ManageConnections::class)->transition($system, null, $p->id, ['action' => $step, 'revision' => $p->fresh()->revision, 'reason' => 'Uji perangkat lunak tiga jalur', 'request_key' => (string) Str::uuid(), ...($step === 'prepare' ? ['checklist' => array_fill_keys(NetworkConnection::CHECKLISTS[$mode], true)] : [])]);
            if ($step === 'verify') {
                $v = $mode === 'secure_tunnel' ? VerifyTunnelConnection::class : VerifyDirectConnection::class;
                (new $v($system->id, $p->id, $p->revision, $p->attempt_id))->handle();
                $p->refresh();
            }
        }
        $net = app(ResolveOperatorContext::class)->resolve($system, $op->id);
        $manage = app(ManageRouters::class);
        $r = $manage->create($system, $net, ['name' => 'Fixture '.$mode, 'connector_id' => null, 'network_connection_id' => $p->id, 'reference' => 'router-a', 'request_key' => (string) Str::uuid()]);
        $read = $manage->request($system, $net, $r->id, ['type' => 'PPP_DISCOVER', 'revision' => $r->revision, 'reason' => 'Uji pemetaan sintetis', 'request_key' => (string) Str::uuid()]);
        app($mode === 'secure_tunnel' ? RunTunnelRead::class : RunDirectRead::class)->execute($read->id);
        $r->refresh();
        $customer = app(ManageCustomer::class)->create($owner, $ctx, ['number' => 'NET-001', 'name' => 'Fixture jaringan', 'phone' => '081234567890', 'status' => 'ACTIVE']);
        $location = app(ManageServiceLocation::class)->create($owner, $ctx, $customer->id, ['address' => 'Alamat sintetis']);
        $package = app(ManageInternetPackage::class)->create($owner, $ctx, ['code' => 'NET20', 'name' => 'Paket uji', 'speed_label' => '20 Mbps', 'monthly_price' => 150000, 'active' => true]);
        $service = app(ManageSubscription::class)->create($owner, $ctx, ['customer_id' => $customer->id, 'location_id' => $location->id, 'package_id' => $package->id, 'billing_start_at' => '2026-12-01', 'request_key' => (string) Str::uuid()]);
        $this->assertTrue(app(NetworkAccountEvidence::class)->read($r)['ready'], json_encode(['mode' => $mode, 'router' => $r->toArray(), 'job' => DB::table('router_read_jobs')->where('id', $read->id)->first(), 'data' => DB::table('router_observations')->where('id', $r->observation_id)->value('data')]));
        $mapping = app(ManageNetworkAccounts::class)->match($system, $net, ['action' => 'match', 'router_id' => $r->id, 'subscription_id' => $service->id, 'ppp_username' => 'pelanggan', 'observation_id' => $r->observation_id, 'reason' => 'Persetujuan identitas sintetis', 'request_key' => (string) Str::uuid()]);
        foreach (['approve', 'manage'] as $step) {
            $mapping = app(ManageNetworkAccounts::class)->transition($system, $net, $mapping->id, ['action' => $step, 'revision' => $mapping->revision, 'reason' => 'Persetujuan pemetaan sintetis', 'request_key' => (string) Str::uuid()]);
        }
        $registry = $this->createStub(NetworkWriterRegistry::class);
        $registry->method('target')->willReturn(['hash' => str_repeat('b', 64)]);
        app()->instance(NetworkWriterRegistry::class, $registry);
        $access = NetworkWriteAccess::create(['operator_id' => $op->id, 'router_id' => $r->id, 'writer_key' => 'fixture', 'target_hash' => str_repeat('b', 64), 'username' => 'writer', 'password' => 'synthetic-writer-secret', 'prepared_by' => $system->id]);
        $this->assertStringNotContainsString('synthetic-writer-secret', $access->getRawOriginal('password'));
        $this->assertArrayNotHasKey('password', $access->toArray());
        $calls = [];
        $runner = $this->createStub(NetworkJobRunner::class);
        $runner->method('run')->willReturnCallback(function ($j, $a) use (&$calls) {
            $calls[] = $j->phase;

            return ['code' => 'COMPLETED', 'before' => null, 'after' => ['disabled' => $j->phase !== 'PREPARE', 'sessions' => 0, 'version' => '7.25.3', 'model' => 'CHR'], 'write_attempted' => $j->phase === 'DISABLE'];
        });
        app()->instance(NetworkJobRunner::class, $runner);
        $jobs = app(NetworkJobs::class);
        $j = $jobs->request($system, $net, $mapping->id, $this->input());
        $jobs->execute($j->id);
        $this->assertSame('SUCCEEDED', $j->fresh()->status, $mode);
        $this->assertSame(['PREPARE', 'DISABLE'], $calls);
        $this->assertNull($j->connector_id);
    }
}
