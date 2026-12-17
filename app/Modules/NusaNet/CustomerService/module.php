<?php

use App\Modules\NusaNet\CustomerService\Policies\CustomerPolicy;
use App\Modules\NusaNet\CustomerService\Policies\InternetPackagePolicy;
use App\Modules\NusaNet\CustomerService\Policies\ServiceLocationPolicy;
use App\Modules\NusaNet\CustomerService\Policies\SubscriptionPolicy;
use App\Modules\NusaNet\CustomerService\Providers\CustomerServiceProvider;

return [
    'key' => 'nusanet.customer-service', 'namespace' => 'App\\Modules\\NusaNet\\CustomerService', 'name' => 'Pelanggan dan Layanan', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [CustomerServiceProvider::class], 'dependencies' => ['nusanet.operator-management', 'system.audit-log'], 'routes' => ['Routes/web.php'], 'permissions' => [...SubscriptionPolicy::PERMISSIONS, ...CustomerPolicy::PERMISSIONS, ...InternetPackagePolicy::PERMISSIONS, ...ServiceLocationPolicy::PERMISSIONS],
    'navigation' => [['route' => 'tenant.subscriptions.index', 'label' => 'Langganan', 'icon' => 'layers', 'group' => 'Operator', 'permission' => 'tenant.subscriptions.view', 'order' => 27], ['route' => 'tenant.customers.index', 'label' => 'Pelanggan', 'icon' => 'users', 'group' => 'Operator', 'permission' => 'tenant.customers.view', 'order' => 20], ['route' => 'tenant.packages.index', 'label' => 'Paket internet', 'icon' => 'layers', 'group' => 'Operator', 'permission' => 'tenant.packages.view', 'order' => 25]],
    'capabilities' => [], 'features' => [], 'health' => [],
];
