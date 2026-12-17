<?php

namespace App\Modules\NusaNet\CustomerService\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class CustomerPolicy
{
    public const PERMISSIONS = ['tenant.customers.view', 'tenant.customers.create', 'tenant.customers.update', 'tenant.customers.delete', 'tenant.customers.import'];

    public function viewAny(User $actor, ?OperatorContext $context = null): bool
    {
        $context ??= app(RequestOperatorContext::class)->current;
        if (! $context || ! in_array($context->roleKey, ['owner', 'admin'], true) || ! app(ModuleAvailability::class)->active('nusanet.customer-service')) {
            return false;
        }
        try {
            app(ResolveOperatorContext::class)->authorize($actor, $context);

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }

    public function create(User $actor, ?OperatorContext $context = null): bool
    {
        return ! app(ImpersonationContext::class)->session && $this->viewAny($actor, $context);
    }

    public function update(User $actor, ?OperatorContext $context = null): bool
    {
        return $this->create($actor, $context);
    }

    public function delete(User $actor, ?OperatorContext $context = null): bool
    {
        return $this->create($actor, $context);
    }

    public function import(User $actor, ?OperatorContext $context = null): bool
    {
        return $this->create($actor, $context);
    }
}
