<?php

use App\Modules\NusaNet\CustomerAccess\Policies\CustomerAccessPolicy;
use App\Modules\NusaNet\CustomerAccess\Providers\CustomerAccessServiceProvider;

return ['key' => 'nusanet.customer-access', 'namespace' => 'App\\Modules\\NusaNet\\CustomerAccess', 'name' => 'Akses pelanggan Android', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [CustomerAccessServiceProvider::class], 'dependencies' => ['nusanet.customer-service', 'nusanet.billing', 'system.identity', 'system.audit-log'],
    'routes' => ['Routes/web.php', 'Routes/api.php'], 'permissions' => CustomerAccessPolicy::PERMISSIONS,
    'navigation' => [], 'features' => [], 'capabilities' => [], 'health' => []];
