import { formatDate, formatMonth } from '../../../Support/DisplayFormat';
import { useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaFormField from '../../../Components/NusaFormField';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
import { money, type Preview } from './InvoiceTypes';

export default function GenerateDialog({ onClose }: { onClose: () => void }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ period: '', mode: 'draft' });
    const [preview, setPreview] = useState<Preview | null>(null), [busy, setBusy] = useState(false), [error, setError] = useState('');
    const request = useRef<AbortController | null>(null);
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing || busy);
    useEffect(() => () => request.current?.abort(), []);
    const simulate = async () => {
        if (busy || !form.data.period) return;
        setBusy(true); setPreview(null); setError(''); request.current = new AbortController();
        try {
            const csrf = document.cookie.split('; ').find(value => value.startsWith('XSRF-TOKEN='))?.slice(11);
            if (!csrf) throw new Error('Sesi perlu diperbarui. Muat ulang halaman.');
            const response = await fetch(route('tenant.invoices.preview'), { method: 'POST', credentials: 'same-origin', signal: request.current.signal, headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': decodeURIComponent(csrf) }, body: JSON.stringify({ period: form.data.period }) });
            if ([401, 403, 419].includes(response.status)) throw new Error('Sesi atau akses berubah. Tutup popup dan muat ulang halaman.');
            const data = await response.json();
            if (!response.ok) throw new Error(data.errors ? Object.values(data.errors).flat().join(' ') : 'Simulasi belum dapat diproses.');
            setPreview(data as Preview);
        } catch (failure) {
            if (failure instanceof Error && failure.name !== 'AbortError') setError(failure instanceof TypeError ? 'Koneksi terputus. Coba simulasi kembali.' : failure.message);
        } finally { setBusy(false); }
    };
    const submit = () => {
        if (!preview || preview.period !== form.data.period || busy) return;
        ownSubmit(() => form.post(route('tenant.invoices.store'), { preserveScroll: true, onSuccess: () => { toast.success('Proses tagihan selesai. Periksa jumlah yang dibuat dan dilewati.'); onClose(); }, onError: errors => setError(errors.form ?? Object.values(errors)[0]), onNetworkError: () => { setError('Koneksi terputus. Periksa daftar atau ulangi periode yang sama; kewajiban tidak digandakan.'); return false; } }));
    };
    return <NusaFormSheet presentation="dialog" mode="create" open onOpenChange={open => { if (!open) onClose(); }} title="Buat tagihan bulanan" description="Satu tagihan per layanan dan periode. Simulasi tidak menyimpan data." onSubmit={submit} onDiscard={() => { form.reset(); setPreview(null); }} dirty={form.isDirty} pending={form.processing || busy} errors={form.errors} error={error} submitLabel={form.data.mode === 'publish' ? 'Buat dan terbitkan tagihan' : 'Buat draf tagihan'} submitDisabled={!preview || preview.period !== form.data.period || preview.new === 0}>
        <NusaFormField id="invoice-period" label="Periode tagihan" description={formatMonth(form.data.period)} required error={form.errors.period}>{control => <input {...control} type="month" name="period" min="2000-01" max="2099-12" value={form.data.period} onChange={e => { form.setData('period', e.target.value); setPreview(null); }} disabled={busy} />}</NusaFormField>
        <NusaFormField id="invoice-mode" label="Tindakan" required error={form.errors.mode}>{control => <select {...control} name="mode" value={form.data.mode} onChange={e => form.setData('mode', e.target.value)}><option value="draft">Simpan sebagai draf</option><option value="publish">Terbitkan tagihan</option></select>}</NusaFormField>
        <p className="settings-preview">Hanya layanan dan pelanggan Aktif, mulai bulan awal penagihan. Tarif bulanan penuh tanpa prorata. Status yang dipakai adalah keadaan saat proses, bukan riwayat keadaan pada bulan lampau.</p>
        <button type="button" className="secondary-button" disabled={!form.data.period || busy || form.processing} onClick={() => void simulate()}>{busy ? 'Memeriksa…' : 'Simulasikan periode'}</button>
        {preview && <section aria-live="polite" className="settings-preview"><h3>Hasil simulasi {formatMonth(preview.period)}</h3><p>{preview.eligible} layanan layak · {preview.new} tagihan baru · {preview.existing} sudah ada dan dilewati.</p><p>Total baru {money(preview.total)}. Terbit {formatDate(preview.dates.issue_at)}, jatuh tempo {formatDate(preview.dates.due_at)}, akhir masa tenggang {formatDate(preview.dates.grace_until)}.</p><p>Data dan akses diperiksa kembali saat disimpan. Tagihan yang dibatalkan tetap dilewati. Tidak ada pembayaran atau perubahan router.</p></section>}
    </NusaFormSheet>;
}
