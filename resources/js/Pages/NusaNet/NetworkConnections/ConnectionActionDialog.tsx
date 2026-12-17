import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import { actions, checklistLabels, type Action, type Profile } from './ConnectionTypes';

export default function ConnectionActionDialog({ profile, action, platform, onClose }: { profile: Profile; action: Action; platform: boolean; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const labels = checklistLabels[profile.mode];
    const form = useForm({ action, revision: profile.revision, reason: '', request_key: profile.request_keys[action], ...(action === 'prepare' ? { checklist: Object.fromEntries(Object.keys(labels).map(key => [key, false])) } : {}) });
    const [error, setError] = useState('');
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    const submit = () => ownSubmit(() => form.post(route(`${platform ? 'platform' : 'tenant'}.network-connections.transition`, profile.id), { preserveScroll: true, onSuccess: onClose, onError: errors => setError(Object.values(errors)[0]), onNetworkError: () => { setError('Permintaan belum dapat diselesaikan. Periksa riwayat sebelum mengulangi dengan permintaan baru.'); return false; } }));
    return <NusaFormSheet presentation="dialog" mode="edit" open onOpenChange={open => { if (!open) onClose(); }} title={actions[action]} description={profile.name} onSubmit={submit} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={error} submitLabel={actions[action]}>
        <p className="settings-preview">{action === 'verify' ? 'Pemeriksaan hanya membaca. Jalur yang belum tersedia menghasilkan Belum diketahui dan tidak mengaktifkan profil.' : action === 'activate' ? 'Aktivasi memeriksa kembali bukti hanya baca yang sesuai profil dan masih berlaku.' : action === 'prepare' ? 'Centang peninjauan persyaratan. Daftar ini tidak menggantikan pembacaan koneksi yang terverifikasi.' : 'Tindakan dicatat bersama alasan dan versi profil. Pengajuan tidak mengubah router.'}</p>
        {action === 'prepare' && <fieldset className="settings-fields"><legend>Daftar periksa {profile.mode === 'local_connector' ? 'Local Connector' : profile.mode === 'secure_tunnel' ? 'Secure Tunnel' : 'Direct API-SSL'}</legend>{Object.entries(labels).map(([key, label]) => <label key={key} className="settings-toggle"><input type="checkbox" checked={form.data.checklist?.[key] ?? false} onChange={e => form.setData('checklist', { ...form.data.checklist, [key]: e.target.checked })} />{label}</label>)}</fieldset>}
        <NusaFormField id="connection-action-reason" label="Alasan / catatan pemeriksaan" required description="5–500 karakter. Jangan menulis kata sandi, token atau kunci privat." error={form.errors.reason}>{control => <textarea {...control} className="catalog-textarea" rows={4} minLength={5} maxLength={500} value={form.data.reason} onChange={e => form.setData('reason', e.target.value)} />}</NusaFormField>
    </NusaFormSheet>;
}
