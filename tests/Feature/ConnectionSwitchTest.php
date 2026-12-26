<?php

namespace Tests\Feature;

use App\Modules\NusaNet\NetworkConnection\Application\Actions\ConnectionSwitches;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\DirectProvisioning;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\DirectRegistry;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\DirectRuntime;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Jobs\VerifyDirectConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\RouterOperations\Application\Actions\ManageRouters;
use App\Modules\NusaNet\RouterOperations\Application\Actions\RunDirectRead;
use App\Modules\NusaNet\RouterOperations\Application\Queries\NetworkAccountEvidence;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\RouterReadJob;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ConnectionSwitchTest extends TestCase
{
    use DatabaseTransactions;

    private string $fingerprint = '';

    private function fixture(): array
    {
        Queue::fake();
        app(SyncPermissionRegistry::class)->execute();
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        $this->fingerprint = hash('sha256', 'synthetic-switch-'.$op->id);
        $owner = User::factory()->create();
        OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $owner->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
        $system = User::factory()->create();
        $system->assignRole('super-system');
        $registry = $this->createStub(DirectRegistry::class);
        $registry->method('target')->willReturnCallback(fn ($reader, $target, $operator, $profile) => ['transport' => 'direct_api_ssl', 'operator_id' => $operator, 'connection_id' => $profile, 'peer_id' => $target, 'host' => '1.1.1.1', 'address' => '1.1.1.1', 'port' => 8729, 'service_port' => 8729, 'source_cidrs' => ['8.8.8.8/32'], 'server_name' => 'router.example.com', 'ca_pem' => '', 'fingerprint' => $this->fingerprint]);
        $registry->method('reader')->willReturn(['read_command' => ['reader']]);
        app()->instance(DirectRegistry::class, $registry);
        $this->runtime();
        $profiles = [];
        foreach (['lama', 'baru'] as $key) {
            $p = app(ManageConnections::class)->create($owner, $ctx, ['name' => 'Fixture '.$key, 'mode' => 'direct_api_ssl', 'requirements' => ['host' => '1.1.1.1', 'port' => 8729, 'source_cidrs' => ['8.8.8.8/32']], 'request_key' => (string) Str::uuid()]);
            foreach ([[$owner, $ctx, 'submit'], [$system, null, 'approve']] as [$u,$context,$action]) {
                $p = app(ManageConnections::class)->transition($u, $context, $p->id, ['action' => $action, 'revision' => $p->revision, 'reason' => 'Fixture tanpa jaringan', 'request_key' => (string) Str::uuid()]);
            }
            app(DirectProvisioning::class)->save($system, $p->id, ['revision' => $p->revision, 'reader_key' => 'lab-'.$op->id, 'target_key' => 'target-'.$key, 'username' => 'reader', 'password' => 'synthetic-only']);
            foreach (['prepare', 'verify', 'activate'] as $action) {
                $p = app(ManageConnections::class)->transition($system, null, $p->id, ['action' => $action, 'revision' => $p->fresh()->revision, 'reason' => 'Verifikasi sintetis tanpa jaringan', 'request_key' => (string) Str::uuid(), ...($action === 'prepare' ? ['checklist' => array_fill_keys(NetworkConnection::CHECKLISTS['direct_api_ssl'], true)] : [])]);
                if ($action === 'verify') {
                    (new VerifyDirectConnection($system->id, $p->id, $p->revision, $p->attempt_id))->handle();
                    $p->refresh();
                }
            }
            $profiles[] = $p;
        }
        $this->runtime();
        $networkCtx = app(ResolveOperatorContext::class)->resolve($system, $op->id);
        $r = app(ManageRouters::class)->create($system, $networkCtx, ['name' => 'Fixture router', 'network_connection_id' => $profiles[0]->id, 'connector_id' => null, 'reference' => 'router-uji', 'request_key' => (string) Str::uuid()]);
        $j = app(ManageRouters::class)->request($system, $networkCtx, $r->id, ['type' => 'PPP_DISCOVER', 'revision' => $r->revision, 'reason' => 'Sumber sintetis', 'request_key' => (string) Str::uuid()]);
        app(RunDirectRead::class)->execute($j->id);
        $r->refresh();
        $this->assertTrue(app(NetworkAccountEvidence::class)->read($r)['ready']);

        return compact('op', 'owner', 'ctx', 'system', 'profiles', 'r', 'j', 'networkCtx');
    }

    private function runtime(string $fault = '', ?string $fingerprint = null): void
    {
        if ($fingerprint !== null) {
            $this->fingerprint = $fingerprint;
        }
        $runtime = $this->createStub(DirectRuntime::class);
        $o = ['identity' => 'Fixture', 'version' => '7.25.3', 'model' => 'CHR', 'architecture' => 'x86_64', 'uptime' => '1h', 'fingerprint' => ($fault === 'identity' ? hash('sha256', 'other-'.$this->fingerprint) : $this->fingerprint), 'client' => 'native-read/1', 'permissions' => 'read,api', 'capabilities' => ['profile' => true, 'secret' => true, 'active' => true], 'profiles' => [['.id' => '*1', 'name' => 'paket-10']], 'secrets' => [['.id' => '*2', 'name' => 'pelanggan-uji', 'profile' => 'paket-10', 'service' => 'pppoe', 'disabled' => $fault === 'data' ? 'true' : 'false']], 'active' => []];
        $runtime->method('inspect')->willReturn(['code' => $fault === 'timeout' ? 'EXECUTION_UNKNOWN' : 'COMPLETED', 'observation' => $fault === 'timeout' ? null : $o, 'direct_verified' => true, 'observed_at' => now()->toIso8601String()]);
        app()->instance(DirectRuntime::class, $runtime);
    }

    private function request($owner, $ctx, $r, $target)
    {
        return app(ConnectionSwitches::class)->request($owner, $ctx, $r->id, ['revision' => $r->revision, 'network_connection_id' => $target->id, 'connector_id' => null, 'reference' => 'router-uji', 'reason' => 'Uji perpindahan sintetis', 'request_key' => (string) Str::uuid()]);
    }

    public function test_candidate_is_read_before_atomic_switch_and_previous_path_can_be_restored(): void
    {
        extract($this->fixture());
        $beforeJob = $j->fresh()->toArray();
        $oldObs = $r->observation_id;
        $s = $this->request($owner, $ctx, $r, $profiles[1]);
        $this->assertSame($profiles[0]->id, $r->fresh()->network_connection_id);
        app(RunDirectRead::class)->execute($s->candidate_job_id);
        $this->assertSame('READY', $s->fresh()->status);
        $this->assertSame($oldObs, $r->fresh()->observation_id);
        app(ConnectionSwitches::class)->review($system, $s->id, ['action' => 'apply', 'reason' => 'Identitas dan data setara']);
        $r->refresh();
        $this->assertSame($profiles[1]->id, $r->network_connection_id);
        $this->assertSame('APPLIED', $s->fresh()->status);
        $this->assertSame($beforeJob, $j->fresh()->toArray());
        $this->assertTrue(app(NetworkAccountEvidence::class)->read($r)['ready']);
        $back = $this->request($owner, $ctx, $r, $profiles[0]);
        app(RunDirectRead::class)->execute($back->candidate_job_id);
        app(ConnectionSwitches::class)->review($system, $back->id, ['action' => 'apply', 'reason' => 'Pemulihan melalui bukti baru']);
        $this->assertSame($profiles[0]->id, $r->fresh()->network_connection_id);
        $this->assertSame(3, DB::table('router_observations')->where('router_id', $r->id)->count());
    }

    public function test_mismatched_identity_data_and_timeout_preserve_old_binding(): void
    {
        extract($this->fixture());
        foreach (['identity', 'data', 'timeout'] as $fault) {
            $this->runtime($fault);
            $s = $this->request($owner, $ctx, $r, $profiles[1]);
            app(RunDirectRead::class)->execute($s->candidate_job_id);
            $this->assertSame('FAILED', $s->fresh()->status, $fault);
            $this->assertSame($profiles[0]->id, $r->fresh()->network_connection_id);
        }
    }

    public function test_new_read_cancels_candidate_and_old_result_cannot_switch_router(): void
    {
        extract($this->fixture());
        $s = $this->request($owner, $ctx, $r, $profiles[1]);
        app(ManageRouters::class)->request($system, $networkCtx, $r->id, ['type' => 'PPP_DISCOVER', 'revision' => $r->revision, 'reason' => 'Keputusan terbaru', 'request_key' => (string) Str::uuid()]);
        app(RunDirectRead::class)->execute($s->candidate_job_id);
        $this->assertSame('CANCELLED', $s->fresh()->status);
        $this->assertSame('SUPERSEDED', RouterReadJob::findOrFail($s->candidate_job_id)->status);
        $this->assertSame($profiles[0]->id, $r->fresh()->network_connection_id);
    }

    public function test_owner_cannot_approve_their_own_request(): void
    {
        extract($this->fixture());
        $s = $this->request($owner, $ctx, $r, $profiles[1]);
        $this->expectException(AuthorizationException::class);
        app(ConnectionSwitches::class)->review($owner, $s->id, ['action' => 'apply', 'reason' => 'Tidak berhak meninjau']);
    }

    public function test_database_refuses_binding_change_without_approved_switch(): void
    {
        extract($this->fixture());
        $this->expectException(QueryException::class);
        $r->forceFill(['reference' => 'binding-tanpa-persetujuan'])->save();
    }

    public function test_database_refuses_skipping_switch_lifecycle(): void
    {
        extract($this->fixture());
        $s = $this->request($owner, $ctx, $r, $profiles[1]);
        $this->expectException(QueryException::class);
        $s->forceFill(['status' => 'APPLIED', 'reviewed_by' => $system->id, 'review_reason' => 'Tidak boleh melewati bukti', 'applied_at' => now()])->save();
    }

    public function test_target_revision_change_blocks_approval_and_preserves_history(): void
    {
        extract($this->fixture());
        $s = $this->request($owner, $ctx, $r, $profiles[1]);
        app(RunDirectRead::class)->execute($s->candidate_job_id);
        app(ManageConnections::class)->transition($system, null, $profiles[1]->id, ['action' => 'disable', 'revision' => $profiles[1]->revision, 'reason' => 'Tujuan berubah sesudah pemeriksaan', 'request_key' => (string) Str::uuid()]);
        try {
            app(ConnectionSwitches::class)->review($system, $s->id, ['action' => 'apply', 'reason' => 'Bukti sudah tidak berlaku']);
            $this->fail('Tujuan tidak aktif diterima');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        $this->assertSame($profiles[0]->id, $r->fresh()->network_connection_id);
        $this->assertSame('READY', $s->fresh()->status);
    }

    public function test_cross_operator_request_and_unauthorized_roles_are_rejected(): void
    {
        extract($this->fixture());
        $other = Operator::factory()->create(['status' => 'ACTIVE']);
        $wrong = app(ResolveOperatorContext::class)->resolve($system, $other->id);
        try {
            $this->request($system, $wrong, $r, $profiles[1]);
            $this->fail('Profil lintas operator diterima');
        } catch (ModelNotFoundException) {
            $this->assertSame($profiles[0]->id, $r->fresh()->network_connection_id);
        }
        $admin = User::factory()->create();
        OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $admin->id, 'role_key' => 'admin', 'status' => 'ACTIVE']);
        $adminCtx = app(ResolveOperatorContext::class)->resolve($admin, $op->id);
        $this->expectException(AuthorizationException::class);
        $this->request($admin, $adminCtx, $r, $profiles[1]);
    }

    public function test_expired_evidence_and_failed_restore_never_change_active_binding(): void
    {
        extract($this->fixture());
        $s = $this->request($owner, $ctx, $r, $profiles[1]);
        app(RunDirectRead::class)->execute($s->candidate_job_id);
        $this->travel(6)->minutes();
        try {
            app(ConnectionSwitches::class)->review($system, $s->id, ['action' => 'apply', 'reason' => 'Bukti melewati masa berlaku']);
            $this->fail('Bukti lama diterima');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        $this->assertSame($profiles[0]->id, $r->fresh()->network_connection_id);
        $this->travelBack();
        app(ConnectionSwitches::class)->review($system, $s->id, ['action' => 'apply', 'reason' => 'Bukti kembali pada waktu fixture']);
        $r->refresh();
        $this->runtime('timeout');
        $back = $this->request($owner, $ctx, $r, $profiles[0]);
        app(RunDirectRead::class)->execute($back->candidate_job_id);
        $this->assertSame('FAILED', $back->fresh()->status);
        $this->assertSame($profiles[1]->id, $r->fresh()->network_connection_id);
    }
}
