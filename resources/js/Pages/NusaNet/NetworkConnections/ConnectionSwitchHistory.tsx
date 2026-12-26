import { useState } from 'react';
import { useForm, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import NusaFormField from '../../../Components/NusaFormField';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import { formatDateTime } from '../../../Support/DisplayFormat';
import type { FoundationPageProps } from '../../../Types';
import { modes, type Mode } from './ConnectionTypes';

type ReadSummary = { device: string; fingerprint: string; profiles: number; accounts: number; sessions: number; observed_at: string };
export type SwitchHistory = { from_name: string; to_name: string; source_summary: ReadSummary | null; candidate_summary: ReadSummary | null; id: string; router_name: string; status: string; from_mode: Mode; to_mode: Mode; reason: string; review_reason: string | null; created_at: string; expires_at: string; expired: boolean; can_review: boolean; can_cancel: boolean };
const labels: Record<string, string> = { PENDING_READ: 'Menunggu pembacaan tujuan', READY: 'Hasil setara; menunggu pusat', FAILED: 'Pembacaan belum memenuhi syarat', CANCELLED: 'Dibatalkan', APPLYING: 'Sedang diterapkan', APPLIED: 'Perpindahan selesai' };

export default function ConnectionSwitchHistory({ items }: { items: SwitchHistory[] }) {
    const [selected, setSelected] = useState<{ item: SwitchHistory; action: 'apply' | 'reject' | 'cancel' } | null>(null);
    return <section className="shell-card settings-editor"><h2>Perpindahan koneksi</h2><p>Riwayat 30 permintaan terbaru. Koneksi lama dipertahankan sampai pembacaan tujuan setara dan disetujui pusat. Gunakan Perbarui hasil untuk melihat pembacaan terbaru.</p>{items.length === 0 ? <p>Belum ada permintaan untuk profil ini. Owner atau Admin Jaringan dapat mengajukan melalui halaman Router setelah data PPP diperbarui.</p> : <ol className="connection-events">{items.map(s => <li key={s.id}><h3>{s.router_name}</h3><p>{s.from_name} ({modes[s.from_mode]}) → {s.to_name} ({modes[s.to_mode]})</p><p>{labels[s.status] ?? 'Perlu diperiksa'}{s.expired && ['READY', 'PENDING_READ'].includes(s.status) ? ' · Bukti kedaluwarsa; batalkan dan ajukan ulang' : ''}</p><p>Diajukan {formatDateTime(s.created_at)} · Batas bukti {formatDateTime(s.expires_at)}</p><p className="customer-notes">{s.reason}</p>{s.source_summary && <ReadEvidence label="Sumber" data={s.source_summary} />}{s.candidate_summary && <ReadEvidence label="Tujuan" data={s.candidate_summary} />}{s.review_reason && <p className="customer-notes">Catatan keputusan: {s.review_reason}</p>}{s.can_review && <NusaPermissionGuard permission="platform.network-connections.review">{s.status === 'READY' && !s.expired && <button type="button" className="secondary-button" onClick={() => setSelected({ item: s, action: 'apply' })}>Tinjau dan terapkan</button>}<button type="button" className="text-button danger-text" onClick={() => setSelected({ item: s, action: 'reject' })}>Tolak permintaan</button></NusaPermissionGuard>}{s.can_cancel && <NusaPermissionGuard permission="tenant.network-connections.create"><button type="button" className="text-button" onClick={() => setSelected({ item: s, action: 'cancel' })}>Batalkan permintaan</button></NusaPermissionGuard>}</li>)}</ol>}{selected && <Decision item={selected.item} action={selected.action} onClose={() => setSelected(null)} />}</section>;
}

function Decision({ item, action, onClose }: { item: SwitchHistory; action: 'apply' | 'reject' | 'cancel'; onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ action, reason: '' });
    return <NusaFormSheet open presentation="dialog" mode="edit" title={action === 'apply' ? 'Terapkan perpindahan koneksi' : action === 'cancel' ? 'Batalkan permintaan' : 'Tolak perpindahan'} description={item.router_name} onOpenChange={open => { if (!open) onClose(); }} onDiscard={() => form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={Object.values(form.errors)[0]} submitLabel={action === 'apply' ? 'Setujui dan terapkan' : 'Simpan keputusan'} submitDisabled={form.data.reason.trim().length < 5} onSubmit={() => form.post(route(action === 'cancel' ? 'tenant.network-connections.switches.cancel' : 'platform.network-connections.switches.review', item.id), { preserveScroll: true, onSuccess: () => { toast.success('Keputusan tersimpan.'); onClose(); } })}>
        <p>{action === 'apply' ? 'Sistem memeriksa ulang versi, masa bukti, identitas dan kesetaraan data sebelum mengganti koneksi aktif. Router dan pembayaran tidak diubah. Jalur sebelumnya tetap tersedia untuk pemulihan melalui permintaan baru.' : 'Koneksi aktif dipertahankan. Hasil pembacaan lama tidak boleh menerapkan perpindahan ini.'}</p>
        <NusaFormField id="switch-decision-reason" label="Alasan keputusan" required error={form.errors.reason}>{c => <textarea {...c} minLength={5} maxLength={500} value={form.data.reason} onChange={e => form.setData('reason', e.target.value)} />}</NusaFormField>
    </NusaFormSheet>;
}

function ReadEvidence({ label, data }: { label: string; data: ReadSummary }) {
    return <p>{label}: {data.device} · Sidik perangkat {data.fingerprint}… · {data.profiles} profil, {data.accounts} akun, {data.sessions} sesi · {formatDateTime(data.observed_at)}</p>;
}
