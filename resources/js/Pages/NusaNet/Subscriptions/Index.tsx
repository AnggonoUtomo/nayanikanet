import { formatMonth } from '../../../Support/DisplayFormat';
import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useRoute } from 'ziggy-js';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import type { TablePayload } from '../../../Types/tables';
import type { Operator } from '../Customers/CustomerTypes';
import { rupiah, statusLabel, type Subscription } from './SubscriptionTypes';

export default function Index({ operator, table }: { operator: Operator; table: TablePayload<Subscription> }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    return <ApplicationLayout title="Langganan"><Head title="Langganan" />
        <NusaPageHeader title="Langganan" eyebrow="NUSANET / OPERATOR" icon="layers" description={`${operator.name} · Layanan dan status bisnis pelanggan.`} actions={<NusaPermissionGuard permission="tenant.subscriptions.create"><NusaPermissionLink permission="tenant.customers.view" allOf={['tenant.subscriptions.create']} className="primary-button" href={route('tenant.customers.index')}><Plus size={16} />Tambah langganan</NusaPermissionLink></NusaPermissionGuard>} />
        <p className="settings-preview">Status bisnis terpisah dari router. Aktif tidak memastikan pelanggan tersambung; Ditangguhkan tidak memastikan akun router sudah dinonaktifkan.</p>
        <NusaPermissionGuard allOf={['tenant.subscriptions.create', 'tenant.customers.view']}><p className="field-description">Untuk membuat layanan, pilih Tambah langganan, buka rincian pelanggan, lalu gunakan popup pada bagian Langganan pelanggan.</p></NusaPermissionGuard>
        <NusaDataTable title="Daftar langganan" table={table} result={null} tableExport={null} defaultViewLabel="Semua langganan" searchDescription="Cari nomor layanan, pelanggan atau paket" description="Buka nomor layanan untuk melihat rincian. Harga hanya ditampilkan bagi peran yang berwenang." renderCell={(key, row) => key === 'id' ? <NusaPermissionLink permission="tenant.subscriptions.view" fallback={row.number} className="table-link subscription-number" href={route('tenant.subscriptions.show', row.id)}>{row.number}</NusaPermissionLink> : key === 'customer_name' ? <span>{row.customer_name}<small className="catalog-description">{row.customer_number}</small></span> : key === 'status' ? <NusaStatusBadge tone={row.status === 'ACTIVE' ? 'success' : 'neutral'}>{statusLabel(row.status)}</NusaStatusBadge> : key === 'monthly_price' ? <NusaPermissionGuard permission="tenant.subscriptions.view_sensitive">{typeof row.monthly_price === 'number' ? rupiah(row.monthly_price) : '—'}</NusaPermissionGuard> : key === 'billing_start_at' ? formatMonth(row.billing_start_at.slice(0, 10)) : key === 'location_address' ? <span className="catalog-description">{row.location_address}</span> : String(row[key as keyof Subscription] ?? '')} />
    </ApplicationLayout>;
}
