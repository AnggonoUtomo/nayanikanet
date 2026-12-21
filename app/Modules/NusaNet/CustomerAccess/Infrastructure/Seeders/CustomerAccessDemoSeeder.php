<?php

namespace App\Modules\NusaNet\CustomerAccess\Infrastructure\Seeders;

use App\Modules\NusaNet\CustomerAccess\Infrastructure\Persistence\Models\CustomerAccount;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerAccessDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }
        $customer = Customer::where('customer_number', 'like', 'CONTOH%')->orderBy('id')->first();
        if ($customer) {
            // Contoh nonaktif tanpa sandi; tidak mengubah akses yang sudah dikelola operator.
            CustomerAccount::firstOrCreate(['operator_id' => $customer->operator_id, 'customer_id' => $customer->id], ['is_active' => false]);
        }
    }
}
