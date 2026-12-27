<?php

// Uji pemasangan pertama memerlukan database kosong; database yang ada tidak dihapus.
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$active = DB::connection()->getDatabaseName();
if (! in_array(DB::connection()->getConfig('host'), ['127.0.0.1', 'localhost', '::1'], true)) {
    throw new RuntimeException('Pelaksana hanya untuk PostgreSQL lokal.');
}
$stamp = date('Ymd_His').'_'.bin2hex(random_bytes(4));
$target = 'nusanet_vs024_regression_'.$stamp;
$directory = storage_path('app/private/vs024/regression-'.$stamp);
if (! preg_match('/^nusanet_vs024_regression_[0-9]{8}_[0-9]{6}_[a-f0-9]{8}$/D', $target) || $target === $active || file_exists($directory)) {
    throw new RuntimeException('Target regresi tidak sah.');
}
mkdir($directory, 0700, true);
$directory = realpath($directory);
if (! str_starts_with($directory, realpath(storage_path('app/private/vs024')).DIRECTORY_SEPARATOR) || is_link($directory)) {
    throw new RuntimeException('Direktori regresi tidak sesuai.');
}
file_put_contents($directory.'/owner.json', json_encode(['task' => 'TASK-NN-024', 'database' => $target, 'active_database_excluded' => $active]));
$owner = DB::connection()->getConfig('username');
config(['database.connections.vs024_admin' => [...config('database.connections.pgsql'), 'url' => null, 'username' => 'postgres', 'password' => '', 'database' => 'postgres']]);
if (DB::connection('vs024_admin')->selectOne('SELECT 1 FROM pg_database WHERE datname = ?', [$target])) {
    throw new RuntimeException('Database sudah ada; tidak ditimpa.');
}
DB::connection('vs024_admin')->statement('CREATE DATABASE "'.$target.'" OWNER "'.str_replace('"', '""', $owner).'"');
DB::disconnect('vs024_admin');
config(['database.connections.pgsql.database' => $target, 'database.connections.pgsql.url' => null, 'cache.default' => 'array', 'recovery.root' => $directory.'/storage/app/private/recovery']);
DB::purge();
$app->useStoragePath($directory.'/storage');
foreach (['framework/views', 'framework/cache/data', 'framework/sessions', 'framework/testing', 'logs', 'app/private'] as $part) {
    mkdir(storage_path($part), 0700, true);
}
if (DB::selectOne('SELECT current_database() AS name')->name !== $target) {
    throw new RuntimeException('Database bukan target khusus.');
}
if (Artisan::call('migrate', ['--force' => true]) !== 0) {
    throw new RuntimeException('Migrasi target khusus gagal.');
}
app(SyncPermissionRegistry::class)->execute();
if (DB::table('users')->exists() || DB::table('customers')->exists() || DB::table('login_logs')->exists()) {
    throw new RuntimeException('Database pemasangan pertama belum kosong.');
}
$xml = new DOMDocument;
$xml->load(base_path('phpunit.xml'));
$xml->documentElement->setAttribute('bootstrap', base_path('vendor/autoload.php'));
foreach ($xml->getElementsByTagName('directory') as $element) {
    $element->nodeValue = base_path($element->nodeValue);
}
foreach (['DB_DATABASE' => $target, 'LARAVEL_STORAGE_PATH' => storage_path(), 'RECOVERY_ROOT' => config('recovery.root')] as $key => $value) {
    $found = null;
    foreach ($xml->getElementsByTagName('env') as $env) {
        if ($env->getAttribute('name') === $key) {
            $found = $env;
            break;
        }
    }
    $found ??= $xml->getElementsByTagName('php')->item(0)->appendChild($xml->createElement('env'));
    $found->setAttribute('name', $key);
    $found->setAttribute('value', $value);
    $found->setAttribute('force', 'true');
}
foreach ($xml->getElementsByTagName('env') as $env) {
    $env->setAttribute('force', 'true');
}
$xml->save($directory.'/phpunit.xml');
$filter = $argv[1] ?? 'FoundationDatabaseTest|LoginLogTest|LoginLogsReadApiTest|GlobalSettingsTest|FortifyAuthenticationTest|ImpersonationTest|CustomerImportTest|SystemRolesTest|UserManagementTest|SettingsReadApiTest';
$environment = ['VS024_EXPECT_DATABASE' => $target];
foreach ($xml->getElementsByTagName('env') as $env) {
    $environment[$env->getAttribute('name')] = $env->getAttribute('value');
}
$process = new Process([PHP_BINARY, base_path('vendor/phpunit/phpunit/phpunit'), '-c', $directory.'/phpunit.xml', '--debug', '--filter', $filter, '--log-junit', $directory.'/junit.xml'], base_path(), $environment);
$process->setTimeout(600);
$log = fopen($directory.'/output.txt', 'w');
$process->run(fn ($type, $buffer) => fwrite($log, $buffer));
fclose($log);
$result = ['task' => 'TASK-NN-024', 'database' => $target, 'database_guard_required' => true, 'scope' => $filter, 'exit_code' => $process->getExitCode(), 'junit' => $directory.'/junit.xml'];
file_put_contents(base_path('storage/app/private/vs024/isolated-regression.json'), json_encode($result, JSON_PRETTY_PRINT));
echo json_encode(['database' => $target, 'exit_code' => $process->getExitCode()], JSON_PRETTY_PRINT);
exit($process->getExitCode() ?? 1);
