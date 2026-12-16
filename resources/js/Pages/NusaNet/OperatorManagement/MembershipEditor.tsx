import { useForm, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import { toast } from 'sonner';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import NusaFormField from '../../../Components/NusaFormField';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import type { FoundationPageProps } from '../../../Types';
export type Member = {id:string;name:string;email:string;role:string;role_key:string;status:string;version:string;canManage:boolean;needsActivation:boolean};
export default function MembershipEditor({member,roles,onClose}:{member:Member|null;roles:Record<string,string>;onClose:()=>void}) {
 const {ziggy}=usePage<FoundationPageProps>().props; const route=useRoute({...ziggy,location:new URL(ziggy.location)});
 const form=useForm({mode:'new',email:'',name:'',password:'',role:member?.role_key??Object.keys(roles).find(r=>r==='cashier')??'owner',status:member?.status==='SUSPENDED'?'SUSPENDED':'ACTIVE',version:member?.version??''});
 const ownSubmit=useUnsavedChanges(form.isDirty,form.processing);
 const submit=()=>ownSubmit(()=>{
  form.transform(data=>member?{role:data.role,status:data.status,version:data.version}:data.mode==='existing'?{mode:data.mode,email:data.email,role:data.role}:{mode:data.mode,email:data.email,name:data.name,password:data.password,role:data.role});
  const options={preserveScroll:true,onSuccess:()=>{form.setDefaults();toast.success(member?'Keanggotaan diperbarui.':'Keanggotaan dibuat; akun baru perlu aktivasi.');onClose();},onFinish:()=>form.reset('password')};
  if(member)form.put(route('tenant.members.update',{membership:member.id}),options);else form.post(route('tenant.members.store'),options);
 });
 return <NusaFormSheet open onOpenChange={open=>{if(!open)onClose();}} mode={member?'edit':'create'} title={member?`Kelola ${member.name}`:'Tambah pengguna operator'} description="Keanggotaan hanya berlaku pada operator ini. Identitas akun bersifat global." onSubmit={submit} onDiscard={()=>form.reset()} dirty={form.isDirty} pending={form.processing} errors={form.errors} error={Object.values(form.errors)[0]} submitLabel={member?'Simpan keanggotaan':'Tambah keanggotaan'}>
 {!member && <><NusaFormField id="mode" label="Jenis akun">{control=><select {...control} value={form.data.mode} onChange={e=>form.setData('mode',e.target.value)}><option value="new">Buat akun baru dan kirim aktivasi</option><option value="existing">Gunakan akun aktif terverifikasi</option></select>}</NusaFormField>
 <NusaFormField id="member-email" label="Email" required error={form.errors.email}>{control=><input {...control} type="email" autoComplete="email" value={form.data.email} onChange={e=>form.setData('email',e.target.value)}/>}</NusaFormField>
 {form.data.mode==='new' && <><NusaFormField id="member-name" label="Nama" required error={form.errors.name}>{control=><input {...control} maxLength={255} value={form.data.name} onChange={e=>form.setData('name',e.target.value)}/>}</NusaFormField><NusaFormField id="member-password" label="Kata sandi awal" required error={form.errors.password} description="Sedikitnya 12 karakter, huruf besar/kecil, angka dan simbol. Bagikan secara pribadi.">{control=><input {...control} type="password" autoComplete="new-password" value={form.data.password} onChange={e=>form.setData('password',e.target.value)}/>}</NusaFormField></>}</>}
 <NusaFormField id="member-role" label="Peran tetap" required error={form.errors.role}>{control=><select {...control} value={form.data.role} onChange={e=>form.setData('role',e.target.value)}>{Object.entries(roles).map(([key,label])=><option key={key} value={key}>{label}</option>)}</select>}</NusaFormField>
 {member && <><p>{member.email}</p><NusaFormField id="member-status" label="Status keanggotaan" required error={form.errors.status}>{control=><select {...control} value={form.data.status} onChange={e=>form.setData('status',e.target.value)}><option value="ACTIVE">Aktif</option><option value="SUSPENDED">Ditangguhkan</option></select>}</NusaFormField><p className="field-description">Owner aktif terakhir dilindungi. Menangguhkan keanggotaan tidak menonaktifkan akun pada operator lain.</p></>}
 </NusaFormSheet>;
}
