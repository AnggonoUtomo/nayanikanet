<?php

namespace App\Modules\NusaNet\NetworkConnection\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class ConnectionPolicy
{
    public const ABILITIES = ['tenant.network-connections.view' => 'tenantView', 'tenant.network-connections.create' => 'tenantCreate', 'tenant.network-connections.update' => 'tenantUpdate', 'tenant.network-connections.submit' => 'tenantSubmit', 'platform.network-connections.view' => 'platformView', 'platform.network-connections.review' => 'review', 'platform.network-connections.prepare' => 'prepare', 'platform.network-connections.verify' => 'verify', 'platform.network-connections.activate' => 'activate', 'platform.network-connections.disable' => 'disable'];

    public function tenantView(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;
        if (! $ctx || ! in_array($ctx->roleKey, ['owner', 'admin', 'network-admin'], true) || ! app(ModuleAvailability::class)->active('nusanet.network-connection')) {
            return false;
        }
        try {
            app(ResolveOperatorContext::class)->authorize($actor, $ctx);

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }

    public function tenantCreate(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;

        return $ctx && in_array($ctx->roleKey, ['owner', 'network-admin'], true) && ! app(ImpersonationContext::class)->session && $this->tenantView($actor, $ctx);
    }

    public function tenantUpdate(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->tenantCreate($actor, $ctx);
    }

    public function tenantSubmit(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->tenantCreate($actor, $ctx);
    }

    public function platformView(User $actor): bool
    {
        return $this->platform($actor, 'view');
    }

    public function review(User $actor): bool
    {
        return $this->platform($actor, 'review');
    }

    public function prepare(User $actor): bool
    {
        return $this->platform($actor, 'prepare');
    }

    public function verify(User $actor): bool
    {
        return $this->platform($actor, 'verify');
    }

    public function activate(User $actor): bool
    {
        return $this->platform($actor, 'activate');
    }

    public function disable(User $actor): bool
    {
        return $this->platform($actor, 'disable');
    }

    private function platform(User $actor, string $ability): bool
    {
        $fresh = User::find($actor->id);

        return $fresh?->is_active && ! $fresh->needsEmailVerification() && $fresh->hasAnyRole(['super-system', 'super-admin']) && ! app(ImpersonationContext::class)->session && app(ModuleAvailability::class)->active('nusanet.network-connection') && $fresh->getAllPermissions()->contains('name', 'platform.network-connections.'.$ability);
    }

    public function viewAny(User $actor): bool
    {
        return $this->platformView($actor) || $this->tenantView($actor);
    }
}
