import { formatDate, formatMonth } from '../../../Support/DisplayFormat';
import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import EligibilityNotice from '../Reports/EligibilityNotice';
import type { Eligibility } from '../Reports/ReportTypes';
import InvoiceActionDialog from './InvoiceActionDialog';
import PaymentEditor from '../Payments/PaymentEditor';
import type { Payment, PaymentOptions } from '../Payments/PaymentTypes';
import { invoiceStatus, money, type Invoice } from './InvoiceTypes';
export default function Show({ invoice, items, payments = [], paymentOptions = null, eligibility = null }: { invoice: Invoice; items: { description: string; amount: number }[]; payments?: Payment[]; paymentOptions?: PaymentOptions | null; eligibility?: Eligibility | null }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [action, setAction] = useState<'publish' | 'void' | null>(null);
    const [paying, setPaying] = useState(false);
    const s = invoice.snapshot;
    return <ApplicationLayout title="Rincian tagihan"><Head title={invoice.number} /><NusaPageHeader title={invoice.number} eyebrow="NUSANET / TAGIHAN" icon="receipt" description={`${s.customer_name} · Periode ${formatMonth(invoice.period)}`} actions={<>{paymentOptions && ['UNPAID', 'PARTIAL'].includes(invoice.status) && <NusaPermissionGuard permission="tenant.payments.create"><button className="primary-button" onClick={() => setPaying(true)}>Catat pembayaran</button></NusaPermissionGuard>}{invoice.status === 'DRAFT' && <NusaPermissionGuard permission="tenant.invoices.publish"><button className="primary-button" onClick={() => setAction('publish')}>Terbitkan tagihan</button></NusaPermissionGuard>}{['DRAFT', 'UNPAID'].includes(invoice.status) && <NusaPermissionGuard permission="tenant.invoices.void"><button className="secondary-button danger-text" onClick={() => setAction('void')}>Batalkan tagihan</button></NusaPermissionGuard>}</>} />
        <NusaPermissionLink permission="tenant.invoices.view" className="text-button" href={route('tenant.invoices.index')}>Kembali ke tagihan</NusaPermissionLink>
        {eligibility && <NusaPermissionGuard permission="tenant.billing.eligibility"><section className="shell-card settings-editor"><h2>Kelayakan pemulihan layanan</h2><EligibilityNotice eligibility={eligibility} /><NusaPermissionLink permission="tenant.network-jobs.view" href={route('tenant.network-jobs.index', { subscription: invoice.subscription_id })}>Periksa riwayat dan pemulihan jaringan</NusaPermissionLink></section></NusaPermissionGuard>}
        <section className="shell-card settings-editor invoice-document"><div className="catalog-section-header"><div><h2>{s.operator_name}</h2><p className="customer-notes">{s.operator_address}</p><p>{s.operator_phone}</p></div><div><NusaStatusBadge tone={invoice.status === 'PAID' ? 'success' : 'neutral'}>{invoiceStatus(invoice.status)}</NusaStatusBadge>{invoice.overdue && <p className="danger-text">Lewat jatuh tempo</p>}</div></div>
            <h3>Ditagihkan kepada</h3><p>{s.customer_number} · {s.customer_name}</p><p className="customer-notes">{s.location_address}</p>
            <dl className="settings-fields"><div><dt>Periode</dt><dd>{formatMonth(invoice.period)} · bulanan penuh</dd></div><div><dt>Tanggal terbit</dt><dd>{formatDate(invoice.issue_at)}{invoice.status === 'DRAFT' ? ' (rencana)' : ''}</dd></div><div><dt>Jatuh tempo</dt><dd>{formatDate(invoice.due_at)}</dd></div><div><dt>Akhir masa tenggang</dt><dd>{formatDate(invoice.grace_until)}</dd></div><div><dt>Zona waktu</dt><dd>{invoice.timezone}</dd></div><div><dt>Layanan</dt><dd className="subscription-number">LAY-{invoice.subscription_id}</dd></div></dl>
            <div className="customer-import-scroll" tabIndex={0} role="region" aria-label="Rincian tagihan, gulir bila diperlukan"><table className="access-matrix-table"><thead><tr><th>Rincian layanan</th><th>Periode</th><th>Jumlah</th></tr></thead><tbody>{items.map((item, i) => <tr key={i}><td>{item.description}</td><td>{formatMonth(invoice.period)}</td><td>{money(item.amount)}</td></tr>)}</tbody></table></div>
            <dl className="settings-fields"><div><dt>Total tagihan</dt><dd>{money(invoice.total)}</dd></div><div><dt>Sisa tagihan</dt><dd>{money(invoice.outstanding)}</dd></div></dl>
            {invoice.void_reason && <p className="customer-notes">Alasan pembatalan: {invoice.void_reason}</p>}<p className="customer-notes">{s.footer}</p>
        </section><p className="settings-preview">Rincian tetap mengikuti salinan saat draf dibuat. Tagihan tidak dapat diedit atau dihapus. Pembayaran dan pembatalannya dicatat terpisah; tidak ada perubahan router.</p>
        <NusaPermissionGuard permission="tenant.payments.view"><section className="shell-card settings-editor"><h2>Riwayat pembayaran</h2>{payments.length === 0 ? <p>Belum ada pembayaran.</p> : <div className="catalog-location-list">{payments.map(payment => <article className="catalog-location" key={payment.id}><div><NusaPermissionLink permission="tenant.payments.view" fallback={payment.receipt_number} className="table-link" href={route('tenant.payments.show', payment.id)}>{payment.receipt_number}</NusaPermissionLink><p>{formatDate(payment.paid_at)} / {money(payment.amount)}</p></div><NusaStatusBadge tone={payment.status === 'CONFIRMED' ? 'success' : 'neutral'}>{payment.status === 'CONFIRMED' ? 'Terkonfirmasi' : 'Dibatalkan'}</NusaStatusBadge></article>)}</div>}</section></NusaPermissionGuard>
        <NusaPermissionGuard permission="tenant.payments.create">{paying && paymentOptions && <PaymentEditor invoice={invoice} options={paymentOptions} onClose={() => setPaying(false)} />}</NusaPermissionGuard>
        {action === 'publish' && <NusaPermissionGuard permission="tenant.invoices.publish"><InvoiceActionDialog invoice={invoice} action={action} onClose={() => setAction(null)} /></NusaPermissionGuard>}
        {action === 'void' && <NusaPermissionGuard permission="tenant.invoices.void"><InvoiceActionDialog invoice={invoice} action={action} onClose={() => setAction(null)} /></NusaPermissionGuard>}
    </ApplicationLayout>;
}
