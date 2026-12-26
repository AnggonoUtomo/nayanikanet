<?php

namespace App\Modules\NusaNet\RouterOperations\Providers;

use App\Modules\NusaNet\RouterOperations\Application\Queries\RouterTransport;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkAccount;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJob;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\NusaNet\RouterOperations\Policies\NetworkAccountPolicy;
use App\Modules\NusaNet\RouterOperations\Policies\NetworkJobPolicy;
use App\Modules\NusaNet\RouterOperations\Policies\RouterPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class RouterOperationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RouterAccessGateway::class, RouterTransport::class);
    }

    public function boot(): void
    {
        Gate::policy(NetworkJob::class, NetworkJobPolicy::class);
        foreach (NetworkJobPolicy::ABILITIES as $permission => $ability) {
            Gate::define($permission, fn ($actor) => app(NetworkJobPolicy::class)->{$ability}($actor));
        }
        Gate::policy(Router::class, RouterPolicy::class);
        Gate::policy(NetworkAccount::class, NetworkAccountPolicy::class);
        foreach (NetworkAccountPolicy::ABILITIES as $permission => $ability) {
            Gate::define($permission, fn ($actor) => app(NetworkAccountPolicy::class)->{$ability}($actor));
        }
        foreach (RouterPolicy::ABILITIES as $permission => $ability) {
            Gate::define($permission, fn ($actor) => app(RouterPolicy::class)->{$ability}($actor));
        }$this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
    }
}
