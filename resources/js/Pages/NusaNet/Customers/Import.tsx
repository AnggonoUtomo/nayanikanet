import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, Link, usePage } from '@inertiajs/react';
import { Download, Upload } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';
import type { Operator } from './CustomerTypes';

type Preview = { token: string; import_key: string; valid: number; total: number; completed: Result | null; rows: { line: number; number: string; name: string; phone: string; valid: boolean; errors: string[] }[] };
type Result = { created: number; failed: number; rows: { line: number; number: string; status: 'CREATED' | 'FAILED'; message: string; customer_id: string | null }[] };

export default function Import({ operator }: { operator: Operator }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [file, setFile] = useState<File | null>(null), [preview, setPreview] = useState<Preview | null>(null), [result, setResult] = useState<Result | null>(null), [busy, setBusy] = useState(false), [error, setError] = useState('');
    const request = useRef<AbortController | null>(null);
    const [accessDenied, setAccessDenied] = useState(false);
    useEffect(() => () => request.current?.abort(), []);
    const send = async (commit = false) => {
        if (busy || (commit ? !preview : !file)) return;
        setBusy(true); setError('');
        request.current = new AbortController();
        try {
            const csrf = document.cookie.split('; ').find(value => value.startsWith('XSRF-TOKEN='))?.slice(11);
            if (!csrf) throw new Error('Sesi perlu diperbarui. Muat ulang halaman.');
            const body = new FormData();
            if (file) body.append('file', file);
            const response = await fetch(route(commit ? 'tenant.customers.commit' : 'tenant.customers.preview'), { method: 'POST', credentials: 'same-origin', signal: request.current.signal, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': decodeURIComponent(csrf), ...(commit ? { 'Content-Type': 'application/json' } : {}) }, body: commit ? JSON.stringify({ token: preview!.token }) : body });
            if ([401, 403, 419].includes(response.status)) { setAccessDenied(true); setPreview(null); setResult(null); throw new Error('Sesi atau hak akses berubah. Muat ulang halaman dan periksa akses operator.'); }
            const data = await response.json();
            if (!response.ok) throw new Error(data.errors ? Object.values(data.errors).flat().join(' ') : 'Impor belum dapat diproses.');
            if (commit) { setResult(data as Result); toast.success('Impor selesai. Periksa hasil setiap baris.'); }
            else { const next = data as Preview; setPreview(next); setResult(next.completed); }
        } catch (failure) {
            if (failure instanceof Error && failure.name !== 'AbortError') setError(failure instanceof TypeError ? 'Koneksi terputus. Coba kembali. Bila sudah tersimpan, hasil sebelumnya akan ditampilkan.' : failure.message);
        } finally { setBusy(false); }
    };
    if (accessDenied) return <ApplicationLayout title="Impor pelanggan"><Head title="Impor pelanggan" /><p role="alert" className="field-error">{error}</p><Link className="text-button" href={route('dashboard')}>Kembali ke beranda</Link></ApplicationLayout>;
    return <ApplicationLayout title="Impor pelanggan"><Head title="Impor pelanggan" /><NusaPermissionGuard permission="tenant.customers.import">
        <NusaPageHeader title="Impor pelanggan" icon="users" eyebrow="NUSANET / PELANGGAN" description={`${operator.name} · Periksa sebelum menyimpan.`} actions={<a className="secondary-button" href={route('tenant.customers.template')}><Download size={16} />Unduh format contoh</a>} />
        <NusaPermissionLink permission="tenant.customers.view" className="text-button" href={route('tenant.customers.index')}>Kembali ke pelanggan</NusaPermissionLink>
        <section className="shell-card settings-editor customer-import"><h2>1. Unggah dan periksa CSV</h2><p>Gunakan CSV UTF-8 dipisahkan koma, maksimal 1 MiB dan 1.000 baris. Kolom: <code>number,name,phone,notes,status,package_code</code>. Status ACTIVE atau ARCHIVED. Kosongkan package_code; pengaitan paket memerlukan alur langganan.</p><p className="field-description">Pratinjau tidak membuat pelanggan. Data pratinjau hanya berada di memori halaman dan kedaluwarsa setelah 15 menit. Memuat ulang halaman menghapus pratinjau.</p>
            <form onSubmit={event => { event.preventDefault(); void send(); }}><label className="field">Berkas CSV<input type="file" name="file" accept=".csv,text/csv" disabled={busy} onChange={event => { setFile(event.target.files?.[0] ?? null); setPreview(null); setResult(null); setError(''); }} /></label><button className="primary-button" disabled={!file || busy}><Upload size={16} />{busy ? 'Memproses…' : 'Pratinjau berkas'}</button></form>
            {error && <p className="field-error" role="alert">{error}</p>}
        </section>
        {preview && !result && <section className="shell-card settings-editor"><h2>2. Periksa hasil pratinjau</h2><p>{preview.valid} dari {preview.total} baris siap disimpan. Baris tidak sah tidak dibuat. Data dan akses diperiksa kembali saat penyimpanan.</p><div className="customer-import-scroll" tabIndex={0} role="region" aria-label="Pratinjau CSV, gulir mendatar bila diperlukan"><table className="access-matrix-table"><caption className="sr-only">Hasil validasi per baris</caption><thead><tr><th>Baris</th><th>Nomor / nama</th><th>Telepon</th><th>Hasil</th></tr></thead><tbody>{preview.rows.map(row => <tr key={row.line}><td>{row.line}</td><td>{row.number}<br />{row.name}</td><td>{row.phone}</td><td><NusaStatusBadge tone={row.valid ? 'success' : 'warning'}>{row.valid ? 'Siap' : 'Perlu perbaikan'}</NusaStatusBadge>{row.errors.map((message, index) => <p key={index}>{message}</p>)}</td></tr>)}</tbody></table></div><p>Penyimpanan membuat pelanggan baru tanpa paket, layanan atau pemetaan jaringan. Percobaan ulang berkas yang sama memakai hasil sebelumnya.</p><button className="primary-button" disabled={busy || preview.valid === 0} onClick={() => void send(true)}>{busy ? 'Menyimpan…' : `Simpan ${preview.valid} pelanggan yang sah`}</button></section>}
        {result && <section className="shell-card settings-editor"><h2>3. Hasil impor</h2><p role="status">{result.created} pelanggan dibuat · {result.failed} baris gagal</p><div className="customer-import-scroll" tabIndex={0} role="region" aria-label="Hasil impor, gulir mendatar bila diperlukan"><table className="access-matrix-table"><caption className="sr-only">Hasil penyimpanan setiap baris</caption><thead><tr><th>Baris</th><th>Nomor</th><th>Hasil</th></tr></thead><tbody>{result.rows.map(row => <tr key={row.line}><td>{row.line}</td><td>{row.customer_id ? <NusaPermissionLink permission="tenant.customers.view" fallback={row.number} href={route('tenant.customers.show', row.customer_id)}>{row.number}</NusaPermissionLink> : row.number}</td><td>{row.message}</td></tr>)}</tbody></table></div><button className="secondary-button" disabled={busy} onClick={() => void send(true)}>Periksa ulang hasil penyimpanan</button></section>}
    </NusaPermissionGuard></ApplicationLayout>;
}
