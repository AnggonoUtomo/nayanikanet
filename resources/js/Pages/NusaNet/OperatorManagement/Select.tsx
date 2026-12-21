import { Head, useForm, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import type { FoundationPageProps } from '../../../Types';
export default function Select({memberships,systemAccess=false}:{systemAccess?:boolean;memberships:{operator_id:string;name:string;code:string;status:string;membership_status:string;role:string}[]}) {
 const {ziggy}=usePage<FoundationPageProps>().props;const route=useRoute({...ziggy,location:new URL(ziggy.location)});const form=useForm({operator_id:''});
 return <ApplicationLayout title="Pilih operator"><Head title="Pilih operator"/><NusaPageHeader title="Pilih operator" icon="users" description={systemAccess?'Super System memiliki seluruh hak akses. Pilih operator untuk menentukan data yang akan dikelola.':'Akses mengikuti keanggotaan dan status operator saat ini.'}/><section className="shell-card settings-editor">{memberships.length===0 && <p>{systemAccess?'Belum ada operator aktif. Kelola operator melalui menu Operator.':'Belum ada keanggotaan operator. Hubungi pengelola.'}</p>}{memberships.map(m=><div className="settings-preview" key={m.operator_id}><strong>{m.name} · {m.code}</strong><span>{m.role} · {m.status==='ACTIVE'?'Operator aktif':m.status==='PENDING_ACTIVATION'?'Menunggu aktivasi':'Akses operator dibatasi'}</span>{m.status==='ACTIVE' && m.membership_status==='ACTIVE' && <button className="primary-button" disabled={form.processing} onClick={()=>{form.transform(()=>({operator_id:m.operator_id}));form.post(route('tenant.context'));}}>Masuk ruang operator</button>}</div>)}</section></ApplicationLayout>;
}
