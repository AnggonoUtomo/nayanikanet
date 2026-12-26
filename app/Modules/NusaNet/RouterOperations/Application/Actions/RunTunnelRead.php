<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Actions;

class RunTunnelRead extends RunServerRead
{
    protected function transport(): string
    {
        return 'secure_tunnel';
    }
}
