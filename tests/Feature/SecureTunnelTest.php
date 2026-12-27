<?php

namespace Tests\Feature;

use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\TunnelProvisioning;
use App\Modules\NusaNet\NetworkConnection\Domain\ReadOnlyRouterPolicy;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Jobs\VerifyTunnelConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\TunnelRegistry;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\TunnelRuntime;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\RouterOperations\Application\Actions\ManageRouters;
use App\Modules\NusaNet\RouterOperations\Application\Actions\RunTunnelRead;
use App\Modules\NusaNet\RouterOperations\Application\Queries\NetworkAccountEvidence;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Jobs\ReadTunnelRouter;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SecureTunnelTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        app(SyncPermissionRegistry::class)->execute();
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        $owner = User::factory()->create(['email' => 'tunnel-owner-'.Str::uuid().'@example.test']);
        OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $owner->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
        $system = User::factory()->create(['email' => 'tunnel-system-'.Str::uuid().'@example.test']);
        $system->assignRole('super-system');
        $p = app(ManageConnections::class)->create($owner, $ctx, ['name' => 'Tunnel sintetis', 'mode' => 'secure_tunnel', 'requirements' => ['peer_identity' => 'peer-test'], 'request_key' => (string) Str::uuid()]);
        foreach ([[$owner, $ctx, 'submit'], [$system, null, 'approve']] as [$u, $c, $action]) {
            $p = app(ManageConnections::class)->transition($u, $c, $p->id, ['action' => $action, 'revision' => $p->revision, 'reason' => 'Penyiapan tunnel sintetis', 'request_key' => (string) Str::uuid()]);
        }
        $registry = $this->createStub(TunnelRegistry::class);
        $registry->method('peer')->willReturn(['operator_id' => $op->id, 'connection_id' => $p->id, 'peer_id' => 'peer-test', 'address' => '10.203.21.3', 'port' => 8729, 'server_name' => 'router.test', 'ca_pem' => '', 'fingerprint' => str_repeat('a', 64)]);
        $registry->method('gateway')->willReturn(['probe_command' => ['probe'], 'read_command' => ['reader']]);
        app()->instance(TunnelRegistry::class, $registry);

        return compact('op', 'owner', 'ctx', 'system', 'p');
    }

    public function test_provision_requires_central_permission_and_encrypts_credentials(): void
    {
        extract($this->fixture());
        DB::statement("SET LOCAL TIME ZONE 'Asia/Jakarta'");
        $input = ['revision' => $p->revision, 'gateway_key' => 'lab', 'peer_id' => 'peer-test', 'username' => 'reader-test', 'password' => 'synthetic-secret-only'];
        $provision = app(TunnelProvisioning::class)->save($system, $p->id, $input);
        $stored = DB::table('tunnel_provisions')->where('id', $provision->id)->first();
        $this->assertNotSame('synthetic-secret-only', $stored->password);
        $this->assertNotSame('reader-test', $stored->username);
        $this->assertStringNotContainsString('synthetic-secret-only', $provision->toJson());
        $this->assertNull($p->fresh()->verification_id);
        $this->assertSame($p->revision + 1, $p->fresh()->revision);
        $this->assertSame('PROVISIONING', $p->fresh()->status);
        $eventAt = DB::table('connection_events')->where('connection_id', $p->id)->where('action', 'tunnel_prepared')->value('created_at');
        $this->assertLessThan(2, abs(CarbonImmutable::parse($eventAt)->diffInSeconds(now())));
        $this->expectException(AuthorizationException::class);
        app(TunnelProvisioning::class)->save($owner, $p->id, [...$input, 'revision' => $p->fresh()->revision]);
    }

    public function test_real_verifier_requires_provision_and_gateway_evidence_before_activation(): void
    {
        extract($this->fixture());
        app(TunnelProvisioning::class)->save($system, $p->id, ['revision' => $p->revision, 'gateway_key' => 'lab', 'peer_id' => 'peer-test', 'username' => 'reader', 'password' => 'synthetic-only']);
        $runtime = $this->createStub(TunnelRuntime::class);
        $runtime->method('inspect')->willReturn(['code' => 'COMPLETED', 'observed_at' => now()->toIso8601String(), 'gateway_verified' => true, 'observation' => $this->observation()]);
        app()->instance(TunnelRuntime::class, $runtime);
        foreach (['prepare', 'verify', 'activate'] as $action) {
            $p = app(ManageConnections::class)->transition($system, null, $p->id, ['action' => $action, 'revision' => $p->fresh()->revision, 'reason' => 'Verifikasi sintetis bukan perangkat nyata', 'request_key' => (string) Str::uuid(), ...($action === 'prepare' ? ['checklist' => array_fill_keys(NetworkConnection::CHECKLISTS['secure_tunnel'], true)] : [])]);
            if ($action === 'verify') {
                $this->assertNull($p->verification_id);
                (new VerifyTunnelConnection($system->id, $p->id, $p->revision, $p->attempt_id))->handle();
                $p = $p->fresh();
            }
        }
        $this->assertSame('ACTIVE', $p->status);
        $this->assertSame('PASSED', $p->verification->outcome);
        $this->assertTrue($p->verification->checks['routes_restricted']);
    }

    private function observation(): array
    {
        return ['identity' => 'Fixture tunnel', 'version' => '7.25.3', 'model' => 'CHR', 'architecture' => 'x86_64', 'uptime' => '1h', 'fingerprint' => str_repeat('a', 64), 'client' => 'native-read/1', 'permissions' => 'read,api', 'capabilities' => ['profile' => true, 'secret' => true, 'active' => true], 'profiles' => [], 'secrets' => [], 'active' => []];
    }

    public function test_runtime_rejects_false_stale_or_misbound_gateway_proof_and_secret_output(): void
    {
        extract($this->fixture());
        $t = app(TunnelProvisioning::class)->save($system, $p->id, ['revision' => $p->revision, 'gateway_key' => 'lab', 'peer_id' => 'peer-test', 'username' => 'reader', 'password' => 'synthetic-only']);
        foreach (['none', 'operator', 'nonce', 'stale', 'routes', 'tls', 'secret', 'identity', 'permissions'] as $fault) {
            $observation = $this->observation();
            $runner = new class($fault, $observation) extends TunnelRuntime
            {
                public int $calls = 0;

                public function __construct(private string $fault, private array $observation) {}

                protected function process(array $command, array $input): array
                {
                    $this->calls++;
                    if ($command === ['probe']) {
                        $r = [...$input, 'protocol' => 'gateway-proof/1', 'observed_at' => now()->toIso8601String(), 'checks' => ['peer_authenticated' => true, 'routes_restricted' => true, 'source_restricted' => true]];
                        if ($this->fault === 'operator') {
                            $r['operator_id'] = (string) Str::ulid();
                        }
                        if ($this->fault === 'nonce') {
                            $r['nonce'] = (string) Str::uuid();
                        }
                        if ($this->fault === 'stale') {
                            $r['observed_at'] = now()->subMinutes(10)->toIso8601String();
                        }
                        if ($this->fault === 'routes') {
                            $r['checks']['routes_restricted'] = false;
                        }

                        return $r;
                    }
                    unset($input['username'], $input['password']);
                    $o = $this->observation;
                    if ($this->fault === 'secret') {
                        $o['password'] = 'must-never-leak';
                    }
                    if ($this->fault === 'identity') {
                        $o['fingerprint'] = str_repeat('b', 64);
                    }
                    if ($this->fault === 'permissions') {
                        $o['permissions'] = 'read,api,write';
                    }

                    return [...$input, 'protocol' => 'server-read/1', 'code' => $this->fault === 'tls' ? 'TLS_FAILED' : 'COMPLETED', 'observed_at' => now()->toIso8601String(), 'observation' => $this->fault === 'tls' ? null : $o];
                }
            };
            $r = $runner->inspect($p->fresh(), $t);
            $this->assertSame($fault === 'none' ? 'COMPLETED' : ($fault === 'tls' ? 'TLS_FAILED' : ($fault === 'permissions' ? 'PERMISSION_DENIED' : 'EXECUTION_UNKNOWN')), $r['code'], $fault);
            $this->assertStringNotContainsString('must-never-leak', json_encode($r));
            $this->assertStringNotContainsString('synthetic-only', json_encode($r));
            if (in_array($fault, ['operator', 'nonce', 'stale', 'routes'], true)) {
                $this->assertSame(1, $runner->calls);
            }
        }
    }

    public function test_explicit_denials_in_routeros_policy_are_not_positive_permissions(): void
    {
        $policy = ReadOnlyRouterPolicy::class;
        $this->assertTrue($policy::allows('read,api,!write,!password,!policy,!sensitive,!rest-api'));
        foreach (['read,api,write', 'read,api,sensitive', 'read,!api', 'api,!read', 'read,api,!read', 'api', ''] as $invalid) {
            $this->assertFalse($policy::allows($invalid));
        }
    }

    public function test_registry_rejects_unassigned_peer_and_non_private_targets(): void
    {
        $operator = strtolower((string) Str::ulid());
        $connection = strtolower((string) Str::ulid());
        $root = storage_path('framework/testing/tunnel-registry-'.Str::random(12));
        mkdir($root, 0700, true);
        $peer = ['operator_id' => $operator, 'connection_id' => $connection, 'peer_id' => 'peer-test', 'address' => '10.203.21.3', 'port' => 8729, 'server_name' => 'router.test', 'ca_pem' => '', 'fingerprint' => str_repeat('a', 64)];
        file_put_contents($root.'/registry.json', json_encode(['version' => 1, 'gateways' => ['lab' => ['policy' => $root.'/policy.json']]]));
        chmod($root.'/registry.json', 0600);
        config(['secure_tunnel.registry' => $root.'/registry.json']);
        foreach (['10.203.21.3', '127.0.0.1', '169.254.169.254', '1.1.1.1', 'router.test', 'fd00::1'] as $ip) {
            file_put_contents($root.'/policy.json', json_encode(['version' => 1, 'peers' => [[...$peer, 'address' => $ip]]]));
            chmod($root.'/policy.json', 0600);
            $registry = new TunnelRegistry;
            if ($ip === '10.203.21.3') {
                $this->assertSame($ip, $registry->peer('lab', 'peer-test', $operator, $connection)['address']);
                try {
                    $registry->peer('lab', 'peer-test', strtolower((string) Str::ulid()), $connection);
                    $this->fail('Operator lain diterima.');
                } catch (ValidationException) {
                    $this->assertTrue(true);
                }
            } else {
                try {
                    $registry->peer('lab', 'peer-test', $operator, $connection);
                    $this->fail('Target tidak aman diterima: '.$ip);
                } catch (ValidationException) {
                    $this->assertTrue(true);
                }
            }
        }
    }

    public function test_provision_endpoint_clears_old_input_and_unauthorized_accounts_cannot_store_secrets(): void
    {
        extract($this->fixture());
        config(['inertia.ssr.enabled' => false]);
        $url = '/platform/network-connections/'.$p->id.'/tunnel';
        $this->actingAs($system)->from('/platform/network-connections/'.$p->id)->post($url, ['revision' => $p->revision, 'gateway_key' => 'lab', 'peer_id' => 'peer-test', 'username' => 'reader-private', 'password' => 'synthetic-private', 'host' => '169.254.169.254'])->assertUnprocessable();
        $this->assertStringNotContainsString('synthetic-private', json_encode(session()->getOldInput()));
        $this->actingAs($owner)->post($url, ['password' => 'synthetic-private'])->assertForbidden();
        $this->assertSame(0, DB::table('tunnel_provisions')->where('network_connection_id', $p->id)->count());
    }

    public function test_old_verification_job_never_reads_after_disable_and_has_no_credentials(): void
    {
        Queue::fake();
        extract($this->fixture());
        app(TunnelProvisioning::class)->save($system, $p->id, ['revision' => $p->revision, 'gateway_key' => 'lab', 'peer_id' => 'peer-test', 'username' => 'reader-private', 'password' => 'synthetic-private']);
        foreach (['prepare', 'verify'] as $action) {
            $p = app(ManageConnections::class)->transition($system, null, $p->id, ['action' => $action, 'revision' => $p->fresh()->revision, 'reason' => 'Verifikasi antrean sintetis', 'request_key' => (string) Str::uuid(), ...($action === 'prepare' ? ['checklist' => array_fill_keys(NetworkConnection::CHECKLISTS['secure_tunnel'], true)] : [])]);
        }
        $job = new VerifyTunnelConnection($system->id, $p->id, $p->revision, $p->attempt_id);
        Queue::assertPushed(VerifyTunnelConnection::class, fn ($queued) => $queued->connection === 'database');
        $this->assertStringNotContainsString('synthetic-private', serialize($job));
        $this->assertStringNotContainsString('reader-private', serialize($job));
        $runtime = $this->createMock(TunnelRuntime::class);
        $runtime->expects($this->never())->method('inspect');
        app()->instance(TunnelRuntime::class, $runtime);
        app(ManageConnections::class)->transition($system, null, $p->id, ['action' => 'disable', 'revision' => $p->revision, 'reason' => 'Keputusan terbaru menonaktifkan profil', 'request_key' => (string) Str::uuid()]);
        $job->handle();
        $this->assertSame('DISABLED', $p->fresh()->status);
        $this->assertNull($p->fresh()->verification_id);
    }

    public function test_tunnel_router_uses_real_transport_and_does_not_need_connector(): void
    {
        Queue::fake();
        extract($this->fixture());
        app(TunnelProvisioning::class)->save($system, $p->id, ['revision' => $p->revision, 'gateway_key' => 'lab', 'peer_id' => 'peer-test', 'username' => 'reader', 'password' => 'synthetic-only']);
        $runtime = $this->createStub(TunnelRuntime::class);
        $runtime->method('inspect')->willReturn(['code' => 'COMPLETED', 'observed_at' => now()->toIso8601String(), 'gateway_verified' => true, 'observation' => $this->observation()]);
        app()->instance(TunnelRuntime::class, $runtime);
        foreach (['prepare', 'verify', 'activate'] as $action) {
            $p = app(ManageConnections::class)->transition($system, null, $p->id, ['action' => $action, 'revision' => $p->fresh()->revision, 'reason' => 'Aktivasi tunnel sintetis', 'request_key' => (string) Str::uuid(), ...($action === 'prepare' ? ['checklist' => array_fill_keys(NetworkConnection::CHECKLISTS['secure_tunnel'], true)] : [])]);
            if ($action === 'verify') {
                $this->assertNull($p->verification_id);
                (new VerifyTunnelConnection($system->id, $p->id, $p->revision, $p->attempt_id))->handle();
                $p = $p->fresh();
            }
        }
        $network = User::factory()->create();
        OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $network->id, 'role_key' => 'network-admin', 'status' => 'ACTIVE']);
        $ctx = app(ResolveOperatorContext::class)->resolve($network, $op->id);
        $r = app(ManageRouters::class)->create($network, $ctx, ['name' => 'Router tunnel sintetis', 'connector_id' => null, 'network_connection_id' => $p->id, 'reference' => 'peer-test', 'request_key' => (string) Str::uuid()]);
        $this->assertNull($r->connector_id);
        $this->assertSame('secure_tunnel', $r->transport);
        $j = app(ManageRouters::class)->request($network, $ctx, $r->id, ['type' => 'ROUTER_INSPECT', 'revision' => $r->revision, 'reason' => 'Baca router sintetis', 'request_key' => (string) Str::uuid()]);
        Queue::assertPushed(ReadTunnelRouter::class, fn ($queued) => $queued->connection === 'database');
        app(RunTunnelRead::class)->execute($j->id);
        $this->assertSame('SUCCEEDED', $j->fresh()->status);
        $this->assertSame('LIMITED', $r->fresh()->status);
        $this->assertSame(1, DB::table('router_observations')->where('job_id', $j->id)->count());
        app(RunTunnelRead::class)->execute($j->id);
        $this->assertSame(1, DB::table('router_observations')->where('job_id', $j->id)->count());
        $j2 = app(ManageRouters::class)->request($network, $ctx, $r->id, ['type' => 'PPP_DISCOVER', 'revision' => $r->fresh()->revision, 'reason' => 'Penemuan sintetis melalui tunnel', 'request_key' => (string) Str::uuid()]);
        app(RunTunnelRead::class)->execute($j2->id);
        $this->assertTrue(app(NetworkAccountEvidence::class)->read($r->fresh())['ready']);

        // Penonaktifan sesudah permintaan membuat hasil lama tidak boleh diterapkan.
        $j3 = app(ManageRouters::class)->request($network, $ctx, $r->id, ['type' => 'PPP_DISCOVER', 'revision' => $r->fresh()->revision, 'reason' => 'Hasil lama harus dibuang', 'request_key' => (string) Str::uuid()]);
        app(ManageConnections::class)->transition($system, null, $p->id, ['action' => 'disable', 'revision' => $p->fresh()->revision, 'reason' => 'Penonaktifan sintetis terbaru', 'request_key' => (string) Str::uuid()]);
        app(RunTunnelRead::class)->execute($j3->id);
        $this->assertSame('SUPERSEDED', $j3->fresh()->status);
        $this->assertSame(0, DB::table('router_observations')->where('job_id', $j3->id)->count());
    }
}
