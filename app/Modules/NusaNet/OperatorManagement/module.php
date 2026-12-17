<?php

use App\Modules\NusaNet\OperatorManagement\Application\Queries\TenantSupportScope;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorMembershipPolicy;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorPolicy;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorSettingsPolicy;
use App\Modules\NusaNet\OperatorManagement\Providers\OperatorManagementServiceProvider;

return [
    'key' => 'nusanet.operator-management', 'namespace' => 'App\Modules\NusaNet\OperatorManagement',
    'name' => 'Pengelolaan Operator', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [OperatorManagementServiceProvider::class],
    'dependencies' => ['system.user-management', 'system.access-control', 'system.audit-log'],
    'routes' => ['Routes/web.php'], 'permissions' => [TenantSupportScope::WRITE_PERMISSION, ...OperatorSettingsPolicy::PERMISSIONS, ...OperatorPolicy::PERMISSIONS, ...OperatorMembershipPolicy::PERMISSIONS],
    'navigation' => [
        ['route' => 'operators.index', 'label' => 'Operator', 'icon' => 'building', 'group' => 'Platform', 'permission' => 'platform.operators.view', 'ability' => 'viewAny', 'subject' => Operator::class, 'order' => 15],
        ['route' => 'tenant.dashboard', 'label' => 'Beranda Operator', 'icon' => 'home', 'group' => 'Operator', 'permission' => 'tenant.workspace.view', 'order' => 10],
        ['route' => 'tenant.members.index', 'label' => 'Pengguna Operator', 'icon' => 'users', 'group' => 'Operator', 'permission' => 'tenant.members.view', 'order' => 60],
        ['route' => 'tenant.settings.index', 'label' => 'Pengaturan Operator', 'icon' => 'settings', 'group' => 'Operator', 'permission' => 'tenant.settings.view', 'ability' => 'viewAny', 'subject' => OperatorSetting::class, 'order' => 70]],
    'capabilities' => [], 'features' => [], 'health' => [],
];
