import { formatDate, formatMonth } from '../../../Support/DisplayFormat';
import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaFormField from '../../../Components/NusaFormField';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatCard from '../../../Components/NusaStatCard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { FoundationPageProps } from '../../../Types';
import { invoiceStatus, money } from '../Invoices/InvoiceTypes';
import SnapshotNotice from './SnapshotNotice';
import type { ReportTable } from './ReportTypes';

export default function Index({ table, exportToken }: { table: ReportTable; exportToken: string | null }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [asOf, setAsOf] = useState(table.as_of);
    const [busy, setBusy] = useState(false);
    const request = useRef<AbortController | null>(null);
    useEffect(() => () => request.current?.abort(), []);
    const download = async () => {
        if (!exportToken || busy) return;
        setBusy(true); request.current = new AbortController();
        try {
            const csrf = document.cookie.split('; ').find(v => v.startsWith('XSRF-TOKEN='))?.slice(11);
            if (!csrf) throw new Error('Muat ulang untuk memperbarui sesi.');
            const response = await fetch(route('tenant.billing-report.export'), { method: 'POST', credentials: 'same-origin', signal: request.current.signal, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': decodeURIComponent(csrf) }, body: JSON.stringify({ token: exportToken }) });
            if (!response.ok) throw new Error(response.status === 409 ? 'Data atau masa berlaku ekspor berubah. Muat ulang laporan sebelum mengunduh.' : 'Ekspor belum dapat dibuat. Periksa akses dan coba lagi.');
            const url = URL.createObjectURL(await response.blob()); const a = document.createElement('a'); a.href = url; a.download = 'laporan-penagihan.csv'; a.click(); setTimeout(() => URL.revokeObjectURL(url), 1000);
            toast.success('Laporan sesuai penyaring berhasil diunduh.');
        } catch (e) { if (!(e instanceof DOMException && e.name === 'AbortError')) toast.error(e instanceof Error ? e.message : 'Ekspor gagal.'); }
        finally { setBusy(false); }
    };
    const s = table.summary;
    return <ApplicationLayout title="Laporan penagihan"><Head title="Laporan penagihan" /><NusaPageHeader title="Laporan penagihan" icon="receipt" eyebrow="NUSANET / LAPORAN" description="Sisa tagihan, pembayaran terkonfirmasi dan umur tunggakan operator aktif." actions={<NusaPermissionGuard permission="tenant.reports.export">{exportToken ? <button className="primary-button" disabled={busy} onClick={download}>{busy ? 'Menyiapkanâ€¦' : 'Ekspor CSV'}</button> : <span>Persempit hasil sampai 10.000 baris untuk ekspor.</span>}</NusaPermissionGuard>} />
        <SnapshotNotice observed={table.observed_at} staleAt={table.stale_at} />
        <form className="shell-card settings-editor report-date-form" onSubmit={e => { e.preventDefault(); router.get(route('tenant.billing-report.index'), { ...table.state, as_of: asOf, page: 1 }, { preserveScroll: true, onError: errors => toast.error(String(errors.as_of ?? 'Tanggal acuan belum dapat diterapkan.')) }); }}><NusaFormField id="report-as-of" label="Tanggal acuan umur tunggakan" description={formatDate(asOf)} required>{control => <input {...control} type="date" value={asOf} onChange={e => setAsOf(e.target.value)} />}</NusaFormField><button className="secondary-button" type="submit">Terapkan tanggal</button><p className="field-description">Saldo dan pembayaran mengikuti keadaan saat dimuat. Tanggal acuan hanya menghitung umur, bukan saldo historis.</p></form>
        <div className="shell-stat-grid"><NusaStatCard title="Total diterbitkan" value={money(s.total)} description={`${s.count} tagihan sesuai penyaring`} /><NusaStatCard title="Pembayaran terkonfirmasi" value={money(s.paid)} description="Untuk tagihan terpilih, semua tanggal pembayaran" /><NusaStatCard title="Sisa tagihan" value={money(s.outstanding)} description="Draf dan tagihan batal dikecualikan" /><NusaStatCard title="Tagihan lewat tempo" value={s.overdue} description={`Dihitung pada ${formatDate(table.as_of)}`} /></div>
        {s.inconsistent > 0 && <p role="alert" className="settings-preview danger-text">Ada {s.inconsistent} tagihan dengan saldo yang perlu diperiksa. Laporan tidak memperbaiki data sumber secara otomatis.</p>}
        <section className="shell-card settings-editor"><h2>Umur tunggakan</h2><dl className="settings-fields">{s.aging.map(b => <div key={b.label}><dt>{b.label}</dt><dd>{money(b.amount)}</dd></div>)}</dl><p className="field-description">Ringkasan mengikuti seluruh hasil penyaring, termasuk halaman lainnya. Pembayaran batal tetap menjadi riwayat dan tidak dihitung.</p></section>
        <NusaDataTable title="Rincian laporan penagihan" table={table} result={null} tableExport={null} defaultViewLabel="Semua tagihan terbit" searchDescription="Cari nomor tagihan atau pelanggan" renderCell={(key, row) => key === 'number' ? <NusaPermissionLink permission="tenant.invoices.view" fallback={row.number} className="table-link" href={route('tenant.invoices.show', row.id)}>{row.number}</NusaPermissionLink> : ['total', 'paid', 'outstanding'].includes(key) ? money(Number(row[key as keyof typeof row])) : key === 'status' ? <NusaStatusBadge tone={row.status === 'PAID' ? 'success' : 'neutral'}>{invoiceStatus(row.status)}</NusaStatusBadge> : key === 'period' ? formatMonth(row.period) : key === 'due_at' ? formatDate(row.due_at) : String(row[key as keyof typeof row] ?? '')} />
    </ApplicationLayout>;
}
