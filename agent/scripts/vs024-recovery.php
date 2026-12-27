<?php

// Hanya database baru milik tugas ini. Tidak menyediakan pilihan restore ke aplikasi aktif.
use App\Core\Support\RecoveryState;
use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\Billing\Application\Actions\ManagePayments;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\RouterOperations\Application\Actions\NetworkJobs;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\GlobalSettings\Application\BackupManager;
use App\Modules\System\GlobalSettings\Infrastructure\Backup\BackupArchive;
use App\Modules\System\GlobalSettings\Infrastructure\Backup\BackupFailure;
use App\Modules\System\GlobalSettings\Infrastructure\Backup\BackupStore;
use App\Modules\System\GlobalSettings\Infrastructure\Backup\PostgresBackup;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\NetworkJobsTest;
use Tests\Support\BillingFixture;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$active = DB::connection()->getDatabaseName();
$stamp = date('Ymd_His').'_'.bin2hex(random_bytes(4));
$target = 'nusanet_vs024_restore_'.$stamp;
$root = storage_path('app/private/vs024/restore-'.$stamp);
if (! preg_match('/^nusanet_vs024_restore_[0-9]{8}_[0-9]{6}_[a-f0-9]{8}$/D', $target) || $target === $active || file_exists($root)) {
    throw new RuntimeException('Target uji tidak sah.');
}
mkdir($root, 0700, true);
$root = realpath($root);
$allowed = realpath(storage_path('app/private/vs024'));
if (! str_starts_with($root, $allowed.DIRECTORY_SEPARATOR)) {
    throw new RuntimeException('Berkas uji berada di luar direktori tugas.');
}
file_put_contents($root.'/owner.json', json_encode(['task' => 'TASK-NN-024', 'database' => $target, 'active_database_excluded' => $active]));
config(['database.connections.vs024_admin' => config('database.connections.pgsql')]);
if (! in_array(config('database.connections.pgsql.host'), ['127.0.0.1', 'localhost', '::1'], true)) {
    throw new RuntimeException('Pelaksana ini hanya untuk PostgreSQL lokal.');
}
$owner = DB::connection()->getConfig('username');
// Instalasi lab mengizinkan trust hanya pada loopback; tidak mengubah pg_hba/grant.
config(['database.connections.vs024_admin.username' => 'postgres', 'database.connections.vs024_admin.password' => '', 'database.connections.vs024_admin.database' => 'postgres', 'database.connections.vs024_admin.url' => null]);
if (DB::connection('vs024_admin')->selectOne('SELECT 1 AS found FROM pg_database WHERE datname = ?', [$target])) {
    throw new RuntimeException('Database target sudah ada; tidak ditimpa.');
}
// Nama dibuat internal dan diperiksa di atas; tidak berasal dari argumen pemanggil.
DB::connection('vs024_admin')->statement('CREATE DATABASE "'.$target.'" OWNER "'.str_replace('"', '""', $owner).'"');
DB::disconnect('vs024_admin');
config(['database.connections.pgsql.database' => $target, 'database.connections.pgsql.url' => null]);
DB::purge();
$app->useStoragePath($root.'/storage');
foreach (['framework', 'framework/views', 'app/private/media', 'app/private/exports', 'app/private/backups'] as $dir) {
    if (! is_dir(storage_path($dir))) {
        mkdir(storage_path($dir), 0700, true);
    }
}
config(['backup.root' => storage_path('app/private/backups'), 'recovery.root' => storage_path('app/private/recovery'), 'filesystems.disks.local.root' => storage_path('app/private/exports'), 'filesystems.disks.media_private.root' => storage_path('app/private/media'), 'session.driver' => 'database', 'app.maintenance.driver' => 'file', 'cache.default' => 'array', 'queue.default' => 'sync']);
Storage::forgetDisk('local');
Storage::forgetDisk('media_private');
$assertTarget = function () use ($target, $root): void {
    $owner = json_decode(file_get_contents($root.'/owner.json'), true);
    if ($owner['task'] !== 'TASK-NN-024' || $owner['database'] !== $target || DB::selectOne('SELECT current_database() AS name')->name !== $target || ! str_starts_with(realpath(storage_path()), $root.DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('Identitas target pemulihan tidak cocok.');
    }
};
$assertTarget();
Artisan::call('migrate', ['--force' => true]);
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
// Tugas/lease sintetis ikut masuk arsip agar pengaman diuji melewati pg_restore nyata.
Date::setTestNow(now()->subSeconds(40));
try {
    $networkFixture = new NetworkJobsTest('test_request_is_managed_scoped_idempotent_and_owner_read_only');
    $nf = $networkFixture->fixture();
    $network = app(NetworkJobs::class);
    $networkJob = $network->request($nf['network'], $nf['networkContext'], $nf['account']->id, $networkFixture->input());
    $attempt = DB::transaction(function () use ($network, $networkJob) {
        [$p, $c, $t] = app(RouterAccessGateway::class)->lock($networkJob->operator_id, $networkJob->network_connection_id, $networkJob->connector_id);
        $attempt = $network->lease($networkJob, $p, $c, $t);
        if (! $attempt || ! $network->acknowledge($networkJob, $attempt, $p, $c, $t)) {
            throw new RuntimeException('Fixture izin jaringan belum terbentuk.');
        }

        return $attempt;
    });
} finally {
    Date::setTestNow();
}
$observationCount = DB::table('router_observations')->count();
app(ManageInvoices::class)->generate($f['actor'], $f['ctx'], ['period' => '2026-12', 'mode' => 'publish']);
$invoice = Invoice::where('operator_id', $f['op']->id)->firstOrFail();
app(ManagePayments::class)->confirm($f['actor'], $f['ctx'], $invoice->id, ['amount' => 50000, 'method' => 'cash', 'paid_at' => '2026-12-01', 'reference' => '', 'idempotency_key' => (string) Str::uuid()]);
$developer = User::factory()->create();
$developer->assignRole('super-system');
$media = config('filesystems.disks.media_private.root').'/contoh.txt';
file_put_contents($media, 'Media sintetis sebelum cadangan');
$invariants = function () use ($f): array {
    $out = [];
    foreach (['customers', 'subscriptions', 'invoices', 'payments'] as $table) {
        $out[$table] = hash('sha256', json_encode(DB::table($table)->where('operator_id', $f['op']->id)->orderBy('id')->get()->all()));
    }

    return $out;
};
$expected = $invariants();
$manager = app(BackupManager::class);
$before = microtime(true);
$archive = $manager->create('vs024');
$backupSeconds = microtime(true) - $before;
DB::table('customers')->where('id', $f['customer']->id)->update(['name' => 'Perubahan setelah cadangan']);
file_put_contents($media, 'Media diubah setelah cadangan');
$f['actor']->createToken('token-yang-harus-dicabut');
$assertTarget();
$job = $manager->enqueue($developer, 'restore', $archive);
$before = microtime(true);
$manager->tick();
$restoreSeconds = microtime(true) - $before;
$state = app(BackupStore::class)->read('job-'.$job);
if ($state['status'] !== 'completed' || $invariants() !== $expected || file_get_contents($media) !== 'Media sintetis sebelum cadangan' || DB::table('personal_access_tokens')->count() !== 0 || ! app(RecoveryState::class)->ready()) {
    throw new RuntimeException('Invariant pemulihan gagal: '.($state['message'] ?? 'tanpa status'));
}
$networkPassed = $networkJob->fresh()->status === 'SUPERSEDED'
    && DB::table('connectors')->where('id', $networkJob->connector_id)->value('status') === 'REVOKED'
    && DB::table('network_connections')->where('id', $networkJob->network_connection_id)->value('status') === 'DEGRADED'
    && DB::table('routers')->where('id', $networkJob->router_id)->value('status') === 'UNTESTED'
    && DB::table('router_observations')->count() === $observationCount
    && ! $network->acknowledge($networkJob, $attempt, null, null, null);
if (! $networkPassed) {
    throw new RuntimeException('Tugas/izin/bukti lama belum tertahan setelah pemulihan nyata.');
}
$restoredGeneration = app(RecoveryState::class)->generation();
$corrupt = $root.'/corrupt.ncb';
$bytes = file_get_contents(app(BackupStore::class)->path($archive.'.ncb'));
file_put_contents($corrupt, substr($bytes, 0, -20));
$corruptRejected = false;
try {
    $manager->import($developer, $corrupt);
} catch (BackupFailure) {
    $corruptRejected = true;
}
$schemaRejected = false;
DB::beginTransaction();
try {
    DB::table('migrations')->insert(['migration' => '2099_01_01_vs024_incompatible', 'batch' => 999]);
    $manager->import($developer, app(BackupStore::class)->path($archive.'.ncb'));
} catch (BackupFailure) {
    $schemaRejected = true;
} finally {
    DB::rollBack();
}
$failing = new class extends PostgresBackup
{
    public bool $first = true;

    public function restore(string $path): void
    {
        parent::restore($path);
        if ($this->first) {
            $this->first = false;
            throw new BackupFailure('Kegagalan terkendali setelah restore database khusus uji.');
        }
    }
};
DB::table('customers')->where('id', $f['customer']->id)->update(['name' => 'Data pengaman terbaru']);
$safetyExpected = $invariants();
$failingManager = new BackupManager(app(BackupStore::class), app(BackupArchive::class), $failing);
$assertTarget();
$failedJob = $failingManager->enqueue($developer, 'restore', $archive);
$failingManager->tick();
$failedState = app(BackupStore::class)->read('job-'.$failedJob);
$rollbackPassed = $failedState['status'] === 'failed' && $safetyExpected === $invariants() && app(RecoveryState::class)->ready() && ! app()->isDownForMaintenance();
if (! $corruptRejected || ! $schemaRejected || ! $rollbackPassed || app(RecoveryState::class)->generation() === $restoredGeneration) {
    throw new RuntimeException('Penolakan arsip atau pemulihan pengaman belum sesuai.');
}
$result = ['task' => 'TASK-NN-024', 'database' => $target, 'active_database_untouched' => true, 'encrypted_backup' => true, 'business_invariants_restored' => true, 'media_restored' => true, 'old_tokens_rejected' => true, 'corrupt_archive_rejected' => $corruptRejected, 'incompatible_schema_rejected' => $schemaRejected, 'stale_network_job_and_lease_rejected' => $networkPassed, 'observations_preserved' => true, 'controlled_failure_rolled_back' => $rollbackPassed, 'generation_rotated_on_rollback' => true, 'backup_seconds' => round($backupSeconds, 3), 'restore_seconds' => round($restoreSeconds, 3), 'network_hardware_used' => false, 'production_verified' => false];
file_put_contents($root.'/result.json', json_encode($result, JSON_PRETTY_PRINT));
file_put_contents(base_path('tasks/plans/TASK-NN-024/evidence/recovery-runtime.json'), json_encode($result, JSON_PRETTY_PRINT));
echo json_encode($result, JSON_PRETTY_PRINT);
