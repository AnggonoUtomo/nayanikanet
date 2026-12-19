<?php

namespace App\Modules\NusaNet\LocalConnector\Providers;

use App\Modules\NusaNet\LocalConnector\Infrastructure\LocalConnectionVerifier;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\ConnectorJob;
use App\Modules\NusaNet\LocalConnector\Policies\ConnectorJobPolicy;
use App\Modules\NusaNet\LocalConnector\Policies\ConnectorPolicy;
use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionVerifier;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class LocalConnectorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->extend(ConnectionVerifier::class, fn ($fallback) => new LocalConnectionVerifier($fallback));
    }

    public function boot(): void
    {
        Gate::policy(Connector::class, ConnectorPolicy::class);
        Gate::policy(ConnectorJob::class, ConnectorJobPolicy::class);
        foreach (ConnectorJobPolicy::ABILITIES as $permission => $ability) {
            Gate::define($permission, fn (User $actor) => app(RequestOperatorContext::class)->current && app(ConnectorJobPolicy::class)->{$ability}($actor));
        }
        foreach (ConnectorPolicy::ABILITIES as $permission => $ability) {
            Gate::define($permission, fn (User $actor) => app(ConnectorPolicy::class)->{$ability}($actor));
        }
        RateLimiter::for('connector-pair', fn ($r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('connector-identity', fn ($r) => Limit::perMinute(60)->by($r->ip()));
        RateLimiter::for('connector-heartbeat', fn ($r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('connector-jobs', fn ($r) => Limit::perMinute(60)->by($r->ip()));
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
    }
}
