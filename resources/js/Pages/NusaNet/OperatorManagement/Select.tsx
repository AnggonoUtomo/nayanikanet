import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaFormField from '../../../Components/NusaFormField';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { FoundationPageProps } from '../../../Types';
export default function Select({memberships}:{memberships:{operator_id:string;name:string;code:string;status:string;membership_status:string;role:string}[]}) {
 const {ziggy}=usePage<FoundationPageProps>().props;const route=useRoute({...ziggy,location:new URL(ziggy.location)});const form=useForm({operator_id:''});
 return <ApplicationLayout title="Pilih operator"><Head title="Pilih operator"/><NusaPageHeader title="Pilih operator" icon="users" description="Akses mengikuti keanggotaan dan status operator saat ini."/><section className="shell-card settings-editor">{memberships.length===0 && <p>Belum ada keanggotaan operator. Hubungi pengelola.</p>}{memberships.map(m=><div className="settings-preview" key={m.operator_id}><strong>{m.name} · {m.code}</strong><span>{m.role} · {m.status==='ACTIVE'?'Operator aktif':m.status==='PENDING_ACTIVATION'?'Menunggu aktivasi':'Akses operator dibatasi'}</span><button className="primary-button" disabled={form.processing || m.status!=='ACTIVE' || m.membership_status!=='ACTIVE'} onClick={()=>{form.transform(()=>({operator_id:m.operator_id}));form.post(route('tenant.context'));}}>Masuk ruang operator</button></div>)}</section></ApplicationLayout>;
}
