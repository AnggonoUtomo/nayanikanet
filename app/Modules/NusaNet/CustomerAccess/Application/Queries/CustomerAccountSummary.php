<?php

namespace App\Modules\NusaNet\CustomerAccess\Application\Queries;

use App\Modules\NusaNet\CustomerAccess\Infrastructure\Persistence\Models\CustomerAccount;
use App\Modules\NusaNet\CustomerService\Domain\CustomerAccessSummary;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;

class CustomerAccountSummary implements CustomerAccessSummary
{
    public function forCustomer(User $actor, OperatorContext $context, string $customerId): ?array
    {
        if (! Gate::forUser($actor)->allows('tenant.customer-access.view', [$context])) {
            return null;
        }
        $account = CustomerAccount::where('operator_id', $context->operatorId)->where('customer_id', $customerId)->first();

        return ['exists' => $account !== null, 'is_active' => $account?->is_active ?? false, 'revision' => $account?->revision ?? 0,
            'password_changed_at' => $account?->password_changed_at?->toIso8601String(), 'active_devices' => $account?->tokens()->where('expires_at', '>', now())->count() ?? 0];
    }
}
