<?php

namespace Tests\Feature;

use App\Modules\NusaNet\LocalConnector\Application\Actions\ConnectorJobProtocol;
use App\Modules\NusaNet\LocalConnector\Application\Actions\ConnectorRequests;
use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageConnectorJobs;
use App\Modules\NusaNet\LocalConnector\Application\Actions\PairInstallation;
use App\Modules\NusaNet\LocalConnector\Application\Actions\ReceiveHeartbeat;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\RouterOperations\Application\Actions\ManageRouters;
use App\Modules\NusaNet\RouterOperations\Application\Actions\RouterJobProtocol;
use App\Modules\NusaNet\RouterOperations\Application\Actions\RouterPayload;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RouterReadOperationsTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(bool $active = true): array
    {
        $old = new ConnectorJobsTest('test_request_is_idempotent_scoped_and_new_decision_supersedes_old_job');
        $f = (new \ReflectionMethod($old, 'fixture'))->invoke($old);
        $this->signal($f);
        if ($active) {
            $j = app(ManageConnectorJobs::class)->create($f['network'], $f['networkContext'], ['connector_id' => $f['r']['connector_id'], 'revision' => 1, 'reason' => 'Periksa program untuk aktivasi profil', 'request_key' => (string) Str::uuid()]);
            $lease = $this->send($f, 'lease', [], false)['job'];
            $this->send($f, 'ack', ['job_id' => $j->id, 'lease_id' => $lease['lease_id']], false);
            $this->send($f, 'result', ['job_id' => $j->id, 'lease_id' => $lease['lease_id'], 'code' => 'COMPLETED', 'observation' => ['version' => '0.4.0', 'platform' => 'windows/amd64', 'protocol_version' => 1, 'private_store' => 'READY']], false);
            foreach (['verify', 'activate'] as $action) {
                $f['p'] = app(ManageConnections::class)->transition($f['system'], null, $f['p']->id, ['action' => $action, 'revision' => $f['p']->fresh()->revision, 'reason' => 'Aktivasi jalur connector terverifikasi', 'request_key' => (string) Str::uuid()]);
            }
        }

        return $f;
    }

    private function signal(array $f): void
    {
        $d = [...array_intersect_key($f['enrollment'], array_flip(PairInstallation::FIELDS)), 'connector_id' => $f['r']['connector_id'], 'version' => $f['version'] ?? '0.4.0', 'request_id' => (string) Str::uuid(), 'timestamp' => now()->format('Y-m-d\TH:i:sP'), 'health' => 'READY'];
        $d['signature'] = base64_encode(sodium_crypto_sign_detached(ReceiveHeartbeat::message($d, $f['r']['credential']), $f['key']));
        app(ReceiveHeartbeat::class)->execute($d, $f['r']['credential']);
    }

    private function wire(array $f, string $op, array $payload = [], bool $router = true): array
    {
        $d = [...array_intersect_key($f['enrollment'], array_flip(PairInstallation::FIELDS)), 'connector_id' => $f['r']['connector_id'], 'version' => $f['version'] ?? '0.4.0', 'request_id' => (string) Str::uuid(), 'timestamp' => now()->format('Y-m-d\TH:i:sP'), 'payload' => $router ? RouterPayload::canonical($payload) : $payload];
        $d['signature'] = base64_encode(sodium_crypto_sign_detached(ConnectorRequests::message(($router ? 'router-' : '').$op, $d, $f['r']['credential']), $f['key']));

        return $d;
    }

    private function send(array $f, string $op, array $payload = [], bool $router = true): array
    {
        return app($router ? RouterJobProtocol::class : ConnectorJobProtocol::class)->execute($op, $this->wire($f, $op, $payload, $router), $f['r']['credential']);
    }

    private function register(array $f, string $ref = 'router-a'): Router
    {
        return app(ManageRouters::class)->create($f['network'], $f['networkContext'], ['name' => 'Router uji sintetis', 'connector_id' => $f['r']['connector_id'], 'network_connection_id' => $f['p']->id, 'reference' => $ref, 'request_key' => (string) Str::uuid()]);
    }

    private function request(array $f, Router $r, string $type = 'PPP_DISCOVER')
    {
        return app(ManageRouters::class)->request($f['network'], $f['networkContext'], $r->id, ['type' => $type, 'revision' => $r->fresh()->revision, 'reason' => 'Pembacaan protokol sintetis tanpa perubahan', 'request_key' => (string) Str::uuid()]);
    }

    private function completed(array $lease, string $fp = 'a'): array
    {
        return ['job_id' => $lease['id'], 'lease_id' => $lease['lease_id'], 'code' => 'COMPLETED', 'observation' => ['identity' => 'Lab sintetis', 'version' => '7.18.2 (stable)', 'model' => 'CHR', 'architecture' => 'x86_64', 'uptime' => '1d', 'fingerprint' => str_repeat($fp, 64), 'client' => 'native-read/1', 'permissions' => 'read,api', 'capabilities' => ['profile' => true, 'secret' => true, 'active' => true], 'profiles' => [['.id' => '*1', 'name' => 'paket']], 'secrets' => [['.id' => '*2', 'name' => 'pelanggan', 'profile' => 'paket', 'service' => 'pppoe', 'disabled' => 'false']], 'active' => []]];
    }

    public function test_profile_requires_signed_fresh_diagnostic_and_router_registration_requires_active_profile(): void
    {
        $f = $this->fixture(false);
        try {
            $this->register($f);
            $this->fail('Profil PAIRING diterima');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        $p = app(ManageConnections::class)->transition($f['system'], null, $f['p']->id, ['action' => 'verify', 'revision' => $f['p']->revision, 'reason' => 'Tanpa diagnostik tidak boleh aktif', 'request_key' => (string) Str::uuid()]);
        $this->assertSame('PAIRING', $p->status);
        $this->assertNull($p->verified_at);
    }

    public function test_multiple_routers_registration_replay_and_tenant_permissions(): void
    {
        $f = $this->fixture();
        $a = app(ManageRouters::class);
        $input = ['name' => 'Utama', 'connector_id' => $f['r']['connector_id'], 'network_connection_id' => $f['p']->id, 'reference' => 'router-a', 'request_key' => (string) Str::uuid()];
        foreach (["router-a\n", 'Router-a', '-router', 'router a', str_repeat('a', 65)] as $invalid) {
            try {
                $a->create($f['network'], $f['networkContext'], [...$input, 'reference' => $invalid]);
                $this->fail('Referensi tidak sah harus ditolak.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('reference', $exception->errors());
            }
        }
        $r = $a->create($f['network'], $f['networkContext'], $input);
        $this->assertSame($r->id, $a->create($f['network'], $f['networkContext'], $input)->id);
        $this->register($f, 'router-b');
        $this->assertSame(2, Router::where('connector_id', $f['r']['connector_id'])->count());
        $this->assertFalse(Gate::forUser($f['owner'])->allows('create', [Router::class, $f['ctx']]));
        $this->assertTrue(Gate::forUser($f['owner'])->allows('viewAny', [Router::class, $f['ctx']]));
        foreach (['admin', 'cashier'] as $role) {
            $u = User::factory()->create();
            OperatorMembership::create(['operator_id' => $f['op']->id, 'user_id' => $u->id, 'role_key' => $role, 'status' => 'ACTIVE']);
            $ctx = app(ResolveOperatorContext::class)->resolve($u, $f['op']->id);
            $this->assertFalse(Gate::forUser($u)->allows('viewAny', [Router::class, $ctx]));
        }
        try {
            $this->register($f);
            $this->fail('Referensi ganda');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
    }

    public function test_signed_lease_ack_result_are_idempotent_masked_and_not_device_support_claim(): void
    {
        $f = $this->fixture();
        $r = $this->register($f);
        $j = $this->request($f, $r);
        $lease = $this->send($f, 'lease')['job'];
        $this->assertSame($r->id, $lease['router_id']);
        $this->assertSame('router-a', $lease['reference']);
        $this->assertSame($lease['lease_id'], $this->send($f, 'lease')['job']['lease_id']);
        $ack = ['job_id' => $j->id, 'lease_id' => $lease['lease_id']];
        $this->send($f, 'ack', $ack);
        $this->send($f, 'ack', $ack);
        $result = $this->completed($lease);
        $this->assertTrue($this->send($f, 'result', $result)['accepted']);
        $n = DB::table('audit_logs')->where('subject_id', $r->id)->count();
        $this->send($f, 'result', $result);
        $this->assertSame($n, DB::table('audit_logs')->where('subject_id', $r->id)->count());
        $this->assertSame(1, DB::table('router_observations')->where('router_id', $r->id)->count());
        $this->assertSame('LIMITED', $r->fresh()->status);
        $this->assertSame('SUCCEEDED', $j->fresh()->status);
        $this->actingAs($f['network'])->withSession(['current_operator_id' => $f['op']->id])->get('/tenant/routers')->assertOk()->assertInertia(fn ($page) => $page->component('NusaNet/Routers/Index'));
    }

    public function test_patch_connector_accepts_legacy_version_observation_without_claiming_hardware_support(): void
    {
        $f = [...$this->fixture(), 'version' => '0.4.1'];
        $this->travel(1)->seconds();
        $this->signal($f);
        $r = $this->register($f);
        $j = $this->request($f, $r);
        $lease = $this->send($f, 'lease')['job'];
        $this->send($f, 'ack', ['job_id' => $j->id, 'lease_id' => $lease['lease_id']]);
        $result = $this->completed($lease);
        $result['observation']['version'] = '6.42.3 (stable)';
        $this->assertTrue($this->send($f, 'result', $result)['accepted']);
        $this->assertSame('SUCCEEDED', $j->fresh()->status);
        $this->assertSame('LIMITED', $r->fresh()->status);
        $this->assertDatabaseHas('connectors', ['id' => $f['r']['connector_id'], 'version' => '0.4.1']);
        $this->assertSame(1, DB::table('router_observations')->where('router_id', $r->id)->count());
    }

    public function test_router_job_completion_keeps_the_instant_when_database_timezone_differs(): void
    {
        $this->assertSame('nayanikanet_testing', DB::selectOne('select current_database() as name')->name);
        $timezone = DB::selectOne('show timezone')->TimeZone;
        try {
            DB::statement("SET LOCAL TIME ZONE 'Asia/Jakarta'");
            $this->travelTo(CarbonImmutable::parse('2026-12-22T12:00:00Z'));
            $f = $this->fixture();
            $r = $this->register($f);
            $j = $this->request($f, $r);
            $lease = $this->send($f, 'lease')['job'];
            $this->send($f, 'ack', ['job_id' => $j->id, 'lease_id' => $lease['lease_id']]);
            $this->travel(2)->seconds();
            $this->send($f, 'result', $this->completed($lease));

            $stored = DB::table('router_read_jobs')->where('id', $j->id)->first();
            $finished = CarbonImmutable::parse($stored->finished_at);
            $acknowledged = CarbonImmutable::parse($stored->acknowledged_at);
            $this->assertSame(now()->getTimestamp(), $finished->getTimestamp());
            $this->assertTrue($finished->greaterThanOrEqualTo($acknowledged));
            $this->assertInstanceOf(CarbonImmutable::class, $j->fresh()->finished_at);
            $this->assertSame('SUCCEEDED', $j->fresh()->status);
        } finally {
            DB::select("select set_config('TimeZone', ?, true)", [$timezone]);
            $this->travelBack();
        }
    }

    public function test_observation_fingerprint_accepts_exact_hex_and_rejects_newlines_or_invalid_characters(): void
    {
        $result = $this->completed(['id' => (string) Str::ulid(), 'lease_id' => (string) Str::uuid()]);
        $parser = app(RouterPayload::class);
        $this->assertSame(str_repeat('a', 64), $parser->normalize('result', $result)['observation']['fingerprint']);
        foreach ([str_repeat('a', 63), str_repeat('a', 65), str_repeat('A', 64), str_repeat('g', 64), str_repeat('a', 64)."\n", ' '.str_repeat('a', 64)] as $invalid) {
            $bad = $result;
            $bad['observation']['fingerprint'] = $invalid;
            try {
                $parser->normalize('result', $bad);
                $this->fail('Sidik tidak sah diterima.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('fingerprint', $exception->errors());
            }
        }
    }

    public function test_acknowledged_expiry_and_new_decisions_never_reuse_old_results(): void
    {
        $f = $this->fixture();
        $r = $this->register($f);
        $j = $this->request($f, $r);
        $lease = $this->send($f, 'lease')['job'];
        $this->send($f, 'ack', ['job_id' => $j->id, 'lease_id' => $lease['lease_id']]);
        $this->travel(61)->seconds();
        $this->signal($f);
        $this->assertNull($this->send($f, 'lease')['job']);
        $this->assertSame('VERIFYING', $j->fresh()->status);
        $new = $this->request($f, $r);
        $this->assertNotSame($j->id, $new->id);
        try {
            $this->send($f, 'result', $this->completed($lease));
            $this->fail('Hasil lama diterima');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }$this->assertSame(0, DB::table('router_observations')->where('router_id', $r->id)->count());
    }

    public function test_fingerprint_conflict_between_operators_is_not_adopted(): void
    {
        foreach ([1, 2] as $i) {
            $f = $this->fixture();
            $r = $this->register($f);
            $this->request($f, $r);
            $lease = $this->send($f, 'lease')['job'];
            $this->send($f, 'ack', ['job_id' => $lease['id'], 'lease_id' => $lease['lease_id']]);
            $this->send($f, 'result', $this->completed($lease));
            $this->assertSame($i === 1 ? 'LIMITED' : 'CONFLICT', $r->fresh()->status);
            if ($i === 2) {
                $this->assertNull($r->fresh()->fingerprint);
            }
        }
    }

    public function test_audit_failure_rolls_back_registration_and_revoked_actor_cannot_lease(): void
    {
        $f = $this->fixture();
        $count = Router::count();
        $audit = app(RecordAudit::class);
        $this->mock(RecordAudit::class, fn ($m) => $m->shouldReceive('execute')->andThrow(new \RuntimeException('Audit wajib gagal')));
        try {
            $this->register($f);
            $this->fail('Audit wajib dilewati');
        } catch (\RuntimeException $e) {
            $this->assertSame('Audit wajib gagal', $e->getMessage());
        }$this->assertSame($count, Router::count());
        app()->instance(RecordAudit::class, $audit);
        $r = $this->register($f);
        $j = $this->request($f, $r);
        OperatorMembership::where('user_id', $f['network']->id)->where('operator_id', $f['op']->id)->update(['status' => 'SUSPENDED']);
        $this->assertNull($this->send($f, 'lease')['job']);
        $this->assertSame('SUPERSEDED', $j->fresh()->status);
    }

    public function test_http_replay_envelope_changed_result_and_no_secret_in_owner_props(): void
    {
        $f = $this->fixture();
        $r = $this->register($f);
        $this->request($f, $r);
        $lease = $this->send($f, 'lease')['job'];
        $this->send($f, 'ack', ['job_id' => $lease['id'], 'lease_id' => $lease['lease_id']]);
        $d = $this->completed($lease);
        $d['observation']['identity'] = 'Lab & <uji>';
        $wire = $this->wire($f, 'result', $d);
        $url = 'https://localhost/api/connector/v1/router-jobs/'.$lease['id'].'/result';
        foreach ([1, 2] as $_) {
            $this->postJson($url, $wire, ['Authorization' => 'Bearer '.$f['r']['credential']])->assertOk()->assertJsonPath('request_id', $wire['request_id'])->assertJsonPath('accepted', true);
        }
        $d['observation']['identity'] = 'Berbeda';
        $this->postJson($url, $this->wire($f, 'result', $d), ['Authorization' => 'Bearer '.$f['r']['credential']])->assertConflict();
        $this->actingAs($f['owner'])->withSession(['current_operator_id' => $f['op']->id])->get('/tenant/routers')->assertOk()->assertInertia(fn ($page) => $page->where('table.data.0.observation.secrets', [])->where('canCreate', false));
    }

    public function test_secret_fields_wrong_signature_and_cross_tenant_targets_are_rejected(): void
    {
        $f = $this->fixture();
        $r = $this->register($f);
        $this->request($f, $r);
        $lease = $this->send($f, 'lease')['job'];
        $this->send($f, 'ack', ['job_id' => $lease['id'], 'lease_id' => $lease['lease_id']]);
        $bad = $this->completed($lease);
        $bad['observation']['secrets'][0]['password'] = 'JANGAN-SIMPAN';
        $this->postJson('https://localhost/api/connector/v1/router-jobs/'.$lease['id'].'/result', $this->wire($f, 'result', $bad), ['Authorization' => 'Bearer '.$f['r']['credential']])->assertUnprocessable();
        $wire = $this->wire($f, 'result', $this->completed($lease));
        $wire['signature'] = base64_encode(str_repeat('x', 64));
        $this->postJson('https://localhost/api/connector/v1/router-jobs/'.$lease['id'].'/result', $wire, ['Authorization' => 'Bearer '.$f['r']['credential']])->assertUnauthorized();
        $other = $this->fixture();
        try {
            app(ManageRouters::class)->request($other['network'], $other['networkContext'], $r->id, ['type' => 'ROUTER_INSPECT', 'revision' => $r->fresh()->revision, 'reason' => 'Target tenant berbeda', 'request_key' => (string) Str::uuid()]);
            $this->fail('Lintas tenant');
        } catch (ModelNotFoundException) {
            $this->assertTrue(true);
        }
        $this->assertStringNotContainsString('JANGAN-SIMPAN', json_encode(DB::table('router_observations')->get()));
    }
}
