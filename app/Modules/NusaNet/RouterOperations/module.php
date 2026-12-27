<?php

use App\Modules\NusaNet\RouterOperations\Application\Actions\RevalidateAfterRestore;
use App\Modules\NusaNet\RouterOperations\Policies\NetworkAccountPolicy;
use App\Modules\NusaNet\RouterOperations\Policies\NetworkJobPolicy;
use App\Modules\NusaNet\RouterOperations\Policies\RouterPolicy;
use App\Modules\NusaNet\RouterOperations\Providers\RouterOperationsServiceProvider;

return ['key' => 'nusanet.router-operations', 'namespace' => 'App\\Modules\\NusaNet\\RouterOperations', 'name' => 'Router dan akun PPPoE', 'version' => '0.2.0', 'enabled' => true, 'providers' => [RouterOperationsServiceProvider::class], 'dependencies' => ['nusanet.local-connector', 'nusanet.operator-management', 'nusanet.customer-service', 'system.audit-log'], 'routes' => ['Routes/web.php', 'Routes/api.php'], 'permissions' => array_keys([...RouterPolicy::ABILITIES, ...NetworkAccountPolicy::ABILITIES, ...NetworkJobPolicy::ABILITIES]), 'navigation' => [['route' => 'tenant.network-jobs.index', 'label' => 'Operasi Pelanggan', 'icon' => 'shield', 'group' => 'Operator', 'permission' => 'tenant.network-jobs.view', 'order' => 43], ['route' => 'tenant.routers.index', 'label' => 'Router', 'icon' => 'shield', 'group' => 'Operator', 'permission' => 'tenant.routers.view', 'order' => 41], ['route' => 'tenant.network-accounts.index', 'label' => 'Akun PPPoE', 'icon' => 'shield', 'group' => 'Operator', 'permission' => 'tenant.network-accounts.view', 'order' => 42]], 'capabilities' => [], 'features' => [], 'restore_handlers' => [RevalidateAfterRestore::class], 'health' => []];
