import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';

export type InternetPackage = { id: string; code: string; name: string; speed_label: string; monthly_price: number; active: boolean; description: string | null; revision: number; in_use: boolean };
export const rupiah = (value: number) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);

export default function PackageEditor({ item, onClose }: { item: InternetPackage | null; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ code: item?.code ?? '', name: item?.name ?? '', speed_label: item?.speed_label ?? '', monthly_price: item ? String(item.monthly_price) : '', active: item?.active ?? true, description: item?.description ?? '', revision: item?.revision ?? 1 });
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    const [error, setError] = useState('');
    const submit = () => {
        setError('');
        form.transform(({ revision, ...data }) => item ? { ...data, revision } : data);
        const options = { preserveScroll: true, onSuccess: () => { toast.success(item ? 'Paket diperbarui.' : 'Paket dibuat.'); onClose(); }, onError: (errors: Record<string, string>) => setError(errors.revision ?? errors.form ?? Object.values(errors)[0]), onNetworkError: () => { setError('Koneksi terputus. Muat ulang sebelum mencoba kembali.'); return false; } };
        ownSubmit(() => item ? form.put(route('tenant.packages.update', item.id), options) : form.post(route('tenant.packages.store'), options));
    };
    return <NusaFormSheet presentation="dialog" mode={item ? 'edit' : 'create'} open onOpenChange={open => { if (!open) onClose(); }} title={item ? `Ubah ${item.code}` : 'Tambah paket internet'} description="Harga bulanan dalam rupiah bulat. Perubahan paket tidak mengubah salinan tagihan yang sudah terbit atau konfigurasi router." onSubmit={submit} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={error} submitLabel="Simpan paket">
        {item?.in_use && <p className="settings-preview">Sedang digunakan layanan berjalan. Menonaktifkan paket hanya menutup pemilihan baru; layanan lama tetap tercatat.</p>}
        <NusaFormField id="package-code" label="Kode paket" required error={form.errors.code} description="Unik per operator. Gunakan huruf, angka, titik, garis bawah atau tanda hubung.">{control => <input {...control} name="code" maxLength={40} value={form.data.code} onChange={e => form.setData('code', e.target.value)} />}</NusaFormField>
        <NusaFormField id="package-name" label="Nama paket" required error={form.errors.name}>{control => <input {...control} name="name" maxLength={120} value={form.data.name} onChange={e => form.setData('name', e.target.value)} />}</NusaFormField>
        <NusaFormField id="package-speed" label="Label kecepatan" required error={form.errors.speed_label} description="Contoh: 20 Mbps. Label ini tidak mengatur atau menjamin kecepatan router.">{control => <input {...control} name="speed_label" maxLength={80} value={form.data.speed_label} onChange={e => form.setData('speed_label', e.target.value)} />}</NusaFormField>
        <NusaFormField id="package-price" label="Harga bulanan (Rp)" required error={form.errors.monthly_price} description="Isi angka tanpa titik, koma atau pecahan. Contoh: 150000.">{control => <input {...control} name="monthly_price" inputMode="numeric" pattern="[0-9]+" maxLength={12} value={form.data.monthly_price} onChange={e => form.setData('monthly_price', e.target.value)} />}</NusaFormField>
        <NusaFormField id="package-active" label="Status paket" required error={form.errors.active}>{control => <select {...control} name="active" value={form.data.active ? 'active' : 'inactive'} onChange={e => form.setData('active', e.target.value === 'active')}><option value="active">Aktif</option><option value="inactive">Nonaktif</option></select>}</NusaFormField>
        <NusaFormField id="package-description" label="Deskripsi" error={form.errors.description}>{control => <textarea {...control} className="catalog-textarea" name="description" rows={3} maxLength={2000} value={form.data.description} onChange={e => form.setData('description', e.target.value)} />}</NusaFormField>
    </NusaFormSheet>;
}
