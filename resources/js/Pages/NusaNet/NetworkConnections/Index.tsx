import { formatDateTime } from '../../../Support/DisplayFormat';
import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { FoundationPageProps } from '../../../Types';
import type { TablePayload } from '../../../Types/tables';
import ConnectionEditor from './ConnectionEditor';
import { modes, statuses, type Profile } from './ConnectionTypes';

export default function Index({ table, requestKey, platform = false }: { table: TablePayload<Profile>; requestKey: string; platform?: boolean }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [editing, setEditing] = useState(false);
    const prefix = platform ? 'platform' : 'tenant';
    return <ApplicationLayout title="Koneksi jaringan"><Head title="Koneksi jaringan" /><NusaPageHeader title={platform ? 'Koneksi jaringan pusat' : 'Koneksi jaringan'} description={platform ? 'Periksa pengajuan, persyaratan dan hasil verifikasi profil operator.' : 'Siapkan jalur koneksi operator. Local Connector direkomendasikan untuk uji coba pertama.'} eyebrow={`NUSANET / ${platform ? 'PLATFORM' : 'OPERATOR'}`} icon="shield" actions={!platform && <NusaPermissionGuard permission="tenant.network-connections.create"><button className="primary-button" onClick={() => setEditing(true)}>Buat profil koneksi</button></NusaPermissionGuard>} />
        {!platform && <div className="connection-mode-grid">{Object.entries(modes).map(([mode, label]) => <section key={mode} className="shell-card settings-editor"><NusaStatusBadge tone={mode === 'local_connector' ? 'success' : 'neutral'}>{mode === 'local_connector' ? 'Direkomendasikan' : 'Alternatif'}</NusaStatusBadge><h2>{label}</h2><p>{mode === 'local_connector' ? 'Perangkat lokal membuka koneksi keluar ke cloud. Kredensial router tetap lokal.' : mode === 'secure_tunnel' ? 'Jalur privat memerlukan pemeriksaan peer, rute dan kompatibilitas RouterOS 6/7.' : 'Host publik, verifikasi sertifikat TLS dan sumber akses terbatas wajib dipenuhi.'}</p></section>)}</div>}
        <p className="settings-preview">Pengajuan dan persetujuan tidak mengaktifkan koneksi. Profil baru dapat aktif setelah pembacaan yang terverifikasi. Status belum diketahui bukan bukti router sehat atau terputus.</p>
        <NusaDataTable title={platform ? 'Profil koneksi seluruh operator' : 'Profil koneksi operator'} table={table} result={null} tableExport={null} defaultViewLabel="Semua profil" searchDescription={platform ? 'Cari profil atau operator' : 'Cari nama profil'} renderCell={(key, row) => key === 'name' ? <NusaPermissionLink permission={`${prefix}.network-connections.view`} fallback={row.name} className="table-link" href={route(`${prefix}.network-connections.show`, row.id)}>{row.name}</NusaPermissionLink> : key === 'mode' ? modes[row.mode] : key === 'status' ? <NusaStatusBadge tone={row.status === 'ACTIVE' ? 'success' : row.status === 'REJECTED' || row.status === 'DEGRADED' ? 'danger' : 'neutral'}>{statuses[row.status] ?? row.status}</NusaStatusBadge> : key === 'verified_at' ? row.verified_at ? formatDateTime(row.verified_at) : 'Belum ada verifikasi berhasil' : String(row[key as keyof Profile] ?? '')} />
        {!platform && editing && <NusaPermissionGuard permission="tenant.network-connections.create"><ConnectionEditor requestKey={requestKey} onClose={() => setEditing(false)} /></NusaPermissionGuard>}
    </ApplicationLayout>;
}
