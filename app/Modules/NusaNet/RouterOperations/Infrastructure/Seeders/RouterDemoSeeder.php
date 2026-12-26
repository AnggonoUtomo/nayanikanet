<?php

namespace App\Modules\NusaNet\RouterOperations\Infrastructure\Seeders;

use App\Modules\NusaNet\RouterOperations\Application\Actions\ManageRouters;
use App\Modules\NusaNet\RouterOperations\Application\Queries\RouterTransport;
use Illuminate\Database\Seeder;

class RouterDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }foreach (app(RouterTransport::class)->exampleTargets() as $target) {
            app(ManageRouters::class)->example($target);
        }
    }
}
