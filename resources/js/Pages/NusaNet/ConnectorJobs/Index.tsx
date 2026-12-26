import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import NusaFormField from '../../../Components/NusaFormField';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import type { FoundationPageProps } from '../../../Types';
import type { TablePayload } from '../../../Types/tables';
import { connectorTime } from '../Connectors/Types';

const jobTime = (value: string | null) => value ? connectorTime(value) : 'Belum ada';

type Option = { id: string; name: string; operator_name: string; revision: number };
type Attempt = { sequence: number; status: string; code: string | null; created_at: string; leased_until: string; acknowledged_at: string | null; finished_at: string | null };
type Job = { id: string; connector_id: string | null; connector_name: string; operator_name: string; status: string; state_label: string; code: string | null; reason: string; revision: number; attempts: number; created_at: string; expires_at: string; leased_until: string | null; acknowledged_at: string | null; finished_at: string | null; router_state: string; can_cancel: boolean; can_export: boolean; observation: { version: string; platform: string; protocol_version: number; private_store: string } | null; attempt_history: Attempt[] };

export default function Index({ table, options, platform, requestKey, observedAt, canCreate }: { table: TablePayload<Job>; options: Option[]; platform: boolean; requestKey: string; observedAt: string; canCreate: boolean }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const prefix = platform ? 'platform' : 'tenant';
    const write = platform ? 'platform.connectors.diagnose' : 'tenant.connector-jobs.create';
    const cancelPermission = platform ? 'platform.connectors.diagnose' : 'tenant.connector-jobs.cancel';
    const exportPermission = platform ? 'platform.connectors.diagnose' : 'tenant.connector-jobs.export';
    const [creating, setCreating] = useState(false);
    const [detail, setDetail] = useState<Job | null>(null);
    const [cancelling, setCancelling] = useState<Job | null>(null);
    const [refreshing, setRefreshing] = useState(false);
    return <ApplicationLayout title="Tugas Jaringan"><Head title="Tugas dan diagnostik connector" /><NusaPageHeader title="Tugas dan diagnostik connector" description="Pantau pengiriman tugas lokal yang tersimpan. Pembacaan router tersedia melalui menu Router." icon="shield" eyebrow={`NUSANET / ${platform ? 'PLATFORM' : 'OPERATOR'}`} actions={canCreate ? <NusaPermissionGuard permission={write}><button type="button" className="primary-button" disabled={!options.length} onClick={() => setCreating(true)}>Minta diagnostik</button></NusaPermissionGuard> : null} />
        <section className="shell-card settings-editor"><h2>Diagnostik program lokal</h2><p>Versi tugas minimum 0.3.0, seri 0.3.x/0.4.x/0.5.x, protokol 1. Tugas berlaku sepuluh menit; setiap peminjaman paling lama 60 detik. Proses yang mungkin sudah berjalan tidak diulang otomatis.</p><p className="settings-preview">Hasil ini memeriksa program dan penyimpanan privat. Kondisi router tetap Belum diketahui; tidak ada penghentian atau pemulihan layanan pelanggan.</p><p>Diamati saat {jobTime(observedAt)}. Muat ulang sebelum keputusan baru.</p><button type="button" className="secondary-button" disabled={refreshing} onClick={() => { setDetail(null); router.reload({ onStart: () => setRefreshing(true), onFinish: () => setRefreshing(false) }); }}>{refreshing ? 'Memuat tugas…' : 'Muat ulang tugas'}</button> <NusaPermissionLink permission={`${prefix}.connectors.view`} className="text-button" href={route(`${prefix}.connectors.index`)}>Lihat connector</NusaPermissionLink>{canCreate && !options.length && <p>Belum ada instalasi yang dapat dipilih. Pasangkan connector pada profil yang disetujui pusat terlebih dahulu.</p>}</section>
        <NusaDataTable title="Tugas connector" table={table} result={null} tableExport={null} defaultViewLabel="Semua tugas" searchDescription="Cari ID tugas, connector atau operator" renderCell={(key, row) => key === 'id' ? <button type="button" className="text-button" onClick={() => setDetail(row)}>Diagnostik · {row.id.slice(-8)}</button> : key === 'status' ? row.state_label : key === 'created_at' || key === 'expires_at' ? jobTime(row[key]) : String(row[key as keyof Job] ?? '')} />
        {creating && canCreate && <NusaPermissionGuard permission={write}><RequestDialog options={options} requestKey={requestKey} platform={platform} onClose={() => setCreating(false)} /></NusaPermissionGuard>}
        {cancelling && <NusaPermissionGuard permission={cancelPermission}><CancelDialog job={cancelling} requestKey={requestKey} platform={platform} onClose={() => setCancelling(null)} /></NusaPermissionGuard>}
        {detail && <NusaFormSheet open mode="view" presentation="dialog" title="Rincian tugas diagnostik" description={detail.id} onOpenChange={open => { if (!open) setDetail(null); }} onSubmit={() => {}} onDiscard={() => {}}><dl className="settings-fields">{[['Connector', detail.connector_name], ['Operator', detail.operator_name], ['Status', detail.state_label], ['Kode hasil', detail.code ?? 'Belum ada hasil'], ['Percobaan', detail.attempts], ['Alasan permintaan', detail.reason], ['Diminta', jobTime(detail.created_at)], ['Batas tugas', jobTime(detail.expires_at)], ['Batas peminjaman', jobTime(detail.leased_until)], ['Dikonfirmasi', jobTime(detail.acknowledged_at)], ['Selesai', jobTime(detail.finished_at)], ['Router', detail.router_state]].map(([label, value]) => <div key={String(label)}><dt>{label}</dt><dd className="customer-notes">{value}</dd></div>)}</dl>
            {detail.status === 'VERIFYING' && <p role="status" className="settings-preview">Pelaksanaan sebelumnya belum dapat dipastikan. Tugas ini tidak diulang otomatis. Periksa perangkat; permintaan baru akan menjadi keputusan baru.</p>}
            {detail.code === 'DEMO_NO_EXECUTION' && <p>Ini contoh riwayat yang dibatalkan, tanpa peminjaman atau pelaksanaan.</p>}
            {detail.observation && <section><h3>Pengamatan aman</h3><p>Program {detail.observation.version} · {detail.observation.platform} · protokol {detail.observation.protocol_version}</p><p>Penyimpanan privat: {detail.observation.private_store === 'READY' ? 'Siap' : 'Tidak tersedia'}. Tanpa alamat, nama pengguna, kata sandi atau respons router.</p></section>}
            <h3>Riwayat percobaan</h3>{detail.attempt_history.length ? <ol className="connection-events">{detail.attempt_history.map(a => <li key={a.sequence}>Percobaan {a.sequence}: {a.status} · {a.code ?? 'Belum ada hasil'}<p>Batas waktu {jobTime(a.leased_until)}</p></li>)}</ol> : <p>Belum ada peminjaman.</p>}
            {detail.can_cancel && <NusaPermissionGuard permission={cancelPermission}><button type="button" className="secondary-button danger-text" onClick={() => { setDetail(null); setCancelling(detail); }}>Batalkan tugas</button></NusaPermissionGuard>}
            {detail.can_export && <NusaPermissionGuard permission={exportPermission}><a className="secondary-button" href={route(`${prefix}.connector-jobs.diagnostics`, detail.id)}>Unduh diagnostik aman</a></NusaPermissionGuard>}
        </NusaFormSheet>}
    </ApplicationLayout>;
}

