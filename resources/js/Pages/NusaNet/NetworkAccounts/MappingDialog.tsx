import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import { actionLabels, type MappingAction, type NetworkAccount, type SubscriptionOption } from './Types';

export default function MappingDialog({ account, action, subscriptions, requestKey, close }: { account: NetworkAccount; action: MappingAction; subscriptions: SubscriptionOption[]; requestKey: string; close: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const matching = action === 'match';
    const form = useForm<{ action: MappingAction; reason: string; request_key: string; router_id?: string; ppp_username?: string; subscription_id?: string; observation_id?: string | null; revision?: number | null }>({ action, reason: '', request_key: requestKey, ...(matching ? { router_id: account.router_id, ppp_username: account.ppp_username, subscription_id: '', observation_id: account.observation_id } : { revision: account.revision }) });
    const [error, setError] = useState('');
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    const selected = subscriptions.find(s => s.id === form.data.subscription_id);
    const submit = () => ownSubmit(() => {
        setError('');
        form.post(matching ? route('tenant.network-accounts.store') : route('tenant.network-accounts.transition', account.mapping_id!), {
            preserveScroll: true,
            onSuccess: () => { toast.success('Pemetaan tersimpan. Router tidak diubah.'); close(); },
            onError: errors => setError(Object.values(errors)[0]),
            onNetworkError: () => { setError('Koneksi terputus. Muat ulang halaman untuk memeriksa hasil sebelum mencoba kembali.'); return false; },
        });
    });
    return <NusaFormSheet open presentation="dialog" mode={matching ? 'create' : 'edit'} title={actionLabels[action]} description={`${account.router_name} / ${account.ppp_username}`} onOpenChange={open => { if (!open) close(); }} onSubmit={submit} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={error} submitLabel={actionLabels[action]} submitDisabled={form.data.reason.trim().length < 5 || (matching && !selected)}>
        <p className="settings-preview">{matching ? 'Periksa pelanggan, lokasi, dan langganan sebelum mencocokkan. Pemetaan memerlukan persetujuan Owner.' : action === 'approve' ? 'Persetujuan mengikat router, nama pengguna dan langganan ini. Hanya kondisi aktif/nonaktif akun (disabled) yang boleh diadopsi. Admin Jaringan menetapkan pengelolaan setelah disetujui.' : action === 'manage' ? 'Persetujuan Owner akan dipakai untuk menetapkan kepemilikan aplikasi atas kolom disabled. Tahap ini belum mengubah kondisi akun router.' : 'Kepemilikan aplikasi dilepas dan riwayat tetap tersimpan. Akun router tidak dihapus, diaktifkan atau dinonaktifkan.'}</p>
        {matching ? <>
            <NusaFormField id="mapping-subscription" label="Langganan pelanggan" required error={form.errors.subscription_id}>{control => <select {...control} value={form.data.subscription_id ?? ''} onChange={e => form.setData('subscription_id', e.target.value)}><option value="">Pilih langganan</option>{subscriptions.map(s => <option key={s.id} value={s.id}>{s.customer_number} - {s.customer_name} / {s.package_name} / LAY-{s.id}</option>)}</select>}</NusaFormField>
            {selected && <div className="settings-preview"><strong>{selected.customer_name}</strong><p>{selected.location_address}</p><p>{selected.package_name} / LAY-{selected.id}</p></div>}
            {!subscriptions.length && <p>Belum ada langganan yang memenuhi syarat. Minta Owner/Admin menyiapkan pelanggan dan langganan terlebih dahulu.</p>}
        </> : <dl className="settings-fields"><div><dt>Pelanggan</dt><dd>{account.customer_number} - {account.customer_name}</dd></div><div><dt>Langganan</dt><dd>LAY-{account.subscription_id}</dd></div><div><dt>Lokasi</dt><dd>{account.location_address}</dd></div><div><dt>Kolom yang diadopsi</dt><dd>Kondisi aktif/nonaktif akun (disabled)</dd></div></dl>}
        <NusaFormField id="mapping-reason" label="Alasan keputusan" description="Isi 5 sampai 500 karakter. Jangan masukkan kata sandi atau kredensial perangkat." required error={form.errors.reason}>{control => <textarea {...control} className="catalog-textarea" rows={4} minLength={5} maxLength={500} value={form.data.reason} onChange={e => form.setData('reason', e.target.value)} />}</NusaFormField>
    </NusaFormSheet>;
}
