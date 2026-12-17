import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import type { Customer } from './CustomerTypes';

export default function CustomerEditor({ customer, onClose }: { customer: Customer | null; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ number: customer?.customer_number ?? '', name: customer?.name ?? '', phone: customer?.phone ?? '', notes: customer?.notes ?? '', status: customer?.status ?? 'ACTIVE', revision: customer?.revision ?? 1 });
    const [error, setError] = useState('');
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    const submit = () => {
        setError('');
        form.transform(({ revision, ...data }) => customer ? { ...data, revision } : data);
        const options = { preserveScroll: true, onSuccess: () => { toast.success(customer ? 'Pelanggan diperbarui.' : 'Pelanggan dibuat.'); onClose(); }, onError: (errors: Record<string, string>) => setError(errors.revision ?? errors.form ?? Object.values(errors)[0] ?? 'Periksa isian pelanggan.'), onNetworkError: () => { setError('Koneksi terputus. Muat ulang data sebelum mencoba kembali.'); return false; } };
        ownSubmit(() => customer ? form.put(route('tenant.customers.update', customer.id), options) : form.post(route('tenant.customers.store'), options));
    };
    return <NusaFormSheet presentation="dialog" mode={customer ? 'edit' : 'create'} open onOpenChange={open => { if (!open) onClose(); }} title={customer ? `Ubah ${customer.name}` : 'Tambah pelanggan'} description="Data hanya untuk operator aktif. Pengarsipan tidak memutus router dan ditolak bila masih ada layanan yang belum diakhiri." onSubmit={submit} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={error} submitLabel={customer ? 'Simpan pelanggan' : 'Buat pelanggan'}>
        <NusaFormField id="customer-number" label="Nomor pelanggan" required error={form.errors.number} description="Unik pada operator ini, termasuk nomor pelanggan yang dihapus. Gunakan huruf, angka, titik, garis bawah atau tanda hubung.">{control => <input {...control} name="number" maxLength={40} value={form.data.number} onChange={e => form.setData('number', e.target.value)} />}</NusaFormField>
        <NusaFormField id="customer-name" label="Nama pelanggan" required error={form.errors.name}>{control => <input {...control} name="name" maxLength={120} value={form.data.name} onChange={e => form.setData('name', e.target.value)} />}</NusaFormField>
        <NusaFormField id="customer-phone" label="Telepon" required error={form.errors.phone}>{control => <input {...control} name="phone" type="tel" maxLength={30} value={form.data.phone} onChange={e => form.setData('phone', e.target.value)} />}</NusaFormField>
        <NusaFormField id="customer-notes" label="Catatan" error={form.errors.notes} description="Jangan masukkan kata sandi atau kredensial perangkat.">{control => <textarea {...control} className="operator-settings-textarea" name="notes" maxLength={2000} rows={3} value={form.data.notes} onChange={e => form.setData('notes', e.target.value)} />}</NusaFormField>
        <NusaFormField id="customer-status" label="Status" required error={form.errors.status}>{control => <select {...control} name="status" value={form.data.status} onChange={e => form.setData('status', e.target.value as Customer['status'])}><option value="ACTIVE">Aktif</option><option value="ARCHIVED">Diarsipkan</option></select>}</NusaFormField>
    </NusaFormSheet>;
}
