<?php

namespace App\Modules\NusaNet\RouterOperations\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class NetworkJobPolicy
{
    public const ABILITIES = ['tenant.network-jobs.view' => 'viewAny', 'tenant.network-jobs.suspend' => 'suspend', 'tenant.network-jobs.restore' => 'restore', 'tenant.network-jobs.cancel' => 'cancel', 'tenant.network-jobs.reconcile' => 'reconcile', 'platform.network-emergency.manage' => 'emergency'];

    public function viewAny(User $actor, ?OperatorContext $ctx = null): bool
    {
        return app(RouterPolicy::class)->viewAny($actor, $ctx);
    }

    private function write(User $actor, ?OperatorContext $ctx): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;

        return $ctx?->allowsRoles('network-admin') && ! app(ImpersonationContext::class)->session && $this->viewAny($actor, $ctx);
    }

    public function suspend(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->write($actor, $ctx);
    }

    public function restore(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->write($actor, $ctx);
    }

    public function cancel(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->write($actor, $ctx);
    }

    public function reconcile(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->write($actor, $ctx);
    }

    public function emergency(User $actor): bool
    {
        $fresh = User::find($actor->id);

        return app(ModuleAvailability::class)->active('nusanet.router-operations') && $fresh?->is_active && ! $fresh->needsEmailVerification() && ! app(ImpersonationContext::class)->session && ($fresh->hasRole('super-system') || ($fresh->hasRole('super-admin') && $fresh->hasPermissionTo('platform.network-emergency.manage')));
    }
}
