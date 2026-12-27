<?php

use App\Core\Tables\TableExports;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\Billing\Application\Queries\BillingReport;
use App\Modules\NusaNet\CustomerService\Application\Queries\CustomersTable;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\ReportingOperations\Application\Queries\OperationsOverview;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\Support\BillingFixture;
use Tests\TestCase;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$proof = json_decode(file_get_contents(base_path('tasks/plans/TASK-NN-024/evidence/recovery-runtime.json')), true);
$target = $proof['database'];
if (! preg_match('/^nusanet_vs024_restore_([0-9]{8}_[0-9]{6}_[a-f0-9]{8})$/D', $target, $match) || $target === DB::connection()->getDatabaseName()) {
    throw new RuntimeException('Target kapasitas tidak sah.');
}
$root = storage_path('app/private/vs024/restore-'.$match[1]);
$owner = json_decode(file_get_contents($root.'/owner.json'), true);
if ($owner['task'] !== 'TASK-NN-024' || $owner['database'] !== $target || is_link($root)) {
    throw new RuntimeException('Penanda target kapasitas tidak cocok.');
}
config(['database.connections.pgsql.database' => $target, 'database.connections.pgsql.url' => null, 'cache.default' => 'array', 'session.driver' => 'array', 'inertia.ssr.enabled' => false, 'app.debug' => false, 'filesystems.disks.local.root' => $root.'/storage/app/private/exports', 'recovery.root' => $root.'/storage/app/private/recovery']);
DB::purge();
if (DB::selectOne('SELECT current_database() AS name')->name !== $target) {
    throw new RuntimeException('Database aktif tidak sesuai target terisolasi.');
}
$app->useStoragePath($root.'/storage');
Storage::forgetDisk('local');
if (($argv[1] ?? '') === '--worker') {
    $input = json_decode(file_get_contents($root.'/capacity-input.json'), true);
    $pick = ((int) ($argv[2] ?? 0)) % 2;
    $actor = User::findOrFail($input['actors'][(int) ($argv[2] ?? 0)]);
    $ctx = app(ResolveOperatorContext::class)->resolve($actor, $input['operators'][$pick]);
    app(RequestOperatorContext::class)->current = $ctx;
    $generated = app(ManageInvoices::class)->generate($actor, $ctx, ['period' => $input['period'], 'mode' => 'publish']);
    $times = [];
    $httpTimes = [];
    $queries = [];
    $http = new class('measure') extends TestCase
    {
        public function attach($application): void
        {
            $this->app = $application;
        }

        public function measure(): void {}
    };
    $http->attach($app);
    $http->actingAs($actor)->withSession(['current_operator_id' => $ctx->operatorId]);
    $profile = ($argv[3] ?? '') === '--profile';
    $profileTables = [];
    for ($i = 0; $i < ($profile ? 1 : 10); $i++) {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $start = microtime(true);
        app(OperationsOverview::class)->read($actor, $ctx);
        app(CustomersTable::class)->query($actor, ['search' => '', 'filters' => ['status' => 'all'], 'sort' => 'customer_number', 'direction' => 'asc'])->limit(25)->get();
        app(BillingReport::class)->query($actor, $ctx, '2026-12-27')->limit(25)->get();
        $times[] = round((microtime(true) - $start) * 1000, 3);
        foreach (['/tenant/operations', '/tenant/customers', '/tenant/billing-report'] as $url) {
            $start = microtime(true);
            $response = $http->get($url);
            if ($response->getStatusCode() !== 200) {
                throw new RuntimeException('Halaman beban '.$url.' merespons '.$response->getStatusCode().' pada iterasi '.$i.' target uji.');
            }
            $httpTimes[] = round((microtime(true) - $start) * 1000, 3);
        }
        $queries[] = count(DB::getQueryLog());
        if ($profile) {
            foreach (DB::getQueryLog() as $logged) {
                preg_match('/(?:from|join) "([a-z_]+)"/i', $logged['query'], $m);
                $key = $m[1] ?? 'lainnya';
                $profileTables[$key] = ($profileTables[$key] ?? 0) + 1;
            }
            arsort($profileTables);
        }
        DB::disableQueryLog();
    }
    echo json_encode(['times_ms' => $times, 'http_ms' => $httpTimes, 'profile_tables' => $profileTables, 'queries' => $queries, 'peak_bytes' => memory_get_peak_usage(true), 'generated' => $generated]);
    exit;
}
$fixtures = [];
// Gunakan dua operator baru agar kenaikan jumlah persis 100/400/800 dapat diukur.
$factory = new class
{
    use BillingFixture;

    public function make(): array
    {
        return $this->billingFixture();
    }
};
for ($i = 0; $i < 2; $i++) {
    $fixtures[] = $factory->make();
}
$results = [];
foreach ([100, 400, 800] as $index => $count) {
    foreach ($fixtures as $opIndex => $f) {
        $existing = DB::table('customers')->where('operator_id', $f['op']->id)->count();
        $customers = $locations = $services = [];
        for ($i = $existing + 1; $i <= $count; $i++) {
            $c = $f['customer']->getAttributes();
            $c['id'] = (string) Str::ulid();
            $c['customer_number'] = 'VS024-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT);
            $c['name'] = 'Operator '.($opIndex + 1).' pelanggan sintetis '.$i;
            $customers[] = $c;
            $l = $f['location']->getAttributes();
            $l['id'] = (string) Str::ulid();
            $l['customer_id'] = $c['id'];
            $locations[] = $l;
            $s = $f['service']->getAttributes();
            $s['id'] = (string) Str::ulid();
            $s['customer_id'] = $c['id'];
            $s['location_id'] = $l['id'];
            $s['request_key'] = (string) Str::uuid();
            $services[] = $s;
        }
        foreach ([['customers', $customers], ['service_locations', $locations], ['subscriptions', $services]] as [$table, $rows]) {
            foreach (array_chunk($rows, 100) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        }
    }
    $period = '2027-0'.($index + 1);
    // Lima pengguna berbeda agar pengukuran tidak menabrak batas satu akun.
    $actors = [];
    for ($i = 0; $i < 5; $i++) {
        $actor = User::factory()->create();
        OperatorMembership::create(['operator_id' => $fixtures[$i % 2]['op']->id, 'user_id' => $actor->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $actors[] = $actor->id;
    }
    file_put_contents($root.'/capacity-input.json', json_encode(['actors' => $actors, 'operators' => array_map(fn ($f) => $f['op']->id, $fixtures), 'period' => $period]));
    $processes = [];
    for ($i = 0; $i < 5; $i++) {
        $p = new Process([PHP_BINARY, __FILE__, '--worker', (string) $i], base_path());
        $p->setTimeout(240);
        $p->start();
        $processes[] = $p;
    }
    $times = $httpTimes = $queries = $peaks = [];
    foreach ($processes as $p) {
        $p->wait();
        if (! $p->isSuccessful() || ! is_array($r = json_decode($p->getOutput(), true)) || ! isset($r['times_ms'])) {
            file_put_contents($root.'/capacity-worker-failure.txt', $p->getOutput()."\n".$p->getErrorOutput());
            throw new RuntimeException('Pekerja kapasitas gagal; periksa keluaran privat pada target uji.');
        }
        array_push($times, ...$r['times_ms']);
        array_push($httpTimes, ...$r['http_ms']);
        array_push($queries, ...$r['queries']);
        $peaks[] = $r['peak_bytes'];
    }
    foreach ($fixtures as $f) {
        $row = DB::table('invoices')->where('operator_id', $f['op']->id)->where('period', $period.'-01');
        if ((clone $row)->count() !== $count || (int) (clone $row)->sum('total') !== $count * 150000) {
            throw new RuntimeException('Tagihan ganda atau nominal tidak cocok saat proses bersamaan.');
        }
    }
    sort($times);
    sort($httpTimes);
    $results[] = ['customers_per_operator' => $count, 'operators' => 2, 'concurrent_processes' => 5, 'measured_iterations' => count($times), 'p50_ms' => $times[(int) floor(count($times) * .50)], 'p95_ms' => $times[(int) ceil(count($times) * .95) - 1], 'http_kernel_requests' => count($httpTimes), 'http_p50_ms' => $httpTimes[(int) floor(count($httpTimes) * .5)], 'http_p95_ms' => $httpTimes[(int) ceil(count($httpTimes) * .95) - 1], 'max_queries_per_iteration' => max($queries), 'max_process_peak_bytes' => max($peaks), 'unexpected_errors' => 0, 'billing_concurrency_invariants' => true];
}
$f = $fixtures[0];
$exports = app(TableExports::class);
$table = 'tenant.customers.'.$f['op']->id;
$exports->authorize($f['actor'], $table);
$definition = app(TableRegistry::class)->definition($table, $f['actor']);
$state = app(TableState::class)->parse([], $definition, app(TableSettings::class)->for($f['actor'], $table), $f['actor']);
$start = microtime(true);
$id = $exports->start($f['actor'], $table, ['format' => 'csv']);
$exports->build($f['actor']->id, $id, $table, $state);
$export = $exports->status($f['actor'], $id);
$exportSeconds = microtime(true) - $start;
if ($export['status'] !== 'ready' || $export['row_count'] !== 800 || str_contains(file_get_contents($exports->safePath($f['actor']->id, $id)), 'Operator 2 pelanggan')) {
    throw new RuntimeException('Ekspor besar atau isolasi operator tidak sesuai.');
}
$result = ['task' => 'TASK-NN-024', 'database' => $target, 'scope' => 'Query, pembuatan tagihan dan HTTP Kernel halaman Laravel melalui lima proses PHP. SSR dinonaktifkan; tanpa jaringan HTTP, server Web/VPS atau pelanggan nyata.', 'runtime' => ['php' => PHP_VERSION, 'os' => PHP_OS_FAMILY, 'architecture' => php_uname('m'), 'logical_processors' => (int) getenv('NUMBER_OF_PROCESSORS'), 'php_memory_limit' => ini_get('memory_limit'), 'postgresql' => DB::selectOne('SHOW server_version')->server_version], 'scenarios' => $results, 'export_800_seconds' => round($exportSeconds, 3), 'export_operator_isolation' => true, 'production_capacity_verified' => false];
$result['target_http_p95_ms'] = 2000;
$result['status'] = count(array_filter($results, fn ($row) => $row['http_p95_ms'] > 2000)) === 0 && $exportSeconds <= 60 ? 'PASS' : 'FAIL';
file_put_contents(base_path('tasks/plans/TASK-NN-024/evidence/capacity-runtime.json'), json_encode($result, JSON_PRETTY_PRINT));
echo json_encode($result, JSON_PRETTY_PRINT);

exit($result['status'] === 'PASS' ? 0 : 1);
