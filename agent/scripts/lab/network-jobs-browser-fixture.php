<?php

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\RouterOperations\Application\Actions\NetworkJobs;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkAccount;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\NetworkJobsTest;

// Data sintetis terisolasi untuk browser; tidak ada perangkat dihubungi.
require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
abort_unless(app()->environment('local', 'testing'), 403);
$app->detectEnvironment(fn () => 'testing');
config(['database.connections.pgsql.database' => 'nayanikanet_testing', 'database.connections.pgsql.url' => null]);
DB::purge();
abort_unless(DB::selectOne('select current_database() as name')->name === 'nayanikanet_testing', 403);
$root = storage_path('app/private/network-jobs/TASK-NN-023');
if (! is_dir($root)) {
    mkdir($root, 0700, true);
}
if (($argv[1] ?? '') === 'refresh') {
    $f = json_decode(file_get_contents($root.'/browser-fixture.json'), true, 20, JSON_THROW_ON_ERROR);
    $router = NetworkAccount::where('operator_id', $f['operator_id'])->findOrFail($f['account_id'])->router_id;
    $id = Router::where('operator_id', $f['operator_id'])->findOrFail($router)->connector_id;
    DB::table('connectors')->where('operator_id', $f['operator_id'])->where('id', $id)->update(['last_seen_at' => now()->toIso8601String(), 'status' => 'ONLINE']);
    echo "Sinyal sintetis fixture browser diperbarui; bukan bukti connector nyata.\n";
    exit;
}
$fixture = DB::transaction(function () {
    $test = new NetworkJobsTest('test_suspension_and_restore_use_separate_readback_phases');
    $f = $test->fixture();
    $password = bin2hex(random_bytes(20));
    $users = [];
    foreach (['network-admin', 'owner', 'super-system', 'admin', 'cashier'] as $role) {
        $u = match ($role) {
            'network-admin' => $f['network'],'owner' => $f['owner'],'super-system' => $f['system'],default => User::factory()->create(['name' => 'Pengujian UI '.$role])
        };
        if (in_array($role, ['admin', 'cashier'], true)) {
            OperatorMembership::create(['operator_id' => $f['op']->id, 'user_id' => $u->id, 'role_key' => $role, 'status' => 'ACTIVE']);
        }
        $u->password = Hash::make($password);
        $u->save();
        $users[$role] = ['id' => $u->id, 'email' => $u->email];
    }
    $j = app(NetworkJobs::class)->request($f['network'], $f['networkContext'], $f['account']->id, $test->input());

    return ['operator_id' => $f['op']->id, 'account_id' => $f['account']->id, 'subscription_id' => $f['subscription']->id, 'job_id' => $j->id, 'users' => $users, 'password' => $password];
});
file_put_contents($root.'/browser-fixture.json', json_encode($fixture,JSON_THROW_ON_ERROR));
echo "Fixture sintetis dibuat pada database testing; tidak menghubungi router.\n";