function RequestDialog({ options, requestKey, platform, onClose }: { options: Option[]; requestKey: string; platform: boolean; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props; const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const first = options[0]; const form = useForm({ connector_id: first?.id ?? '', revision: first?.revision ?? 0, reason: '', request_key: requestKey });
    return <NusaFormSheet open presentation="dialog" mode="create" title="Minta diagnostik connector" description="Pemeriksaan lokal; tidak mengakses router." onOpenChange={open => { if (!open) onClose(); }} onSubmit={() => form.post(route(`${platform ? 'platform' : 'tenant'}.connector-jobs.store`), { preserveScroll: true, onSuccess: () => { toast.success('Tugas diagnostik dibuat.'); onClose(); } })} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={Object.values(form.errors)[0]} submitLabel="Kirim permintaan" submitDisabled={!form.data.connector_id || form.data.reason.trim().length < 5}><p className="settings-preview">Permintaan baru menggantikan tugas connector ini yang belum selesai. Proses tidak dijalankan jika izin, profil, instalasi atau batas waktu tidak lagi sah.</p><NusaFormField id="job-connector" label="Connector" required error={form.errors.connector_id}>{control => <select {...control} value={form.data.connector_id} onChange={e => { const option = options.find(o => o.id === e.target.value); form.setData({ ...form.data, connector_id: e.target.value, revision: option?.revision ?? 0 }); }}>{options.map(o => <option value={o.id} key={o.id}>{o.operator_name} · {o.name}</option>)}</select>}</NusaFormField><NusaFormField id="job-reason" label="Alasan permintaan" required error={form.errors.reason}>{control => <textarea {...control} className="catalog-textarea" minLength={5} maxLength={500} value={form.data.reason} onChange={e => form.setData('reason', e.target.value)} />}</NusaFormField></NusaFormSheet>;
}

function CancelDialog({ job, requestKey, platform, onClose }: { job: Job; requestKey: string; platform: boolean; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props; const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ revision: job.revision, reason: '', request_key: requestKey });
    return <NusaFormSheet open presentation="dialog" mode="edit" title="Batalkan tugas tertunda" description={job.id} onOpenChange={open => { if (!open) onClose(); }} onSubmit={() => form.post(route(`${platform ? 'platform' : 'tenant'}.connector-jobs.cancel`, job.id), { preserveScroll: true, onSuccess: () => { toast.success('Tugas dibatalkan.'); onClose(); } })} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={Object.values(form.errors)[0]} submitLabel="Batalkan tugas" submitDisabled={form.data.reason.trim().length < 5}><NusaFormField id="job-cancel-reason" label="Alasan pembatalan" required error={form.errors.reason}>{control => <textarea {...control} className="catalog-textarea" minLength={5} maxLength={500} value={form.data.reason} onChange={e => form.setData('reason', e.target.value)} />}</NusaFormField></NusaFormSheet>;
}
