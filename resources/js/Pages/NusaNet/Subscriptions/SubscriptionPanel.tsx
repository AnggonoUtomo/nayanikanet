import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { FoundationPageProps } from '../../../Types';
import type { Customer } from '../Customers/CustomerTypes';
import SubscriptionEditor from './SubscriptionEditor';
import { statusLabel, type Subscription, type SubscriptionOptions } from './SubscriptionTypes';

export default function SubscriptionPanel({ customer, subscriptions, options }: { customer: Customer; subscriptions: Subscription[]; options: SubscriptionOptions | null }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [creating, setCreating] = useState(false);
    return <NusaPermissionGuard permission="tenant.subscriptions.view"><section className="shell-card settings-editor">
        <div className="catalog-section-header"><div><h2>Langganan pelanggan</h2><p>Satu pelanggan dan lokasi dapat mempunyai beberapa layanan.</p></div>{customer.status === 'ACTIVE' && options && <NusaPermissionGuard permission="tenant.subscriptions.create"><button className="primary-button" onClick={() => setCreating(true)}>Tambah langganan</button></NusaPermissionGuard>}</div>
        {subscriptions.length === 0 ? <p>Belum ada langganan. Catat lokasi dan paket aktif, lalu buat layanan tertunda.</p> : <div className="catalog-location-list">{subscriptions.map(service => <article className="catalog-location" key={service.id}><div><NusaPermissionLink permission="tenant.subscriptions.view" fallback={service.number} className="table-link subscription-number" href={route('tenant.subscriptions.show', service.id)}>{service.number}</NusaPermissionLink><p>{service.package_name} · {service.speed_label}</p><p className="customer-notes">{service.location_address}</p></div><NusaStatusBadge tone={service.status === 'ACTIVE' ? 'success' : 'neutral'}>{statusLabel(service.status)}</NusaStatusBadge></article>)}</div>}
        <p className="field-description">Status bisnis terpisah dari jaringan. Pengaktifan, penangguhan atau pengakhiran di sini tidak mengubah router.</p>
        <NusaPermissionGuard permission="tenant.subscriptions.create">{creating && options && <SubscriptionEditor customer={customer} subscription={null} options={options} onClose={() => setCreating(false)} />}</NusaPermissionGuard>
    </section></NusaPermissionGuard>;
}
