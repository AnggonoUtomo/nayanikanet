<?php

namespace Tests\Feature;

use App\Modules\NusaNet\LocalConnector\Application\Actions\ConnectorJobProtocol;
use App\Modules\NusaNet\LocalConnector\Application\Actions\ConnectorRequests;
use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageConnectorJobs;
use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageInstallations;
use App\Modules\NusaNet\LocalConnector\Application\Actions\PairInstallation;
use App\Modules\NusaNet\LocalConnector\Application\Actions\ReceiveHeartbeat;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\ConnectorJob;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ConnectorJobsTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        $old = new ConnectorHeartbeatTest('test_heartbeat_persists_condition_without_activating_router_and_expires_on_read');
        $f = (new \ReflectionMethod($old, 'paired'))->invoke($old);
        $network = User::factory()->create();
        OperatorMembership::create(['operator_id' => $f['op']->id, 'user_id' => $network->id, 'role_key' => 'network-admin', 'status' => 'ACTIVE']);
        $networkContext = app(ResolveOperatorContext::class)->resolve($network, $f['op']->id);

        return [...$f, 'network' => $network, 'networkContext' => $networkContext];
    }

    private function input(array $f, array $extra = []): array
    {
        return ['connector_id' => $f['r']['connector_id'], 'revision' => 1, 'reason' => 'Periksa program lokal tanpa mengakses router', 'request_key' => (string) Str::uuid(), ...$extra];
    }

    public function test_request_is_idempotent_scoped_and_new_decision_supersedes_old_job(): void
    {
        $f = $this->fixture();
        $a = app(ManageConnectorJobs::class);
        $d = $this->input($f);
        $first = $a->create($f['network'], $f['networkContext'], $d);
        $this->assertSame($first->id, $a->create($f['network'], $f['networkContext'], $d)->id);
        try {
            $a->create($f['network'], $f['networkContext'], [...$d, 'reason' => 'Isi berbeda memakai kunci sama']);
            $this->fail('Isi berbeda harus ditolak.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
        $second = $a->create($f['network'], $f['networkContext'], $this->input($f));
        $this->assertSame('SUPERSEDED', $first->fresh()->status);
        $this->assertSame('PENDING_CONNECTION', $second->status);
        $this->assertSame(2, ConnectorJob::where('operator_id', $f['op']->id)->count());
        $this->assertSame('PAIRING', $f['p']->fresh()->status);
    }

    private function signal(array $f): void
    {
        $d = [...array_intersect_key($f['enrollment'], array_flip(PairInstallation::FIELDS)), 'connector_id' => $f['r']['connector_id'], 'request_id' => (string) Str::uuid(), 'timestamp' => now()->format('Y-m-d\TH:i:sP'), 'version' => '0.3.0', 'health' => 'READY'];
        $d['signature'] = base64_encode(sodium_crypto_sign_detached(ReceiveHeartbeat::message($d, $f['r']['credential']), $f['key']));
        app(ReceiveHeartbeat::class)->execute($d, $f['r']['credential']);
    }

    private function wire(array $f, string $op, array $payload = [], array $extra = []): array
    {
        $d = [...array_intersect_key($f['enrollment'], array_flip(PairInstallation::FIELDS)), 'connector_id' => $f['r']['connector_id'], 'request_id' => (string) Str::uuid(), 'timestamp' => now()->format('Y-m-d\TH:i:sP'), 'version' => '0.3.0', 'payload' => $payload, ...$extra];
        $d['signature'] = base64_encode(sodium_crypto_sign_detached(ConnectorRequests::message($op, $d, $f['r']['credential']), $f['key']));

        return $d;
    }

    private function send(array $f, string $op, array $payload = []): array
    {
        return app(ConnectorJobProtocol::class)->execute($op, $this->wire($f, $op, $payload), $f['r']['credential']);
    }

    private function complete(array $job): array
    {
        return ['job_id' => $job['id'], 'lease_id' => $job['lease_id'], 'code' => 'COMPLETED', 'observation' => ['version' => '0.3.0', 'platform' => 'windows/amd64', 'protocol_version' => 1, 'private_store' => 'READY']];
    }

    public function test_lease_ack_result_replays_once_and_safe_observation_never_activates_profile(): void
    {
        $f = $this->fixture();
        $this->signal($f);
        $j = app(ManageConnectorJobs::class)->create($f['network'], $f['networkContext'], $this->input($f));
        $wire = $this->wire($f, 'lease');
        $api = app(ConnectorJobProtocol::class);
        $lease = $api->execute('lease', $wire, $f['r']['credential']);
        $again = $api->execute('lease', $wire, $f['r']['credential']);
        $this->assertSame($lease['job']['lease_id'], $again['job']['lease_id']);
        $this->assertSame($j->id, $lease['job']['id']);
        $this->assertSame(1, $j->fresh()->attempts);
        $payload = ['job_id' => $j->id, 'lease_id' => $lease['job']['lease_id']];
        $this->assertTrue($this->send($f, 'ack', $payload)['accepted']);
        $this->assertTrue($this->send($f, 'ack', $payload)['accepted']);
        $this->assertTrue($this->send($f, 'result', $this->complete($lease['job']))['accepted']);
        $events = DB::table('connector_events')->where('subject_id', $j->id)->count();
        $this->assertTrue($this->send($f, 'result', $this->complete($lease['job']))['accepted']);
        $this->assertSame($events, DB::table('connector_events')->where('subject_id', $j->id)->count());
        try {
            $this->send($f, 'result', [...$this->complete($lease['job']), 'code' => 'EXECUTION_UNKNOWN', 'observation' => null]);
            $this->fail('Hasil akhir tidak dapat diganti.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        $this->assertSame('SUCCEEDED', $j->fresh()->status);
        $this->assertSame('PAIRING', $f['p']->fresh()->status);
    }

    public function test_unacknowledged_expiry_renews_lease_but_acknowledged_crash_is_never_reexecuted(): void
    {
        $f = $this->fixture();
        $this->signal($f);
        $j = app(ManageConnectorJobs::class)->create($f['network'], $f['networkContext'], $this->input($f));
        $first = $this->send($f, 'lease')['job'];
        $this->travel(61)->seconds();
        $this->signal($f);
        $second = $this->send($f, 'lease')['job'];
        $this->assertNotSame($first['lease_id'], $second['lease_id']);
        $this->assertSame(2, $j->fresh()->attempts);
        $this->send($f, 'ack', ['job_id' => $j->id, 'lease_id' => $second['lease_id']]);
        $this->travel(61)->seconds();
        $this->signal($f);
        $this->assertNull($this->send($f, 'lease')['job']);
        $this->assertSame('VERIFYING', $j->fresh()->status);
        $this->assertSame('EXECUTION_UNKNOWN', $j->fresh()->code);
        $this->assertNull($this->send($f, 'lease')['job']);
        $this->assertSame(2, $j->fresh()->attempts);
    }

    public function test_http_rejects_old_version_tampering_secret_payload_wrong_lease_and_cross_tenant(): void
    {
        $f = $this->fixture();
        $this->signal($f);
        $j = app(ManageConnectorJobs::class)->create($f['network'], $f['networkContext'], $this->input($f));
        $this->withToken($f['r']['credential']);
        $this->postJson('http://localhost/api/connector/v1/jobs/lease', $this->wire($f, 'lease'))->assertForbidden();
        $this->postJson('https://localhost/api/connector/v1/jobs/lease', $this->wire($f, 'lease', [], ['version' => '0.2.0']))->assertStatus(426);
        $this->postJson('https://localhost/api/connector/v1/jobs/lease', $this->wire($f, 'lease', ['password' => 'rahasia-sintetis-api']))->assertUnprocessable()->assertDontSee('rahasia-sintetis-api');
        $bad = $this->wire($f, 'lease');
        $bad['signature'] = base64_encode(str_repeat('x', 64));
        $this->postJson('https://localhost/api/connector/v1/jobs/lease', $bad)->assertUnauthorized();
        $wire = $this->wire($f, 'lease');
        $response = $this->postJson('https://localhost/api/connector/v1/jobs/lease', $wire)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $lease = $response->json('job');
        $this->postJson('https://localhost/api/connector/v1/jobs/lease', $wire)->assertOk()->assertJsonPath('job.lease_id', $lease['lease_id']);
        $this->postJson('https://localhost/api/connector/v1/jobs/'.$j->id.'/ack', $this->wire($f, 'ack', ['job_id' => $j->id, 'lease_id' => (string) Str::uuid()]))->assertConflict();
        $this->postJson('https://localhost/api/connector/v1/jobs/'.(string) Str::ulid().'/ack', $this->wire($f, 'ack', ['job_id' => $j->id, 'lease_id' => $lease['lease_id']]))->assertConflict();
        $this->postJson('https://localhost/api/connector/v1/jobs/lease', $this->wire($f, 'lease', [], ['operator_id' => (string) Str::ulid()]))->assertUnauthorized();
        $this->assertStringNotContainsString('rahasia-sintetis-api', json_encode(DB::table('audit_logs')->get()));
        $this->assertSame('VALIDATING', $j->fresh()->status);
    }

    public function test_cancel_supersede_actor_revocation_and_ttl_block_old_results(): void
    {
        $f = $this->fixture();
        $this->signal($f);
        $a = app(ManageConnectorJobs::class);
        $j = $a->create($f['network'], $f['networkContext'], $this->input($f));
        $lease = $this->send($f, 'lease')['job'];
        $cancel = ['revision' => $j->fresh()->revision, 'reason' => 'Batalkan sebelum pelaksanaan', 'request_key' => (string) Str::uuid()];
        $a->cancel($f['network'], $f['networkContext'], $j->id, $cancel);
        $a->cancel($f['network'], $f['networkContext'], $j->id, $cancel);
        $this->assertSame('CANCELLED', $j->fresh()->status);
        try {
            $this->send($f, 'ack', ['job_id' => $j->id, 'lease_id' => $lease['lease_id']]);
            $this->fail('Tugas batal tidak boleh berjalan.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        $j2 = $a->create($f['network'], $f['networkContext'], $this->input($f));
        OperatorMembership::where('operator_id', $f['op']->id)->where('user_id', $f['network']->id)->update(['role_key' => 'owner']);
        $this->assertNull($this->send($f, 'lease')['job']);
        $this->assertSame('SUPERSEDED', $j2->fresh()->status);
        OperatorMembership::where('operator_id', $f['op']->id)->where('user_id', $f['network']->id)->update(['role_key' => 'network-admin']);
        $ctx = app(ResolveOperatorContext::class)->resolve($f['network'], $f['op']->id);
        $j3 = $a->create($f['network'], $ctx, $this->input($f));
        $this->travel(601)->seconds();
        $this->signal($f);
        $this->assertNull($this->send($f, 'lease')['job']);
        $this->assertSame('FAILED', $j3->fresh()->status);
        $this->assertSame('JOB_EXPIRED', $j3->fresh()->code);
    }

    public function test_result_audit_failure_rolls_back(): void
    {
        $f = $this->fixture();
        $this->signal($f);
        $j = app(ManageConnectorJobs::class)->create($f['network'], $f['networkContext'], $this->input($f));
        $lease = $this->send($f, 'lease')['job'];
        $this->send($f, 'ack', ['job_id' => $j->id, 'lease_id' => $lease['lease_id']]);
        $this->mock(RecordAudit::class, fn ($m) => $m->shouldReceive('execute')->andThrow(new \RuntimeException('Audit gagal')));
        try {
            $this->send($f, 'result', $this->complete($lease));
            $this->fail('Audit wajib.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Audit gagal', $e->getMessage());
        }
        $this->assertSame('RUNNING', $j->fresh()->status);
        $this->assertNull($j->fresh()->observation);
        $this->assertNull($j->fresh()->result_hash);
    }

    public function test_web_roles_exports_saved_view_scope_and_revoked_membership(): void
    {
        $f = $this->fixture();
        $this->signal($f);
        $a = app(ManageConnectorJobs::class);
        $j = $a->create($f['network'], $f['networkContext'], $this->input($f));
        $lease = $this->send($f, 'lease')['job'];
        $this->send($f, 'ack', ['job_id' => $j->id, 'lease_id' => $lease['lease_id']]);
        $this->send($f, 'result', $this->complete($lease));
        foreach (['owner', 'network-admin', 'admin', 'cashier'] as $role) {
            $u = User::factory()->create();
            OperatorMembership::create(['operator_id' => $f['op']->id, 'user_id' => $u->id, 'role_key' => $role, 'status' => 'ACTIVE']);
            $this->flushSession();
            $this->actingAs($u)->withSession(['current_operator_id' => $f['op']->id]);
            $read = $this->get('/tenant/connector-jobs');
            $read->assertStatus(in_array($role, ['owner', 'network-admin']) ? 200 : 403);
            if (in_array($role, ['owner', 'network-admin'])) {
                $props = $read->viewData('page')['props'];
                $this->assertSame($role === 'network-admin', $props['canCreate']);
                $this->assertStringNotContainsString($f['r']['credential'], json_encode($props));
                $export = $this->get('/tenant/connector-jobs/'.$j->id.'/diagnostics')->assertOk()->assertDontSee('password')->assertDontSee($f['r']['credential']);
                $this->assertStringContainsString('no-store', $export->headers->get('Cache-Control'));
                $this->assertStringContainsString('private', $export->headers->get('Cache-Control'));
            }
            $this->postJson('/tenant/connector-jobs', [])->assertStatus($role === 'network-admin' ? 422 : 403);
        }
        $other = $this->fixture();
        $this->flushSession();
        $this->actingAs($other['owner'])->withSession(['current_operator_id' => $other['op']->id]);
        $this->get('/tenant/connector-jobs/'.$j->id.'/diagnostics')->assertNotFound();
        $this->assertSame(0, $this->get('/tenant/connector-jobs')->viewData('page')['props']['table']['meta']['total']);
        $this->get('/tenant/connector-jobs?view='.(string) Str::ulid())->assertNotFound();
        OperatorMembership::where('operator_id', $other['op']->id)->where('user_id', $other['owner']->id)->update(['status' => 'SUSPENDED']);
        $this->get('/tenant/connector-jobs')->assertForbidden();
    }

    public function test_profile_revision_actor_permission_and_connector_revocation_block_acknowledgement(): void
    {
        $f = $this->fixture();
        $this->signal($f);
        $a = app(ManageConnectorJobs::class);
        $j = $a->create($f['network'], $f['networkContext'], $this->input($f));
        $lease = $this->send($f, 'lease')['job'];
        app(ManageConnections::class)->transition($f['system'], null, $f['p']->id, ['action' => 'prepare', 'revision' => $f['p']->revision, 'reason' => 'Keputusan penyiapan yang lebih baru', 'request_key' => (string) Str::uuid(), 'checklist' => array_fill_keys(NetworkConnection::CHECKLISTS['local_connector'], true)]);
        try {
            $this->send($f, 'ack', ['job_id' => $j->id, 'lease_id' => $lease['lease_id']]);
            $this->fail('Profil sudah berubah.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        $this->assertNull($this->send($f, 'lease')['job']);
        $j = $a->create($f['network'], $f['networkContext'], $this->input($f));
        $lease = $this->send($f, 'lease')['job'];
        OperatorMembership::where('operator_id', $f['op']->id)->where('user_id', $f['network']->id)->update(['status' => 'SUSPENDED']);
        try {
            $this->send($f, 'ack', ['job_id' => $j->id, 'lease_id' => $lease['lease_id']]);
            $this->fail('Pelaku sudah dicabut.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        app(ManageInstallations::class)->revoke($f['owner'], $f['ctx'], 'installations', $f['r']['connector_id'], ['revision' => 1, 'reason' => 'Pencabutan instalasi saat tugas tertunda', 'request_key' => (string) Str::uuid()]);
        $this->assertSame('CANCELLED', $j->fresh()->status);
        $this->withToken($f['r']['credential'])->postJson('https://localhost/api/connector/v1/jobs/lease', $this->wire($f, 'lease'))->assertUnauthorized();
    }
}
