<?php

namespace App\Modules\NusaNet\CustomerService\Infrastructure\Seeders;

use App\Modules\NusaNet\CustomerService\Application\Actions\ManageSubscription;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\InternetPackage;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\ServiceLocation;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Subscription;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SubscriptionDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Langganan contoh hanya untuk lingkungan lokal/pengujian.');
        }
        foreach (['DEMO-NUSANET', 'PEMBANDING-NUSANET'] as $code) {
            $op = Operator::where('code', $code)->where('status', 'ACTIVE')->first();
            $owner = $op ? OperatorMembership::activeOwners($op->id)->with('user')->first()?->user : null;
            $customer = $op ? Customer::where('operator_id', $op->id)->where('customer_number', 'CONTOH-001')->where('status', 'ACTIVE')->first() : null;
            if (! $owner || ! $customer) {
                continue;
            }
            $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
            foreach (['CONTOH-20' => 'Jalan Contoh Lokal 1', 'CONTOH-50' => 'Jalan Contoh Lokal 2'] as $packageCode => $address) {
                $package = InternetPackage::where('operator_id', $op->id)->where('code', $packageCode)->where('active', true)->first();
                $location = ServiceLocation::where('operator_id', $op->id)->where('customer_id', $customer->id)->where('address', $address)->first();
                if (! $package || ! $location || Subscription::where('operator_id', $op->id)->where('location_id', $location->id)->where('package_id', $package->id)->exists()) {
                    continue;
                }
                $service = app(ManageSubscription::class)->create($owner, $ctx, ['customer_id' => $customer->id, 'location_id' => $location->id, 'package_id' => $package->id, 'billing_start_at' => '2026-12-01', 'request_key' => (string) Str::uuid()]);
                if ($packageCode === 'CONTOH-20') {
                    app(ManageSubscription::class)->changeStatus($owner, $ctx, $service->id, ['status' => 'ACTIVE', 'revision' => $service->revision, 'reason' => 'Layanan contoh lokal; bukan pelanggan nyata.']);
                }
            }
        }
    }
}
