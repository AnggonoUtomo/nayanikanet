import { formatDate } from '../../../Support/DisplayFormat';
import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import { money } from '../Invoices/InvoiceTypes';
import { methodLabel, paymentStatus, type Payment } from './PaymentTypes';
import PaymentVoidDialog from './PaymentVoidDialog';
export default function Show({ payment }: { payment: Payment }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [voiding, setVoiding] = useState(false);
    return <ApplicationLayout title="Rincian pembayaran"><Head title={payment.receipt_number} /><NusaPageHeader title={payment.receipt_number} icon="receipt" eyebrow="NUSANET / PEMBAYARAN" description={`${payment.customer_name} · ${payment.invoice_number}`} actions={payment.status === 'CONFIRMED' && <><NusaPermissionGuard permission="tenant.payments.receipt"><NusaPermissionLink permission="tenant.payments.receipt" className="primary-button" href={route('tenant.payments.receipt', payment.id)}>Lihat kuitansi</NusaPermissionLink></NusaPermissionGuard><NusaPermissionGuard permission="tenant.payments.void"><button className="secondary-button danger-text" onClick={() => setVoiding(true)}>Batalkan pembayaran</button></NusaPermissionGuard></>} />
        <NusaPermissionLink permission="tenant.payments.view" className="text-button" href={route('tenant.payments.index')}>Kembali ke pembayaran</NusaPermissionLink>
        <section className="shell-card settings-editor"><NusaStatusBadge tone={payment.status === 'CONFIRMED' ? 'success' : 'neutral'}>{paymentStatus(payment.status)}</NusaStatusBadge><dl className="settings-fields"><div><dt>Tagihan</dt><dd><NusaPermissionLink permission="tenant.invoices.view" fallback={payment.invoice_number} href={route('tenant.invoices.show', payment.invoice_id)}>{payment.invoice_number}</NusaPermissionLink></dd></div><div><dt>Pelanggan</dt><dd>{payment.receipt_snapshot.customer_number} · {payment.customer_name}</dd></div><div><dt>Nominal</dt><dd>{money(payment.amount)}</dd></div><div><dt>Metode</dt><dd>{methodLabel(payment.method)}</dd></div><div><dt>Tanggal pembayaran</dt><dd>{formatDate(payment.paid_at)}</dd></div><div><dt>Diterima oleh</dt><dd>{payment.receipt_snapshot.received_by}</dd></div><div><dt>Referensi / catatan singkat</dt><dd className="customer-notes">{payment.reference || '—'}</dd></div>{payment.void_reason && <div><dt>Alasan pembatalan</dt><dd className="customer-notes">{payment.void_reason}</dd></div>}</dl>
            {payment.has_proof ? <NusaPermissionGuard permission="tenant.payments.proof"><a className="secondary-button" href={route('tenant.payments.proof', payment.id)}>Unduh bukti privat</a></NusaPermissionGuard> : <p>Tidak ada bukti terlampir.</p>}
        </section><p className="settings-preview">Fakta pembayaran tidak dapat diedit atau dihapus. {payment.status === 'VOIDED' && 'Pembayaran ini sudah dibatalkan; kuitansi baru tidak dapat diterbitkan. '}Pembayaran dan pembatalan tidak mengubah router.</p>
        <NusaPermissionGuard permission="tenant.payments.void">{voiding && payment.status === 'CONFIRMED' && <PaymentVoidDialog payment={payment} onClose={() => setVoiding(false)} />}</NusaPermissionGuard>
    </ApplicationLayout>;
}
