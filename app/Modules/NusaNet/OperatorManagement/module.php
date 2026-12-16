<?php

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorSettingsPolicy;
use App\Modules\NusaNet\OperatorManagement\Providers\OperatorManagementServiceProvider;

return [
    'key' => 'nusanet.operator-management', 'namespace' => 'App\Modules\NusaNet\OperatorManagement',
    'name' => 'Pengelolaan Operator', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [OperatorManagementServiceProvider::class],
    'dependencies' => ['system.user-management', 'system.access-control', 'system.audit-log'],
    'routes' => ['Routes/web.php'], 'permissions' => OperatorSettingsPolicy::PERMISSIONS,
    'navigation' => [['route' => 'tenant.settings.index', 'label' => 'Pengaturan Operator', 'icon' => 'settings', 'group' => 'Operator', 'permission' => 'tenant.settings.view', 'ability' => 'viewAny', 'subject' => OperatorSetting::class, 'order' => 70]],
    'capabilities' => [], 'features' => [], 'health' => [],
];
