<?php

namespace App\Modules\NusaNet\CustomerAccess\Providers;

use App\Modules\NusaNet\CustomerAccess\Application\Queries\CustomerAccountSummary;
use App\Modules\NusaNet\CustomerAccess\Policies\CustomerAccessPolicy;
use App\Modules\NusaNet\CustomerService\Domain\CustomerAccessSummary;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class CustomerAccessServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CustomerAccessSummary::class, CustomerAccountSummary::class);
    }

    public function boot(): void
    {
        foreach (['view', 'manage'] as $ability) {
            Gate::define('tenant.customer-access.'.$ability, fn ($actor, $context = null) => app(CustomerAccessPolicy::class)->{$ability}($actor, $context));
        }
        RateLimiter::for('customer-login', fn ($request) => [
            Limit::perMinute(60)->by('customer-ip:'.hash('sha256', (string) $request->ip())),
            Limit::perMinute(5)->by('customer-login:'.hash('sha256', json_encode([
                is_string($request->input('operator_code')) ? strtoupper(trim($request->input('operator_code'))) : null,
                is_string($request->input('customer_number')) ? strtoupper(trim($request->input('customer_number'))) : null,
                $request->ip(),
            ]))),
        ]);
        RateLimiter::for('customer-api', fn ($request) => Limit::perMinute(60)->by('customer:'.$request->user()?->id));
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
    }
}
