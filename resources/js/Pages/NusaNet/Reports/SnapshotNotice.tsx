import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
export default function SnapshotNotice({ observed, staleAt }: { observed: string; staleAt: string }) {
    const [clock, setClock] = useState(0);
    const [busy, setBusy] = useState(false);
    useEffect(() => { setClock(Date.now()); const id = setInterval(() => setClock(Date.now()), 30000); return () => clearInterval(id); }, [observed]);
    const stale = clock >= Date.parse(staleAt);
    return <div className="settings-preview report-freshness" role="status"><div><strong>{stale ? 'Data mungkin sudah berubah' : 'Data saat halaman dimuat'}</strong><p>Diamati: <time dateTime={observed}>{observed.replace('T', ' ')}</time>. Muat ulang untuk keputusan terbaru.</p></div><button className="secondary-button" disabled={busy} onClick={() => { setBusy(true); router.reload({ onFinish: () => setBusy(false) }); }}>{busy ? 'Memuat…' : 'Muat ulang'}</button></div>;
}
