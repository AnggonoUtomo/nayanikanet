import { formatDate } from '../../../Support/DisplayFormat';
import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import type { TableExport, TablePayload } from '../../../Types/tables';
import { money } from '../Invoices/InvoiceTypes';
import { methodLabel, paymentStatus, type Payment } from './PaymentTypes';
export default function Index({ table, tableExport }: { tableExport: TableExport; table: TablePayload<Payment> }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    return <ApplicationLayout title="Pembayaran"><Head title="Pembayaran" /><NusaPageHeader title="Pembayaran" icon="receipt" eyebrow="NUSANET / PENAGIHAN" description="Pembayaran manual dan kuitansi pada operator aktif." actions={<NusaPermissionGuard permission="tenant.payments.create"><NusaPermissionLink permission="tenant.invoices.view" allOf={['tenant.payments.create']} className="primary-button" href={route('tenant.invoices.index')}>Catat pembayaran</NusaPermissionLink></NusaPermissionGuard>} />
        <p className="settings-preview">Untuk mencatat pembayaran, pilih tagihan terbit yang belum lunas lalu buka rincian. Pembatalan memerlukan hak Owner dan tetap menyimpan riwayat.</p>
        <NusaDataTable title="Daftar pembayaran" table={table} result={null} tableExport={tableExport} defaultViewLabel="Semua pembayaran" searchDescription="Cari nomor kuitansi atau pelanggan" description="Buka nomor kuitansi untuk rincian pembayaran dan tindakan yang diizinkan." renderCell={(key, row) => key === 'receipt_number' ? <NusaPermissionLink permission="tenant.payments.view" fallback={row.receipt_number} className="table-link" href={route('tenant.payments.show', row.id)}>{row.receipt_number}</NusaPermissionLink> : key === 'invoice_number' ? <NusaPermissionLink permission="tenant.invoices.view" fallback={row.invoice_number} className="table-link" href={route('tenant.invoices.show', row.invoice_id)}>{row.invoice_number}</NusaPermissionLink> : key === 'status' ? <NusaStatusBadge tone={row.status === 'CONFIRMED' ? 'success' : 'neutral'}>{paymentStatus(row.status)}</NusaStatusBadge> : key === 'method' ? methodLabel(row.method) : key === 'amount' ? money(row.amount) : key === 'paid_at' ? formatDate(row.paid_at) : String(row[key as keyof Payment] ?? '')} />
    </ApplicationLayout>;
}
