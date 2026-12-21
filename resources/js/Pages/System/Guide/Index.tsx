import { Head, router, usePage } from '@inertiajs/react';
import { BookOpen, Download, Search } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { route } from 'ziggy-js';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { FoundationPageProps } from '../../../Types';

type Chapter = { id: string; title: string; intro: string; audiences: string[]; actor: string; prerequisite: string; menu: string; steps: { title: string; body: string }[]; result: string; check: string; problem: string; notes?: string[]; image?: string; table?: { headers: string[]; rows: string[][] } };
type Guide = { title: string; edition: string; description: string; roles: { id: string; label: string; description: string }[]; chapters: Chapter[]; images: Record<string, { number: number; file: string; caption: string; actor: string; alt: string }> };
interface Props extends FoundationPageProps { guide: Guide }

export default function UserGuide() {
    const { guide, ziggy } = usePage<Props>().props;
    const [audience, setAudience] = useState('lengkap');
    const [query, setQuery] = useState('');
    const selected = guide.roles.find(role => role.id === audience)!;
    const chapters = useMemo(() => guide.chapters.filter(chapter => {
        const text = [chapter.title, chapter.intro, chapter.actor, chapter.prerequisite, chapter.menu, ...chapter.steps.flatMap(step => [step.title, step.body]), chapter.result, chapter.check, chapter.problem, ...(chapter.notes ?? []), ...(chapter.table?.rows.flat() ?? [])].join(' ');
        return (audience === 'lengkap' || chapter.audiences.includes(audience)) && text.toLocaleLowerCase('id').includes(query.trim().toLocaleLowerCase('id'));
    }), [guide, audience, query]);
    const pdf = (edition: string) => route('guide.pdf', { edition }, false, ziggy);
    useEffect(() => {
        let frame = 0;
        const followChapter = () => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => document.getElementById(window.location.hash.slice(1))?.scrollIntoView());
        };
        // Inertia memulihkan posisi saat muat ulang; ikuti bab sesudah peristiwa navigasinya.
        const remove = router.on('navigate', followChapter);
        followChapter();
        return () => { remove(); cancelAnimationFrame(frame); };
    }, []);
    return <ApplicationLayout title="Panduan pengguna"><Head title="Panduan pengguna" />
        <NusaPageHeader icon="guide" title="Panduan pengguna" eyebrow="PUSAT BANTUAN" description={guide.description} actions={<a className="primary-button" href={pdf(audience)}><Download size={17} aria-hidden="true" />Unduh PDF {audience === 'lengkap' ? 'lengkap' : selected.label}</a>} />
        <section className="shell-card manual-controls" aria-label="Pilihan bacaan">
            <div className="manual-fields"><label>Bacaan untuk<select value={audience} onChange={event => { setAudience(event.target.value); setQuery(''); }}>{guide.roles.map(role => <option key={role.id} value={role.id}>{role.label}</option>)}</select></label>
                <label><span><Search size={16} aria-hidden="true" />Cari panduan</span><input type="search" value={query} onChange={event => setQuery(event.target.value)} placeholder="Contoh: pembayaran, aktivasi, router" /></label></div>
            <p>{selected.description} Pilihan bacaan tidak mengubah hak akun Anda.</p>
            <p className="manual-meta">Edisi {guide.edition} · <span role="status">{chapters.length} dari {guide.chapters.length} bab ditampilkan</span> · Screenshot memakai data contoh.</p>
        </section>
        <div className="manual-layout"><nav className="shell-card manual-toc" aria-label="Daftar isi panduan"><h2><BookOpen size={18} aria-hidden="true" />Daftar isi</h2><ol>{chapters.map(chapter => <li key={chapter.id}><a href={`#${chapter.id}`}>{chapter.title}</a></li>)}</ol><a className="text-button" href={pdf('lengkap')}>Unduh seluruh panduan</a></nav>
            <div className="manual-chapters">{!chapters.length && <section className="shell-card" role="status"><h2>Bab belum ditemukan</h2><p>Gunakan kata yang lebih singkat atau pilih bacaan lain.</p><button className="secondary-button" onClick={() => setQuery('')}>Hapus pencarian</button></section>}
                {chapters.map(chapter => { const image = chapter.image ? guide.images[chapter.image] : null; return <article className="shell-card manual-chapter" id={chapter.id} key={chapter.id}>
                    <p className="manual-meta">BAB {guide.chapters.indexOf(chapter) + 1}</p><h2>{chapter.title}</h2><p>{chapter.intro}</p>
                    <dl className="manual-context"><div><dt>Pelaksana</dt><dd>{chapter.actor}</dd></div><div><dt>Sebelum mulai</dt><dd>{chapter.prerequisite}</dd></div><div><dt>Letak menu</dt><dd>{chapter.menu}</dd></div></dl>
                    {image && <figure><a href={image.file} target="_blank" rel="noreferrer" aria-label={`Perbesar gambar ${image.number}: ${image.alt}`}><img src={image.file} alt={image.alt} width="1100" height="820" loading="lazy" /></a><figcaption>Gambar {image.number}. {image.caption} Akun: {image.actor}. Klik gambar untuk memperbesar.</figcaption></figure>}
                    {chapter.table && <div className="manual-table" role="region" aria-label={`Tabel ${chapter.title}`} tabIndex={0}><table><thead><tr>{chapter.table.headers.map(header => <th key={header}>{header}</th>)}</tr></thead><tbody>{chapter.table.rows.map((row, i) => <tr key={i}>{row.map((cell, n) => <td key={n}>{cell}</td>)}</tr>)}</tbody></table></div>}
                    <h3>Langkah kerja</h3><ol className="manual-steps">{chapter.steps.map(step => <li key={step.title}><h4>{step.title}</h4><p>{step.body}</p></li>)}</ol>
                    <aside className="manual-result"><h3>Hasil yang diharapkan</h3><p>{chapter.result}</p><h3>Periksa hasil</h3><p>{chapter.check}</p></aside>
                    <h3>Jika ada kendala</h3><p>{chapter.problem}</p>{chapter.notes?.map(note => <p className="manual-note" key={note}>{note}</p>)}<a className="text-button" href="#">Kembali ke awal panduan</a>
                </article>; })}
            </div></div>
    </ApplicationLayout>;
}
