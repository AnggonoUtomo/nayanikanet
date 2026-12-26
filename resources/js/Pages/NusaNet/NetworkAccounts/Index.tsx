import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import type { FoundationPageProps } from '../../../Types';
import type { TablePayload } from '../../../Types/tables';
import { connectorTime } from '../Connectors/Types';
import MappingDialog from './MappingDialog';
import { actionLabels, type MappingAction, type NetworkAccount, type SubscriptionOption } from './Types';

const time = (value: string | null) => value ? connectorTime(value) : 'Belum ada';
export function MappingActions({ account, select }: { account: NetworkAccount; select: (action: MappingAction) => void }) {
    return <>{(Object.keys(actionLabels) as MappingAction[]).filter(action => account.can[action]).map(action => <NusaPermissionGuard key={action} permission={`tenant.network-accounts.${action}`}><button type="button" className="text-button" onClick={() => select(action)}>{actionLabels[action]}</button></NusaPermissionGuard>)}</>;
}

export default function Index({ table, subscriptions, requestKey }: { table: TablePayload<NetworkAccount>; subscriptions: SubscriptionOption[]; requestKey: string }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [detail, setDetail] = useState<NetworkAccount | null>(null);
    const [decision, setDecision] = useState<{ account: NetworkAccount; action: MappingAction } | null>(null);
    const customer = (row: NetworkAccount) => row.subscription_id ? <><NusaPermissionLink permission="tenant.subscriptions.view" href={route('tenant.subscriptions.show', row.subscription_id)} fallback={<span>{row.customer_name}</span>}>{row.customer_name}</NusaPermissionLink><p className="muted">{row.customer_number} / LAY-{row.subscription_id}</p></> : <span>Belum dicocokkan</span>;
    return <ApplicationLayout title="Akun PPPoE"><Head title="Akun PPPoE" />
        <NusaPageHeader title="Akun PPPoE" description="Cocokkan akun router dengan langganan dan tetapkan kepemilikan aplikasi." eyebrow="NUSANET / OPERATOR" icon="shield" />
        <section className="shell-card settings-editor"><h2>Pemetaan dengan persetujuan</h2><p>Admin Jaringan mencocokkan akun dan langganan, Owner menyetujui, lalu Admin Jaringan menetapkan pengelolaan. Kolom yang diadopsi hanya kondisi aktif/nonaktif akun (disabled). Tahap ini tidak mengirim perubahan ke router.</p><p>Daftar penemuan kosong berarti belum ada akun yang ditemukan. Pengamatan lama atau koneksi bermasalah harus diperbarui melalui halaman Router. Owner hanya melihat akun yang sudah dipetakan.</p><div className="form-actions"><button type="button" className="secondary-button" onClick={() => router.reload()}>Muat ulang pemetaan</button><NusaPermissionLink className="text-button" permission="tenant.routers.view" href={route('tenant.routers.index')}>Buka Router</NusaPermissionLink></div></section>
        <NusaDataTable table={table} title="Daftar akun dan pemetaan" result={null} tableExport={null} renderCell={(key, row) => key === 'ppp_username' ? <button type="button" className="text-button" onClick={() => setDetail(row)}>{row.ppp_username}{row.is_example ? ' (contoh)' : ''}</button> : key === 'customer_name' ? customer(row) : key === 'status' ? <><strong>{row.state_label}</strong>{row.issue && <p className="muted">{row.issue}</p>}</> : key === 'observed_at' ? time(row.observed_at) : key === 'profile' ? row.profile ?? 'Belum diketahui' : row.router_name} rowActions={row => <><button type="button" className="text-button" onClick={() => setDetail(row)}>Rincian</button>{row.mapping_id && <NusaPermissionLink permission="tenant.network-jobs.view" href={route('tenant.network-jobs.index', { account: row.mapping_id })}>Operasi pelanggan</NusaPermissionLink>}<MappingActions account={row} select={action => setDecision({ account: row, action })} /></>} />
        {decision && <MappingDialog key={`${decision.account.id}-${decision.action}`} {...decision} subscriptions={subscriptions} requestKey={requestKey} close={() => setDecision(null)} />}
        {detail && <NusaFormSheet open presentation="dialog" mode="view" title={`Akun ${detail.ppp_username}`} description={detail.router_name} onSubmit={() => {}} onDiscard={() => {}} onOpenChange={open => { if (!open) setDetail(null); }}>
            <dl className="settings-fields"><div><dt>Kondisi pemetaan</dt><dd>{detail.state_label}</dd></div><div><dt>Pelanggan / langganan</dt><dd>{customer(detail)}</dd></div><div><dt>Lokasi</dt><dd>{detail.location_address || 'Belum dicocokkan'}</dd></div><div><dt>Profil pengamatan</dt><dd>{detail.profile ?? 'Belum diketahui'}</dd></div><div><dt>Diamati</dt><dd>{time(detail.observed_at)}</dd></div><div><dt>Disetujui</dt><dd>{time(detail.approved_at)}</dd></div><div><dt>Kolom diadopsi</dt><dd>{detail.managed_fields.length ? 'Kondisi aktif/nonaktif akun (disabled)' : 'Belum ada'}</dd></div><div><dt>Alasan terakhir</dt><dd>{detail.reason ?? 'Belum ada pemetaan'}</dd></div></dl>
            {detail.issue && <p role="note" className="settings-preview">{detail.issue}</p>}
            <p>Profil hanya diamati. Pengelolaan atau pelepasan di halaman ini tidak mengubah akun/sesi RouterOS maupun status bisnis langganan.</p>
            <h3>Riwayat keputusan</h3>{detail.history.length ? <ol className="connection-events">{detail.history.map(event => <li key={event.revision}><strong>{event.status} / revisi {event.revision}</strong><p>{event.reason}</p><p>{time(event.created_at)}</p></li>)}</ol> : <p>Belum ada keputusan tersimpan.</p>}
        </NusaFormSheet>}
    </ApplicationLayout>;
}
