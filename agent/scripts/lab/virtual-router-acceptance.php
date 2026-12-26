<?php

use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\TunnelProvisioning;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Jobs\VerifyTunnelConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\TunnelProvision;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\TunnelRuntime;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\RouterOperations\Application\Actions\ManageRouters;
use App\Modules\NusaNet\RouterOperations\Application\Actions\RunTunnelRead;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.connections.pgsql.database' => 'nayanikanet_testing', 'database.connections.pgsql.url' => null, 'inertia.ssr.enabled' => false]);
DB::purge();
if (DB::connection()->getDatabaseName() !== 'nayanikanet_testing') {
    throw new LogicException('Hanya database testing.');
}
$private = storage_path('app/private/virtual-router-lab/TASK-NN-LAB-004');
$input = json_decode(stream_get_contents(STDIN, 16384), true, 20, JSON_THROW_ON_ERROR);
$result = ['status' => 'FAIL', 'environment' => 'VIRTUAL_CHR_REAL_SESSIONS', 'database' => 'nayanikanet_testing'];
$stage = 'prepare';
$runtime = null;
$paused = false;
$execute = function (string $action, ?array $stdin = null) {
    $p = new Process(['C:/laragon/bin/python/python-3.10/python.exe', base_path('agent/scripts/lab/virtual-router-lab.py'), $action], base_path(), null, $stdin ? json_encode($stdin, JSON_THROW_ON_ERROR) : '', 55);
    $p->run();
    if (! $p->isSuccessful() || $p->getErrorOutput() !== '') {
        throw new RuntimeException('Helper lab gagal.');
    }

    return $p->getOutput();
};
DB::beginTransaction();
try {
    app(SyncPermissionRegistry::class)->execute();
    Queue::fake();
    $system = User::factory()->create();
    $system->assignRole('super-system');
    $targets = [];
    $peers = [];
    foreach ([6, 7] as $n) {
        $op = Operator::factory()->create(['status' => 'ACTIVE', 'name' => 'LAB004 CHR '.$n.' - data uji']);
        $owner = User::factory()->create();
        $network = User::factory()->create();
        foreach ([[$owner, 'owner'], [$network, 'network-admin']] as [$u, $role]) {
            OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $u->id, 'role_key' => $role, 'status' => 'ACTIVE']);
        }
        $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
        $netCtx = app(ResolveOperatorContext::class)->resolve($network, $op->id);
        $p = app(ManageConnections::class)->create($owner, $ctx, ['name' => 'Lab CHR '.$n.' - tunnel nyata', 'mode' => 'secure_tunnel', 'requirements' => ['peer_identity' => 'lab004-peer'.$n], 'request_key' => (string) Str::uuid()]);
        foreach ([[$owner, $ctx, 'submit'], [$system, null, 'approve']] as [$u, $c, $action]) {
            $p = app(ManageConnections::class)->transition($u, $c, $p->id, ['action' => $action, 'revision' => $p->revision, 'reason' => 'Penerimaan lab virtual dua router', 'request_key' => (string) Str::uuid()]);
        }
        $peer = $input['targets'][$n]['peer'];
        if ($peer['address'] !== '10.203.24.'.$n || $peer['port'] !== 8729 || $peer['peer_id'] !== 'lab004-peer'.$n) {
            throw new LogicException('Tujuan lab tidak cocok.');
        }
        $peers[] = [...$peer, 'operator_id' => $op->id, 'connection_id' => $p->id];
        $targets[$n] = compact('op', 'owner', 'network', 'ctx', 'netCtx', 'p');
    }
    $stage = 'gateway-bindings';
    $execute('reader-bindings', ['version' => 1, 'peers' => $peers]);
    $ssh = ['C:/Windows/System32/OpenSSH/ssh.exe', '-F', 'NUL', '-p', '22224', '-i', storage_path('app/private/secure-tunnel/TASK-NN-021/lab/ubuntu_id_ecdsa'), '-o', 'BatchMode=yes', '-o', 'IdentitiesOnly=yes', '-o', 'StrictHostKeyChecking=yes', '-o', 'UserKnownHostsFile='.$private.'/gateway-known-hosts', '-o', 'ConnectTimeout=5', 'root@127.0.0.1'];
    $registry = ['version' => 1, 'gateways' => ['lab004' => ['name' => 'Gateway dua CHR lab', 'policy' => $private.'/reader-policy.json', 'probe_command' => [...$ssh, '/usr/bin/python /opt/nusanet-lab/lab004/probe.py --config /opt/nusanet-lab/lab004/probe-config.json'], 'read_command' => [...$ssh, '/opt/nusanet-lab/lab004/nusanet-router-read --policy /opt/nusanet-lab/lab004/peer-policy.json']]]];
    file_put_contents($private.'/application-registry.json', json_encode($registry, JSON_THROW_ON_ERROR));
    config(['secure_tunnel.registry' => $private.'/application-registry.json']);
    $runtime = new class extends TunnelRuntime
    {
        public array $last = [];

        public function inspect(NetworkConnection $profile, TunnelProvision $provision, array $job = []): array
        {
            $r = parent::inspect($profile, $provision, $job);
            $this->last = array_intersect_key($r, array_flip(['code', 'diagnostic', 'gateway_verified']));

            return $r;
        }
    };
    app()->instance(TunnelRuntime::class, $runtime);
    $read = function (int $n, string $type = 'PPP_DISCOVER') use (&$targets) {
        $t = $targets[$n];
        $r = $t['r']->fresh();
        $j = app(ManageRouters::class)->request($t['network'], $t['netCtx'], $r->id, ['type' => $type, 'revision' => $r->revision, 'reason' => 'Pembacaan nyata CHR lab '.$n, 'request_key' => (string) Str::uuid()]);
        app(RunTunnelRead::class)->execute($j->id);
        if ($j->fresh()->status !== 'SUCCEEDED') {
            throw new RuntimeException('Pembacaan aplikasi belum berhasil.');
        }
        $o = json_decode(DB::table('router_observations')->where('job_id', $j->id)->value('data'), true, 20, JSON_THROW_ON_ERROR);

        return ['job_id' => $j->id, 'fingerprint' => $o['fingerprint'], 'version' => $o['version'], 'secret_names' => array_column($o['secrets'], 'name'), 'active_names' => array_column($o['active'], 'name'), 'active_count' => count($o['active']), 'router_status' => $r->fresh()->status];
    };
    foreach ([6, 7] as $n) {
        $stage = 'activate-'.$n;
        $p = $targets[$n]['p'];
        app(TunnelProvisioning::class)->save($system, $p->id, ['revision' => $p->revision, 'gateway_key' => 'lab004', 'peer_id' => 'lab004-peer'.$n, 'username' => 'lab004-read', 'password' => $input['targets'][$n]['password']]);
        foreach (['prepare', 'verify', 'activate'] as $action) {
            $p = app(ManageConnections::class)->transition($system, null, $p->id, ['action' => $action, 'revision' => $p->fresh()->revision, 'reason' => 'Penerimaan tunnel CHR nyata '.$n, 'request_key' => (string) Str::uuid(), ...($action === 'prepare' ? ['checklist' => array_fill_keys(NetworkConnection::CHECKLISTS[$p->mode], true)] : [])]);
            if ($action === 'verify') {
                (new VerifyTunnelConnection($system->id, $p->id, $p->revision, $p->attempt_id))->handle();
                $p = $p->fresh();
            }
        }
        $r = app(ManageRouters::class)->create($targets[$n]['network'], $targets[$n]['netCtx'], ['name' => 'CHR '.$n.' lab nyata', 'connector_id' => null, 'network_connection_id' => $p->id, 'reference' => 'lab004-chr'.$n, 'request_key' => (string) Str::uuid()]);
        $targets[$n]['r'] = $r;
        $read($n, 'ROUTER_INSPECT');
        $result['initial'][$n] = $read($n);
        if ($result['initial'][$n]['active_names'] !== ['lab004-customer-'.$n] || $result['initial'][$n]['secret_names'] !== ['lab004-customer-'.$n]) {
            throw new RuntimeException('Data PPP tidak cocok dengan operator/router.');
        }
    }
    $stage = 'cross-operator';
    $denied = false;
    try {
        $a = $targets[6];
        app(ManageRouters::class)->request($a['network'], $a['netCtx'], $targets[7]['r']->id, ['type' => 'PPP_DISCOVER', 'revision' => $targets[7]['r']->fresh()->revision, 'reason' => 'Penolakan lintas operator lab', 'request_key' => (string) Str::uuid()]);
    } catch (ModelNotFoundException) {
        $denied = true;
    }
    if (! $denied) {
        throw new RuntimeException('Operator lain tidak ditolak.');
    }
    $result['cross_operator_denied'] = true;
    $stage = 'pppoe-disconnect';
    $paused = true;
    $execute('pppoe-stop');
    $result['disconnected'] = $read(6);
    $result['other_operator_during_disconnect'] = $read(7);
    if ($result['disconnected']['active_count'] !== 0 || $result['other_operator_during_disconnect']['active_count'] !== 1) {
        throw new RuntimeException('Perubahan sesi tidak terisolasi.');
    }
    $stage = 'pppoe-reconnect';
    $execute('pppoe-start');
    $paused = false;
    $result['reconnected'] = $read(6);
    if ($result['reconnected']['active_names'] !== ['lab004-customer-6']) {
        throw new RuntimeException('Sesi tidak pulih.');
    }
    $result['status'] = 'PASS';
    $result['physical_router_changed'] = false;
    $result['api_operations'] = 'READ_ONLY';
} catch (Throwable $error) {
    $result['stage'] = $stage;
    $result['error_type'] = get_class($error);
    $result['runtime'] = $runtime?->last;
} finally {
    try {
        if ($paused) {
            $execute('pppoe-start');
        }
    } finally {
        DB::rollBack();
    }
    $result['testing_transaction_rolled_back'] = DB::transactionLevel() === 0;
    $result['at'] = gmdate(DATE_ATOM);
    file_put_contents(base_path('tasks/plans/TASK-NN-LAB-004/evidence/application-live.json'), json_encode($result, JSON_PRETTY_PRINT));
    echo json_encode($result, JSON_PRETTY_PRINT);
}
exit($result['status'] === 'PASS' ? 0 : 1);
