<?php

namespace App\Modules\NusaNet\ReportingOperations\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class OperationsPolicy
{
    public const ABILITIES = ['tenant.operations.view' => 'viewAny', 'tenant.operations.export' => 'export', 'tenant.operations.review' => 'review', 'platform.operations.view' => 'platform', 'platform.operations.review' => 'platformReview'];

    public function viewAny(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;
        if (! $ctx || ! app(ModuleAvailability::class)->active('nusanet.reporting-operations')) {
            return false;
        }
        try {
            app(ResolveOperatorContext::class)->authorize($actor, $ctx);

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }

    public function export(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;

        return $ctx?->allowsRoles('owner', 'admin') && ! app(ImpersonationContext::class)->session && $this->viewAny($actor, $ctx);
    }

    public function review(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;

        return $ctx?->roleKey === 'owner' && ! app(ImpersonationContext::class)->session && $this->viewAny($actor, $ctx);
    }

    public function platform(User $actor): bool
    {
        $fresh = User::find($actor->id);

        return app(ModuleAvailability::class)->active('nusanet.reporting-operations') && $fresh?->is_active && ! $fresh->needsEmailVerification() && ($fresh->hasRole('super-system') || ($fresh->hasRole('super-admin') && $fresh->hasPermissionTo('platform.operations.view')));
    }

    public function platformReview(User $actor): bool
    {
        $actor = User::find($actor->id);

        return $actor && ! app(ImpersonationContext::class)->session && $this->platform($actor) && ($actor->hasRole('super-system') || $actor->hasPermissionTo('platform.operations.review'));
    }
}
