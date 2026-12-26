<?php

// Data sintetis khusus browser lokal. Tidak menyambung atau menulis ke perangkat.
use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\DirectRegistry;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\ConnectionSwitch;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\DirectProvision;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\RouterOperations\Application\Actions\ManageRouters;
use App\Modules\NusaNet\RouterOperations\Application\Actions\RunDirectRead;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Feature\ConnectionSwitchTest;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
abort_unless(app()->environment('local', 'testing'), 403);
config(['database.connections.pgsql.database' => 'nayanikanet_testing', 'database.connections.pgsql.url' => null]);
DB::purge();
if (DB::connection()->getDatabaseName() !== 'nayanikanet_testing') {
    throw new LogicException('Hanya basis data testing.');
}
$root = storage_path('app/private/direct-api-ssl/TASK-NN-022');
if (! is_dir($root)) {
    mkdir($root, 0700, true);
}
if (in_array($argv[1] ?? '', ['candidate', 'source'], true)) {
    $fixture = json_decode(file_get_contents($root.'/browser-fixture.json'), true, 20, JSON_THROW_ON_ERROR);
    if ($argv[1] === 'source') {
        Queue::fake();
        $test = new ConnectionSwitchTest('test_candidate_is_read_before_atomic_switch_and_previous_path_can_be_restored');
        (new ReflectionMethod($test, 'runtime'))->invoke($test, '', $fixture['fingerprint']);
        $user = User::findOrFail($fixture['users']['super-system']['id']);
        $ctx = app(ResolveOperatorContext::class)->resolve($user, $fixture['operator_id']);
        $router = Router::where('operator_id', $fixture['operator_id'])->findOrFail($fixture['router_id']);
        $job = app(ManageRouters::class)->request($user, $ctx, $router->id, ['type' => 'PPP_DISCOVER', 'revision' => $router->revision, 'reason' => 'Pembacaan sumber sintetis untuk browser', 'request_key' => (string) Str::uuid()]);
        app(RunDirectRead::class)->execute($job->id);
        echo json_encode(['synthetic_source' => $job->fresh()->status]);
        exit;
    }
    $s = ConnectionSwitch::where('operator_id', $fixture['operator_id'])->where('router_id', $fixture['router_id'])->where('status', 'PENDING_READ')->firstOrFail();
    $test = new ConnectionSwitchTest('test_candidate_is_read_before_atomic_switch_and_previous_path_can_be_restored');
    (new ReflectionMethod($test, 'runtime'))->invoke($test, '', $fixture['fingerprint']);
    app(RunDirectRead::class)->execute($s->candidate_job_id);
    echo json_encode(['synthetic_candidate' => $s->fresh()->status]);
    exit;
}
$fixture = DB::transaction(function () {
    $test = new ConnectionSwitchTest('test_candidate_is_read_before_atomic_switch_and_previous_path_can_be_restored');
    $f = (new ReflectionMethod($test, 'fixture'))->invoke($test);
    extract($f);
    $op->name = 'Contoh UI VS-022 - data sintetis';
    $op->save();
    $password = bin2hex(random_bytes(20)).'Aa1!';
    $users = [];
    foreach (['owner', 'super-system', 'network-admin', 'admin', 'cashier'] as $role) {
        $u = match ($role) {
            'owner' => $owner, 'super-system' => $system, default => User::factory()->create(['name' => 'Pengujian UI '.$role])
        };
        if (! in_array($role, ['owner', 'super-system'], true)) {
            OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $u->id, 'role_key' => $role, 'status' => 'ACTIVE']);
        }
        $u->password = Hash::make($password);
        $u->save();
        $users[$role] = ['id' => $u->id, 'email' => $u->email];
    }
    $profile = app(ManageConnections::class)->create($owner, $ctx, ['name' => 'Contoh API-SSL UI - belum terverifikasi', 'mode' => 'direct_api_ssl', 'requirements' => ['host' => '1.1.1.1', 'port' => 8729, 'source_cidrs' => ['8.8.8.8/32']], 'request_key' => (string) Str::uuid()]);
    foreach ([[$owner, $ctx, 'submit'], [$system, null, 'approve']] as [$u,$context,$action]) {
        $profile = app(ManageConnections::class)->transition($u, $context, $profile->id, ['action' => $action, 'revision' => $profile->revision, 'reason' => 'Data contoh UI tanpa jaringan', 'request_key' => (string) Str::uuid()]);
    }

    return ['operator_id' => $op->id, 'connection_id' => $profile->id, 'source_connection_id' => $profiles[0]->id, 'target_connection_id' => $profiles[1]->id, 'router_id' => $r->id, 'fingerprint' => $r->fingerprint, 'users' => $users, 'password' => $password];
});
file_put_contents($root.'/browser-fixture.json', json_encode($fixture, JSON_THROW_ON_ERROR));
$policy = ['version' => 1, 'peers' => [['transport' => 'direct_api_ssl', 'operator_id' => $fixture['operator_id'], 'connection_id' => $fixture['connection_id'], 'peer_id' => 'contoh-ui', 'host' => '1.1.1.1', 'address' => '1.1.1.1', 'port' => 8729, 'service_port' => 8729, 'source_cidrs' => ['8.8.8.8/32'], 'server_name' => 'router.example.invalid', 'ca_pem' => '', 'fingerprint' => $fixture['fingerprint']]]];
foreach (['lama' => 'source_connection_id', 'baru' => 'target_connection_id'] as $key => $field) {
    $target = [...$policy['peers'][0], 'connection_id' => $fixture[$field], 'peer_id' => 'target-'.$key, 'server_name' => 'router.example.com'];
    $policy['peers'][] = $target;
    // Ikat ulang hanya hash konfigurasi fixture; program kosong tidak menyambung ke IP contoh.
    DirectProvision::where('operator_id', $fixture['operator_id'])->where('network_connection_id', $fixture[$field])->firstOrFail()
        ->forceFill(['reader_key' => 'contoh-ui-'.$fixture['operator_id'], 'target_hash' => DirectRegistry::digest($target, ['read_command' => []])])->save();
}
file_put_contents($root.'/browser-policy.json', json_encode($policy, JSON_THROW_ON_ERROR));
// Program kosong memastikan target sintetis ini tidak dapat dihubungi oleh pekerja.
file_put_contents($root.'/browser-registry.json', json_encode(['version' => 1, 'readers' => ['contoh-ui-'.$fixture['operator_id'] => ['name' => 'Pembaca contoh UI - tanpa jaringan', 'policy' => $root.'/browser-policy.json', 'read_command' => []]]], JSON_THROW_ON_ERROR));
echo 'Fixture browser sintetis dibuat hanya pada database testing; tidak ada perangkat dihubungi.';
