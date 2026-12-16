<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Queries;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\OperatorManagement\Domain\Contracts\OperatorAccess;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

class ResolveOperatorContext
{
    public function resolve(User $actor, mixed $operatorId): OperatorContext
    {
        $fresh = User::find($actor->id);
        if (! is_string($operatorId) || ! Str::isUlid($operatorId) || ! $fresh?->is_active || $fresh->needsEmailVerification()
            || ! app(ModuleAvailability::class)->active('nusanet.operator-management')
            || app(ImpersonationContext::class)->session || $fresh->hasAnyRole(['super-system', 'super-admin'])) {
            throw new AuthorizationException('Konteks operator tidak tersedia.');
        }
        $operator = Operator::find($operatorId);
        $role = $operator?->status === 'ACTIVE' ? app(OperatorAccess::class)->roleFor($fresh, $operator) : null;
        if (! in_array($role, ['owner', 'admin', 'cashier', 'network-admin'], true)) {
            throw new AuthorizationException('Konteks operator tidak tersedia.');
        }

        return new OperatorContext($operator->id, $fresh->id, $role);
    }

    public function authorize(User $actor, OperatorContext $context): void
    {
        if ($actor->id !== $context->actorId || $this->resolve($actor, $context->operatorId)->roleKey !== $context->roleKey) {
            throw new AuthorizationException('Konteks operator telah berubah.');
        }
    }
}
