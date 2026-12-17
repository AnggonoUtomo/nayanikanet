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
    return <NusaFormSheet presentation="dialog" mode="create" open onOpenChange={open => { if (!open) onClose(); }} title="Catat pembayaran manual" description={`${invoice.number} · ${invoice.customer_name}`} onSubmit={submit} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={error} submitLabel="Konfirmasi pembayaran" submitDisabled={!form.data.amount || !form.data.method}>
        <p className="settings-preview">Sisa tagihan {money(invoice.outstanding)}. Satu pembayaran hanya untuk tagihan ini. Server memeriksa sisa terbaru saat disimpan.</p>
        <NusaFormField id="payment-amount" label="Nominal pembayaran (rupiah)" required error={form.errors.amount} description={`Maksimal ${money(invoice.outstanding)}. Bilangan bulat tanpa pemisah.`}>{control => <input {...control} type="number" inputMode="numeric" name="amount" min={1} max={invoice.outstanding} step={1} value={form.data.amount} onChange={e => form.setData('amount', e.target.value)} />}</NusaFormField>
        <button type="button" className="text-button" onClick={() => form.setData('amount', String(invoice.outstanding))}>Isi sebesar sisa tagihan</button>
        <NusaFormField id="payment-method" label="Metode" required error={form.errors.method}>{control => <select {...control} name="method" value={form.data.method} onChange={e => form.setData('method', e.target.value)}>{options.methods.map(method => <option key={method} value={method}>{methodLabel(method)}</option>)}</select>}</NusaFormField>
        <NusaFormField id="payment-date" label="Tanggal pembayaran" required error={form.errors.paid_at}>{control => <input {...control} type="date" name="paid_at" min="2000-01-01" max={options.today} value={form.data.paid_at} onChange={e => form.setData('paid_at', e.target.value)} />}</NusaFormField>
        <NusaFormField id="payment-reference" label="Referensi transfer / catatan singkat" error={form.errors.reference} description="Opsional, maksimal 120 karakter tanpa data rahasia. Referensi yang sama tidak dapat dipakai lagi.">{control => <input {...control} name="reference" maxLength={120} value={form.data.reference} onChange={e => form.setData('reference', e.target.value)} />}</NusaFormField>
        <NusaFormField id="payment-proof" label="Bukti pembayaran privat" error={form.errors.proof} description="Opsional: JPEG, PNG, WebP atau PDF, maksimal 2 MiB. Bukti tidak dapat diganti/hapus setelah konfirmasi.">{control => <input {...control} type="file" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" onChange={e => form.setData('proof', e.target.files?.[0] ?? null)} />}</NusaFormField>
        <p className="field-description">Pembayaran tidak memulihkan layanan atau mengubah router. Simpan bukti dan nomor kuitansi; jangan catat ulang jika koneksi terputus sebelum hasil diketahui.</p>
    </NusaFormSheet>;
}
