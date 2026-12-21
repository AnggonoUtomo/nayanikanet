import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, useForm, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaFormField from '../../../Components/NusaFormField';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { FoundationPageProps } from '../../../Types';
import {statusLabel,type Operator} from './OperatorTypes';
type Owner={id:string;name:string;email:string;status:string;verified:boolean};
export default function Show({operator,owners,version,canUpdate}:{operator:Operator;owners:Owner[];version:string;canUpdate:boolean}) {
 const {ziggy}=usePage<FoundationPageProps>().props;const route=useRoute({...ziggy,location:new URL(ziggy.location)});
 const form=useForm({status:'SUSPENDED',reason:'',version});const activation=useForm({});
 return <ApplicationLayout title={operator.name}><Head title={operator.name}/><NusaPageHeader icon="users" title={operator.name} description={`${operator.code} · ${operator.timezone}`} actions={<NusaPermissionLink permission="platform.operators.view" className="secondary-button" href={route('operators.index')}>Kembali ke operator</NusaPermissionLink>}/>
 <section className="shell-card settings-editor"><h2>Status aplikasi</h2><NusaStatusBadge tone={operator.status==='ACTIVE'?'success':'warning'}>{statusLabel[operator.status]}</NusaStatusBadge><p>Perubahan status membatasi akses aplikasi. Layanan internet pada router tetap mengikuti keputusan jaringan terpisah.</p>
 <h2>Owner</h2>{owners.map(owner=><div className="settings-preview" key={owner.id}><strong>{owner.name}</strong><span>{owner.email}</span><span>{owner.verified?'Email terverifikasi':'Menunggu verifikasi email'} · {owner.status==='ACTIVE'?'Keanggotaan aktif':'Keanggotaan menunggu aktivasi'}</span>{!owner.verified && canUpdate && operator.status!=='CLOSED' && <button className="secondary-button" disabled={activation.processing} onClick={()=>activation.post(route('operators.activation',{operator:operator.id,membership:owner.id}),{preserveScroll:true,onSuccess:()=>toast.success('Aktivasi dikirim ulang.')})}>Kirim ulang aktivasi</button>}</div>)}{Object.values(activation.errors).map((error,i)=><p className="field-error" role="alert" key={i}>{String(error)}</p>)}
 {canUpdate && operator.status!=='CLOSED' && <form onSubmit={e=>{e.preventDefault();if(!window.confirm(`Ubah status ${operator.name}?`))return;form.transform(data=>({...data,version}));form.put(route('operators.update',{operator:operator.id}),{preserveScroll:true,onSuccess:()=>{form.reset('reason');toast.success('Status operator diperbarui.');}});}}>
 <h2>Ubah status</h2><NusaFormField id="status" label="Status tujuan" error={form.errors.status} required>{control=><select {...control} value={form.data.status} onChange={e=>form.setData('status',e.target.value)}><option value="SUSPENDED">Ditangguhkan</option><option value="ACTIVE">Aktif</option><option value="CLOSED">Ditutup permanen</option></select>}</NusaFormField>
 <NusaFormField id="reason" label="Alasan" required error={form.errors.reason}>{control=><textarea {...control} className="operator-settings-textarea" maxLength={1000} minLength={5} value={form.data.reason} onChange={e=>form.setData('reason',e.target.value)}/>}</NusaFormField>
 {form.errors.version && <p role="alert" className="field-error">{form.errors.version}</p>}<p className="field-description">Penutupan bersifat final, mempertahankan data, dan memerlukan pemeriksaan retensi bila data operasional tersedia.</p><button disabled={form.processing} className="primary-button">Simpan status</button></form>}</section></ApplicationLayout>;
}
