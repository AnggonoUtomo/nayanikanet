<?php

use App\Modules\NusaNet\RouterOperations\Policies\RouterPolicy;
use App\Modules\NusaNet\RouterOperations\Providers\RouterOperationsServiceProvider;

return ['key' => 'nusanet.router-operations', 'namespace' => 'App\\Modules\\NusaNet\\RouterOperations', 'name' => 'Router dan penemuan PPP', 'version' => '0.1.0', 'enabled' => true, 'providers' => [RouterOperationsServiceProvider::class], 'dependencies' => ['nusanet.local-connector', 'nusanet.operator-management', 'system.audit-log'], 'routes' => ['Routes/web.php', 'Routes/api.php'], 'permissions' => array_keys(RouterPolicy::ABILITIES), 'navigation' => [['route' => 'tenant.routers.index', 'label' => 'Router', 'icon' => 'shield', 'group' => 'Operator', 'permission' => 'tenant.routers.view', 'order' => 41]], 'capabilities' => [], 'features' => [], 'health' => []];
