<?php

use App\Modules\NusaNet\NetworkConnection\Application\Actions\RevalidateAfterRestore;
use App\Modules\NusaNet\NetworkConnection\Policies\ConnectionPolicy;
use App\Modules\NusaNet\NetworkConnection\Providers\NetworkConnectionServiceProvider;

return ['key' => 'nusanet.network-connection', 'namespace' => 'App\\Modules\\NusaNet\\NetworkConnection', 'name' => 'Koneksi Jaringan', 'version' => '1.0.0', 'enabled' => true, 'providers' => [NetworkConnectionServiceProvider::class], 'dependencies' => ['nusanet.operator-management', 'system.audit-log'], 'routes' => ['Routes/web.php'], 'permissions' => array_keys(ConnectionPolicy::ABILITIES), 'navigation' => [['route' => 'tenant.network-connections.index', 'label' => 'Koneksi jaringan', 'icon' => 'shield', 'group' => 'Operator', 'permission' => 'tenant.network-connections.view', 'order' => 38], ['route' => 'platform.network-connections.index', 'label' => 'Koneksi jaringan', 'icon' => 'shield', 'group' => 'Platform', 'permission' => 'platform.network-connections.view', 'order' => 25]], 'capabilities' => [], 'features' => [], 'restore_handlers' => [RevalidateAfterRestore::class], 'health' => []];
