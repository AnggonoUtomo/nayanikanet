<?php

namespace App\Modules\NusaNet\OperatorManagement\Providers;

use App\Modules\NusaNet\OperatorManagement\Domain\Contracts\OperatorAccess;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\DenyOperatorAccess;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorSettingsPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class OperatorManagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OperatorAccess::class, DenyOperatorAccess::class);
        $this->app->scoped(RequestOperatorContext::class);
    }

    public function boot(): void
    {
        Gate::policy(OperatorSetting::class, OperatorSettingsPolicy::class);
        foreach (['view' => 'viewAny', 'update' => 'update', 'update_payment_methods' => 'updatePaymentMethods'] as $permission => $ability) {
            Gate::define('tenant.settings.'.$permission, fn (User $actor) => app(OperatorSettingsPolicy::class)->{$ability}($actor));
        }
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
    }
}
