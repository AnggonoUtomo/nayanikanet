import NusaFormField from '../../../Components/NusaFormField';
import type { OperatorDefinition, OperatorValue } from './SettingsForm';

type Props = { definitions: OperatorDefinition[]; values: Record<string, OperatorValue>; errors: Record<string, string>; disabled: boolean; readOnly?: boolean; onChange: (key: string, value: OperatorValue) => void };

export default function SettingsFields({ definitions, values, errors, disabled, readOnly = false, onChange }: Props) {
    return <fieldset className="settings-fields" disabled={disabled}><legend className="sr-only">Isian pengaturan</legend>{definitions.map(d => {
        const id = `operator-${d.key.replaceAll('.', '-')}`;
        const value = values[d.key];
        const error = errors[`values.${d.key}`];
        const required = !['profile.phone', 'billing.footer'].includes(d.key);
        if (readOnly) {
            const display = Array.isArray(value) ? value.map(key => d.options?.[key] ?? key).join(', ') : d.options?.[String(value)] ?? String(value ?? '');
            return <NusaFormField key={d.key} id={id} label={d.label} group>{() => <p className="field-description">{display || 'Belum diisi'}</p>}</NusaFormField>;
        }
        if (d.type === 'string_array') return <NusaFormField key={d.key} id={id} label={d.label} error={error} group description="Seorang Owner dapat mengubah metode pembayaran manual yang ditampilkan.">{control => <div id={control.id}>{Object.entries(d.options ?? {}).map(([key, label]) => <label key={key} className="settings-toggle"><input id={`${id}-${key}`} name={d.key} type="checkbox" checked={Array.isArray(value) && value.includes(key)} aria-describedby={control['aria-describedby']} onChange={event => onChange(d.key, event.target.checked ? [...(Array.isArray(value) ? value : []), key] : (Array.isArray(value) ? value : []).filter(item => item !== key))} />{label}</label>)}</div>}</NusaFormField>;
        return <NusaFormField key={d.key} id={id} label={d.label} error={error} required={required}
            description={d.key === 'billing.issue_day' ? 'Tanggal 1–28 setiap bulan.' : d.key === 'billing.grace_days' ? '0–31 hari; tidak menghentikan layanan otomatis.' : undefined}>{control =>
                d.options ? <select {...control} name={d.key} value={String(value)} onChange={event => onChange(d.key, event.target.value)}>{!Object.hasOwn(d.options, String(value)) && <option value={String(value)}>{String(value)}</option>}{Object.entries(d.options).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select>
                    : ['profile.address', 'billing.footer'].includes(d.key) ? <textarea {...control} className="operator-settings-textarea" name={d.key} rows={3} maxLength={d.max} value={String(value)} onChange={event => onChange(d.key, event.target.value)} />
                        : <input {...control} name={d.key} type={d.type === 'integer' ? 'number' : 'text'} min={d.key === 'billing.grace_days' ? 0 : d.type === 'integer' ? 1 : undefined} max={d.type === 'integer' ? d.max : undefined} step={d.type === 'integer' ? 1 : undefined} maxLength={d.type === 'string' ? d.max : undefined} value={String(value)} onChange={event => onChange(d.key, event.target.value)} />
            }</NusaFormField>;
    })}</fieldset>;
}
