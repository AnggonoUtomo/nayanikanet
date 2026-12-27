<?php

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\BillingFixture;

// Data browser hanya pada database terisolasi yang telah diuji pemulihannya.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$proof = json_decode(file_get_contents(base_path('tasks/plans/TASK-NN-024/evidence/recovery-runtime.json')), true);
$target = $proof['database'];
if (! preg_match('/^nusanet_vs024_restore_([0-9]{8}_[0-9]{6}_[a-f0-9]{8})$/D', $target, $m) || $target === config('database.connections.pgsql.database')) {
    throw new RuntimeException('Target browser harus database khusus uji.');
}
$root = storage_path('app/private/vs024/restore-'.$m[1]);
$owner = json_decode(file_get_contents($root.'/owner.json'), true);
if ($owner['task'] !== 'TASK-NN-024' || $owner['database'] !== $target || is_link($root)) {
    throw new RuntimeException('Penanda target browser tidak cocok.');
}
config(['database.connections.pgsql.database' => $target, 'database.connections.pgsql.url' => null, 'recovery.root' => $root.'/storage/app/private/recovery', 'cache.default' => 'array']);
DB::purge();
if (DB::selectOne('SELECT current_database() AS name')->name !== $target) {
    throw new RuntimeException('Database browser tidak sesuai.');
}
app(SyncPermissionRegistry::class)->execute();
$factory = new class
{
    use BillingFixture;

    public function make(): array
    {
        return $this->billingFixture();
    }
};
$f = $factory->make();
$password = bin2hex(random_bytes(24));
$users = [];
foreach (['owner', 'cashier', 'network-admin', 'super-system'] as $role) {
    $u = $role === 'owner' ? $f['actor'] : User::factory()->create();
    $u->forceFill(['name' => 'Contoh VS024 '.$role, 'password' => Hash::make($password)])->save();
    if ($role === 'super-system') {
        $u->assignRole('super-system');
    } elseif ($role !== 'owner') {
        OperatorMembership::create(['operator_id' => $f['op']->id, 'user_id' => $u->id, 'role_key' => $role, 'status' => 'ACTIVE']);
    }
    $users[$role] = ['email' => $u->email, 'id' => $u->id];
}
$file = storage_path('app/private/vs024/browser-fixture.json');
file_put_contents($file, json_encode(['database' => $target, 'recovery_root' => $root.'/storage/app/private/recovery', 'password' => $password, 'users' => $users]));
chmod($file, 0600);
echo "PASS: data browser sintetis disiapkan pada database khusus; tanpa operasi perangkat.\n";
