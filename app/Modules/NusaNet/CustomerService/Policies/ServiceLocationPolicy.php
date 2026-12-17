<?php

namespace App\Modules\NusaNet\CustomerService\Policies;

class ServiceLocationPolicy extends CustomerPolicy
{
    public const PERMISSIONS = ['tenant.locations.view', 'tenant.locations.create', 'tenant.locations.update', 'tenant.locations.delete'];
}
