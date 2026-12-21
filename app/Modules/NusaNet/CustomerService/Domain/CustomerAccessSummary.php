<?php

namespace App\Modules\NusaNet\CustomerService\Domain;

use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

interface CustomerAccessSummary
{
    public function forCustomer(User $actor, OperatorContext $context, string $customerId): ?array;
}
