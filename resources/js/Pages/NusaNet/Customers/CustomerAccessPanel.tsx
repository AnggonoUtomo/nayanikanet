import { formatDateTime } from '../../../Support/DisplayFormat';
import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import type { Customer, Operator } from './CustomerTypes';

export type CustomerAccessInfo = { exists: boolean; is_active: boolean; revision: number; password_changed_at: string | null; active_devices: number };
type Action = 'enable' | 'reset' | 'disable';
type DialogProps = { action: Action; access: CustomerAccessInfo; customer: Customer; operator: Operator; onClose: () => void };

export function CustomerAccessDialog({ action, access, customer, operator, onClose }: DialogProps) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ action, revision: access.revision, password: '', password_confirmation: '' });
    const [error, setError] = useState('');
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    const labels = { enable: 'Aktifkan akses Android', reset: 'Ganti kata sandi pelanggan', disable: 'Nonaktifkan akses Android' };
    const submit = () => {
        setError('');
        form.transform(data => action === 'disable' ? { action, revision: data.revision } : data);
        ownSubmit(() => form.post(route('tenant.customers.access', customer.id), {
            preserveScroll: true,
            onSuccess: () => { toast.success(action === 'disable' ? 'Akses dinonaktifkan dan semua perangkat keluar.' : 'Akses pelanggan diperbarui. Semua perangkat lama telah keluar.'); onClose(); },
            onError: errors => setError(errors.revision ?? Object.values(errors)[0] ?? 'Akses belum dapat diperbarui.'),
            onFinish: () => form.reset('password', 'password_confirmation'),
            onNetworkError: () => { setError('Koneksi terputus. Muat ulang rincian untuk memeriksa hasil sebelum mencoba lagi.'); return false; },
        }));
    };
    return <NusaFormSheet presentation="dialog" mode="edit" open onOpenChange={open => { if (!open) onClose(); }} title={labels[action]} description={`${customer.customer_number} · ${customer.name}. ${action === 'disable' ? 'Semua token perangkat pelanggan dicabut. Langganan dan tagihan tetap tersimpan.' : 'Gunakan kata sandi khusus aplikasi pelanggan. Semua token perangkat lama dicabut setelah disimpan.'}`} onSubmit={submit} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={error} submitLabel={labels[action]}>
        <p>Kode operator: <strong>{operator.code}</strong><br />Nomor pelanggan: <strong>{customer.customer_number}</strong></p>
        {action !== 'disable' && <>
            <NusaFormField id="customer-access-password" label="Kata sandi baru" required error={form.errors.password} description="Minimal 12 karakter, huruf besar, huruf kecil, dan angka. Sampaikan secara pribadi kepada pelanggan.">{control => <input {...control} name="password" type="password" autoComplete="new-password" maxLength={128} value={form.data.password} onChange={e => form.setData('password', e.target.value)} />}</NusaFormField>
            <NusaFormField id="customer-access-password-confirmation" label="Ulangi kata sandi baru" required error={form.errors.password_confirmation}>{control => <input {...control} name="password_confirmation" type="password" autoComplete="new-password" maxLength={128} value={form.data.password_confirmation} onChange={e => form.setData('password_confirmation', e.target.value)} />}</NusaFormField>
        </>}
    </NusaFormSheet>;
}

export default function CustomerAccessPanel({ access, customer, operator }: { access: CustomerAccessInfo | null; customer: Customer; operator: Operator }) {
    const [action, setAction] = useState<Action | null>(null);
    if (!access) return null;
    return <section className="shell-card settings-editor"><h2>Akses aplikasi pelanggan</h2>
        <NusaStatusBadge tone={access.is_active ? 'success' : 'neutral'}>{access.is_active ? 'Akses aktif' : access.exists ? 'Akses nonaktif' : 'Belum dibuat'}</NusaStatusBadge>
        <p>Pelanggan masuk memakai kode operator <strong>{operator.code}</strong> dan nomor pelanggan <strong>{customer.customer_number}</strong>. Akses hanya untuk melihat data miliknya sendiri.</p>
        <dl className="settings-fields"><div><dt>Perangkat dengan token berlaku</dt><dd>{access.active_devices}</dd></div><div><dt>Kata sandi terakhir diperbarui</dt><dd>{access.password_changed_at ? formatDateTime(access.password_changed_at) : 'Belum tersedia'}</dd></div></dl>
        <NusaPermissionGuard permission="tenant.customer-access.manage"><div className="page-actions">
            {!access.is_active && customer.status === 'ACTIVE' && <button type="button" className="primary-button" onClick={() => setAction('enable')}>Aktifkan akses Android</button>}
            {access.is_active && <><button type="button" className="secondary-button" onClick={() => setAction('reset')}>Ganti kata sandi pelanggan</button><button type="button" className="secondary-button danger-text" onClick={() => setAction('disable')}>Nonaktifkan akses Android</button></>}
        </div>{action && <CustomerAccessDialog key={`${action}-${access.revision}`} action={action} access={access} customer={customer} operator={operator} onClose={() => setAction(null)} />}</NusaPermissionGuard>
    </section>;
}
