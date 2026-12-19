<?php

namespace App\Modules\NusaNet\RouterOperations\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class RouterPolicy
{
    public const ABILITIES = ['tenant.routers.view' => 'viewAny', 'tenant.routers.create' => 'create', 'tenant.routers.inspect' => 'inspect', 'tenant.network-accounts.discover' => 'discover'];

    public function viewAny(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;
        if (! $ctx || ! in_array($ctx->roleKey, ['owner', 'network-admin'], true) || ! app(ModuleAvailability::class)->active('nusanet.router-operations')) {
            return false;
        }
        try {
            app(ResolveOperatorContext::class)->authorize($actor, $ctx);

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }

    public function create(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;

        return ! app(ImpersonationContext::class)->session && $ctx?->roleKey === 'network-admin' && $this->viewAny($actor, $ctx);
    }

    public function inspect(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->create($actor, $ctx);
    }

    public function discover(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->create($actor, $ctx);
    }
}
