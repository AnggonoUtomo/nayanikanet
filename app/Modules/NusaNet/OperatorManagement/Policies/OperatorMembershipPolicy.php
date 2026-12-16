<?php

namespace App\Modules\NusaNet\OperatorManagement\Policies;

use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class OperatorMembershipPolicy
{
    public const PERMISSIONS = ['tenant.members.view', 'tenant.members.manage'];

    public function viewAny(User $actor, ?OperatorContext $context = null): bool
    {
        $context ??= app(RequestOperatorContext::class)->current;
        if (! $context || ! in_array($context->roleKey, ['owner', 'admin'], true)) {
            return false;
        }
        try {
            app(ResolveOperatorContext::class)->authorize($actor, $context);

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }

    public function manage(User $actor, ?OperatorContext $context = null): bool
    {
        return ! app(ImpersonationContext::class)->session && $this->viewAny($actor, $context);
    }

    public function canAssign(User $actor, OperatorContext $context, string $role, ?string $previous = null, ?string $targetUserId = null): bool
    {
        if (! $this->manage($actor, $context)) {
            return false;
        }
        if ($context->roleKey === 'owner') {
            return in_array($role, ['owner', 'admin', 'cashier', 'network-admin'], true);
        }

        return $targetUserId !== $actor->id && in_array($role, ['cashier', 'network-admin'], true) && ($previous === null || in_array($previous, ['cashier', 'network-admin'], true));
    }
}
