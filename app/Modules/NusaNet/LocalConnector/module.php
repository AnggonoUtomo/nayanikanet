<?php

use App\Modules\NusaNet\LocalConnector\Policies\ConnectorPolicy;
use App\Modules\NusaNet\LocalConnector\Providers\LocalConnectorServiceProvider;

return ['key' => 'nusanet.local-connector', 'namespace' => 'App\\Modules\\NusaNet\\LocalConnector', 'name' => 'Local Connector', 'version' => '0.2.0', 'enabled' => true, 'providers' => [LocalConnectorServiceProvider::class], 'dependencies' => ['nusanet.network-connection', 'nusanet.operator-management', 'system.audit-log'], 'routes' => ['Routes/web.php', 'Routes/api.php'], 'permissions' => array_keys(ConnectorPolicy::ABILITIES), 'navigation' => [['route' => 'tenant.connectors.index', 'label' => 'Pemasangan Connector', 'icon' => 'shield', 'group' => 'Operator', 'permission' => 'tenant.connectors.view', 'order' => 39], ['route' => 'platform.connectors.index', 'label' => 'Connector', 'icon' => 'shield', 'group' => 'Platform', 'permission' => 'platform.connectors.view', 'order' => 26]], 'capabilities' => [], 'features' => [], 'health' => []];
