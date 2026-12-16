import { useState } from 'react';
import { Power, RotateCcw } from 'lucide-react';
import { toast } from 'sonner';
import { useAbilities, useDemo } from './context';
import { demoId, outstanding, today, type Customer } from './model';
import { Button, Editor, type EditorSpec, Notice } from './ui';

export function NetworkActions({ customer }: { customer: Customer }) {
    const { data, setData, operator, go } = useDemo(); const can = useAbilities(); const [editor, setEditor] = useState<EditorSpec | null>(null);
    const remaining = data.invoices.filter(i=>i.customerId===customer.id&&i.state==='PUBLISHED').reduce((n,i)=>n+outstanding(i,data.payments),0);
    const blocked = customer.mapping !== 'MANAGED';
    const request = (operation: 'Suspend' | 'Restore') => setEditor({ title: `${operation} ${customer.name}`, description: `Target tepat: ${customer.router} / ${customer.username}. Satu tindakan manual, tanpa operasi massal.`, fields: [{ name:'reason',label:'Alasan tindakan',type:'textarea',required:true }, { name:'username',label:'Ketik ulang nama pengguna PPPoE',required:true,hint:customer.username }], label:'Ajukan tugas contoh', extra:<Notice tone="warning">Ini membuat permintaan contoh berstatus tertunda. Hasil baru terkonfirmasi setelah pembacaan ulang. Tidak ada perintah dikirim ke router.</Notice>, onSave: v=>{
        if(!can.network) return 'Hanya Admin Jaringan yang dapat mengajukan tindakan ini.';
        if(blocked) return 'Pemetaan harus MANAGED dan tepat sebelum dapat ditulis.';
        if(v.username!==customer.username) return 'Nama pengguna harus sama persis dengan target.';
        if(v.reason.trim().length<8) return 'Tuliskan alasan minimal 8 karakter.';
        if(operation==='Restore'&&remaining>0) return 'Masih ada sisa tagihan. Periksa kelayakan sebelum restore.';
        const revision=Math.max(0,...data.jobs.filter(j=>j.customerId===customer.id).map(j=>j.revision))+1; const id=demoId('JOB-'+operator.id);
        setData(d=>({...d,jobs:[{id,operatorId:operator.id,customerId:customer.id,username:customer.username,router:customer.router,operation,status:'Tertunda',reason:v.reason,revision,observed:'Belum ada pembacaan ulang',created:today},...d.jobs.map(j=>j.customerId===customer.id&&!['Terverifikasi','Gagal','Dibatalkan','Digantikan'].includes(j.status)?{...j,status:'Digantikan'}:j)]}));
        toast.info('Permintaan contoh dibuat. Hasil router belum terverifikasi.'); go('/tenant/jobs',{id});
    }});
    if(!can.network) return <p className="nn-subtle">Tindakan jaringan hanya tersedia bagi Admin Jaringan. Status bisnis dan pembayaran tetap terpisah.</p>;
    return <>{blocked&&<Notice tone="warning">Pemetaan belum MANAGED. Periksa pencocokan sebelum mengajukan tindakan.</Notice>}<div className="nn-action-row"><Button variant="danger" disabled={blocked} onClick={()=>request('Suspend')}><Power size={15} />Suspend manual</Button><Button disabled={blocked||remaining>0} onClick={()=>request('Restore')}><RotateCcw size={15} />Restore manual</Button></div><p className="nn-subtle">{remaining>0?'Restore belum layak: masih ada sisa tagihan.':'Tidak ada sisa tagihan; restore tetap diajukan manual.'}</p>{editor&&<Editor spec={editor} onClose={()=>setEditor(null)} />}</>;
}
