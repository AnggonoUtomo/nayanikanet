<?php

namespace App\Modules\NusaNet\CustomerAccess\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\CustomerService\Policies\CustomerPolicy;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class CustomerAccessPolicy
{
    public const PERMISSIONS = ['tenant.customer-access.view', 'tenant.customer-access.manage'];

    public function view(User $actor, ?OperatorContext $context = null): bool
    {
        return app(ModuleAvailability::class)->active('nusanet.customer-access')
            && app(CustomerPolicy::class)->viewAny($actor, $context);
    }

    public function manage(User $actor, ?OperatorContext $context = null): bool
    {
        return $this->view($actor, $context) && app(CustomerPolicy::class)->update($actor, $context);
    }
}
