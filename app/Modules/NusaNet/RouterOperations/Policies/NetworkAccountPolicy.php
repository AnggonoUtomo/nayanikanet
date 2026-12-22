<?php

namespace App\Modules\NusaNet\RouterOperations\Policies;

use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class NetworkAccountPolicy
{
    public const ABILITIES = ['tenant.network-accounts.view' => 'viewAny', 'tenant.network-accounts.match' => 'match', 'tenant.network-accounts.approve' => 'approve', 'tenant.network-accounts.manage' => 'manage', 'tenant.network-accounts.release' => 'release'];

    public function viewAny(User $actor, ?OperatorContext $ctx = null): bool
    {
        return app(RouterPolicy::class)->viewAny($actor, $ctx);
    }

    private function write(User $actor, ?OperatorContext $ctx, array $roles): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;

        return ! app(ImpersonationContext::class)->session && $ctx?->allowsRoles(...$roles) && $this->viewAny($actor, $ctx);
    }

    public function match(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->write($actor, $ctx, ['network-admin']);
    }

    public function approve(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->write($actor, $ctx, ['owner']);
    }

    public function manage(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->match($actor, $ctx);
    }

    public function release(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->write($actor, $ctx, ['owner', 'network-admin']);
    }
}
