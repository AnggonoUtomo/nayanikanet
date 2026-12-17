<?php

namespace App\Modules\NusaNet\CustomerService\Application\Queries;

use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerReferences
{
    public function active(Customer $customer): bool
    {
        return Schema::hasTable('subscriptions') && DB::table('subscriptions')->where('operator_id', $customer->operator_id)->where('customer_id', $customer->id)->where('status', '!=', 'TERMINATED')->exists();
    }

    public function any(Customer $customer): bool
    {
        foreach (['subscriptions', 'service_locations', 'invoices'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('operator_id', $customer->operator_id)->where('customer_id', $customer->id)->exists()) {
                return true;
            }
        }

        return false;
    }
}
