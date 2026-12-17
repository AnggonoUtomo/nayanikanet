import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import { rupiah, type ServiceCustomer, type Subscription, type SubscriptionOptions } from './SubscriptionTypes';

export default function SubscriptionEditor({ customer, subscription, options, onClose }: { customer: ServiceCustomer; subscription: Subscription | null; options: SubscriptionOptions; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [requestKey] = useState(options.request_key);
    const form = useForm({ customer_id: customer.id, location_id: subscription?.location_id ?? '', package_id: subscription?.package_id ?? '', billing_start_at: subscription?.billing_start_at.slice(0, 7) ?? '', revision: subscription?.revision ?? 1, request_key: requestKey });
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    const [error, setError] = useState('');
    const selected = options.packages.find(item => item.id === form.data.package_id);
    const price = subscription?.package_id === selected?.id ? subscription?.monthly_price : selected?.monthly_price;
    const submit = () => {
        setError('');
        form.transform(({ revision, request_key, customer_id, ...data }) => ({ ...data, billing_start_at: `${data.billing_start_at}-01`, ...(subscription ? { revision } : { customer_id, request_key }) }));
        const visit = { preserveScroll: true, onSuccess: () => { toast.success(subscription ? 'Data awal layanan diperbarui.' : 'Layanan dibuat dengan status Tertunda.'); onClose(); }, onError: (errors: Record<string, string>) => setError(errors.revision ?? errors.form ?? Object.values(errors)[0]), onNetworkError: () => { setError('Koneksi terputus. Coba simpan lagi dengan kunci permintaan yang sama; pelanggan dan layanan tidak digandakan.'); return false; } };
        ownSubmit(() => subscription ? form.put(route('tenant.subscriptions.update', subscription.id), visit) : form.post(route('tenant.subscriptions.store'), visit));
    };
    return <NusaFormSheet presentation="dialog" mode={subscription ? 'edit' : 'create'} open onOpenChange={open => { if (!open) onClose(); }} title={subscription ? 'Perbaiki data awal layanan' : 'Tambah langganan'} description={`${customer.customer_number} · ${customer.name}. Pencatatan ini tidak membuat tagihan atau mengubah router.`} onSubmit={submit} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={error} submitLabel={subscription ? 'Simpan data awal' : 'Buat layanan tertunda'} disabled={!options.locations.length || !options.packages.length}>
        {(!options.locations.length || !options.packages.length) && <p className="settings-preview">Catat lokasi pelanggan dan paket aktif terlebih dahulu, lalu buka kembali formulir.</p>}
        <NusaFormField id="subscription-location" label="Lokasi pemasangan" required error={form.errors.location_id}>{control => <select {...control} name="location_id" value={form.data.location_id} onChange={e => form.setData('location_id', e.target.value)}><option value="">Pilih lokasi pelanggan</option>{options.locations.map(location => <option key={location.id} value={location.id}>{location.address}</option>)}</select>}</NusaFormField>
        <NusaFormField id="subscription-package" label="Paket internet" required error={form.errors.package_id}>{control => <select {...control} name="package_id" value={form.data.package_id} onChange={e => form.setData('package_id', e.target.value)}><option value="">Pilih paket aktif</option>{options.packages.map(item => <option key={item.id} value={item.id}>{item.code} · {item.name}{!item.active ? ' (paket lama, nonaktif)' : ''}</option>)}</select>}</NusaFormField>
        {selected && <p className="settings-preview">{selected.speed_label}{typeof price === 'number' && <> · {rupiah(price)} per bulan</>}. {subscription?.package_id === selected.id ? 'Salinan harga lama dipertahankan.' : 'Harga paket disalin oleh server saat layanan disimpan.'}</p>}
        <NusaFormField id="subscription-billing-start" label="Bulan awal penagihan" required error={form.errors.billing_start_at} description="Siklus bulanan tetap mulai tanggal pertama bulan yang dipilih. Belum menerbitkan tagihan atau menghitung prorata.">{control => <input {...control} type="month" name="billing_start_at" min="2000-01" max="2099-12" value={form.data.billing_start_at} onChange={e => form.setData('billing_start_at', e.target.value)} />}</NusaFormField>
    </NusaFormSheet>;
}
