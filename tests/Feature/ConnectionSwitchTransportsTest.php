<?php

namespace Tests\Feature;

use App\Modules\NusaNet\NetworkConnection\Application\Actions\ConnectionSwitches;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\DirectProvisioning;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\TunnelProvisioning;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\DirectRegistry;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\DirectRuntime;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Jobs\VerifyDirectConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Jobs\VerifyTunnelConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\TunnelRegistry;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\TunnelRuntime;
use App\Modules\NusaNet\RouterOperations\Application\Actions\RunDirectRead;
use App\Modules\NusaNet\RouterOperations\Application\Actions\RunTunnelRead;
use App\Modules\NusaNet\RouterOperations\Application\Queries\NetworkAccountEvidence;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConnectionSwitchTransportsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_local_connector_direct_and_tunnel_keep_one_router_and_immutable_jobs(): void
    {
        Queue::fake();
        $local = new RouterReadOperationsTest('test_multiple_routers_registration_replay_and_tenant_permissions');
        $call = fn ($name, ...$args) => (new \ReflectionMethod($local, $name))->invoke($local, ...$args);
        $f = $call('fixture');
        $device = $call('register', $f);
        $sourceJob = $call('request', $f, $device);
        $lease = $call('send', $f, 'lease')['job'];
        $call('send', $f, 'ack', ['job_id' => $lease['id'], 'lease_id' => $lease['lease_id']]);
        $payload = $call('completed', $lease, 'c');
        $call('send', $f, 'result', $payload);
        $device->refresh();
        $sourceBefore = $sourceJob->fresh()->toArray();
        $this->assertTrue(app(NetworkAccountEvidence::class)->read($device)['ready']);

        $direct = app(ManageConnections::class)->create($f['owner'], $f['ctx'], ['name' => 'Direct sintetis untuk perpindahan', 'mode' => 'direct_api_ssl', 'requirements' => ['host' => '1.1.1.1', 'port' => 8729, 'source_cidrs' => ['8.8.8.8/32']], 'request_key' => (string) Str::uuid()]);
        $direct = $this->approve($f, $direct);
        $target = ['transport' => 'direct_api_ssl', 'operator_id' => $f['op']->id, 'connection_id' => $direct->id, 'peer_id' => 'switch-target', 'host' => '1.1.1.1', 'address' => '1.1.1.1', 'port' => 8729, 'service_port' => 8729, 'source_cidrs' => ['8.8.8.8/32'], 'server_name' => 'router.example.com', 'ca_pem' => '', 'fingerprint' => str_repeat('c', 64)];
        $registry = $this->createStub(DirectRegistry::class);
        $registry->method('target')->willReturn($target);
        $registry->method('reader')->willReturn(['read_command' => ['reader']]);
        app()->instance(DirectRegistry::class, $registry);
        app(DirectProvisioning::class)->save($f['system'], $direct->id, ['revision' => $direct->revision, 'reader_key' => 'switch-'.$f['op']->id, 'target_key' => 'switch-target', 'username' => 'reader', 'password' => 'synthetic-only']);
        $runtime = $this->createStub(DirectRuntime::class);
        $runtime->method('inspect')->willReturn(['code' => 'COMPLETED', 'direct_verified' => true, 'observed_at' => now()->toIso8601String(), 'observation' => $payload['observation']]);
        app()->instance(DirectRuntime::class, $runtime);
        $direct = $this->activate($f, $direct);
        $s = $this->request($f, $device, $direct, null, 'router-direct');
        app(RunDirectRead::class)->execute($s->candidate_job_id);
        $this->assertSame('READY', $s->fresh()->status);
        app(ConnectionSwitches::class)->review($f['system'], $s->id, ['action' => 'apply', 'reason' => 'Tujuan langsung setara']);
        $this->assertSame('direct_api_ssl', $device->fresh()->transport);
        $this->assertTrue(app(NetworkAccountEvidence::class)->read($device->fresh())['ready']);

        $back = $this->request($f, $device->fresh(), $f['p'], $f['r']['connector_id'], 'router-a');
        $lease = $call('send', $f, 'lease')['job'];
        $this->assertSame('router-a', $lease['reference']);
        $this->assertSame($back->candidate_job_id, $lease['id']);
        $call('send', $f, 'ack', ['job_id' => $lease['id'], 'lease_id' => $lease['lease_id']]);
        $call('send', $f, 'result', $call('completed', $lease, 'c'));
        $repeat = $call('send', $f, 'result', $call('completed', $lease, 'c'));
        $this->assertTrue($repeat['accepted']);
        $this->assertSame('READY', $back->fresh()->status);
        $this->assertSame('direct_api_ssl', $device->fresh()->transport);
        app(ConnectionSwitches::class)->review($f['system'], $back->id, ['action' => 'apply', 'reason' => 'Pemulihan connector melalui bukti baru']);
        $this->assertSame('local_connector', $device->fresh()->transport);
        $this->assertTrue($call('send', $f, 'result', $call('completed', $lease, 'c'))['accepted']);

        $tunnel = app(ManageConnections::class)->create($f['owner'], $f['ctx'], ['name' => 'Tunnel sintetis untuk perpindahan', 'mode' => 'secure_tunnel', 'requirements' => ['peer_identity' => 'switch-peer'], 'request_key' => (string) Str::uuid()]);
        $tunnel = $this->approve($f, $tunnel);
        $peer = ['operator_id' => $f['op']->id, 'connection_id' => $tunnel->id, 'peer_id' => 'switch-peer', 'address' => '10.203.21.100', 'port' => 8729, 'server_name' => 'router.example.com', 'ca_pem' => '', 'fingerprint' => str_repeat('c', 64)];
        $tr = $this->createStub(TunnelRegistry::class);
        $tr->method('peer')->willReturn($peer);
        app()->instance(TunnelRegistry::class, $tr);
        app(TunnelProvisioning::class)->save($f['system'], $tunnel->id, ['revision' => $tunnel->revision, 'gateway_key' => 'switch-'.$f['op']->id, 'peer_id' => 'switch-peer', 'username' => 'reader', 'password' => 'synthetic-only']);
        $rt = $this->createStub(TunnelRuntime::class);
        $rt->method('inspect')->willReturn(['code' => 'COMPLETED', 'gateway_verified' => true, 'observed_at' => now()->toIso8601String(), 'observation' => $payload['observation']]);
        app()->instance(TunnelRuntime::class, $rt);
        $tunnel = $this->activate($f, $tunnel);
        $s = $this->request($f, $device->fresh(), $tunnel, null, 'router-tunnel');
        app(RunTunnelRead::class)->execute($s->candidate_job_id);
        $this->assertSame('READY', $s->fresh()->status);
        app(ConnectionSwitches::class)->review($f['system'], $s->id, ['action' => 'apply', 'reason' => 'Tujuan tunnel setara']);
        $this->assertSame('secure_tunnel', $device->fresh()->transport);
        $this->assertTrue(app(NetworkAccountEvidence::class)->read($device->fresh())['ready']);
        $this->assertSame($sourceBefore, $sourceJob->fresh()->toArray());
        $this->assertSame(1, DB::table('routers')->where('operator_id', $f['op']->id)->count());
        $this->assertSame(4, DB::table('router_observations')->where('router_id', $device->id)->count());
    }

    private function request($f, $r, $p, $connector, $reference)
    {
        return app(ConnectionSwitches::class)->request($f['owner'], $f['ctx'], $r->id, ['revision' => $r->revision, 'network_connection_id' => $p->id, 'connector_id' => $connector, 'reference' => $reference, 'reason' => 'Perpindahan sintetis lintas transport', 'request_key' => (string) Str::uuid()]);
    }

    private function approve($f, $p)
    {
        foreach ([[$f['owner'], $f['ctx'], 'submit'], [$f['system'], null, 'approve']] as [$u,$ctx,$a]) {
            $p = app(ManageConnections::class)->transition($u, $ctx, $p->id, ['action' => $a, 'revision' => $p->revision, 'reason' => 'Penyiapan sintetis', 'request_key' => (string) Str::uuid()]);
        }

        return $p;
    }

    private function activate($f, $p)
    {
        foreach (['prepare', 'verify', 'activate'] as $a) {
            $p = app(ManageConnections::class)->transition($f['system'], null, $p->id, ['action' => $a, 'revision' => $p->fresh()->revision, 'reason' => 'Verifikasi sintetis lintas transport', 'request_key' => (string) Str::uuid(), ...($a === 'prepare' ? ['checklist' => array_fill_keys(NetworkConnection::CHECKLISTS[$p->mode], true)] : [])]);
            if ($a === 'verify') {
                $job = $p->mode === 'secure_tunnel' ? new VerifyTunnelConnection($f['system']->id, $p->id, $p->revision, $p->attempt_id) : new VerifyDirectConnection($f['system']->id, $p->id, $p->revision, $p->attempt_id);
                $job->handle();
                $p->refresh();
            }
        }

        return $p;
    }
}
