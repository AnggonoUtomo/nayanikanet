<?php

namespace App\Modules\NusaNet\NetworkConnection\Providers;

use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionVerifier;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\SecureTunnelConnectionVerifier;
use App\Modules\NusaNet\NetworkConnection\Policies\ConnectionPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class NetworkConnectionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ConnectionVerifier::class, SecureTunnelConnectionVerifier::class);
    }

    public function boot(): void
    {
        Gate::policy(NetworkConnection::class, ConnectionPolicy::class);
        foreach (ConnectionPolicy::ABILITIES as $permission => $ability) {
            Gate::define($permission, fn (User $actor) => app(ConnectionPolicy::class)->{$ability}($actor));
        }
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
    }
}
