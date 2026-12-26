<?php

namespace App\Modules\NusaNet\RouterOperations\Jobs;

use App\Modules\NusaNet\RouterOperations\Application\Actions\NetworkJobs;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunNetworkJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 85;

    public function __construct(public string $jobId)
    {
        $this->afterCommit();
    }

    public function handle(NetworkJobs $jobs): void
    {
        $jobs->execute($this->jobId);
    }
}
