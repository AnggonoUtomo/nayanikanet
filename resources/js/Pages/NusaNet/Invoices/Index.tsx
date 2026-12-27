import { formatDate, formatMonth } from '../../../Support/DisplayFormat';
import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import type { TableExport, TablePayload } from '../../../Types/tables';
import type { Operator } from '../Customers/CustomerTypes';
import GenerateDialog from './GenerateDialog';
import { invoiceStatus, money, type Invoice } from './InvoiceTypes';
export default function Index({ operator, table, generation, tableExport }: { tableExport: TableExport; operator: Operator; table: TablePayload<Invoice>; generation: { created: number; skipped: number; period: string } | null }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [creating, setCreating] = useState(false);
    return <ApplicationLayout title="Tagihan"><Head title="Tagihan" /><NusaPageHeader title="Tagihan" eyebrow="NUSANET / PENAGIHAN" icon="receipt" description={`${operator.name} · Siklus bulanan tetap, rupiah bulat.`} actions={<NusaPermissionGuard permission="tenant.invoices.generate"><button className="primary-button" onClick={() => setCreating(true)}><Plus size={16} />Buat tagihan bulanan</button></NusaPermissionGuard>} />
        <NusaPermissionGuard permission="tenant.settings.view"><NusaPermissionLink permission="tenant.settings.view" className="text-button" href={route('tenant.settings.index')}>Pengaturan penagihan operator</NusaPermissionLink></NusaPermissionGuard>
        <p className="settings-preview">Simulasikan periode sebelum membuat draf atau menerbitkan. Kewajiban yang sudah ada dilewati; pembatalan tetap menyimpan riwayat. Pembayaran manual dicatat melalui rincian tagihan terbit yang belum lunas.</p>
        {generation && <p role="status" className="settings-preview">Periode {formatMonth(generation.period)}: {generation.created} tagihan dibuat, {generation.skipped} sudah ada dan dilewati.</p>}
        <NusaDataTable title="Daftar tagihan" table={table} result={null} tableExport={tableExport} defaultViewLabel="Semua tagihan" searchDescription="Cari nomor atau pelanggan" description="Nominal dan identitas mengikuti salinan saat tagihan dibuat." renderCell={(key, row) => key === 'number' ? <NusaPermissionLink permission="tenant.invoices.view" fallback={row.number} className="table-link" href={route('tenant.invoices.show', row.id)}>{row.number}</NusaPermissionLink> : key === 'status' ? <NusaStatusBadge tone={row.status === 'PAID' ? 'success' : 'neutral'}>{invoiceStatus(row.status)}</NusaStatusBadge> : key === 'total' || key === 'outstanding' ? money(row[key]) : key === 'due_at' ? <span>{formatDate(row.due_at)}{row.overdue && <small className="catalog-description danger-text">Lewat jatuh tempo</small>}</span> : key === 'period' ? formatMonth(row.period) : String(row[key as keyof Invoice] ?? '')} />
        <NusaPermissionGuard permission="tenant.invoices.generate">{creating && <GenerateDialog onClose={() => setCreating(false)} />}</NusaPermissionGuard>
    </ApplicationLayout>;
}
