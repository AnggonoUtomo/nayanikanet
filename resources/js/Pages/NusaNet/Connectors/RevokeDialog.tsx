import { useForm, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import NusaFormField from '../../../Components/NusaFormField';
import type { FoundationPageProps } from '../../../Types';

export default function RevokeDialog({ target, platform, requestKey, onClose }: { target: { id: string; name: string; revision: number; type: 'tokens' | 'installations' }; platform: boolean; requestKey: string; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ revision: target.revision, reason: '', request_key: requestKey });
    return <NusaFormSheet open presentation="dialog" mode="edit" title={target.type === 'tokens' ? 'Cabut token pemasangan' : 'Cabut akses instalasi'} description={target.name} onOpenChange={open => { if (!open) onClose(); }} onSubmit={() => form.post(route(`${platform ? 'platform' : 'tenant'}.connectors.revoke`, { type: target.type, id: target.id }), { preserveScroll: true, onSuccess: onClose })} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={Object.values(form.errors)[0]} submitLabel="Cabut akses" submitDisabled={form.data.reason.trim().length < 5}><p className="settings-preview">Akses yang dicabut tidak dapat digunakan kembali. Pembayaran dan konfigurasi router tetap menjadi catatan terpisah.</p><NusaFormField id="connector-revoke-reason" label="Alasan pencabutan" required error={form.errors.reason}>{control => <textarea {...control} className="catalog-textarea" minLength={5} maxLength={500} value={form.data.reason} onChange={e => form.setData('reason', e.target.value)} />}</NusaFormField></NusaFormSheet>;
}
