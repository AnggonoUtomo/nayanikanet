<?php

namespace App\Modules\NusaNet\RouterOperations\Infrastructure\Jobs;

use App\Modules\NusaNet\RouterOperations\Application\Actions\RunTunnelRead;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ReadTunnelRouter implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 85;

    // Payload antrean hanya ID; tidak pernah menyimpan kredensial.
    public function __construct(public string $jobId) {}

    public function handle(RunTunnelRead $reader): void
    {
        $reader->execute($this->jobId);
    }
}
