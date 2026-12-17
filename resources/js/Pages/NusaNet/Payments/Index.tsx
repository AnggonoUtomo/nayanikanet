import { Head, Link, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import type { TablePayload } from '../../../Types/tables';
import { money } from '../Invoices/InvoiceTypes';
import { methodLabel, paymentStatus, type Payment } from './PaymentTypes';
export default function Index({ table }: { table: TablePayload<Payment> }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    return <ApplicationLayout title="Pembayaran"><Head title="Pembayaran" /><NusaPageHeader title="Pembayaran" icon="receipt" eyebrow="NUSANET / PENAGIHAN" description="Pembayaran manual dan kuitansi pada operator aktif." actions={<NusaPermissionGuard permission="tenant.payments.create"><Link className="primary-button" href={route('tenant.invoices.index')}>Catat pembayaran</Link></NusaPermissionGuard>} />
        <p className="settings-preview">Untuk mencatat pembayaran, pilih tagihan terbit yang belum lunas lalu buka rincian. Pembatalan memerlukan hak Owner dan tetap menyimpan riwayat.</p>
        <NusaDataTable title="Daftar pembayaran" table={table} result={null} tableExport={null} defaultViewLabel="Semua pembayaran" searchDescription="Cari nomor kuitansi atau pelanggan" description="Buka nomor kuitansi untuk rincian pembayaran dan tindakan yang diizinkan." renderCell={(key, row) => key === 'receipt_number' ? <Link className="table-link" href={route('tenant.payments.show', row.id)}>{row.receipt_number}</Link> : key === 'invoice_number' ? <Link className="table-link" href={route('tenant.invoices.show', row.invoice_id)}>{row.invoice_number}</Link> : key === 'status' ? <NusaStatusBadge tone={row.status === 'CONFIRMED' ? 'success' : 'neutral'}>{paymentStatus(row.status)}</NusaStatusBadge> : key === 'method' ? methodLabel(row.method) : key === 'amount' ? money(row.amount) : String(row[key as keyof Payment] ?? '')} />
    </ApplicationLayout>;
}
