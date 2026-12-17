<?php

namespace App\Modules\NusaNet\CustomerService\Application\Queries;

use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\InternetPackage;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\ServiceLocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CatalogReferences
{
    public function packageInUse(InternetPackage $package): bool
    {
        return Schema::hasTable('subscriptions') && DB::table('subscriptions')->where('operator_id', $package->operator_id)->where('package_id', $package->id)->where('status', '!=', 'TERMINATED')->exists();
    }

    public function locationInUse(ServiceLocation $location): bool
    {
        return Schema::hasTable('subscriptions') && DB::table('subscriptions')->where('operator_id', $location->operator_id)->where('location_id', $location->id)->exists();
    }
}
