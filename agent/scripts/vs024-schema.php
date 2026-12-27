<?php

use App\Modules\System\GlobalSettings\Infrastructure\Backup\BackupArchive;
use App\Modules\System\GlobalSettings\Infrastructure\Backup\PostgresBackup;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

// Cadangan sebelum migrasi tambahan; tidak menyediakan perintah pemulihan/reset.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (($argv[1] ?? '') === 'testing') {
    config(['database.connections.pgsql.database' => 'nayanikanet_testing', 'database.connections.pgsql.url' => null]);
    config(['recovery.root' => storage_path('app/private/vs024/testing-recovery')]);
    DB::purge();
}
$db = DB::connection();
$database = $db->getDatabaseName();
if (! in_array($database, ['nayanikanet', 'nayanikanet_testing'], true)) {
    exit('Basis data sasaran tidak cocok.');
}
$root = storage_path('app/private/vs024/schema-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)));
mkdir($root, 0700, true);
$columns = [];
$snapshot = function (bool $after = false) use ($db, &$columns) {
    $state = [];
    foreach ($db->select("SELECT tablename FROM pg_tables WHERE schemaname='public' ORDER BY tablename") as $row) {
        $name = $row->tablename;
        if (in_array($name, ['migrations', ...PostgresBackup::EPHEMERAL], true)) {
            continue;
        }
        $quoted = '"'.str_replace('"', '""', $name).'"';
        if (! $after) {
            $columns[$name] = array_map(fn ($c) => '"'.str_replace('"', '""', $c->column_name).'"', $db->select('SELECT column_name FROM information_schema.columns WHERE table_schema = ? AND table_name = ? ORDER BY ordinal_position', ['public', $name]));
        }
        if (! isset($columns[$name])) {
            continue;
        }
        $data = $db->select('SELECT row_to_json(t)::text AS row FROM (SELECT '.implode(',', $columns[$name]).' FROM '.$quoted.') t ORDER BY row_to_json(t)::text');
        $state[$name] = ['count' => count($data), 'sha256' => hash('sha256', json_encode($data, JSON_THROW_ON_ERROR))];
    }

    return $state;
};
$before = $snapshot();
app(PostgresBackup::class)->dump($root.'/before.dump');
app(BackupArchive::class)->encrypt($root.'/before.dump', $root.'/before.ncb');
unlink($root.'/before.dump');
file_put_contents($root.'/before.json', json_encode($before, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
$exit = Artisan::call('migrate', ['--force' => true]);
$after = $snapshot(true);
foreach ($before as $table => $state) {
    if (($after[$table] ?? null) !== $state) {
        throw new RuntimeException('Data tabel lama berubah: '.$table);
    }
}
$evidence = ['database' => $database, 'old_tables_unchanged' => count($before), 'migration_exit' => $exit, 'encrypted_backup_sha256' => hash_file('sha256', $root.'/before.ncb'), 'restore_tested' => false, 'at' => date(DATE_ATOM)];
file_put_contents($root.'/result.json', json_encode($evidence, JSON_PRETTY_PRINT));
echo json_encode($evidence, JSON_PRETTY_PRINT);
exit($exit);
