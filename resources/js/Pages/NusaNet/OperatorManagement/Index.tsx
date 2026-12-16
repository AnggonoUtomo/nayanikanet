import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaFormField from '../../../Components/NusaFormField';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { FoundationPageProps } from '../../../Types';
import NusaDataTable from '../../../Components/NusaDataTable';
import type { TablePayload } from '../../../Types/tables';
import { statusLabel, type Operator } from './OperatorTypes';
export default function Index({ table, canCreate }: {table: TablePayload<Operator>;canCreate:boolean}) {
 const {ziggy}=usePage<FoundationPageProps>().props; const route=useRoute({...ziggy,location:new URL(ziggy.location)});
 return <ApplicationLayout title="Operator"><Head title="Operator"/><NusaPageHeader title="Operator" icon="users" eyebrow="NUSANET / PLATFORM" description="Kelola pendaftaran dan akses aplikasi operator." actions={canCreate && <Link className="primary-button" href={route('operators.create')}>Tambah operator</Link>}/>
 <NusaDataTable title="Daftar operator" defaultViewLabel="Semua operator" searchDescription="Cari nama atau kode operator" table={table} result={null} tableExport={null} renderCell={(key,row)=> key==='name'?<Link href={route('operators.show',{operator:row.id})}><strong>{row.name}</strong></Link>:key==='status'?<NusaStatusBadge tone={row.status==='ACTIVE'?'success':'warning'}>{statusLabel[row.status]}</NusaStatusBadge>:String(row[key as keyof Operator]??'')}/></ApplicationLayout>;
}
