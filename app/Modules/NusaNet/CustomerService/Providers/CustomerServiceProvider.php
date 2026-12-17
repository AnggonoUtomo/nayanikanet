<?php

namespace App\Modules\NusaNet\CustomerService\Providers;

use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\InternetPackage;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\ServiceLocation;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Subscription;
use App\Modules\NusaNet\CustomerService\Policies\CustomerPolicy;
use App\Modules\NusaNet\CustomerService\Policies\InternetPackagePolicy;
use App\Modules\NusaNet\CustomerService\Policies\ServiceLocationPolicy;
use App\Modules\NusaNet\CustomerService\Policies\SubscriptionPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class CustomerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach ([Subscription::class => SubscriptionPolicy::class, InternetPackage::class => InternetPackagePolicy::class, ServiceLocation::class => ServiceLocationPolicy::class] as $model => $policy) {
            Gate::policy($model, $policy);
            foreach ($policy::PERMISSIONS as $permission) {
                $action = substr($permission, strrpos($permission, '.') + 1);
                $ability = match ($action) {
                    'view' => 'viewAny', 'view_sensitive' => 'viewSensitive', 'change_status' => 'changeStatus', default => $action
                };
                Gate::define($permission, fn (User $actor) => app($policy)->{$ability}($actor));
            }
        }
        Gate::policy(Customer::class, CustomerPolicy::class);
        foreach (['view' => 'viewAny', 'create' => 'create', 'update' => 'update', 'delete' => 'delete', 'import' => 'import'] as $permission => $ability) {
            Gate::define('tenant.customers.'.$permission, fn (User $actor) => app(CustomerPolicy::class)->{$ability}($actor));
        }
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
    }
}
