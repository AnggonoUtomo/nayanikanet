<?php

namespace App\Modules\NusaNet\RouterOperations\Providers;

use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\NusaNet\RouterOperations\Policies\RouterPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class RouterOperationsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Router::class, RouterPolicy::class);
        foreach (RouterPolicy::ABILITIES as $permission => $ability) {
            Gate::define($permission, fn ($actor) => app(RouterPolicy::class)->{$ability}($actor));
        }$this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
    }
}
