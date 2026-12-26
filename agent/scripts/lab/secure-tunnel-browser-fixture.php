<?php

use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.connections.pgsql.database' => 'nayanikanet_testing', 'database.connections.pgsql.url' => null]);
DB::purge();

if (DB::connection()->getDatabaseName() !== 'nayanikanet_testing') {
    throw new LogicException('Hanya database testing.');
}
$root = storage_path('app/private/secure-tunnel-app');
$fixture = DB::transaction(function () {
    app(SyncPermissionRegistry::class)->execute();
    $op = Operator::factory()->create(['name' => 'Pengujian UI VS-021 - data sintetis', 'status' => 'ACTIVE']);
    $password = bin2hex(random_bytes(20)).'Aa1!';
    $users = [];
    foreach (['owner', 'network-admin', 'admin', 'cashier', 'super-system'] as $role) {
        $u = User::factory()->create(['name' => 'Pengujian UI '.$role, 'password' => Hash::make($password)]);
        if ($role === 'super-system') {
            $u->assignRole($role);
        } else {
            OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $u->id, 'role_key' => $role, 'status' => 'ACTIVE']);
        }
        $users[$role] = ['id' => $u->id, 'email' => $u->email];
    }
    $owner = User::findOrFail($users['owner']['id']);
    $system = User::findOrFail($users['super-system']['id']);
    $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
    $p = app(ManageConnections::class)->create($owner, $ctx, ['name' => 'Contoh tunnel UI - belum terverifikasi', 'mode' => 'secure_tunnel', 'requirements' => ['peer_identity' => 'peer-ui-sintetis'], 'request_key' => (string) Str::uuid()]);
    foreach ([[$owner, $ctx, 'submit'], [$system, null, 'approve']] as [$actor, $context, $action]) {
        $p = app(ManageConnections::class)->transition($actor, $context, $p->id, ['action' => $action, 'revision' => $p->revision, 'reason' => 'Contoh UI tanpa koneksi perangkat', 'request_key' => (string) Str::uuid()]);
    }

    return ['operator_id' => $op->id, 'connection_id' => $p->id, 'users' => $users, 'password' => $password];
});
file_put_contents($root.'/browser-fixture.json', json_encode($fixture, JSON_THROW_ON_ERROR));
$policy = ['version' => 1, 'peers' => [['operator_id' => $fixture['operator_id'], 'connection_id' => $fixture['connection_id'], 'peer_id' => 'peer-ui-sintetis', 'address' => '10.203.21.200', 'port' => 8729, 'server_name' => 'router.test', 'ca_pem' => '', 'fingerprint' => str_repeat('f', 64)]]];
file_put_contents($root.'/browser-policy.json', json_encode($policy, JSON_THROW_ON_ERROR));
file_put_contents($root.'/browser-registry.json', json_encode(['version' => 1, 'gateways' => ['contoh-ui-'.$fixture['operator_id'] => ['name' => 'Gateway contoh UI - belum terhubung', 'policy' => $root.'/browser-policy.json', 'probe_command' => [], 'read_command' => []]]], JSON_THROW_ON_ERROR));
echo 'Fixture UI disimpan hanya di database testing; target sintetis tidak dapat diaktifkan.';
