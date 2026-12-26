import { useForm, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import NusaFormField from '../../../Components/NusaFormField';
import type { FoundationPageProps } from '../../../Types';

export type SwitchOption = { id: string; name: string; network_connection_id: string; connector_id: string | null; transport: string; peer_id?: string };
export default function ConnectionSwitchDialog({ device, options, requestKey, onClose }: { device: { id: string; name: string; revision: number; network_connection_id: string; reference: string }; options: SwitchOption[]; requestKey: string; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const targets = options.filter(o => o.network_connection_id !== device.network_connection_id);
    const initial = targets[0];
    const form = useForm({ revision: device.revision, network_connection_id: initial?.network_connection_id ?? '', connector_id: initial?.connector_id ?? null as string | null, reference: initial?.transport === 'local_connector' ? '' : device.reference, reason: '', request_key: requestKey });
    const selected = targets.find(o => o.network_connection_id === form.data.network_connection_id && o.connector_id === form.data.connector_id);
    return <NusaFormSheet open presentation="dialog" mode="create" title="Ajukan perpindahan koneksi" description={device.name} onOpenChange={open => { if (!open) onClose(); }} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={Object.values(form.errors)[0]} submitLabel="Baca dan ajukan" submitDisabled={!form.data.network_connection_id || !form.data.reference || form.data.reason.trim().length < 5} onSubmit={() => form.post(route('tenant.network-connections.switches.store', device.id), { preserveScroll: true, onSuccess: () => { toast.success('Permintaan disimpan. Koneksi lama tetap digunakan sampai pusat menyetujui hasil pembacaan.'); onClose(); } })}>
        <p>Tujuan harus aktif dan milik operator yang sama. Sistem membaca tujuan tanpa mengubah router, lalu membandingkan identitas dan data PPP. Peninjauan pusat diperlukan. Untuk kembali ke jalur sebelumnya, ajukan perpindahan baru ke jalur lama.</p>
        <NusaFormField id="switch-target" label="Jalur tujuan" required error={form.errors.network_connection_id}>{c => <select {...c} value={selected?.id ?? ''} onChange={e => { const o = targets.find(v => v.id === e.target.value); form.setData(d => ({ ...d, network_connection_id: o?.network_connection_id ?? '', connector_id: o?.connector_id ?? null, reference: o?.transport === 'local_connector' ? '' : device.reference })); }}><option value="">Pilih jalur aktif</option>{targets.map(o => <option key={o.id} value={o.id}>{o.name}</option>)}</select>}</NusaFormField>
        {selected?.transport === 'local_connector' && <NusaFormField id="switch-reference" label="Referensi kredensial pada connector tujuan" required error={form.errors.reference}>{c => <input {...c} maxLength={64} pattern="[a-z0-9][a-z0-9_-]*" autoComplete="off" value={form.data.reference} onChange={e => form.setData('reference', e.target.value)} />}</NusaFormField>}
        <NusaFormField id="switch-reason" label="Alasan perpindahan atau pemulihan" required error={form.errors.reason}>{c => <textarea {...c} minLength={5} maxLength={500} value={form.data.reason} onChange={e => form.setData('reason', e.target.value)} />}</NusaFormField>
    </NusaFormSheet>;
}
