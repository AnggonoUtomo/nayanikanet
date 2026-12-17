import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import { money } from '../Invoices/InvoiceTypes';
import type { Payment } from './PaymentTypes';
export default function PaymentVoidDialog({ payment, onClose }: { payment: Payment; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ revision: payment.revision, reason: '' });
    const [error, setError] = useState('');
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    const submit = () => ownSubmit(() => form.post(route('tenant.payments.void', payment.id), { preserveScroll: true, onSuccess: () => { toast.success('Pembayaran dibatalkan. Sisa tagihan dihitung ulang.'); onClose(); }, onError: errors => setError(errors.revision ?? errors.invoice ?? Object.values(errors)[0]), onNetworkError: () => { setError('Koneksi terputus. Muat ulang rincian sebelum mencoba kembali.'); return false; } }));
    return <NusaFormSheet presentation="dialog" mode="edit" open onOpenChange={open => { if (!open) onClose(); }} title="Batalkan pembayaran" description={`${payment.receipt_number} · ${money(payment.amount)}`} onSubmit={submit} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={error} submitLabel="Ya, batalkan pembayaran">
        <p className="settings-preview">Nominal ini dikeluarkan dari jumlah pembayaran terkonfirmasi. Sisa tagihan dihitung ulang. Riwayat/nomor/bukti tetap tersimpan dan kuitansi baru tidak dapat diterbitkan. Router tidak diubah.</p>
        <NusaFormField id="payment-void-reason" label="Alasan pembatalan" required error={form.errors.reason} description="Isi 5–500 karakter tanpa kredensial.">{control => <textarea {...control} className="catalog-textarea" name="reason" rows={4} minLength={5} maxLength={500} value={form.data.reason} onChange={e => form.setData('reason', e.target.value)} />}</NusaFormField>
    </NusaFormSheet>;
}
