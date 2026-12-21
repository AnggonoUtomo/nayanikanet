import { formatDateTime } from '../../../Support/DisplayFormat';
import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import NusaFormField from '../../../Components/NusaFormField';
import type { FoundationPageProps } from '../../../Types';
import type { Profile } from './Types';

type Issued = { token: string | null; expires_at?: string; operator_id?: string; network_connection_id?: string; replayed?: boolean };
export default function TokenDialog({ profiles, platform, requestKey, onClose }: { profiles: Profile[]; platform: boolean; requestKey: string; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [profileId, setProfileId] = useState(profiles[0]?.id ?? '');
    const [name, setName] = useState(''); const [reason, setReason] = useState('');
    const [secret, setSecret] = useState<Issued | null>(null); const [visible, setVisible] = useState(false);
    const [pending, setPending] = useState(false); const [error, setError] = useState('');
    const request = useRef<AbortController | null>(null);
    useEffect(() => { const off = router.on('before', () => { setSecret(null); setVisible(false); }); return () => { off(); request.current?.abort(); }; }, []);
    const close = () => { setSecret(null); setVisible(false); onClose(); router.reload(); };
    const submit = async () => {
        const p = profiles.find(p => p.id === profileId); if (!p) return;
        setPending(true); setError(''); request.current = new AbortController();
        try {
            const csrf = document.cookie.split('; ').find(row => row.startsWith('XSRF-TOKEN='))?.slice('XSRF-TOKEN='.length) ?? '';
            const res = await fetch(route(`${platform ? 'platform' : 'tenant'}.connectors.issue`), { method: 'POST', credentials: 'same-origin', cache: 'no-store', signal: request.current.signal, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': decodeURIComponent(csrf) }, body: JSON.stringify({ connection_id: p.id, operator_id: p.operator_id, revision: p.revision, name, reason, request_key: requestKey }) });
            if (!res.ok) { const body = await res.json(); setError(Object.values(body.errors ?? {}).flat().map(String)[0] ?? body.message ?? 'Permintaan ditolak. Periksa status pemasangan.'); return; }
            const issued: Issued = await res.json();
            if (!issued.token) { setError('Token permintaan ini sudah diterbitkan dan tidak dapat ditampilkan ulang. Tutup lalu minta token baru.'); return; }
            setSecret(issued); toast.success('Token diterbitkan. Berlaku sepuluh menit dan hanya sekali pakai.');
        } catch { if (!request.current?.signal.aborted) setError('Sambungan terputus atau respons tidak lengkap. Periksa status sebelum meminta token baru.'); }
        finally { setPending(false); }
    };
    return <NusaFormSheet open presentation="dialog" mode={secret ? 'view' : 'create'} title="Token pemasangan" description="Hanya profil Local Connector yang sudah disetujui pusat." onOpenChange={open => { if (!open) close(); }} onSubmit={submit} onDiscard={() => { setName(''); setReason(''); }} dirty={!secret && !!(name || reason)} pending={pending} submitDisabled={!profileId || name.trim().length < 2 || reason.trim().length < 5} error={error} submitLabel="Terbitkan token">
        {secret ? <><p className="settings-preview">Token tidak dapat dibuka ulang setelah popup ditutup. Jangan kirim lewat URL, laporan atau tangkapan layar. Token baru mencabut token lama yang belum dipakai.</p><dl className="settings-fields"><div><dt>Operator</dt><dd className="customer-notes">{secret.operator_id}</dd></div><div><dt>Profil</dt><dd className="customer-notes">{secret.network_connection_id}</dd></div><div><dt>Berlaku sampai</dt><dd>{formatDateTime(secret.expires_at)}</dd></div></dl><NusaFormField id="pairing-secret" label="Token sekali pakai">{control => <input {...control} type={visible ? 'text' : 'password'} readOnly autoComplete="off" value={secret.token ?? ''} />}</NusaFormField><div className="form-actions"><button type="button" className="secondary-button" onClick={() => setVisible(v => !v)}>{visible ? 'Sembunyikan token' : 'Tampilkan token'}</button>{navigator.clipboard && <button type="button" className="secondary-button" onClick={async () => { try { await navigator.clipboard.writeText(secret.token ?? ''); toast.success('Token disalin.'); } catch { toast.error('Salin manual setelah menampilkan token.'); } }}>Salin token</button>}</div></> : <><NusaFormField id="connector-profile" label="Profil yang disetujui" required>{control => <select {...control} value={profileId} onChange={e => setProfileId(e.target.value)}><option value="">Pilih profil</option>{profiles.map(p => <option key={p.id} value={p.id}>{p.operator_name} · {p.name}</option>)}</select>}</NusaFormField>{!profiles.length && <p>Belum ada profil yang layak. Ajukan dan selesaikan persetujuan profil koneksi terlebih dahulu.</p>}<NusaFormField id="connector-name" label="Nama perangkat connector" required>{control => <input {...control} maxLength={100} value={name} onChange={e => setName(e.target.value)} />}</NusaFormField><NusaFormField id="connector-reason" label="Alasan pemasangan" required>{control => <textarea {...control} className="catalog-textarea" minLength={5} maxLength={500} value={reason} onChange={e => setReason(e.target.value)} />}</NusaFormField><p className="settings-preview">Token berlaku sepuluh menit. Instalasi sebelumnya harus dicabut sebelum memasang pengganti. Kredensial router tidak dimasukkan di cloud.</p></>}
    </NusaFormSheet>;
}
