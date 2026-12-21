<?php

namespace App\Modules\NusaNet\CustomerAccess\Application\Queries;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\CustomerAccess\Infrastructure\Persistence\Models\CustomerAccount;
use App\Modules\NusaNet\CustomerService\Domain\CustomerReadScope;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;

class CustomerAccountState
{
    public function scope(CustomerAccount $account): CustomerReadScope
    {
        abort_unless(app(ModuleAvailability::class)->active('nusanet.customer-access'), 403);
        abort_unless($account->is_active && $account->password !== null
            && Operator::whereKey($account->operator_id)->where('status', 'ACTIVE')->exists()
            && Customer::where('operator_id', $account->operator_id)->whereKey($account->customer_id)->where('status', 'ACTIVE')->exists(), 403);

        return new CustomerReadScope($account->operator_id, $account->customer_id);
    }

    /** Urutan kunci sama dengan perubahan data staf: operator, pelanggan, lalu akun. */
    public function lock(CustomerAccount $account): CustomerAccount
    {
        Operator::whereKey($account->operator_id)->lockForUpdate()->firstOrFail();
        Customer::where('operator_id', $account->operator_id)->whereKey($account->customer_id)->lockForUpdate()->firstOrFail();
        $fresh = CustomerAccount::whereKey($account->id)->lockForUpdate()->firstOrFail();
        $this->scope($fresh);

        return $fresh;
    }
}
