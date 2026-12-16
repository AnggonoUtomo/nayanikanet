import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import type { FoundationPageProps } from '../../Types';

export default function Welcome() {
    const { appName, ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [expanded, setExpanded] = useState(false);

    return (
        <>
            <Head title="Selamat datang" />
            <div className="welcome">
                <header className="welcome-header">
                    <Link href={route('home')} className="brand" aria-label={`Beranda ${appName}`}>
                        <span className="brand-mark" aria-hidden="true">N</span>
                        {appName}
                    </Link>
                    <Link className="secondary-button" href={route('login')}>Masuk <span aria-hidden="true">↗</span></Link>
                </header>

                <main id="main-content">
                    <section className="welcome-hero" aria-labelledby="welcome-title">
                        <p className="eyebrow">Selamat datang di {appName}</p>
                        <h1 id="welcome-title">Ruang kerja pengelolaan internet RT/RW.</h1>
                        <p className="intro">Kelola akses dan pekerjaan dari ruang kerja yang jelas sesuai kewenangan Anda.</p>
                        <button type="button" className="about-button" aria-expanded={expanded} aria-controls="about-nusacore" onClick={() => setExpanded(!expanded)}>
                            {expanded ? 'Tutup pengenalan' : `Kenali ${appName}`}
                            <span aria-hidden="true">{expanded ? '−' : '+'}</span>
                        </button>
                        <div id="about-nusacore" className="about-content" hidden={!expanded}>
                            <h2>Pengelolaan yang tertata, akses yang terjaga.</h2>
                            <p>{appName} dikembangkan untuk pengelolaan internet RT/RW. Fitur dibangun bertahap; halaman dan tindakan yang tersedia mengikuti hak akses akun Anda.</p>
                        </div>
                    </section>

                    <section className="principles" aria-label={`Prinsip ${appName}`}>
                        <article><span className="principle-number">01</span><h2>Terarah</h2><p>Kebutuhan pengelolaan internet menjadi titik awal setiap pengembangan.</p></article>
                        <article><span className="principle-number">02</span><h2>Terhubung</h2><p>Satu fondasi untuk membangun pengalaman kerja yang konsisten.</p></article>
                        <article><span className="principle-number">03</span><h2>Bertanggung jawab</h2><p>Akses dan perubahan dirancang agar dapat dipahami serta ditelusuri.</p></article>
                    </section>
                </main>

                <footer className="welcome-footer"><span>{appName}</span><span>Dibangun selangkah demi selangkah.</span></footer>
            </div>
        </>
    );
}
