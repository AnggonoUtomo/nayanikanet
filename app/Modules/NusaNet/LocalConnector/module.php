<?php

use App\Modules\NusaNet\LocalConnector\Application\Actions\RevalidateAfterRestore;
use App\Modules\NusaNet\LocalConnector\Policies\ConnectorJobPolicy;
use App\Modules\NusaNet\LocalConnector\Policies\ConnectorPolicy;
use App\Modules\NusaNet\LocalConnector\Providers\LocalConnectorServiceProvider;

return ['key' => 'nusanet.local-connector', 'namespace' => 'App\\Modules\\NusaNet\\LocalConnector', 'name' => 'Local Connector', 'version' => '0.5.0', 'enabled' => true, 'providers' => [LocalConnectorServiceProvider::class], 'dependencies' => ['nusanet.network-connection', 'nusanet.operator-management', 'system.audit-log'], 'routes' => ['Routes/web.php', 'Routes/api.php'], 'permissions' => [...array_keys(ConnectorPolicy::ABILITIES), ...array_keys(ConnectorJobPolicy::ABILITIES)], 'navigation' => [['route' => 'tenant.connector-jobs.index', 'label' => 'Tugas Jaringan', 'icon' => 'shield', 'group' => 'Operator', 'permission' => 'tenant.connector-jobs.view', 'order' => 40], ['route' => 'tenant.connectors.index', 'label' => 'Pemasangan Connector', 'icon' => 'shield', 'group' => 'Operator', 'permission' => 'tenant.connectors.view', 'order' => 39], ['route' => 'platform.connectors.index', 'label' => 'Connector', 'icon' => 'shield', 'group' => 'Platform', 'permission' => 'platform.connectors.view', 'order' => 26]], 'capabilities' => [], 'features' => [], 'restore_handlers' => [RevalidateAfterRestore::class], 'health' => []];
