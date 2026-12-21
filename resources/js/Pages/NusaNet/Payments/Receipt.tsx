import { formatDate, formatMonth } from '../../../Support/DisplayFormat';
import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import { money } from '../Invoices/InvoiceTypes';
import { methodLabel, type Payment } from './PaymentTypes';
export default function Receipt({ payment }: { payment: Payment }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const s = payment.receipt_snapshot;
    return <ApplicationLayout title="Kuitansi"><Head title={`Kuitansi ${payment.receipt_number}`} /><NusaPageHeader title="Kuitansi pembayaran" description={payment.receipt_number} icon="receipt" actions={<NusaPermissionGuard permission="tenant.payments.receipt"><button className="primary-button" onClick={() => window.print()}>Cetak / Simpan PDF</button><a className="secondary-button" href={route('tenant.payments.receipt', { payment: payment.id, download: 1 })}>Unduh HTML</a></NusaPermissionGuard>} /><NusaPermissionLink permission="tenant.payments.view" className="text-button" href={route('tenant.payments.show', payment.id)}>Kembali ke pembayaran</NusaPermissionLink>
        <article className="shell-card settings-editor receipt-document"><h2>{s.operator_name}</h2><p className="customer-notes">{s.operator_address}</p><p>{s.operator_phone}</p><h3>KUITANSI PEMBAYARAN</h3><p>{payment.receipt_number} · {formatDate(payment.paid_at)}</p><dl className="settings-fields"><div><dt>Telah diterima dari</dt><dd>{s.customer_number} · {s.customer_name}</dd></div><div><dt>Untuk tagihan / periode</dt><dd>{s.invoice_number} · {formatMonth(s.period)}</dd></div><div><dt>Layanan</dt><dd>{s.package_name} · {s.location_address}</dd></div><div><dt>Metode</dt><dd>{methodLabel(payment.method)}</dd></div><div><dt>Nominal diterima</dt><dd><strong>{money(payment.amount)}</strong></dd></div><div><dt>Sisa saat pembayaran dicatat</dt><dd>{money(s.outstanding_after)}</dd></div><div><dt>Diterima oleh</dt><dd>{s.received_by}</dd></div></dl><p className="customer-notes">{s.footer}</p><p className="field-description">Diterbitkan dari pembayaran terkonfirmasi. Jika pembayaran kemudian dibatalkan, periksa status terbaru pada aplikasi. Pembayaran tidak mengubah router.</p></article>
    </ApplicationLayout>;
}
