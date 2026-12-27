import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, usePage } from '@inertiajs/react';
import { Plus, Upload } from 'lucide-react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import type { TableExport, TablePayload } from '../../../Types/tables';
import CustomerEditor from './CustomerEditor';
import { customerStatus, type Customer, type Operator } from './CustomerTypes';

export default function Index({ operator, table, tableExport }: { tableExport: TableExport; operator: Operator; table: TablePayload<Customer> }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [creating, setCreating] = useState(false);
    return <ApplicationLayout title="Pelanggan" commands={[{ id: 'customers.create', label: 'Tambah pelanggan', group: 'Halaman ini', icon: 'users', shortcut: 'n', permission: 'tenant.customers.create', run: () => setCreating(true) }]}><Head title="Pelanggan" />
        <NusaPageHeader title="Pelanggan" eyebrow="NUSANET / OPERATOR" icon="users" description={`${operator.name} · Kelola identitas pelanggan operator ini.`} actions={<><NusaPermissionGuard permission="tenant.customers.import"><NusaPermissionLink permission="tenant.customers.import" className="secondary-button" href={route('tenant.customers.import')}><Upload size={16} />Impor CSV</NusaPermissionLink></NusaPermissionGuard><NusaPermissionGuard permission="tenant.customers.create"><button className="primary-button" onClick={() => setCreating(true)}><Plus size={16} />Tambah pelanggan</button></NusaPermissionGuard></>} />
        <NusaDataTable title="Daftar pelanggan" table={table} result={null} tableExport={tableExport} defaultViewLabel="Semua pelanggan" searchDescription="Cari nomor, nama atau telepon" description="Nomor unik per operator. Pengarsipan tidak mengubah router." renderCell={(key, row) => key === 'customer_number' || key === 'name' ? <NusaPermissionLink permission="tenant.customers.view" fallback={row[key]} className="table-link" href={route('tenant.customers.show', row.id)}>{row[key]}</NusaPermissionLink> : key === 'status' ? <NusaStatusBadge tone={row.status === 'ACTIVE' ? 'success' : 'neutral'}>{customerStatus(row.status)}</NusaStatusBadge> : String(row[key as keyof Customer] ?? '')} />
        <NusaPermissionGuard permission="tenant.customers.create">{creating && <CustomerEditor customer={null} onClose={() => setCreating(false)} />}</NusaPermissionGuard>
    </ApplicationLayout>;
}
