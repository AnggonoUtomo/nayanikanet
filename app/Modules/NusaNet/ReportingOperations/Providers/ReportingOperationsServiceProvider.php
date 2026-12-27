<?php

namespace App\Modules\NusaNet\ReportingOperations\Providers;

use App\Modules\NusaNet\ReportingOperations\Console\SeedLifecycleCommand;
use App\Modules\NusaNet\ReportingOperations\Policies\OperationsPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class ReportingOperationsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->commands([SeedLifecycleCommand::class]);
        Gate::policy(OperationsPolicy::class, OperationsPolicy::class);
        foreach (OperationsPolicy::ABILITIES as $permission => $ability) {
            Gate::define($permission, fn ($actor) => app(OperationsPolicy::class)->{$ability}($actor));
        }
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
    }
}
