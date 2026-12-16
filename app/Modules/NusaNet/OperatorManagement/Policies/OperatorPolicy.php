<?php

namespace App\Modules\NusaNet\OperatorManagement\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class OperatorPolicy
{
    public const PERMISSIONS = ['platform.operators.view', 'platform.operators.create', 'platform.operators.update', 'tenant.workspace.view'];

    public function viewAny(User $actor): bool
    {
        return $this->allowed($actor, 'platform.operators.view');
    }

    public function create(User $actor): bool
    {
        return $this->allowed($actor, 'platform.operators.create');
    }

    public function update(User $actor): bool
    {
        return $this->allowed($actor, 'platform.operators.update');
    }

    private function allowed(User $actor, string $permission): bool
    {
        $fresh = User::find($actor->id);

        return $fresh?->is_active && ! $fresh->needsEmailVerification() && $fresh->hasAnyRole(['super-system', 'super-admin'])
          && $fresh->can($permission) && ! app(ImpersonationContext::class)->session && app(ModuleAvailability::class)->active('nusanet.operator-management');
    }
}
