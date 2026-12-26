import { useForm, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import NusaFormField from '../../../Components/NusaFormField';
import type { FoundationPageProps } from '../../../Types';
import type { Profile } from './ConnectionTypes';

export default function TunnelProvisionDialog({ profile, onClose }: { profile: Profile; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const options = profile.tunnel?.options ?? [];
    const form = useForm({ revision: profile.revision, gateway_key: options.find(o => o.key === profile.tunnel?.gateway_key)?.key ?? options[0]?.key ?? '', peer_id: profile.tunnel?.peer_id ?? '', username: '', password: '' });
    return <NusaFormSheet open presentation="dialog" mode="edit" title="Siapkan akses Secure Tunnel" description="Gunakan akun MikroTik khusus dengan izin read dan api saja." onOpenChange={open => { if (!open) onClose(); }} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={Object.values(form.errors)[0]} submitLabel="Simpan penyiapan" submitDisabled={!form.data.gateway_key || !form.data.username || !form.data.password} onSubmit={() => form.post(route('platform.network-connections.tunnel', profile.id), { preserveScroll: true, onFinish: () => form.reset('username', 'password'), onSuccess: () => { toast.success('Penyiapan tersimpan. Tinjau daftar periksa, lalu jalankan verifikasi.'); onClose(); } })}>
        <p>Peer <strong>{form.data.peer_id}</strong>. Target dan sertifikat berasal dari penetapan pusat. Penyimpanan ini belum mengaktifkan koneksi. Perubahan membatalkan verifikasi sebelumnya.</p>
        <NusaFormField id="tunnel-gateway" label="Gateway yang ditetapkan" required error={form.errors.gateway_key}>{c => <select {...c} value={form.data.gateway_key} onChange={e => form.setData('gateway_key', e.target.value)}><option value="">Pilih gateway</option>{options.map(o => <option key={o.key} value={o.key}>{o.name}</option>)}</select>}</NusaFormField>
        <NusaFormField id="tunnel-username" label="Nama akun baca MikroTik" required error={form.errors.username}>{c => <input {...c} autoComplete="off" maxLength={128} value={form.data.username} onChange={e => form.setData('username', e.target.value)} />}</NusaFormField>
        <NusaFormField id="tunnel-password" label="Kata sandi akun baca" required error={form.errors.password}>{c => <input {...c} type="password" autoComplete="new-password" maxLength={512} value={form.data.password} onChange={e => form.setData('password', e.target.value)} />}</NusaFormField>
        <p className="field-description">Kredensial disimpan terenkripsi dan tidak ditampilkan kembali. Jika ada kesalahan, masukkan ulang kredensial.</p>
    </NusaFormSheet>;
}
