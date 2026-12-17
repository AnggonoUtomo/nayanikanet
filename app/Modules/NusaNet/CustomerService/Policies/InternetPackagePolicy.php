<?php

namespace App\Modules\NusaNet\CustomerService\Policies;

class InternetPackagePolicy extends CustomerPolicy
{
    public const PERMISSIONS = ['tenant.packages.view', 'tenant.packages.create', 'tenant.packages.update'];
}
