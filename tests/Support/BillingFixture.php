<?php

namespace Tests\Support;

use App\Modules\NusaNet\CustomerService\Application\Actions\ManageCustomer;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageInternetPackage;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageServiceLocation;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageSubscription;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Str;

trait BillingFixture
{
    private function billingFixture(): array
    {
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        $actor = User::factory()->create();
        OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $actor->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $ctx = app(ResolveOperatorContext::class)->resolve($actor, $op->id);
        $customer = app(ManageCustomer::class)->create($actor, $ctx, ['number' => 'TAG-001', 'name' => 'Pelanggan tagihan', 'phone' => '081234567890', 'status' => 'ACTIVE']);
        $location = app(ManageServiceLocation::class)->create($actor, $ctx, $customer->id, ['address' => 'Alamat contoh penagihan']);
        $package = app(ManageInternetPackage::class)->create($actor, $ctx, ['code' => 'BULAN20', 'name' => 'Paket bulanan', 'speed_label' => '20 Mbps', 'monthly_price' => 150000, 'active' => true]);
        $service = app(ManageSubscription::class)->create($actor, $ctx, ['customer_id' => $customer->id, 'location_id' => $location->id, 'package_id' => $package->id, 'billing_start_at' => '2026-12-01', 'request_key' => (string) Str::uuid()]);
        $service = app(ManageSubscription::class)->changeStatus($actor, $ctx, $service->id, ['status' => 'ACTIVE', 'revision' => 1, 'reason' => 'Aktivasi untuk pengujian']);

        return compact('op', 'actor', 'ctx', 'customer', 'location', 'package', 'service');
    }
}
