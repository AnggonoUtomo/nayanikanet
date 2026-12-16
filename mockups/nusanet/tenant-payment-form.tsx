import { useState } from 'react';
import { toast } from 'sonner';
import NusaFormSheet from '../../resources/js/Components/NusaFormSheet';
import { useAbilities, useDemo } from './context';
import { demoId, money, outstanding, today } from './model';
import { Details, Notice, NusaFormField } from './ui';

export default function PaymentForm({invoiceId,onClose}:{invoiceId?:string;onClose:()=>void}) {
    const {data,operator,setData,go,role}=useDemo();const can=useAbilities();const eligible=data.invoices.filter(i=>i.operatorId===operator.id&&i.state==='PUBLISHED'&&outstanding(i,data.payments)>0);
    const [selected,setSelected]=useState(invoiceId??eligible[0]?.id??'');const [amount,setAmount]=useState('');const [method,setMethod]=useState('Tunai');const [paymentDate,setPaymentDate]=useState(today);const [note,setNote]=useState('');const [error,setError]=useState('');
    const invoice=eligible.find(i=>i.id===selected);const remaining=invoice?outstanding(invoice,data.payments):0;const customer=data.customers.find(c=>c.id===invoice?.customerId);
    const submit=()=>{
        if(!can.payment||!invoice){setError('Pilih tagihan yang dapat dibayar dan peran yang berwenang.');return;}
        const nominal=Number(amount);const current=data.invoices.find(i=>i.id===invoice.id)!;const latest=outstanding(current,data.payments);
        if(!Number.isSafeInteger(nominal)||nominal<=0){setError('Nominal harus bilangan bulat rupiah, minimal Rp1.');return;}
        if(nominal>latest){setError(`Nominal melebihi sisa tagihan ${money(latest)}. Pembayaran tidak disimpan.`);return;}
        if(!/^\d{4}-\d{2}-\d{2}$/.test(paymentDate)||paymentDate>today){setError('Tanggal pembayaran harus sah dan tidak melewati tanggal contoh 15 Desember 2026.');return;}
        const id=demoId(`KWT/${operator.id}/202612`);setData(d=>({...d,payments:[{id,operatorId:operator.id,invoiceId:invoice.id,customerId:invoice.customerId,amount:nominal,method,date:paymentDate,status:'CONFIRMED',note,actor:role==='Kasir'?'Nadia Putri · Kasir':operator.owner+' · Owner'},...d.payments],audit:[{id:demoId('AUD'),operatorId:operator.id,actor:role,effective:role,event:'payment.confirmed',target:invoice.id,date:'15 Des, 10.00',result:'Terkonfirmasi'},...d.audit]}));toast.success('Pembayaran contoh terkonfirmasi. Kuitansi tersedia; jaringan tidak diubah.');onClose();go('/tenant/payments',{receipt:id});
    };
    return <NusaFormSheet open onOpenChange={open=>{if(!open)onClose();}} mode="create" title="Catat pembayaran manual" description="Satu pembayaran untuk satu tagihan. Pembayaran sebagian diperbolehkan." presentation="dialog" dirty={!!amount||!!note} error={error} errors={error?{amount:error}:undefined} submitLabel="Konfirmasi pembayaran" submitDisabled={!invoice||!can.payment} onDiscard={()=>{setAmount('');setNote('');}} onSubmit={submit}>
        <NusaFormField id="payment-invoice" label="Tagihan" required>{control=><select {...control} value={selected} onChange={e=>{setSelected(e.target.value);setError('');}}>{eligible.map(i=><option key={i.id} value={i.id}>{data.customers.find(c=>c.id===i.customerId)?.name} · {i.id}</option>)}</select>}</NusaFormField>
        {invoice&&<div className="nn-payment-summary"><Details items={[["Pelanggan",customer?.name],['Sisa tagihan',<strong>{money(remaining)}</strong>]]}/></div>}
        <NusaFormField id="payment-amount" label="Nominal pembayaran (rupiah)" required error={error||undefined} description={`Maksimal ${money(remaining)}. Gunakan bilangan bulat tanpa pemisah.`}>{control=><input {...control} type="number" inputMode="numeric" min={1} max={remaining} step={1} placeholder="Contoh: 50000" value={amount} onChange={e=>{setAmount(e.target.value);setError('');}}/>}</NusaFormField>
        <button type="button" className="text-button" onClick={()=>setAmount(String(remaining))}>Isi sebesar sisa tagihan</button>
        <div className="nn-form-grid"><NusaFormField id="payment-method" label="Metode" required>{control=><select {...control} value={method} onChange={e=>setMethod(e.target.value)}><option>Tunai</option><option>Transfer manual</option></select>}</NusaFormField><NusaFormField id="payment-date" label="Tanggal pembayaran" required>{control=><input {...control} type="date" max={today} value={paymentDate} onChange={e=>setPaymentDate(e.target.value)}/>}</NusaFormField></div>
        <NusaFormField id="payment-note" label="Catatan / referensi transfer">{control=><textarea {...control} rows={2} value={note} onChange={e=>setNote(e.target.value)} placeholder="Catatan opsional, tanpa data rahasia"/>}</NusaFormField>
        <Notice>Pembayaran terkonfirmasi tidak menjalankan restore otomatis. Admin Jaringan meninjau dan meminta pemulihan secara manual.</Notice>
    </NusaFormSheet>;
}
