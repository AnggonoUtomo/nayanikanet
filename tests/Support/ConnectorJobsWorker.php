<?php

use App\Modules\NusaNet\LocalConnector\Application\Actions\ConnectorJobProtocol;
use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageConnectorJobs;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Feature\ConnectorJobsTest;
use Tests\Support\PairingFixture;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.connections.pgsql.database' => 'nayanikanet_testing', 'database.connections.pgsql.url' => null]);
DB::purge('pgsql');
if (DB::selectOne('select current_database() name')->name !== 'nayanikanet_testing') {
    throw new LogicException('Database pengujian wajib.');
}
if ($argv[1] === 'setup') {
    try {
        $test = new ConnectorJobsTest('test_request_is_idempotent_scoped_and_new_decision_supersedes_old_job');
        $call = fn ($name, ...$args) => (new ReflectionMethod($test, $name))->invoke($test, ...$args);
        $f = $call('fixture');
        $call('signal', $f);
        $j = app(ManageConnectorJobs::class)->create($f['network'], $f['networkContext'], $call('input', $f));
        $op = $argv[3];
        $payload = [];
        if ($op === 'result') {
            $lease = app(ConnectorJobProtocol::class)->execute('lease', $call('wire', $f, 'lease'), $f['r']['credential'])['job'];
            app(ConnectorJobProtocol::class)->execute('ack', $call('wire', $f, 'ack', ['job_id' => $j->id, 'lease_id' => $lease['lease_id']]), $f['r']['credential']);
            $payload = $call('complete', $lease);
        }
        file_put_contents($argv[2], json_encode(['credential' => $f['r']['credential'], 'wires' => [$call('wire', $f, $op, $payload), $call('wire', $f, $op, $payload)]], JSON_THROW_ON_ERROR));
        chmod($argv[2], 0600);
        echo json_encode(['operator_id' => $f['op']->id, 'job_id' => $j->id, 'actors' => [$f['owner']->id, $f['system']->id, $f['network']->id]]);
    } catch (Throwable $e) {
        if (isset($f)) {
            PairingFixture::cleanup($f['op']->id, [$f['owner']->id, $f['system']->id, $f['network']->id]);
        }
        fwrite(STDERR, get_class($e));
        exit(1);
    }
    exit;
}
$data = json_decode(file_get_contents($argv[2]), true, flags: JSON_THROW_ON_ERROR);
$result = app(ConnectorJobProtocol::class)->execute($argv[1], $data['wires'][(int) $argv[3]], $data['credential']);
echo json_encode(['accepted' => $result['accepted'] ?? true, 'lease_id' => $result['job']['lease_id'] ?? null]);
