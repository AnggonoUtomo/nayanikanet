import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { FoundationPageProps } from '../../../Types';
import type { TablePayload } from '../../../Types/tables';
import MembershipEditor, {type Member} from './MembershipEditor';
export default function Members({operator,table,roles,canManage}:{operator:{id:string;name:string;code:string};table:TablePayload<Member>;roles:Record<string,string>;canManage:boolean}) {
 const {ziggy}=usePage<FoundationPageProps>().props;const route=useRoute({...ziggy,location:new URL(ziggy.location)});const [editing,setEditing]=useState<Member|null|undefined>();const activation=useForm({});
 return <ApplicationLayout title="Pengguna Operator"><Head title="Pengguna Operator"/><NusaPageHeader title="Pengguna Operator" icon="users" eyebrow="NUSANET / OPERATOR" description={`${operator.name} · ${operator.code}`} actions={<>{canManage && <button className="primary-button" onClick={()=>setEditing(null)}>Tambah pengguna</button>}<NusaPermissionLink permission="tenant.workspace.view" className="secondary-button" href={route('tenant.dashboard')}>Beranda operator</NusaPermissionLink></>}/>
 <p className="settings-preview">Empat peran tetap: Owner, Admin, Kasir, dan Admin Jaringan. Owner mengelola seluruh peran; Admin mengelola Kasir dan Admin Jaringan. Peran platform terpisah.</p>
 {Object.values(activation.errors).map((error,i)=><p className="field-error" role="alert" key={i}>{String(error)}</p>)}
 <NusaDataTable title="Anggota operator" defaultViewLabel="Semua anggota" table={table} result={null} tableExport={null} searchDescription="Cari nama atau email anggota" renderCell={(key,row)=>key==='name'?<div><strong>{row.name}</strong>{row.canManage && <button className="table-link" onClick={()=>setEditing(row)} aria-label={`Kelola ${row.name}`}>Kelola</button>}</div>:key==='status'?<div><NusaStatusBadge tone={row.status==='ACTIVE'?'success':'warning'}>{row.status==='ACTIVE'?'Aktif':row.status==='SUSPENDED'?'Ditangguhkan':'Menunggu aktivasi'}</NusaStatusBadge>{row.needsActivation && row.canManage && <button className="secondary-button" disabled={activation.processing} onClick={()=>activation.post(route('tenant.members.activation',{membership:row.id}),{preserveScroll:true,onSuccess:()=>toast.success('Aktivasi dikirim ulang.')})}>Kirim ulang aktivasi</button>}</div>:String(row[key as keyof Member]??'')}/>
 {editing!==undefined && <MembershipEditor member={editing} roles={roles} onClose={()=>setEditing(undefined)}/>}</ApplicationLayout>;
}
