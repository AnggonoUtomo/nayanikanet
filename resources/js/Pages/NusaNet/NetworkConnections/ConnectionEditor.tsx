import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import { modes, type Mode, type Profile, type Requirements } from './ConnectionTypes';

export default function ConnectionEditor({ profile, mode = 'local_connector', requestKey, onClose }: { profile?: Profile; mode?: Mode; requestKey: string; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ name: profile?.name ?? '', mode: profile?.mode ?? mode, requirements: profile?.requirements ?? {} as Requirements, reason: '', request_key: requestKey, revision: profile?.revision ?? 1 });
    const [sources, setSources] = useState(profile?.requirements.source_cidrs?.join('\n') ?? '');
    const [error, setError] = useState('');
    const ownSubmit = useUnsavedChanges(form.isDirty || sources !== (profile?.requirements.source_cidrs?.join('\n') ?? ''), form.processing);
    const req = form.data.requirements;
    const setRequirement = (patch: Requirements) => form.setData('requirements', { ...req, ...patch });
    const submit = () => ownSubmit(() => {
        form.transform(data => {
            const requirements = data.mode === 'local_connector' ? {} : data.mode === 'secure_tunnel' ? { peer_identity: data.requirements.peer_identity ?? '' } : { host: data.requirements.host ?? '', port: data.requirements.port ?? 8729, source_cidrs: sources.split(/[\n,]+/).map(v => v.trim()).filter(Boolean) };
            return profile ? { ...data, action: 'update', requirements } : { name: data.name, mode: data.mode, requirements, request_key: data.request_key };
        });
        form.post(route(profile ? 'tenant.network-connections.transition' : 'tenant.network-connections.store', profile ? profile.id : undefined), { preserveScroll: true, onSuccess: onClose, onError: errors => setError(Object.values(errors)[0]), onNetworkError: () => { setError('Sambungan terputus. Ulangi pada popup yang sama atau periksa riwayat setelah muat ulang.'); return false; } });
    });
    return <NusaFormSheet presentation="dialog" mode={profile ? 'edit' : 'create'} open title={profile ? 'Ubah draf koneksi' : 'Buat draf koneksi'} description="Persyaratan profil bukan bukti koneksi aktif. Jangan masukkan kredensial." onOpenChange={open => { if (!open) onClose(); }} onSubmit={submit} onDiscard={() => { form.reset(); setSources(profile?.requirements.source_cidrs?.join('\n') ?? ''); }} dirty={form.isDirty || sources !== (profile?.requirements.source_cidrs?.join('\n') ?? '')} pending={form.processing} errors={form.errors} error={error} submitLabel="Simpan draf">
        <NusaFormField id="connection-name" label="Nama profil" required error={form.errors.name}>{control => <input {...control} name="name" maxLength={100} value={form.data.name} onChange={e => form.setData('name', e.target.value)} />}</NusaFormField>
        {profile ? <p>Mode: <strong>{modes[profile.mode]}</strong>. Mode tetap pada profil ini.</p> : <NusaFormField id="connection-mode" label="Mode koneksi" required>{control => <select {...control} value={form.data.mode} onChange={e => { form.setData('mode', e.target.value as Mode); form.setData('requirements', {}); }}>{Object.entries(modes).map(([value, label]) => <option key={value} value={value}>{label}{value === 'local_connector' ? ' (direkomendasikan)' : ''}</option>)}</select>}</NusaFormField>}
        {form.data.mode === 'local_connector' && <p className="settings-preview">Connector berada pada jaringan operator dan membuka koneksi keluar. Kredensial router hanya disimpan di perangkat lokal.</p>}
        {form.data.mode === 'secure_tunnel' && <NusaFormField id="connection-peer" label="Identitas peer tunnel" required description="Kode identitas, bukan private key. Huruf, angka, titik, garis bawah atau tanda hubung.">{control => <input {...control} value={req.peer_identity ?? ''} maxLength={100} onChange={e => setRequirement({ peer_identity: e.target.value })} />}</NusaFormField>}
        {form.data.mode === 'direct_api_ssl' && <><NusaFormField id="connection-host" label="Host API-SSL" required description="IP publik atau nama domain; tanpa https://, port, jalur atau kata sandi.">{control => <input {...control} value={req.host ?? ''} maxLength={253} onChange={e => setRequirement({ host: e.target.value })} />}</NusaFormField><NusaFormField id="connection-port" label="Port API-SSL" required>{control => <input {...control} type="number" min={1} max={65535} step={1} value={req.port ?? 8729} onChange={e => setRequirement({ port: e.target.value })} />}</NusaFormField><NusaFormField id="connection-sources" label="Sumber akses NusaNet yang diizinkan" required description="Satu IP/CIDR publik per baris, maksimal 16. IPv4 /24–32 atau IPv6 /64–128. Sumber terbuka ditolak.">{control => <textarea {...control} className="catalog-textarea" rows={4} value={sources} onChange={e => setSources(e.target.value)} />}</NusaFormField><p className="settings-preview">Verifikasi sertifikat TLS wajib aktif. Formulir ini tidak menerima kredensial router.</p></>}
        {profile && <NusaFormField id="connection-edit-reason" label="Alasan perubahan" required>{control => <textarea {...control} className="catalog-textarea" rows={3} minLength={5} maxLength={500} value={form.data.reason} onChange={e => form.setData('reason', e.target.value)} />}</NusaFormField>}
    </NusaFormSheet>;
}
