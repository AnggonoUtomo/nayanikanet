import { formatMonth } from '../../../Support/DisplayFormat';
import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import type { Operator } from '../Customers/CustomerTypes';
import SubscriptionEditor from './SubscriptionEditor';
import SubscriptionStatusDialog from './SubscriptionStatusDialog';
import { rupiah, statusLabel, transitionLabel, type Status, type Subscription, type SubscriptionOptions } from './SubscriptionTypes';

export default function Show({ operator, subscription: service, options }: { operator: Operator; subscription: Subscription; options: SubscriptionOptions | null }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [editing, setEditing] = useState(false);
    const [target, setTarget] = useState<Status | null>(null);
    return <ApplicationLayout title="Rincian langganan"><Head title={`Langganan ${service.customer_name}`} />
        <NusaPageHeader title={`Langganan ${service.customer_name}`} eyebrow="NUSANET / LAYANAN" icon="layers" description={`${operator.name} · ${service.customer_number}`} actions={<>{service.status === 'PENDING' && options && <NusaPermissionGuard permission="tenant.subscriptions.update"><button className="secondary-button" onClick={() => setEditing(true)}>Perbaiki data awal</button></NusaPermissionGuard>}<NusaPermissionGuard permission="tenant.subscriptions.change_status">{service.transitions.map(status => <button key={status} className={`secondary-button ${status === 'TERMINATED' ? 'danger-text' : ''}`} onClick={() => setTarget(status)}>{transitionLabel(status, service.status)}</button>)}</NusaPermissionGuard></>} />
        <NusaPermissionLink permission="tenant.subscriptions.view" className="text-button" href={route('tenant.subscriptions.index')}>Kembali ke langganan</NusaPermissionLink>
        <section className="shell-card settings-editor"><h2>Identitas layanan</h2><NusaStatusBadge tone={service.status === 'ACTIVE' ? 'success' : 'neutral'}>{statusLabel(service.status)}</NusaStatusBadge><dl className="settings-fields">
            <div><dt>Nomor layanan</dt><dd className="subscription-number">{service.number}</dd></div><div><dt>Pelanggan</dt><dd>{service.customer_number} · {service.customer_name}</dd></div><div><dt>Lokasi pemasangan</dt><dd className="customer-notes">{service.location_address}</dd></div><div><dt>Paket tersalin</dt><dd>{service.package_code} · {service.package_name}</dd></div><div><dt>Label kecepatan</dt><dd>{service.speed_label}</dd></div><div><dt>Awal penagihan bulanan</dt><dd>{formatMonth(service.billing_start_at.slice(0, 10))} · tanggal pertama</dd></div>
            <NusaPermissionGuard permission="tenant.subscriptions.view_sensitive"><div><dt>Harga bulanan tersalin</dt><dd>{typeof service.monthly_price === 'number' ? rupiah(service.monthly_price) : '—'}</dd></div>{service.status_reason && <div><dt>Alasan perubahan terakhir</dt><dd className="customer-notes">{service.status_reason}</dd></div>}</NusaPermissionGuard>
        </dl></section>
        <section className="settings-preview"><h2>Jaringan dan penagihan</h2><p>Status bisnis berbeda dari kondisi akun router. Penghentian dan pemulihan jaringan memerlukan keputusan manual pada pemetaan terkelola.</p><NusaPermissionLink permission="tenant.network-jobs.view" href={route('tenant.network-jobs.index', { subscription: service.id })}>Periksa atau kelola jaringan layanan ini</NusaPermissionLink></section>
        <NusaPermissionGuard permission="tenant.subscriptions.update">{editing && options && <SubscriptionEditor key={`${service.id}-${service.revision}`} customer={{ id: service.customer_id, name: service.customer_name, customer_number: service.customer_number }} subscription={service} options={options} onClose={() => setEditing(false)} />}</NusaPermissionGuard>
        <NusaPermissionGuard permission="tenant.subscriptions.change_status">{target && <SubscriptionStatusDialog key={`${service.id}-${service.revision}-${target}`} subscription={service} target={target} onClose={() => setTarget(null)} />}</NusaPermissionGuard>
    </ApplicationLayout>;
}
