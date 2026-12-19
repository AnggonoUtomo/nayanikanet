<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Support\PairingFixture;
use Tests\TestCase;

class ConnectorJobsConcurrencyTest extends TestCase
{
    public function test_two_processes_share_one_lease(): void
    {
        $this->race('lease');
    }

    public function test_two_processes_record_one_result(): void
    {
        $this->race('result');
    }

    private function race(string $operation): void
    {
        $this->assertSame('nayanikanet_testing', DB::selectOne('select current_database() name')->name);
        $path = tempnam(sys_get_temp_dir(), 'nnj');
        $worker = base_path('tests/Support/ConnectorJobsWorker.php');
        try {
            $setup = new Process([PHP_BINARY, $worker, 'setup', $path, $operation], base_path());
            $setup->setTimeout(60);
            $setup->mustRun();
            $ids = json_decode($setup->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            $workers = [new Process([PHP_BINARY, $worker, $operation, $path, '0'], base_path()), new Process([PHP_BINARY, $worker, $operation, $path, '1'], base_path())];
            foreach ($workers as $process) {
                $process->setTimeout(60);
                $process->start();
            }
            $results = [];
            foreach ($workers as $process) {
                $process->wait();
                $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
                $results[] = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            }
            $this->assertTrue($results[0]['accepted']);
            $this->assertTrue($results[1]['accepted']);
            if ($operation === 'lease') {
                $this->assertSame($results[0]['lease_id'], $results[1]['lease_id']);
            }
            $this->assertSame(1, DB::table('connector_job_attempts')->where('job_id', $ids['job_id'])->count());
            $this->assertSame(1, DB::table('connector_events')->where('subject_id', $ids['job_id'])->where('action', $operation === 'lease' ? 'job.leased' : 'job.result')->count());
        } finally {
            foreach ($workers ?? [] as $process) {
                if ($process->isRunning()) {
                    $process->stop();
                }
            }
            if (isset($ids)) {
                PairingFixture::cleanup($ids['operator_id'], $ids['actors']);
            }
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
