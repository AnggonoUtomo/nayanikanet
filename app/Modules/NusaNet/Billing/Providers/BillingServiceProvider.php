<?php

namespace App\Modules\NusaNet\Billing\Providers;

use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Payment;
use App\Modules\NusaNet\Billing\Policies\BillingReportPolicy;
use App\Modules\NusaNet\Billing\Policies\InvoicePolicy;
use App\Modules\NusaNet\Billing\Policies\PaymentPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class BillingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        Gate::policy(BillingReportPolicy::class, BillingReportPolicy::class);
        foreach (['tenant.reports.billing' => 'viewAny', 'tenant.reports.export' => 'download', 'tenant.billing.eligibility' => 'eligibility'] as $permission => $ability) {
            Gate::define($permission, fn (User $actor) => app(BillingReportPolicy::class)->{$ability}($actor));
        }
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        foreach (PaymentPolicy::PERMISSIONS as $permission) {
            $ability = str_ends_with($permission, '.view') ? 'viewAny' : substr($permission, strrpos($permission, '.') + 1);
            Gate::define($permission, fn (User $actor) => app(PaymentPolicy::class)->{$ability}($actor));
        }
        foreach (InvoicePolicy::PERMISSIONS as $permission) {
            $ability = str_ends_with($permission, '.view') ? 'viewAny' : substr($permission, strrpos($permission, '.') + 1);
            Gate::define($permission, fn (User $actor) => app(InvoicePolicy::class)->{$ability}($actor));
        }
    }
}
