import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import { statusLabel, transitionLabel, type Status, type Subscription } from './SubscriptionTypes';

export default function SubscriptionStatusDialog({ subscription, target, onClose }: { subscription: Subscription; target: Status; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ revision: subscription.revision, status: target, reason: '' });
    const [error, setError] = useState('');
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    const submit = () => {
        setError('');
        ownSubmit(() => form.post(route('tenant.subscriptions.status', subscription.id), { preserveScroll: true, onSuccess: () => { toast.success(`Status bisnis: ${statusLabel(target)}. Router tidak diubah.`); onClose(); }, onError: (errors: Record<string, string>) => setError(errors.revision ?? errors.status ?? Object.values(errors)[0]), onNetworkError: () => { setError('Koneksi terputus. Muat ulang rincian untuk mengetahui hasil sebelum mencoba kembali.'); return false; } }));
    };
    return <NusaFormSheet presentation="dialog" mode="edit" open onOpenChange={open => { if (!open) onClose(); }} title={transitionLabel(target, subscription.status)} description={`${subscription.number} · ${subscription.customer_name}`} onSubmit={submit} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={error} submitLabel={`Ya, ${transitionLabel(target, subscription.status).toLowerCase()}`}>
        <p className="settings-preview">Status bisnis akan berubah dari {statusLabel(subscription.status)} menjadi {statusLabel(target)}. Tindakan ini tidak mengubah akun/sesi router, tidak membuat tagihan dan tidak mencatat pembayaran.</p>
        {target === 'TERMINATED' && <p role="note">Layanan yang diakhiri tidak dapat dibuka kembali. Buat layanan baru bila pelanggan berlangganan kembali.</p>}
        <NusaFormField id="subscription-reason" label="Alasan perubahan" required error={form.errors.reason} description="Isi 5–500 karakter. Jangan memasukkan kata sandi atau kredensial perangkat.">{control => <textarea {...control} name="reason" className="catalog-textarea" minLength={5} maxLength={500} rows={4} value={form.data.reason} onChange={e => form.setData('reason', e.target.value)} />}</NusaFormField>
    </NusaFormSheet>;
}
