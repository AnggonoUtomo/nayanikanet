import { useForm, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import { useState } from 'react';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import { operationLabels, type Account, type Operation } from './Types';

export default function OperationDialog({ account, operation, requestKey, close }: { account: Account; operation: Operation; requestKey: string; close: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [error, setError] = useState('');
    const form = useForm({ operation, reason: '', confirmed: false, request_key: requestKey });
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    return <NusaFormSheet open presentation="dialog" mode="edit" title={operationLabels[operation]} description={`${account.customer_number} / ${account.customer_name}`} dirty={form.isDirty} pending={form.processing} error={error} errors={form.errors} onDiscard={() => form.reset()} onOpenChange={open => { if (!open) close(); }} submitLabel={operationLabels[operation]} submitDisabled={form.data.reason.trim().length < 5 || !form.data.confirmed} onSubmit={() => ownSubmit(() => form.post(route('tenant.network-jobs.store', account.id), { preserveScroll: true, onSuccess: () => { toast.success('Permintaan dicatat. Periksa riwayat untuk hasil terverifikasi.'); close(); }, onError: errors => setError(Object.values(errors)[0]), onNetworkError: () => { setError('Koneksi terputus. Periksa riwayat sebelum mengirim keputusan baru.'); return false; } }))}>
        <dl className="settings-fields"><div><dt>Router / akun PPPoE</dt><dd>{account.router_name} / {account.ppp_username}</dd></div><div><dt>Lokasi</dt><dd>{account.location}</dd></div><div><dt>Penagihan</dt><dd>{account.billing.label}</dd></div></dl>
        <p className="settings-preview">{operation === 'SUSPEND' ? 'Akun pelanggan ini akan dinonaktifkan dan sesi PPPoE yang cocok akan diakhiri. Hasil harus dibaca ulang dari router.' : operation === 'RESTORE' ? 'Akun pelanggan ini akan diaktifkan kembali. Modem belum tentu langsung tersambung. Pembayaran tidak memulihkan jaringan secara otomatis.' : 'Hanya membaca akun dan sesi untuk mengetahui hasil sebelumnya. Tidak mengirim perubahan ke router.'}</p>
        {operation === 'RESTORE' && account.billing.state === 'NO_INVOICE' && <p role="note">Belum ada tagihan terbit. Jelaskan otorisasi pemulihan manual pada alasan.</p>}
        <NusaFormField id="network-reason" label="Alasan keputusan" required description="Isi 5–500 karakter. Jangan tulis kata sandi." error={form.errors.reason}>{control => <textarea {...control} className="catalog-textarea" rows={4} maxLength={500} value={form.data.reason} onChange={e => form.setData('reason', e.target.value)} />}</NusaFormField>
        <label className="checkbox-field"><input type="checkbox" checked={form.data.confirmed} onChange={e => form.setData('confirmed', e.target.checked)} /> Saya sudah memeriksa pelanggan, router, dan akun PPPoE yang dipilih.</label>
    </NusaFormSheet>;
}
