<?php

use App\Modules\NusaNet\Billing\Policies\InvoicePolicy;
use App\Modules\NusaNet\Billing\Policies\PaymentPolicy;
use App\Modules\NusaNet\Billing\Providers\BillingServiceProvider;

return [
    'key' => 'nusanet.billing', 'namespace' => 'App\\Modules\\NusaNet\\Billing', 'name' => 'Penagihan', 'version' => '1.0.0', 'enabled' => true,
    'providers' => [BillingServiceProvider::class], 'dependencies' => ['nusanet.customer-service', 'nusanet.operator-management', 'system.audit-log'], 'routes' => ['Routes/web.php'], 'permissions' => [...InvoicePolicy::PERMISSIONS, ...PaymentPolicy::PERMISSIONS],
    'navigation' => [['route' => 'tenant.payments.index', 'label' => 'Pembayaran', 'icon' => 'receipt', 'group' => 'Operator', 'permission' => 'tenant.payments.view', 'order' => 35], ['route' => 'tenant.invoices.index', 'label' => 'Tagihan', 'icon' => 'receipt', 'group' => 'Operator', 'permission' => 'tenant.invoices.view', 'order' => 30]], 'capabilities' => [], 'features' => [], 'health' => [],
];
