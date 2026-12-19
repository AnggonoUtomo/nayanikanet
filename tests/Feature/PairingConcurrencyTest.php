<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Support\PairingFixture;
use Tests\TestCase;

class PairingConcurrencyTest extends TestCase
{
    public function test_two_processes_can_only_consume_one_pairing_token_once(): void
    {
        $this->assertSame('nayanikanet_testing', DB::selectOne('select current_database() name')->name);
        $path = tempnam(sys_get_temp_dir(), 'nnp');
        $worker = base_path('tests/Support/PairingWorker.php');
        try {
            $setup = new Process([PHP_BINARY, $worker, 'setup', $path], base_path());
            $setup->setTimeout(90);
            $setup->mustRun();
            $ids = json_decode($setup->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            $processes = [new Process([PHP_BINARY, $worker, 'pair', $path], base_path()), new Process([PHP_BINARY, $worker, 'pair', $path], base_path())];
            foreach ($processes as $p) {
                $p->setTimeout(60);
                $p->start();
            }
            $statuses = [];
            foreach ($processes as $p) {
                $p->wait();
                $this->assertTrue($p->isSuccessful(), $p->getErrorOutput());
                $statuses[] = json_decode($p->getOutput(), true, flags: JSON_THROW_ON_ERROR)['status'];
            }sort($statuses);
            $this->assertSame([201, 409], $statuses);
            $this->assertSame(1, DB::table('connectors')->where('network_connection_id', $ids['connection_id'])->count());
            $this->assertSame(1, DB::table('connector_events')->where('network_connection_id', $ids['connection_id'])->where('action', 'paired')->count());
            $this->assertSame(1, DB::table('audit_logs')->where('event', 'connector.paired')->where('context->connection_id', $ids['connection_id'])->count());
        } finally {
            foreach ($processes ?? [] as $p) {
                if ($p->isRunning()) {
                    $p->stop();
                }
            }if (isset($ids)) {
                PairingFixture::cleanup($ids['operator_id'], $ids['actors']);
            }if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
