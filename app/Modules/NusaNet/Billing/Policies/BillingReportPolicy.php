<?php

namespace App\Modules\NusaNet\Billing\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class BillingReportPolicy
{
    public const PERMISSIONS = ['tenant.reports.billing', 'tenant.reports.export', 'tenant.billing.eligibility'];

    public function viewAny(User $actor, ?OperatorContext $ctx = null): bool
    {
        return app(InvoicePolicy::class)->viewAny($actor, $ctx);
    }

    public function download(User $actor, ?OperatorContext $ctx = null): bool
    {
        return ! app(ImpersonationContext::class)->session && $this->viewAny($actor, $ctx);
    }

    public function eligibility(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;
        if (! $ctx || ! app(ModuleAvailability::class)->active('nusanet.billing')) {
            return false;
        }
        try {
            app(ResolveOperatorContext::class)->authorize($actor, $ctx);

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }
}
