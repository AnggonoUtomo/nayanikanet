<?php

namespace App\Modules\NusaNet\CustomerService\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class SubscriptionPolicy
{
    public const PERMISSIONS = ['tenant.subscriptions.view', 'tenant.subscriptions.view_sensitive', 'tenant.subscriptions.create', 'tenant.subscriptions.update', 'tenant.subscriptions.change_status'];

    public function viewAny(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;
        if (! $ctx || ! in_array($ctx->roleKey, ['owner', 'admin', 'network-admin'], true) || ! app(ModuleAvailability::class)->active('nusanet.customer-service')) {
            return false;
        }
        try {
            app(ResolveOperatorContext::class)->authorize($actor, $ctx);

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }

    public function viewSensitive(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;

        return $ctx && in_array($ctx->roleKey, ['owner', 'admin'], true) && $this->viewAny($actor, $ctx);
    }

    public function create(User $actor, ?OperatorContext $ctx = null): bool
    {
        return ! app(ImpersonationContext::class)->session && $this->viewSensitive($actor, $ctx);
    }

    public function update(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->create($actor, $ctx);
    }

    public function changeStatus(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->create($actor, $ctx);
    }
}
