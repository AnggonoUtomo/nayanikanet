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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

// Pengujian aplikasi dengan perangkat lab nyata; seluruh data DB di-rollback.
require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.connections.pgsql.database' => 'nayanikanet_testing', 'database.connections.pgsql.url' => null, 'inertia.ssr.enabled' => false]);
DB::purge();

$root = storage_path('app/private/secure-tunnel-app');
$secret = json_decode(stream_get_contents(STDIN, 8192), true, 10, JSON_THROW_ON_ERROR);
$stage = 'bootstrap';
$result = ['status' => 'FAIL', 'database' => 'nayanikanet_testing', 'business_transaction_rolled_back' => false];
DB::beginTransaction();
try {
    if (DB::connection()->getDatabaseName() !== 'nayanikanet_testing') {
        throw new RuntimeException;
    }
    app(SyncPermissionRegistry::class)->execute();
    Queue::fake();
    $op = Operator::factory()->create(['status' => 'ACTIVE']);
    $owner = User::factory()->create();
    $network = User::factory()->create();
    foreach ([[$owner, 'owner'], [$network, 'network-admin']] as [$user, $role]) {
        OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $user->id, 'role_key' => $role, 'status' => 'ACTIVE']);
    }
    $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
    $system = User::factory()->create();
    $system->assignRole('super-system');
    $p = app(ManageConnections::class)->create($owner, $ctx, ['name' => 'Lab tunnel nyata - transaksi uji', 'mode' => 'secure_tunnel', 'requirements' => ['peer_identity' => 'NN_LAB001-Router7'], 'request_key' => (string) Str::uuid()]);
    foreach ([[$owner, $ctx, 'submit'], [$system, null, 'approve']] as [$actor, $context, $action]) {
        $p = app(ManageConnections::class)->transition($actor, $context, $p->id, ['action' => $action, 'revision' => $p->revision, 'reason' => 'Pengujian tunnel nyata tanpa penulisan router', 'request_key' => (string) Str::uuid()]);
    }
    $peer = ['operator_id' => $op->id, 'connection_id' => $p->id, 'peer_id' => 'NN_LAB001-Router7', 'address' => '10.203.21.3', 'port' => 8729, 'server_name' => '192.168.88.1', 'ca_pem' => $secret['ca_pem'], 'fingerprint' => $secret['fingerprint']];
    $policy = ['version' => 1, 'peers' => [$peer]];
    file_put_contents($root.'/acceptance-policy.json', json_encode($policy, JSON_THROW_ON_ERROR));
    $ssh = ['C:/Windows/System32/OpenSSH/ssh.exe', '-F', 'NUL', '-p', '22221', '-i', storage_path('app/private/secure-tunnel/TASK-NN-021/lab/ubuntu_id_ecdsa'), '-o', 'BatchMode=yes', '-o', 'IdentitiesOnly=yes', '-o', 'StrictHostKeyChecking=yes', '-o', 'UserKnownHostsFile='.storage_path('app/private/secure-tunnel/TASK-NN-021/lab/known_hosts'), '-o', 'ConnectTimeout=5', 'root@127.0.0.1'];
    $remote = '/opt/nusanet-lab/vs021/application';
    // Skrip pemasangan hanya menulis file baru milik pengujian; tidak menyentuh layanan/firewall.
    $binary = file_get_contents($root.'/build/nusanet-router-read-linux-amd64');
    $setup = new Process([...$ssh, 'python', '-'], base_path(), null, file_get_contents(__DIR__.'/secure-tunnel-install-probe.py')."\ninstall(".var_export(base64_encode(json_encode(['policy' => $policy, 'probe' => base64_encode(file_get_contents(base_path('scripts/gateway/probe.py'))), 'reader' => base64_encode($binary), 'reader_sha256' => hash('sha256', $binary)], JSON_THROW_ON_ERROR)), true).")\n", 30);
    $setup->run();
    if (! $setup->isSuccessful() || trim($setup->getOutput()) !== 'PROBE_READY' || $setup->getErrorOutput() !== '') {
        throw new RuntimeException;
    }
    $registry = ['version' => 1, 'gateways' => ['lab-ubuntu' => ['name' => 'Ubuntu lab - RouterOS 7', 'policy' => $root.'/acceptance-policy.json',
        'probe_command' => [...$ssh, 'python', $remote.'/probe.py', '--config', $remote.'/probe-config.json'],
        'read_command' => [...$ssh, $remote.'/nusanet-router-read', '--policy', $remote.'/peer-policy.json']]]];
    file_put_contents($root.'/acceptance-registry.json', json_encode($registry, JSON_THROW_ON_ERROR));
    config(['secure_tunnel.registry' => $root.'/acceptance-registry.json']);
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
    $stage = 'provision';
    app(TunnelProvisioning::class)->save($system, $p->id, ['revision' => $p->revision, 'gateway_key' => 'lab-ubuntu', 'peer_id' => $peer['peer_id'], 'username' => $secret['username'], 'password' => $secret['password']]);
    unset($secret);
    foreach (['prepare', 'verify', 'activate'] as $action) {
        $stage = $action;
        $p = app(ManageConnections::class)->transition($system, null, $p->id, ['action' => $action, 'revision' => $p->fresh()->revision, 'reason' => 'Penerimaan tunnel nyata RouterOS 7', 'request_key' => (string) Str::uuid(), ...($action === 'prepare' ? ['checklist' => array_fill_keys(NetworkConnection::CHECKLISTS[$p->mode], true)] : [])]);
        if ($action === 'verify') {
            if ($p->verification_id !== null) {
                throw new RuntimeException;
            }
            (new VerifyTunnelConnection($system->id, $p->id, $p->revision, $p->attempt_id))->handle();
            $p = $p->fresh();
        }
    }
    if ($p->status !== 'ACTIVE') {
        throw new RuntimeException;
    }
    $stage = 'router';
    $networkCtx = app(ResolveOperatorContext::class)->resolve($network, $op->id);
    $r = app(ManageRouters::class)->create($network, $networkCtx, ['name' => 'RB951 tunnel lab nyata', 'connector_id' => null, 'network_connection_id' => $p->id, 'reference' => 'router7-lab', 'request_key' => (string) Str::uuid()]);
    foreach (['ROUTER_INSPECT', 'PPP_DISCOVER'] as $type) {
        $stage = $type;
        $job = app(ManageRouters::class)->request($network, $networkCtx, $r->id, ['type' => $type, 'revision' => $r->fresh()->revision, 'reason' => 'Pembacaan tunnel nyata dari Laravel', 'request_key' => (string) Str::uuid()]);
        app(RunTunnelRead::class)->execute($job->id);
        if ($job->fresh()->status !== 'SUCCEEDED') {
            throw new RuntimeException;
        }
    }
    $o = json_decode(DB::table('router_observations')->where('job_id', $job->id)->value('data'), true);
    $result += ['profile_active' => true, 'connector_id_null' => $r->connector_id === null, 'router_status' => $r->fresh()->status, 'version' => $o['version'], 'model' => $o['model'], 'permissions' => $o['permissions'], 'profile_count' => count($o['profiles']), 'secret_count' => count($o['secrets']), 'active_count' => count($o['active']), 'device_operations' => 'READ_ONLY', 'gateway_proof' => 'LIVE', 'routeros6' => 'DEFERRED_BY_USER', 'two_live_routers' => 'DEFERRED_BY_USER'];
    $result['status'] = 'PASS';
} catch (Throwable $e) {
    $result['failed_stage'] = $stage;
    $result['error_type'] = get_class($e);
    $result['runtime'] = isset($runtime) ? $runtime->last : null;
    $result['ulid_uppercase'] = isset($p) && (bool) preg_match('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/D', $p->id);
} finally {
    DB::rollBack();
    $result['business_transaction_rolled_back'] = DB::transactionLevel() === 0;
    $result['at'] = date(DATE_ATOM);
    file_put_contents(base_path('tasks/plans/TASK-NN-021/evidence/application-lab.json'), json_encode($result, JSON_PRETTY_PRINT));
    echo json_encode($result, JSON_PRETTY_PRINT);
}
exit($result['status'] === 'PASS' ? 0 : 1);
