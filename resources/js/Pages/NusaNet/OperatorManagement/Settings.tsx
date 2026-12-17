import { Head, useForm, usePage } from '@inertiajs/react';
import { Save, SlidersHorizontal } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { useRoute } from 'ziggy-js';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import useUnsavedChanges from '../../../Hooks/useUnsavedChanges';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import { focusFirstInvalid } from '../../../Support/FormNavigation';
import type { FoundationPageProps } from '../../../Types';
import SettingsFields from './SettingsFields';
import { operatorGroupValues, type OperatorSettings, type OperatorValue } from './SettingsForm';

type Props = { operator: { id: string; code: string; name: string }; settings: OperatorSettings };

function Editor({ settings, group, onGroupChange, formRef }: { settings: OperatorSettings; group: string; onGroupChange: (group: string) => void; formRef: React.RefObject<HTMLFormElement | null> }) {
    const { ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const form = useForm({ group, version: settings.version, values: operatorGroupValues(settings.definitions, group, settings.values) as Record<string, OperatorValue> });
    const [mounted, setMounted] = useState(false), [message, setMessage] = useState('');
    const canUpdate = settings.canUpdate && (!settings.allowedGroups || settings.allowedGroups.includes(group)) && (group !== 'methods' || settings.canUpdatePaymentMethods);
    const ownSubmit = useUnsavedChanges(form.isDirty, form.processing);
    useEffect(() => setMounted(true), []);
    useEffect(() => { if (Object.keys(form.errors).length) focusFirstInvalid(formRef.current); }, [form.errors, formRef]);
    const changeGroup = (next: string) => {
        if (form.processing || next === group) return;
        if (form.isDirty && !window.confirm('Perubahan belum disimpan. Pindah kelompok dan buang perubahan?')) return;
        onGroupChange(next);
    };
    const submit = () => {
        if (!canUpdate || !mounted || form.processing) return;
        setMessage('');
        form.transform(data => ({ ...data, values: operatorGroupValues(settings.definitions, group, data.values) }));
        ownSubmit(() => form.put(route('tenant.settings.update'), { preserveScroll: true,
            onSuccess: () => { form.setDefaults(); toast.success('Pengaturan operator berhasil disimpan.'); },
            onError: errors => setMessage(errors.version ?? errors.group ?? Object.values(errors)[0] ?? 'Pengaturan belum tersimpan.'),
            onNetworkError: () => { setMessage('Koneksi terputus. Isian belum tersimpan; coba kembali.'); return false; },
        }));
    };
    const draft = { ...settings.values, ...form.data.values };
    return <div className="settings-workspace"><nav className="shell-card settings-groups" aria-label="Kelompok pengaturan operator">{Object.entries(settings.groups).map(([key, label]) => <button key={key} type="button" aria-current={group === key ? 'page' : undefined} disabled={!mounted || form.processing} onClick={() => changeGroup(key)}><SlidersHorizontal size={16} /><span>{label}</span></button>)}</nav>
        <section className="shell-card settings-editor"><div className="access-section-heading"><h2>{settings.groups[group]}</h2><NusaStatusBadge tone={canUpdate ? 'info' : 'neutral'}>{canUpdate ? 'Dapat diubah' : 'Hanya baca'}</NusaStatusBadge></div>
            <p className="field-description">Pengaturan hanya berlaku pada operator ini. Perubahan yang disimpan dicatat pada log audit.</p>
            <form ref={formRef} onSubmit={event => { event.preventDefault(); submit(); }} aria-busy={form.processing}>
                <SettingsFields definitions={settings.definitions.filter(d => d.group === group)} values={form.data.values} errors={form.errors as Record<string, string>} readOnly={!canUpdate} disabled={!mounted || form.processing} onChange={(key, value) => form.setData('values', { ...form.data.values, [key]: value })} />
                {group === 'billing' && <div className="settings-preview" aria-label="Pratinjau pengaturan tagihan"><strong>Contoh pengaturan, belum menerbitkan tagihan</strong><span>Terbit tanggal {String(draft['billing.issue_day'])}; jatuh tempo tanggal {String(draft['billing.due_day'])} setiap bulan.</span><span>Awalan tagihan: {String(draft['billing.invoice_prefix'])} · kuitansi: {String(draft['billing.receipt_prefix'])}</span><span>Siklus bulanan tetap · Rupiah bulat</span></div>}
                {group === 'connection' && <p className="settings-preview">Mengubah pilihan bawaan tidak memindahkan koneksi aktif. Perpindahan mode diajukan dan diverifikasi terpisah.</p>}
                {group === 'methods' && !canUpdate && <p className="settings-readonly">Metode pembayaran hanya dapat diubah oleh Owner.</p>}
                {!canUpdate && group !== 'methods' && <p className="settings-readonly">Kelompok ini hanya dapat dibaca pada sesi atau peran Anda saat ini.</p>}{message && <p role="alert" className="field-error">{message}</p>}
                {canUpdate && <div className="settings-footer"><span className="field-description" role="status">{form.processing ? 'Menyimpan…' : form.isDirty ? 'Ada perubahan belum disimpan' : 'Tidak ada perubahan'}</span><button type="submit" className="primary-button" disabled={!mounted || !form.isDirty || form.processing}><Save size={16} />Simpan pengaturan</button></div>}
                <noscript>Aktifkan JavaScript untuk mengubah pengaturan.</noscript>
            </form>
        </section></div>;
}

export default function Settings({ operator, settings }: Props) {
    const [group, setGroup] = useState('profile');
    const formRef = useRef<HTMLFormElement>(null);
    return <ApplicationLayout title="Pengaturan Operator" commands={[{ id: 'operator-settings.save', label: 'Simpan pengaturan operator', group: 'Halaman ini', icon: 'settings', shortcut: 'ctrl+s', available: settings.canUpdate && (!settings.allowedGroups || settings.allowedGroups.includes(group)) && (group !== 'methods' || settings.canUpdatePaymentMethods), run: () => formRef.current?.requestSubmit() }]}><Head title="Pengaturan Operator" />
        <NusaPageHeader title="Pengaturan Operator" description={`${operator.name} · ${operator.code}`} eyebrow="NUSANET / OPERATOR" icon="settings" />
        <p className="settings-preview">Pengaturan Operator terpisah dari Pengaturan Global pusat. Jangan memasukkan kata sandi, token, atau kredensial koneksi ke formulir ini.</p>
        <Editor key={`${group}:${settings.version}`} settings={settings} group={group} onGroupChange={setGroup} formRef={formRef} />
    </ApplicationLayout>;
}
