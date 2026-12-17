import { Head, Link, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import type { FoundationPageProps } from '../../../Types';
import type { Operator } from './OperatorTypes';

export default function Dashboard({ operator, role, canSettings }: { operator: Operator; role: string; canSettings: boolean }) {
    const { ziggy, impersonation } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    return <ApplicationLayout title="Beranda Operator"><Head title="Beranda Operator" />
        <NusaPageHeader title={operator.name} icon="home" eyebrow="NUSANET / OPERATOR" description={`${operator.code} · ${role}`} actions={!impersonation && <Link className="secondary-button" href={route('tenant.select', { reset: 1 })}>Pilih operator</Link>} />
        <section className="shell-card settings-editor"><h2>Ruang operator siap digunakan</h2><p>Anda masuk sebagai {role}. Akses dibatasi pada {operator.name}.</p>
            {canSettings && <div className="page-actions"><Link className="secondary-button" href={route('tenant.members.index')}>Pengguna Operator</Link><Link className="primary-button" href={route('tenant.settings.index')}>Buka Pengaturan Operator</Link></div>}
            <p className="field-description">Modul pelanggan, tagihan dan jaringan akan tersedia pada tahap berikutnya.</p>
        </section>
    </ApplicationLayout>;
}
