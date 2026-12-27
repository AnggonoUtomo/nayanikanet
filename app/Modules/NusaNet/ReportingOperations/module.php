<?php

use App\Modules\NusaNet\ReportingOperations\Policies\OperationsPolicy;
use App\Modules\NusaNet\ReportingOperations\Providers\ReportingOperationsServiceProvider;

return [
    'key' => 'nusanet.reporting-operations', 'namespace' => 'App\\Modules\\NusaNet\\ReportingOperations', 'name' => 'Laporan dan operasi', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [ReportingOperationsServiceProvider::class], 'dependencies' => ['nusanet.billing', 'nusanet.router-operations', 'system.system-health'], 'routes' => ['Routes/web.php'], 'permissions' => array_keys(OperationsPolicy::ABILITIES),
    'navigation' => [
        ['route' => 'tenant.operations.index', 'label' => 'Ringkasan operasi', 'icon' => 'activity', 'group' => 'Operator', 'permission' => 'tenant.operations.view', 'order' => 37],
        ['route' => 'platform.operations.index', 'label' => 'Kesiapan operasi', 'icon' => 'activity', 'group' => 'Platform', 'permission' => 'platform.operations.view', 'order' => 48],
    ], 'capabilities' => [], 'features' => [], 'health' => [],
];
