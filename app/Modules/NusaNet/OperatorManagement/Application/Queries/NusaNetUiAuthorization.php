<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Queries;

use App\Modules\NusaNet\Billing\Policies\BillingReportPolicy;
use App\Modules\NusaNet\Billing\Policies\InvoicePolicy;
use App\Modules\NusaNet\Billing\Policies\PaymentPolicy;
use App\Modules\NusaNet\CustomerAccess\Policies\CustomerAccessPolicy;
use App\Modules\NusaNet\CustomerService\Policies\CustomerPolicy;
use App\Modules\NusaNet\CustomerService\Policies\InternetPackagePolicy;
use App\Modules\NusaNet\CustomerService\Policies\ServiceLocationPolicy;
use App\Modules\NusaNet\CustomerService\Policies\SubscriptionPolicy;
use App\Modules\NusaNet\LocalConnector\Policies\ConnectorJobPolicy;
use App\Modules\NusaNet\LocalConnector\Policies\ConnectorPolicy;
use App\Modules\NusaNet\NetworkConnection\Policies\ConnectionPolicy;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorMembershipPolicy;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorPolicy;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorSettingsPolicy;
use App\Modules\NusaNet\ReportingOperations\Policies\OperationsPolicy;
use App\Modules\NusaNet\RouterOperations\Policies\NetworkAccountPolicy;
use App\Modules\NusaNet\RouterOperations\Policies\NetworkJobPolicy;
use App\Modules\NusaNet\RouterOperations\Policies\RouterPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Str;

class NusaNetUiAuthorization
{
    private array $rules = [];

    public function __construct()
    {
        foreach ([CustomerPolicy::class, InternetPackagePolicy::class, ServiceLocationPolicy::class, SubscriptionPolicy::class, InvoicePolicy::class, PaymentPolicy::class, BillingReportPolicy::class, OperatorPolicy::class, OperatorMembershipPolicy::class, OperatorSettingsPolicy::class, CustomerAccessPolicy::class] as $policy) {
            foreach ($policy::PERMISSIONS as $permission) {
                $action = Str::afterLast($permission, '.');
                $ability = match ($action) {
                    'view' => $policy === CustomerAccessPolicy::class ? 'view' : 'viewAny',
                    'billing' => 'viewAny', 'export' => 'download', default => Str::camel($action),
                };
                $this->rules[$permission] = [$policy, $ability];
            }
        }
        foreach ([OperationsPolicy::class, ConnectionPolicy::class, ConnectorPolicy::class, ConnectorJobPolicy::class, RouterPolicy::class, NetworkAccountPolicy::class, NetworkJobPolicy::class] as $policy) {
            foreach ($policy::ABILITIES as $permission => $ability) {
                $this->rules[$permission] = [$policy, $ability];
            }
        }
    }

    public function allows(User $actor, ?OperatorContext $context, string $permission): bool
    {
        if ($permission === TenantSupportScope::WRITE_PERMISSION) {
            return true;
        }
        if ($permission === 'tenant.workspace.view') {
            return $context !== null;
        }
        [$policy, $ability] = $this->rules[$permission] ?? [null, null];

        return $policy !== null && (str_starts_with($permission, 'platform.')
            ? app($policy)->{$ability}($actor)
            : ($context !== null && app($policy)->{$ability}($actor, $context)));
    }
}
