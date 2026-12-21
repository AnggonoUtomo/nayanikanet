import { formatDate } from '../../../Support/DisplayFormat';
import NusaRupiahInput from '../../../Components/NusaRupiahInput';
import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import { money, type Invoice } from '../Invoices/InvoiceTypes';
import { methodLabel, type PaymentOptions } from './PaymentTypes';
export default function PaymentEditor({ invoice, options, onClose }: { invoice: Invoice; options: PaymentOptions; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [key] = useState(options.idempotency_key);
    const form = useForm({ amount: '', method: options.methods[0] ?? '', paid_at: options.today, reference: '', idempotency_key: key, proof: null as File | null });
    const [error, setError] = useState('');
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    const submit = () => ownSubmit(() => form.post(route('tenant.payments.store', invoice.id), { forceFormData: true, preserveScroll: true, onSuccess: () => { toast.success('Pembayaran terkonfirmasi. Router tidak diubah.'); onClose(); }, onError: errors => setError(errors.invoice ?? errors.idempotency_key ?? Object.values(errors)[0]), onNetworkError: () => { setError('Koneksi terputus. Coba kembali pada popup yang sama agar kunci permintaan tetap. Jika halaman ditutup, periksa riwayat sebelum membuat pembayaran baru.'); return false; } }));
    return <NusaFormSheet presentation="dialog" mode="create" open onOpenChange={open => { if (!open) onClose(); }} title="Catat pembayaran manual" description={`${invoice.number} · ${invoice.customer_name}`} onSubmit={submit} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={error} submitLabel="Konfirmasi pembayaran" submitDisabled={!form.data.amount || !form.data.method || Number(form.data.amount) < 1 || Number(form.data.amount) > invoice.outstanding}>
        <p className="settings-preview">Sisa tagihan {money(invoice.outstanding)}. Satu pembayaran hanya untuk tagihan ini. Server memeriksa sisa terbaru saat disimpan.</p>
        <NusaFormField id="payment-amount" label="Nominal pembayaran (rupiah)" required error={form.errors.amount} description={`Maksimal ${money(invoice.outstanding)}. Rupiah bulat; pemisah ribuan ditampilkan otomatis.`}>{control => <NusaRupiahInput {...control} name="amount" value={form.data.amount} onValueChange={value => form.setData('amount', value)} />}</NusaFormField>
        <button type="button" className="text-button" onClick={() => form.setData('amount', String(invoice.outstanding))}>Isi sebesar sisa tagihan</button>
        <NusaFormField id="payment-method" label="Metode" required error={form.errors.method}>{control => <select {...control} name="method" value={form.data.method} onChange={e => form.setData('method', e.target.value)}>{options.methods.map(method => <option key={method} value={method}>{methodLabel(method)}</option>)}</select>}</NusaFormField>
        <NusaFormField id="payment-date" label="Tanggal pembayaran" description={formatDate(form.data.paid_at)} required error={form.errors.paid_at}>{control => <input {...control} type="date" name="paid_at" min="2000-01-01" max={options.today} value={form.data.paid_at} onChange={e => form.setData('paid_at', e.target.value)} />}</NusaFormField>
        <NusaFormField id="payment-reference" label="Referensi transfer / catatan singkat" error={form.errors.reference} description="Opsional, maksimal 120 karakter tanpa data rahasia. Referensi yang sama tidak dapat dipakai lagi.">{control => <input {...control} name="reference" maxLength={120} value={form.data.reference} onChange={e => form.setData('reference', e.target.value)} />}</NusaFormField>
        <NusaFormField id="payment-proof" label="Bukti pembayaran privat" error={form.errors.proof} description="Opsional: JPEG, PNG, WebP atau PDF, maksimal 2 MiB. Bukti tidak dapat diganti/hapus setelah konfirmasi.">{control => <input {...control} type="file" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" onChange={e => form.setData('proof', e.target.files?.[0] ?? null)} />}</NusaFormField>
        <p className="field-description">Pembayaran tidak memulihkan layanan atau mengubah router. Simpan bukti dan nomor kuitansi; jangan catat ulang jika koneksi terputus sebelum hasil diketahui.</p>
    </NusaFormSheet>;
}
