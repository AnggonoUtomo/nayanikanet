<?php

use App\Modules\NusaNet\LocalConnector\Application\Actions\PairInstallation;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\ConnectorPairingTest;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.connections.pgsql.database' => 'nayanikanet_testing', 'database.connections.pgsql.url' => null]);
DB::purge('pgsql');
if (DB::selectOne('select current_database() name')->name !== 'nayanikanet_testing') {
    throw new LogicException('Database pengujian wajib.');
}
if ($argv[1] === 'setup') {
    $test = new ConnectorPairingTest('test_issued_secret_is_not_stored_and_reissue_revokes_old_token');
    $fixture = new ReflectionMethod($test, 'fixture');
    $f = $fixture->invoke($test);
    $issue = new ReflectionMethod($test, 'issue');
    $token = $issue->invoke($test, $f);
    $enroll = new ReflectionMethod($test, 'enrollment');
    [$data] = $enroll->invoke($test, $f, $token);
    file_put_contents($argv[2], json_encode($data, JSON_THROW_ON_ERROR));
    echo json_encode(['operator_id' => $f['op']->id, 'connection_id' => $f['p']->id, 'actors' => [$f['owner']->id, $f['system']->id]]);
    exit;
}
$data = json_decode(file_get_contents($argv[2]), true, flags: JSON_THROW_ON_ERROR);
try {
    $r = app(PairInstallation::class)->pair($data);
    echo json_encode(['status' => 201, 'id' => $r['connector_id']]);
} catch (HttpException $e) {
    echo json_encode(['status' => $e->getStatusCode()]);
}
