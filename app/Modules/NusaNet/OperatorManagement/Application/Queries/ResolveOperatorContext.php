<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Queries;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\OperatorManagement\Domain\Contracts\OperatorAccess;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\Impersonation\Application\Actions\StartImpersonation;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\Impersonation\Domain\ImpersonationScope;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

class ResolveOperatorContext
{
    public function resolve(User $actor, mixed $operatorId): OperatorContext
    {
        $fresh = User::find($actor->id);
        if (! is_string($operatorId) || ! Str::isUlid($operatorId) || ! $fresh?->is_active || $fresh->needsEmailVerification()
            || ! app(ModuleAvailability::class)->active('nusanet.operator-management')) {
            throw new AuthorizationException('Konteks operator tidak tersedia.');
        }
        $support = app(ImpersonationContext::class);
        if (AccessRules::system($fresh) && ! $support->session) {
            $operator = Operator::find($operatorId);
            if ($operator?->status !== 'ACTIVE') {
                throw new AuthorizationException('Konteks operator tidak tersedia.');
            }

            return new OperatorContext($operator->id, $fresh->id, AccessRules::SYSTEM);
        }
        if ($fresh->hasAnyRole(AccessRules::RESERVED)) {
            throw new AuthorizationException('Konteks operator tidak tersedia.');
        }
        if ($support->session) {
            $session = ImpersonationSession::find($support->session->id);
            $original = $support->original ? User::find($support->original->id) : null;
            if (! $session || ! $original || $session->ended_at || ! $session->expires_at->isFuture()
                || $session->expires_at->gt($session->started_at->addMinutes(15)) || $session->original_actor_id !== $original->id
                || $session->target_user_id !== $fresh->id || ($session->client_context['operator_id'] ?? null) !== $operatorId
                || ! request()->hasSession() || ! hash_equals($session->client_context['binding'] ?? '', StartImpersonation::binding(request()->session()->getId()))
                || ! app(ImpersonationScope::class)->valid($original, $fresh, $session->client_context)) {
                throw new AuthorizationException('Sesi dukungan tidak sah untuk operator ini.');
            }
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
        if ($actor->id === $context->actorId && app(RequestOperatorContext::class)->uiReadContext === $context) {
            return;
        }
        if ($actor->id !== $context->actorId || $this->resolve($actor, $context->operatorId)->roleKey !== $context->roleKey) {
            throw new AuthorizationException('Konteks operator telah berubah.');
        }
    }
}
