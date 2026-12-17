import { Head, Link, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import type { FoundationPageProps } from '../../../Types';
import type { Operator } from './OperatorTypes';

export default function Dashboard({ operator, role }: { operator: Operator; role: string }) {
    const { ziggy, impersonation } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    return <ApplicationLayout title="Beranda Operator"><Head title="Beranda Operator" />
        <NusaPageHeader title={operator.name} icon="home" eyebrow="NUSANET / OPERATOR" description={`${operator.code} · ${role}`} actions={!impersonation && <Link className="secondary-button" href={route('tenant.select', { reset: 1 })}>Pilih operator</Link>} />
        <section className="shell-card settings-editor"><h2>Ruang operator siap digunakan</h2><p>Anda masuk sebagai {role}. Akses dibatasi pada {operator.name}.</p>
            <NusaPermissionGuard anyOf={['tenant.members.view', 'tenant.settings.view']}><div className="page-actions"><NusaPermissionGuard permission="tenant.members.view"><Link className="secondary-button" href={route('tenant.members.index')}>Pengguna Operator</Link></NusaPermissionGuard><NusaPermissionGuard permission="tenant.settings.view"><Link className="primary-button" href={route('tenant.settings.index')}>Buka Pengaturan Operator</Link></NusaPermissionGuard></div></NusaPermissionGuard>
            <p className="field-description">Pelanggan tersedia melalui menu sesuai izin Anda. Tagihan dan jaringan akan tersedia pada tahap berikutnya.</p>
        </section>
    </ApplicationLayout>;
}
