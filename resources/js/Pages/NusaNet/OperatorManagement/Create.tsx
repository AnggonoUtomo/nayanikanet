import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, useForm, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaFormField from '../../../Components/NusaFormField';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import type { FoundationPageProps } from '../../../Types';
export default function Create() {
 const {ziggy}=usePage<FoundationPageProps>().props;const route=useRoute({...ziggy,location:new URL(ziggy.location)});
 const form=useForm({code:'',name:'',timezone:'Asia/Jakarta',owner_name:'',owner_email:'',password:''});
 const labels:Record<keyof typeof form.data,string>={code:'Kode operator',name:'Nama operator',timezone:'Zona waktu',owner_name:'Nama Owner',owner_email:'Email Owner',password:'Kata sandi awal Owner'};
 return <ApplicationLayout title="Tambah operator"><Head title="Tambah operator"/><NusaPageHeader title="Tambah operator" icon="users" description="Operator aktif setelah Owner memverifikasi email." actions={<NusaPermissionLink permission="platform.operators.view" className="secondary-button" href={route('operators.index')}>Kembali</NusaPermissionLink>}/>
 <section className="shell-card settings-editor"><form onSubmit={e=>{e.preventDefault();form.post(route('operators.store'),{onSuccess:()=>{form.reset('password');toast.success('Operator dibuat; aktivasi Owner diperlukan.');},onFinish:()=>form.reset('password')});}}>
 {(Object.keys(form.data) as (keyof typeof form.data)[]).map(key=><NusaFormField key={key} id={key} label={labels[key]} required error={form.errors[key]} description={key==='password'?'Sedikitnya 12 karakter, huruf besar, huruf kecil, angka dan simbol. Bagikan melalui saluran pribadi.':undefined}>{control=><input {...control} type={key==='password'?'password':key==='owner_email'?'email':'text'} autoComplete={key==='password'?'new-password':key==='owner_email'?'email':'off'} value={form.data[key]} onChange={e=>form.setData(key,e.target.value)} disabled={form.processing}/>}</NusaFormField>)}
 {(form.errors as Record<string,string>).form && <p role="alert" className="field-error">{(form.errors as Record<string,string>).form}</p>}<button className="primary-button" disabled={form.processing}>Buat operator dan kirim aktivasi</button></form></section></ApplicationLayout>;
}
