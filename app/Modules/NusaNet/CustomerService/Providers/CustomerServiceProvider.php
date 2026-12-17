<?php

namespace App\Modules\NusaNet\CustomerService\Providers;

use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Policies\CustomerPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class CustomerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Customer::class, CustomerPolicy::class);
        foreach (['view' => 'viewAny', 'create' => 'create', 'update' => 'update', 'delete' => 'delete', 'import' => 'import'] as $permission => $ability) {
            Gate::define('tenant.customers.'.$permission, fn (User $actor) => app(CustomerPolicy::class)->{$ability}($actor));
        }
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
    }
}
