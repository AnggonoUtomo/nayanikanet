<?php

namespace App\Modules\NusaNet\Billing\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class InvoicePolicy
{
    public const PERMISSIONS = ['tenant.invoices.view', 'tenant.invoices.generate', 'tenant.invoices.publish', 'tenant.invoices.void'];

    public function viewAny(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;
        if (! $ctx || ! in_array($ctx->roleKey, ['owner', 'admin', 'cashier'], true) || ! app(ModuleAvailability::class)->active('nusanet.billing')) {
            return false;
        }
        try {
            app(ResolveOperatorContext::class)->authorize($actor, $ctx);

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }

    public function generate(User $actor, ?OperatorContext $ctx = null): bool
    {
        return ! app(ImpersonationContext::class)->session && $this->viewAny($actor, $ctx);
    }

    public function publish(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;

        return $ctx && in_array($ctx->roleKey, ['owner', 'admin'], true) && $this->generate($actor, $ctx);
    }

    public function void(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->publish($actor,$ctx);
    }
}
