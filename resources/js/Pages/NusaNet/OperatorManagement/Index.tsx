import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, useForm, usePage } from '@inertiajs/react';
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
 return <ApplicationLayout title="Operator"><Head title="Operator"/><NusaPageHeader title="Operator" icon="users" eyebrow="NUSANET / PLATFORM" description="Kelola pendaftaran dan akses aplikasi operator." actions={canCreate && <NusaPermissionLink permission="platform.operators.create" className="primary-button" href={route('operators.create')}>Tambah operator</NusaPermissionLink>}/>
 <NusaDataTable title="Daftar operator" defaultViewLabel="Semua operator" searchDescription="Cari nama atau kode operator" table={table} result={null} tableExport={null} renderCell={(key,row)=> key==='name'?<NusaPermissionLink permission="platform.operators.view" fallback={<><strong>{row.name}</strong></>} href={route('operators.show',{operator:row.id})}><strong>{row.name}</strong></NusaPermissionLink>:key==='status'?<NusaStatusBadge tone={row.status==='ACTIVE'?'success':'warning'}>{statusLabel[row.status]}</NusaStatusBadge>:String(row[key as keyof Operator]??'')}/></ApplicationLayout>;
}
