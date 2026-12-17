import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import type { Invoice } from './InvoiceTypes';
export default function InvoiceActionDialog({ invoice, action, onClose }: { invoice: Invoice; action: 'publish' | 'void'; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ action, revision: invoice.revision, reason: '' });
    const [error, setError] = useState('');
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    const title = action === 'publish' ? 'Terbitkan tagihan' : 'Batalkan tagihan';
    const submit = () => ownSubmit(() => form.post(route('tenant.invoices.transition', invoice.id), { preserveScroll: true, onSuccess: () => { toast.success('Status tagihan diperbarui.'); onClose(); }, onError: errors => setError(errors.revision ?? errors.action ?? Object.values(errors)[0]), onNetworkError: () => { setError('Koneksi terputus. Muat ulang rincian untuk memeriksa hasil sebelum mencoba kembali.'); return false; } }));
    return <NusaFormSheet presentation="dialog" mode="edit" open onOpenChange={open => { if (!open) onClose(); }} title={title} description={`${invoice.number} · ${invoice.customer_name}`} onSubmit={submit} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={error} submitLabel={action === 'publish' ? 'Ya, terbitkan tagihan' : 'Ya, batalkan tagihan'}>
        <p className="settings-preview">{action === 'publish' ? 'Rincian dan harga tetap mengikuti draf yang diperiksa, termasuk tanggal dan pengaturan tersalin.' : 'Pembatalan tetap menyimpan riwayat. Periode layanan ini tidak akan dibuat ulang otomatis. Tagihan dengan pembayaran terkonfirmasi tidak dapat dibatalkan.'}</p>
        <NusaFormField id="invoice-reason" label="Alasan" required error={form.errors.reason} description="Isi 5–500 karakter tanpa kata sandi atau kredensial.">{control => <textarea {...control} className="catalog-textarea" name="reason" rows={4} minLength={5} maxLength={500} value={form.data.reason} onChange={e => form.setData('reason', e.target.value)} />}</NusaFormField>
    </NusaFormSheet>;
}
