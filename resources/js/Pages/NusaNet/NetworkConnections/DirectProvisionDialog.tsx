import { useForm, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import NusaFormField from '../../../Components/NusaFormField';
import type { FoundationPageProps } from '../../../Types';
import type { Profile } from './ConnectionTypes';

export default function DirectProvisionDialog({ profile, onClose }: { profile: Profile; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const options = profile.direct?.options ?? [];
    const initial = options.find(o => o.reader_key === profile.direct?.reader_key && o.target_key === profile.direct?.target_key) ?? options[0];
    const form = useForm({ revision: profile.revision, reader_key: initial?.reader_key ?? '', target_key: initial?.target_key ?? '', username: '', password: '' });
    return <NusaFormSheet open presentation="dialog" mode="edit" title="Siapkan akses Direct API-SSL" description="Akses langsung ke target publik yang ditetapkan pengelola server." onOpenChange={open => { if (!open) onClose(); }} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={Object.values(form.errors)[0]} submitLabel="Simpan penyiapan" submitDisabled={!form.data.reader_key || !form.data.target_key || !form.data.username || !form.data.password} onSubmit={() => form.post(route('platform.network-connections.direct', profile.id), { preserveScroll: true, onFinish: () => form.reset('username', 'password'), onSuccess: () => { toast.success('Akses tersimpan. Tinjau daftar periksa dan jalankan verifikasi.'); onClose(); } })}>
        <p>Host, IP tujuan, sertifikat dan daftar sumber ditetapkan pada server. Kredensial harus memakai akun khusus dengan izin <code>read,api</code>. Penyimpanan ini membatalkan bukti lama dan belum mengaktifkan profil.</p>
        <NusaFormField id="direct-target" label="Target yang disetujui" required error={form.errors.target_key}>{c => <select {...c} value={JSON.stringify([form.data.reader_key, form.data.target_key])} onChange={e => { const [reader_key, target_key] = JSON.parse(e.target.value) as [string, string]; form.setData(d => ({ ...d, reader_key, target_key })); }}><option value={'["",""]'}>Pilih target</option>{options.map(o => <option key={JSON.stringify([o.reader_key, o.target_key])} value={JSON.stringify([o.reader_key, o.target_key])}>{o.name}</option>)}</select>}</NusaFormField>
        <NusaFormField id="direct-username" label="Nama akun baca MikroTik" required error={form.errors.username}>{c => <input {...c} autoComplete="off" maxLength={128} value={form.data.username} onChange={e => form.setData('username', e.target.value)} />}</NusaFormField>
        <NusaFormField id="direct-password" label="Kata sandi akun baca" required error={form.errors.password}>{c => <input {...c} type="password" autoComplete="new-password" maxLength={512} value={form.data.password} onChange={e => form.setData('password', e.target.value)} />}</NusaFormField>
        <p className="field-description">Kredensial disimpan terenkripsi dan tidak ditampilkan kembali. Jika sumber akses, DNS atau sertifikat tidak sesuai, verifikasi tidak lulus.</p>
    </NusaFormSheet>;
}
