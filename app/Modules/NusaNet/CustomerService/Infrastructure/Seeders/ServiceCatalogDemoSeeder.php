<?php

namespace App\Modules\NusaNet\CustomerService\Infrastructure\Seeders;

use App\Modules\NusaNet\CustomerService\Application\Actions\ManageInternetPackage;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageServiceLocation;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\InternetPackage;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\ServiceLocation;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use Illuminate\Database\Seeder;

class ServiceCatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Data contoh hanya untuk lingkungan lokal/pengujian.');
        }
        foreach (['DEMO-NUSANET', 'PEMBANDING-NUSANET'] as $code) {
            $op = Operator::where('code', $code)->where('status', 'ACTIVE')->first();
            $owner = $op ? OperatorMembership::activeOwners($op->id)->with('user')->first()?->user : null;
            if (! $owner) {
                continue;
            }
            $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
            foreach (['CONTOH-20' => [20, 150000], 'CONTOH-50' => [50, 250000]] as $packageCode => [$speed, $price]) {
                if (! InternetPackage::where('operator_id', $op->id)->where('code', $packageCode)->exists()) {
                    app(ManageInternetPackage::class)->create($owner, $ctx, ['code' => $packageCode, 'name' => 'Rumah '.$speed, 'speed_label' => $speed.' Mbps', 'monthly_price' => $price, 'active' => true, 'description' => 'Data contoh lokal. Label tidak mengatur router.']);
                }
            }
            $customer = Customer::where('operator_id', $op->id)->where('customer_number', 'CONTOH-001')->where('status', 'ACTIVE')->first();
            if ($customer) {
                foreach (['Jalan Contoh Lokal 1', 'Jalan Contoh Lokal 2'] as $address) {
                    if (! ServiceLocation::withTrashed()->where('operator_id', $op->id)->where('customer_id', $customer->id)->where('address', $address)->exists()) {
                        app(ManageServiceLocation::class)->create($owner, $ctx, $customer->id, ['address' => $address, 'notes' => 'Alamat contoh; bukan lokasi pelanggan nyata.']);
                    }
                }
            }
        }
    }
}
