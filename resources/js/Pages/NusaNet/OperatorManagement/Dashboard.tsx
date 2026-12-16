import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaFormField from '../../../Components/NusaFormField';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { FoundationPageProps } from '../../../Types';
import type {Operator} from './OperatorTypes';
export default function Dashboard({operator,role,canSettings}:{operator:Operator;role:string;canSettings:boolean}) {
 const {ziggy}=usePage<FoundationPageProps>().props;const route=useRoute({...ziggy,location:new URL(ziggy.location)});
 return <ApplicationLayout title="Beranda Operator"><Head title="Beranda Operator"/><NusaPageHeader title={operator.name} icon="home" eyebrow="NUSANET / OPERATOR" description={`${operator.code} · ${role}`} actions={<Link className="secondary-button" href={route('tenant.select',{reset:1})}>Pilih operator</Link>}/><section className="shell-card settings-editor"><h2>Ruang operator siap digunakan</h2><p>Anda masuk sebagai {role}. Akses dibatasi pada {operator.name}.</p>{canSettings && <Link className="secondary-button" href={route('tenant.members.index')}>Kelola Pengguna Operator</Link>}{canSettings && <Link className="primary-button" href={route('tenant.settings.index')}>Buka Pengaturan Operator</Link>}<p className="field-description">Modul pelanggan, tagihan dan jaringan akan tersedia pada tahap berikutnya.</p></section></ApplicationLayout>;
}
