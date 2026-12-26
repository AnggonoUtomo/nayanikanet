import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import NusaFormField from '../../../Components/NusaFormField';
import type { FoundationPageProps } from '../../../Types';
import { WriterDialog } from './Index';
import type { Writer } from './Types';

export default function NetworkWritePanel({ connection, writers, emergency }: { connection: string; writers: Writer[]; emergency: boolean | null }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [selected, setSelected] = useState<Writer | null>(null);
    const [open, setOpen] = useState(false);
    const form = useForm({ enabled: !emergency, reason: '' });
    return <><NusaPermissionGuard permission="platform.network-connections.prepare"><section className="shell-card settings-editor"><h2>Akses tulis terpisah</h2><p>Akses baca tetap dipakai untuk penemuan data. Tugas pelanggan memerlukan akun API tulis khusus dan target tepercaya.</p>{writers.length ? writers.map(w => <div className="form-actions" key={w.id}><span>{w.name} · {w.ready ? 'Akses tersimpan' : 'Belum disiapkan'}</span>{w.options.length ? <button type="button" className="secondary-button" onClick={() => setSelected(w)}>Siapkan akses tulis</button> : <span className="muted">Program dan target belum didaftarkan pada server.</span>}</div>) : <p>Router belum terdaftar pada jalur server ini.</p>}</section></NusaPermissionGuard>
        {emergency !== null && <NusaPermissionGuard permission="platform.network-emergency.manage"><section className="shell-card settings-editor"><h2>Penahanan penghentian layanan</h2><p>{emergency ? 'Penghentian baru ditahan pada seluruh operator.' : 'Penghentian manual mengikuti izin dan pemeriksaan setiap target.'} Pemulihan dan pembacaan tetap mengikuti syarat masing-masing.</p><button type="button" className="secondary-button" onClick={() => { form.setData({ enabled: !emergency, reason: '' }); setOpen(true); }}>{emergency ? 'Buka penahanan pusat' : 'Tahan penghentian layanan'}</button></section></NusaPermissionGuard>}
        {selected && <WriterDialog writer={selected} url={route('platform.network-jobs.writer', { connection, id: selected.id })} close={() => setSelected(null)} />}
        {open && <NusaFormSheet open presentation="dialog" mode="edit" title={emergency ? 'Buka penahanan pusat' : 'Tahan penghentian layanan'} description="Berlaku pada seluruh operator" pending={form.processing} errors={form.errors} error={Object.values(form.errors)[0]} onOpenChange={value => { if (!value) setOpen(false); }} onDiscard={() => form.reset()} submitDisabled={form.data.reason.trim().length < 5} onSubmit={() => form.post(route('platform.network-jobs.emergency'), { onSuccess: () => setOpen(false) })}><p>Tidak mengubah akun router atau memulihkan pelanggan secara otomatis.</p><NusaFormField id="central-emergency-reason" label="Alasan" required>{control => <textarea {...control} className="catalog-textarea" maxLength={500} value={form.data.reason} onChange={e => form.setData('reason', e.target.value)} />}</NusaFormField></NusaFormSheet>}
    </>;
}
