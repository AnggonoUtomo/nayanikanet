import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, useForm, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaConfirmDialog from '../../../Components/NusaConfirmDialog';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import CustomerEditor from './CustomerEditor';
import CustomerAccessPanel, { type CustomerAccessInfo } from './CustomerAccessPanel';
import LocationPanel, { type ServiceLocation } from './LocationPanel';
import SubscriptionPanel from '../Subscriptions/SubscriptionPanel';
import type { Subscription, SubscriptionOptions } from '../Subscriptions/SubscriptionTypes';
import { customerStatus, type Customer, type Operator } from './CustomerTypes';

export default function Show({ operator, customer, locations = [], subscriptions = [], subscriptionOptions = null, customerAccess = null }: { operator: Operator; customer: Customer; locations?: ServiceLocation[]; subscriptions?: Subscription[]; subscriptionOptions?: SubscriptionOptions | null; customerAccess?: CustomerAccessInfo | null }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [editing, setEditing] = useState(false), [confirm, setConfirm] = useState<'archive' | 'delete' | null>(null);
    const fallback = useRef<HTMLAnchorElement>(null);
    const form = useForm({ revision: customer.revision, confirmation: true });
    const submit = () => {
        const options = { preserveScroll: true, onSuccess: () => { setConfirm(null); toast.success(confirm === 'delete' ? 'Pelanggan dihapus dari daftar; riwayat tetap disimpan.' : 'Pelanggan diarsipkan.'); }, onNetworkError: () => { toast.error('Koneksi terputus. Muat ulang pelanggan untuk memeriksa hasil.'); return false; } };
        form.transform(() => confirm === 'delete' ? { revision: customer.revision, confirmation: true } : { number: customer.customer_number, name: customer.name, phone: customer.phone, notes: customer.notes ?? '', status: 'ARCHIVED', revision: customer.revision });
        if (confirm === 'delete') form.delete(route('tenant.customers.destroy', customer.id), options);
        else form.put(route('tenant.customers.update', customer.id), options);
    };
    return <ApplicationLayout title="Rincian pelanggan"><Head title={customer.name} />
        <NusaPageHeader title={customer.name} icon="users" eyebrow="NUSANET / PELANGGAN" description={`${operator.name} · ${customer.customer_number}`} actions={<><NusaPermissionGuard permission="tenant.customers.update"><button className="primary-button" onClick={() => setEditing(true)}>Ubah pelanggan</button>{customer.status === 'ACTIVE' && <button className="secondary-button" onClick={() => { form.clearErrors(); setConfirm('archive'); }}>Arsipkan</button>}</NusaPermissionGuard><NusaPermissionGuard permission="tenant.customers.delete"><button className="secondary-button danger-text" onClick={() => { form.clearErrors(); setConfirm('delete'); }}>Hapus pelanggan</button></NusaPermissionGuard></>} />
        <NusaPermissionLink permission="tenant.customers.view" ref={fallback} className="text-button" href={route('tenant.customers.index')}>Kembali ke pelanggan</NusaPermissionLink>
        <section className="shell-card settings-editor"><h2>Identitas pelanggan</h2><NusaStatusBadge tone={customer.status === 'ACTIVE' ? 'success' : 'neutral'}>{customerStatus(customer.status)}</NusaStatusBadge><dl className="settings-fields"><div><dt>Nomor pelanggan</dt><dd>{customer.customer_number}</dd></div><div><dt>Nama</dt><dd>{customer.name}</dd></div><div><dt>Telepon</dt><dd>{customer.phone}</dd></div><div><dt>Catatan</dt><dd className="customer-notes">{customer.notes || 'Belum ada catatan.'}</dd></div></dl></section>
        <LocationPanel customer={customer} locations={locations} />
        <CustomerAccessPanel access={customerAccess} customer={customer} operator={operator} />
        <SubscriptionPanel customer={customer} subscriptions={subscriptions} options={subscriptionOptions} />
        <section className="settings-preview"><strong>Penagihan dan jaringan</strong><p>Pembayaran tidak mengubah jaringan secara otomatis. Periksa pemetaan dan riwayat sebelum meminta penghentian atau pemulihan.</p><NusaPermissionLink permission="tenant.network-jobs.view" href={route('tenant.network-jobs.index', { customer: customer.id })}>Periksa layanan dan operasi jaringan</NusaPermissionLink></section>
        <NusaPermissionGuard permission="tenant.customers.update">{editing && <CustomerEditor key={customer.revision} customer={customer} onClose={() => setEditing(false)} />}</NusaPermissionGuard>
        <NusaPermissionGuard permission={confirm === 'delete' ? 'tenant.customers.delete' : 'tenant.customers.update'}><NusaConfirmDialog open={confirm !== null} onOpenChange={open => { if (!open) setConfirm(null); }} title={confirm === 'delete' ? 'Hapus pelanggan?' : 'Arsipkan pelanggan?'} description={`${customer.customer_number} · ${customer.name}. ${confirm === 'delete' ? 'Data tidak dihapus fisik dan nomornya tetap dicadangkan. Pelanggan dengan riwayat layanan/lokasi/tagihan tidak dapat dihapus.' : 'Pelanggan dengan layanan yang belum diakhiri tidak dapat diarsipkan. Tindakan ini tidak memutus router.'}`} confirmLabel={confirm === 'delete' ? 'Ya, hapus pelanggan' : 'Ya, arsipkan'} severity={confirm === 'delete' ? 'danger' : 'warning'} pending={form.processing} error={Object.values(form.errors)[0]} onConfirm={submit} fallbackFocusRef={fallback} /></NusaPermissionGuard>
    </ApplicationLayout>;
}
