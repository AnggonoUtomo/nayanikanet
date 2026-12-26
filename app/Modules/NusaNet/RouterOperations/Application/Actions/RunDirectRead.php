<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Actions;

class RunDirectRead extends RunServerRead
{
    protected function transport(): string
    {
        return 'direct_api_ssl';
    }
}
