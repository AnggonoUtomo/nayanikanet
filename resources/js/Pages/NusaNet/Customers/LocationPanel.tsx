import { useForm, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaConfirmDialog from '../../../Components/NusaConfirmDialog';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import type { Customer } from './CustomerTypes';

export type ServiceLocation = { id: string; address: string; notes: string | null; revision: number };

export default function LocationPanel({ customer, locations }: { customer: Customer; locations: ServiceLocation[] }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [editor, setEditor] = useState<ServiceLocation | 'new' | null>(null);
    const [removing, setRemoving] = useState<ServiceLocation | null>(null);
    const fallback = useRef<HTMLHeadingElement>(null);
    const form = useForm({ revision: 1, confirmation: true });
    const remove = () => {
        if (!removing) return;
        form.transform(() => ({ revision: removing.revision, confirmation: true }));
        form.delete(route('tenant.customers.locations.destroy', [customer.id, removing.id]), { preserveScroll: true, onSuccess: () => { setRemoving(null); toast.success('Lokasi dihapus dari daftar.'); }, onNetworkError: () => { toast.error('Koneksi terputus. Muat ulang untuk memeriksa hasil.'); return false; } });
    };
    return <NusaPermissionGuard permission="tenant.locations.view"><section className="shell-card settings-editor customer-locations">
        <div className="catalog-section-header"><div><h2 ref={fallback} tabIndex={-1}>Lokasi pemasangan</h2><p>Satu pelanggan dapat mempunyai beberapa lokasi.</p></div>{customer.status === 'ACTIVE' && <NusaPermissionGuard permission="tenant.locations.create"><button className="primary-button" onClick={() => setEditor('new')}>Tambah lokasi</button></NusaPermissionGuard>}</div>
        {customer.status !== 'ACTIVE' && <p className="settings-preview">Aktifkan pelanggan untuk menambah atau mengubah lokasi.</p>}
        {locations.length === 0 ? <p>Belum ada lokasi. Tambahkan alamat pemasangan pertama pelanggan ini.</p> : <div className="catalog-location-list">{locations.map((location, index) => <article key={location.id} className="catalog-location"><div><h3>Lokasi {index + 1}</h3><p className="customer-notes">{location.address}</p><p className="customer-notes muted-text">{location.notes || 'Belum ada catatan lokasi.'}</p></div><div className="catalog-actions">{customer.status === 'ACTIVE' && <NusaPermissionGuard permission="tenant.locations.update"><button className="secondary-button" aria-label={`Ubah lokasi ${index + 1}`} onClick={() => setEditor(location)}>Ubah</button></NusaPermissionGuard>}<NusaPermissionGuard permission="tenant.locations.delete"><button className="secondary-button danger-text" aria-label={`Hapus lokasi ${index + 1}`} onClick={() => { form.clearErrors(); setRemoving(location); }}>Hapus</button></NusaPermissionGuard></div></article>)}</div>}
        <NusaPermissionGuard permission={editor === 'new' ? 'tenant.locations.create' : 'tenant.locations.update'}>{editor && <LocationEditor key={editor === 'new' ? 'new' : `${editor.id}-${editor.revision}`} customer={customer} location={editor === 'new' ? null : editor} onClose={() => setEditor(null)} />}</NusaPermissionGuard>
        <NusaPermissionGuard permission="tenant.locations.delete"><NusaConfirmDialog open={removing !== null} onOpenChange={open => { if (!open) setRemoving(null); }} title="Hapus lokasi?" description="Lokasi akan disembunyikan dari daftar. Lokasi yang mempunyai riwayat layanan tidak dapat dihapus." confirmLabel="Ya, hapus lokasi" severity="danger" pending={form.processing} error={Object.values(form.errors)[0]} onConfirm={remove} fallbackFocusRef={fallback} /></NusaPermissionGuard>
    </section></NusaPermissionGuard>;
}

function LocationEditor({ customer, location, onClose }: { customer: Customer; location: ServiceLocation | null; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ address: location?.address ?? '', notes: location?.notes ?? '', revision: location?.revision ?? 1 });
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    const [error, setError] = useState('');
    const submit = () => {
        setError('');
        form.transform(({ revision, ...data }) => location ? { ...data, revision } : data);
        const options = { preserveScroll: true, onSuccess: () => { toast.success(location ? 'Lokasi diperbarui.' : 'Lokasi ditambahkan.'); onClose(); }, onError: (errors: Record<string, string>) => setError(errors.revision ?? errors.form ?? Object.values(errors)[0]), onNetworkError: () => { setError('Koneksi terputus. Muat ulang sebelum mencoba kembali.'); return false; } };
        ownSubmit(() => location ? form.put(route('tenant.customers.locations.update', [customer.id, location.id]), options) : form.post(route('tenant.customers.locations.store', customer.id), options));
    };
    return <NusaFormSheet presentation="dialog" mode={location ? 'edit' : 'create'} open onOpenChange={open => { if (!open) onClose(); }} title={location ? 'Ubah lokasi pemasangan' : 'Tambah lokasi pemasangan'} description={`${customer.customer_number} · ${customer.name}. Alamat ini tidak membuat layanan atau mengubah router.`} onSubmit={submit} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={error} submitLabel="Simpan lokasi">
        <NusaFormField id="location-address" label="Alamat pemasangan" required error={form.errors.address}>{control => <textarea {...control} className="catalog-textarea" name="address" maxLength={2000} rows={4} value={form.data.address} onChange={e => form.setData('address', e.target.value)} />}</NusaFormField>
        <NusaFormField id="location-notes" label="Catatan lokasi" error={form.errors.notes} description="Contoh: petunjuk masuk atau patokan alamat. Jangan memasukkan kredensial perangkat.">{control => <textarea {...control} className="catalog-textarea" name="notes" maxLength={2000} rows={3} value={form.data.notes} onChange={e => form.setData('notes', e.target.value)} />}</NusaFormField>
    </NusaFormSheet>;
}
