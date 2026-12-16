import { useDemo } from './context';
import Dashboard from './tenant-dashboard';
import CustomerPages from './tenant-customers';
import BillingPages from './tenant-billing';
import ManagementPages from './tenant-management';
export default function TenantPages() {
    const { route } = useDemo();
    if (route.path === '/tenant/dashboard') return <Dashboard />;
    if (['/tenant/customers', '/tenant/customer', '/tenant/customer-form', '/tenant/import', '/tenant/packages', '/tenant/subscriptions'].includes(route.path)) return <CustomerPages />;
    if (['/tenant/invoices', '/tenant/invoice', '/tenant/payments', '/tenant/billing-report'].includes(route.path)) return <BillingPages />;
    return <ManagementPages />;
}
