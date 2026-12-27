import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useRoute } from 'ziggy-js';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import { formatDateTime, formatRupiah } from '../../../Support/DisplayFormat';
import type { FoundationPageProps } from '../../../Types';
import PilotReviewDialog from './PilotReviewDialog';

type Overview = {
    observed_at: string; stale_at: string; production: string; recovery_ready: boolean; can_review: boolean;
    customers: { total: number; active: number }; finance?: { invoice_count: number; total: number; outstanding: number; paid: number };
    network?: { routers: number; states: Record<string, number>; reachability: string; observed_at: string | null; fresh: number; jobs: Record<string, number> };
    connectors?: { total: number; recent: number }; connections?: { total: number; states: Record<string, number> };
    pilot_operators?: { id: string; name: string }[];
    operators?: { total: number; active: number }; system?: { checks?: { key: string; name: string; status: string; message: string }[] };
    limitations: string[]; reviews: { id: string; decision: string; scope: string; signer_name: string; commit: string; reason: string; created_at: string }[];
};

export default function Index({ overview: r, scope }: { overview: Overview; scope: 'platform' | 'tenant' }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [review, setReview] = useState(false);
    const [time, setTime] = useState(Date.now());
    useEffect(() => { const timer = setInterval(() => setTime(Date.now()), 15000); return () => clearInterval(timer); }, []);
    const stale = time >= Date.parse(r.stale_at);
    const cards = [['Pelanggan', r.customers.total.toLocaleString('id-ID')], ['Pelanggan aktif', r.customers.active.toLocaleString('id-ID')]];
    if (r.operators) cards.push(['Operator', r.operators.total.toLocaleString('id-ID')]);
    if (r.finance) cards.push(['Tagihan', r.finance.invoice_count.toLocaleString('id-ID')], ['Total tagihan terbit', formatRupiah(r.finance.total)], ['Sisa tagihan', formatRupiah(r.finance.outstanding)], ['Pembayaran terkonfirmasi', formatRupiah(r.finance.paid)]);
    return <ApplicationLayout title="Ringkasan operasi"><Head title="Ringkasan operasi" />
        <NusaPageHeader title="Ringkasan operasi" eyebrow={`NUSANET / ${scope === 'platform' ? 'PLATFORM' : 'OPERATOR'}`} icon="activity" description="Baca laporan, bedakan kondisi setiap lapisan, dan catat hasil pemeriksaan kesiapan." actions={<><button className="secondary-button" onClick={() => router.reload({ only: ['overview'] })}>Muat ulang</button>{r.can_review && <button className="primary-button" onClick={() => setReview(true)}>Catat keputusan uji coba</button>}</>} />
        <p role="status" className="settings-preview"><NusaStatusBadge tone={stale ? 'warning' : 'neutral'}>{stale ? 'Data usang — muat ulang' : 'Ringkasan saat diamati'}</NusaStatusBadge> Seluruh periode. Diamati {formatDateTime(r.observed_at)}. Berlaku sampai {formatDateTime(r.stale_at)}.</p>
        <div className="operations-metrics">{cards.map(([label, value]) => <section className="operations-card" key={label}><p>{label}</p><strong>{value}</strong></section>)}</div>
        <section className="operations-card"><h2>Kondisi tiap lapisan</h2><p>Pengaman pemulihan: <strong>{r.recovery_ready ? 'Penanda sesuai' : 'Operasi jaringan ditahan — perlu pemeriksaan'}</strong>.</p>
            {r.network && <><p>Router terdaftar: {r.network.routers}. Keterjangkauan: <strong>Belum disimpulkan</strong>.</p><p>Connector: {r.connectors?.total ?? 0}; sinyal baru: {r.connectors?.recent ?? 0}. Profil koneksi: {r.connections?.total ?? 0}.</p><p>Sinyal connector tidak membuktikan router atau pelanggan tersambung. Periksa bukti pada halaman router sebelum bertindak.</p></>}
            {r.network && <><p>Router dengan bukti kurang dari 5 menit: {r.network.fresh}. Pengamatan router terakhir: {formatDateTime(r.network.observed_at)}.</p><p>Tugas menunggu: {(Number(r.network.jobs.PENDING) || 0) + (Number(r.network.jobs.VALIDATING) || 0)}. Hasil belum pasti: {(Number(r.network.jobs.VERIFYING) || 0) + (Number(r.network.jobs.PENDING_CONNECTION) || 0)}.</p></>}
            {r.system?.checks?.map(c => <p key={c.key}><strong>{c.name}</strong>: {c.message}</p>)}</section>
        <section className="operations-card"><h2>Kesiapan produksi: Tunda</h2><p>Hasil lab berlaku pada cakupan yang diuji. Persetujuan fitur tidak menggantikan pemeriksaan lokasi tujuan.</p><ul>{r.limitations.map(text => <li key={text}>{text}</li>)}</ul></section>
        <section className="operations-card"><h2>Riwayat keputusan</h2>{r.reviews.length === 0 ? <p>Belum ada keputusan yang ditandatangani pada cakupan ini.</p> : <div className="operations-history">{r.reviews.map(row => <article key={row.id}><h3>{row.decision === 'TUNDA' ? 'Tunda' : row.decision === 'BERSYARAT' ? 'Bersyarat' : 'Lanjut uji coba'}</h3><p>{row.signer_name} · {row.scope === 'platform' ? 'Platform' : 'Pemilik operator'} · {formatDateTime(row.created_at)}</p><p>{row.reason}</p><small>Versi kode: {row.commit.slice(0, 12)}</small></article>)}</div>}</section>
        {review && r.can_review && <PilotReviewDialog operators={r.pilot_operators} url={route(`${scope}.operations.review`)} close={() => setReview(false)} />}
    </ApplicationLayout>;
}
