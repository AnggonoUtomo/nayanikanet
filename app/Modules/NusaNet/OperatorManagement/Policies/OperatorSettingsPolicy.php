<?php

namespace App\Modules\NusaNet\OperatorManagement\Policies;

use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class OperatorSettingsPolicy
{
    public const PERMISSIONS = ['tenant.settings.view', 'tenant.settings.update', 'tenant.settings.update_payment_methods'];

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

    public function update(User $actor, ?OperatorContext $context = null): bool
    {
        return $this->viewAny($actor, $context);
    }

    public function updatePaymentMethods(User $actor, ?OperatorContext $context = null): bool
    {
        $context ??= app(RequestOperatorContext::class)->current;

        return ! app(ImpersonationContext::class)->session && $context?->roleKey === 'owner' && $this->viewAny($actor, $context);
    }
}
