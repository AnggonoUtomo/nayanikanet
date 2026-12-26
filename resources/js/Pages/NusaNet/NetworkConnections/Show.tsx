import NetworkWritePanel from '../NetworkJobs/NetworkWritePanel';
import { formatDateTime } from '../../../Support/DisplayFormat';
import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { FoundationPageProps } from '../../../Types';
import ConnectionActionDialog from './ConnectionActionDialog';
import ConnectionEditor from './ConnectionEditor';
import TunnelProvisionDialog from './TunnelProvisionDialog';
import DirectProvisionDialog from './DirectProvisionDialog';
import ConnectionSwitchHistory from './ConnectionSwitchHistory';
import { actionPermission, actions, checklistLabels, modes, outcomeLabel, statuses, type Action, type Profile } from './ConnectionTypes';

export default function Show({ profile: p, platform }: { profile: Profile; platform: boolean }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [action, setAction] = useState<Action | null>(null);
    const [editing, setEditing] = useState(false);
    const [provisioning, setProvisioning] = useState(false);
    const prefix = platform ? 'platform' : 'tenant';
    return <ApplicationLayout title="Rincian koneksi jaringan"><Head title={p.name} /><NusaPageHeader title={p.name} icon="shield" eyebrow="NUSANET / KONEKSI" description={`${p.operator_name} · ${modes[p.mode]}`} actions={<>{p.actions.map(a => <NusaPermissionGuard key={a} permission={actionPermission(a, platform)}><button className={a === 'disable' || a === 'reject' ? 'secondary-button danger-text' : 'secondary-button'} onClick={() => a === 'update' ? setEditing(true) : setAction(a)}>{actions[a]}</button></NusaPermissionGuard>)}</>} />
        <NusaPermissionLink permission={`${prefix}.network-connections.view`} className="text-button" href={route(`${prefix}.network-connections.index`)}>Kembali ke daftar koneksi</NusaPermissionLink>
        <section className="shell-card settings-editor"><h2>Profil dan persyaratan</h2><dl className="settings-fields"><div><dt>Operator</dt><dd>{p.operator_code} · {p.operator_name}</dd></div><div><dt>Mode</dt><dd>{modes[p.mode]}</dd></div><div><dt>Status profil</dt><dd><NusaStatusBadge tone={p.status === 'ACTIVE' ? 'success' : 'neutral'}>{statuses[p.status] ?? p.status}</NusaStatusBadge></dd></div><div><dt>Verifikasi berhasil terakhir</dt><dd>{p.verified_at ? formatDateTime(p.verified_at) : 'Belum ada'}</dd></div><div><dt>Router</dt><dd>{p.router_count ? `${p.router_count} router terdaftar` : 'Belum ada router terdaftar'}</dd></div></dl>
            {p.mode === 'local_connector' ? <p className="settings-preview">Kredensial router tetap di connector lokal. Aktivasi jalur memerlukan sinyal sehat dan diagnostik connector mutakhir. Kesehatan router diperiksa terpisah setelah pendaftaran.</p> : p.mode === 'secure_tunnel' ? <p>Identitas peer: <strong>{p.requirements.peer_identity}</strong>. Protokol jalur ditentukan setelah pemeriksaan kompatibilitas.</p> : <><dl className="settings-fields"><div><dt>Host API-SSL</dt><dd>{p.requirements.host}</dd></div><div><dt>Port</dt><dd>{p.requirements.port}</dd></div><div><dt>Sumber yang diizinkan</dt><dd className="customer-notes">{p.requirements.source_cidrs?.join('\n')}</dd></div></dl><p>Verifikasi sertifikat TLS wajib aktif. Kredensial tidak disimpan pada formulir profil.</p></>}
        </section>
        {p.tunnel && <section className="shell-card settings-editor"><h2>Akses Secure Tunnel</h2><p>{p.tunnel.prepared ? 'Data akses telah disimpan terenkripsi. Verifikasi nyata tetap diperlukan sebelum aktivasi.' : 'Pusat belum menyiapkan akses ke peer ini.'}</p><p>Peer: <strong>{p.tunnel.peer_id}</strong>{p.tunnel.gateway_key && <> ? Gateway: {p.tunnel.gateway_key}</>}</p>{p.tunnel.can_prepare && (p.tunnel.options.length > 0 ? <NusaPermissionGuard permission="platform.network-connections.prepare"><button type="button" className="secondary-button" onClick={() => setProvisioning(true)}>{p.tunnel.prepared ? 'Perbarui akses tunnel' : 'Siapkan akses tunnel'}</button></NusaPermissionGuard> : <p className="settings-preview">Pengelola server perlu menetapkan gateway dan peer untuk operator/profil ini sebelum akses dapat disiapkan.</p>)}</section>}
        {p.direct && <section className="shell-card settings-editor"><h2>Akses Direct API-SSL</h2><p>{p.direct.prepared ? 'Akses tersimpan terenkripsi. Verifikasi target, TLS dan sumber akses tetap diperlukan.' : 'Pusat belum menyiapkan akses langsung.'}</p>{p.direct.target_key && <p>Target: <strong>{p.direct.target_key}</strong></p>}{p.direct.can_prepare && (p.direct.options.length > 0 ? <NusaPermissionGuard permission="platform.network-connections.prepare"><button type="button" className="secondary-button" onClick={() => setProvisioning(true)}>{p.direct.prepared ? 'Perbarui akses langsung' : 'Siapkan akses langsung'}</button></NusaPermissionGuard> : <p className="settings-preview">Pengelola server perlu menetapkan target publik, sertifikat dan daftar sumber untuk profil ini.</p>)}</section>}
        <section className="shell-card settings-editor"><h2>Daftar periksa penyiapan</h2><p>Peninjauan persyaratan, bukan bukti koneksi aktif.</p><ul>{Object.entries(checklistLabels[p.mode]).map(([key, label]) => <li key={key}>{label}: <strong>{p.checklist[key] ? 'Sudah ditinjau' : 'Belum ditinjau'}</strong></li>)}</ul></section>
        <section className="shell-card settings-editor"><h2>Hasil verifikasi</h2>{p.verification_pending && <p className="settings-preview" role="status">Pemeriksaan sedang mengantre atau berjalan. Muat ulang hasil setelah proses selesai.</p>}<button type="button" className="secondary-button" onClick={() => router.reload()}>Perbarui hasil</button><NusaStatusBadge tone={p.verification?.outcome === 'PASSED' ? 'success' : 'neutral'}>{outcomeLabel(p.verification?.outcome ?? 'UNKNOWN')}</NusaStatusBadge>
            {p.verification && <dl className="settings-fields"><div><dt>Waktu pengamatan</dt><dd>{formatDateTime(p.verification.observed_at)}</dd></div><div><dt>Berlaku sampai</dt><dd>{p.verification.expires_at ? formatDateTime(p.verification.expires_at) : 'Belum ada bukti lulus'}</dd></div></dl>}
            <p>{p.verification?.code === 'ADAPTER_UNAVAILABLE' ? 'Pemeriksaan jalur aktual belum tersedia. Selesaikan pemasangan dan penyiapan jalur; profil tetap belum aktif.' : p.verification?.outcome === 'PASSED' ? 'Bukti pembacaan sesuai profil telah dicatat. Aktivasi memeriksa kembali masa berlaku dan kesesuaiannya.' : p.verification ? 'Hasil belum memenuhi syarat aktivasi. Periksa penyiapan dan lakukan verifikasi baru.' : 'Belum ada bukti pembacaan yang terverifikasi.'}</p>
            {platform && !p.actions.includes('activate') && p.status !== 'ACTIVE' && <p className="field-description">Aktivasi memerlukan hasil hanya baca yang sesuai profil dan belum kedaluwarsa. Daftar periksa saja tidak cukup.</p>}
        </section>
        <section className="shell-card settings-editor"><h2>Riwayat profil</h2><p>Tiga puluh peristiwa terbaru; riwayat tetap disimpan.</p><ol className="connection-events">{p.events.map(e => <li key={e.id}><strong>{actions[e.action as Action] ?? (e.action === 'direct_prepared' ? 'Akses langsung disiapkan' : e.action === 'tunnel_prepared' ? 'Akses tunnel disiapkan' : e.action === 'created' ? 'Draf dibuat' : e.action === 'verification_finished' ? 'Hasil verifikasi dicatat' : e.action)}</strong><p>{statuses[e.to_status] ?? e.to_status} · {formatDateTime(e.created_at)}</p>{e.reason && <p className="customer-notes">{e.reason}</p>}</li>)}</ol></section>
        {platform && <NetworkWritePanel connection={p.id} writers={p.writers ?? []} emergency={p.network_emergency ?? null} />}
        <ConnectionSwitchHistory items={p.switches ?? []} />
        {provisioning && p.direct?.can_prepare && <NusaPermissionGuard permission="platform.network-connections.prepare"><DirectProvisionDialog profile={p} onClose={() => setProvisioning(false)} /></NusaPermissionGuard>}
        {provisioning && p.tunnel?.can_prepare && <NusaPermissionGuard permission="platform.network-connections.prepare"><TunnelProvisionDialog profile={p} onClose={() => setProvisioning(false)} /></NusaPermissionGuard>}
        {editing && p.actions.includes('update') && <NusaPermissionGuard permission="tenant.network-connections.update"><ConnectionEditor profile={p} requestKey={p.request_keys.update} onClose={() => setEditing(false)} /></NusaPermissionGuard>}
        {action && p.actions.includes(action) && <NusaPermissionGuard permission={actionPermission(action, platform)}><ConnectionActionDialog profile={p} action={action} platform={platform} onClose={() => setAction(null)} /></NusaPermissionGuard>}
    </ApplicationLayout>;
}
