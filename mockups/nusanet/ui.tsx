import { useMemo, useState, type ReactNode } from 'react';
import { ArrowDown, ArrowUp, ArrowUpDown, ArrowRight, Check, ChevronRight, Download, Search, SlidersHorizontal, X } from 'lucide-react';
import { toast } from 'sonner';
import NusaStatusBadge from '../../resources/js/Components/NusaStatusBadge';
import NusaEmptyState from '../../resources/js/Components/NusaEmptyState';
import NusaPagination from '../../resources/js/Components/NusaPagination';
import NusaStatCard from '../../resources/js/Components/NusaStatCard';
import NusaFormField from '../../resources/js/Components/NusaFormField';
import NusaFormSheet from '../../resources/js/Components/NusaFormSheet';
import NusaPageHeader from '../../resources/js/Components/NusaPageHeader';
import { useDemo } from './context';

export { NusaEmptyState, NusaFormField, NusaStatCard };
export function PageHeader({ title, description, actions }: { title?: string; description?: string; actions?: ReactNode }) { const { screen, operator, role } = useDemo(); return <NusaPageHeader title={title ?? screen.title} description={description ?? screen.description} eyebrow={role.startsWith('Super') ? 'NUSANET / PLATFORM' : `${operator.name.toUpperCase()} / RUANG KERJA`} icon={screen.icon} actions={actions} shortcuts={[]} />; }
export function Badge({ children }: { children: string }) {
    const tone = /^(Aktif|Terverifikasi|Lunas|Terkonfirmasi|Siap|Sehat|MANAGED|Didukung|Terhubung|Selesai|Tersinkron|Dipasangkan|Akun aktif)$/.test(children) ? 'success' : /Gagal|Konflik|Ditolak|Tidak didukung|Dibatalkan|Dicabut|Diakhiri/.test(children) ? 'danger' : /Tunggu|Menunggu|Sebagian|Tertunda|Menurun|Usang|Dinonaktifkan|Tidak diketahui|Dihentikan|Belum/.test(children) ? 'warning' : 'neutral';
    return <NusaStatusBadge tone={tone}>{children}</NusaStatusBadge>;
}
export function Button({ children, onClick, variant = 'primary', disabled, type = 'button' }: { children: ReactNode; onClick?: () => void; variant?: 'primary' | 'secondary' | 'danger' | 'text'; disabled?: boolean; type?: 'submit' | 'button' }) {
    return <button type={type} className={variant === 'text' ? 'text-button' : `${variant}-button`} onClick={onClick} disabled={disabled}>{children}</button>;
}
export function Panel({ title, description, children, action, className = '' }: { title?: string; description?: string; children: ReactNode; action?: ReactNode; className?: string }) {
    return <section className={`shell-card nn-panel ${className}`}>{title && <header className="nn-panel-heading"><div><h2>{title}</h2>{description && <p>{description}</p>}</div>{action}</header>}{children}</section>;
}
export function Notice({ children, tone = 'info' }: { children: ReactNode; tone?: 'info' | 'warning' | 'success' }) { return <div className="nn-notice" data-tone={tone}><span className="nn-notice-dot" aria-hidden="true" /><div>{children}</div></div>; }
export function Stats({ items }: { items: { title: string; value: string | number; description: string; icon?: ReactNode }[] }) { return <div className="nn-stats">{items.map(item => <NusaStatCard key={item.title} {...item} />)}</div>; }
export function Details({ items }: { items: [string, ReactNode][] }) { return <dl className="nn-details">{items.map(([label, value]) => <div key={label}><dt>{label}</dt><dd>{value}</dd></div>)}</dl>; }
export function Tabs({ items, selected, onChange }: { items: { id: string; label: string; count?: number }[]; selected: string; onChange: (id: string) => void }) { return <nav className="nn-tabs" aria-label="Bagian halaman">{items.map(item => <button key={item.id} type="button" aria-current={selected === item.id ? 'page' : undefined} onClick={() => onChange(item.id)}>{item.label}{item.count !== undefined && <span>{item.count}</span>}</button>)}</nav>; }
export function LinkButton({ children, path, params, className = '' }: { children: ReactNode; path: string; params?: Record<string, string>; className?: string }) {
    const { go } = useDemo(); const href = `#${path}${params ? `?${new URLSearchParams(params)}` : ''}`;
    return <a className={`nn-link ${className}`} href={href} onClick={e => { if (!e.ctrlKey && !e.metaKey && !e.shiftKey) { e.preventDefault(); go(path, params); } }}>{children}</a>;
}
export function DownloadButton({ name, rows, label = 'Unduh CSV' }: { name: string; rows: (string | number)[][]; label?: string }) {
    return <Button variant="secondary" onClick={() => downloadCsv(name, rows)}><Download size={16} />{label}</Button>;
}
export function downloadCsv(name: string, rows: (string | number)[][]) {
    const csv = '\uFEFF'+rows.map(row => row.map(value => { const text=String(value); const safe=typeof value==='string'&&/^[\s]*[=+@-]/.test(text)?"'"+text:text; return `"${safe.replace(/"/g, '""')}"`; }).join(',')).join('\r\n');
    const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' })); const link = document.createElement('a'); link.href = url; link.download = name; link.click(); URL.revokeObjectURL(url); toast.success('File contoh berhasil disiapkan.');
}
type Column<T> = { key: keyof T & string; label: string; render?: (row: T) => ReactNode; numeric?: boolean };
export function DataTable<T extends { id: string }>({ title, rows, columns, actions, filters, onFilter, filterValue = 'Semua', searchPlaceholder = 'Cari nama atau nomor…', summary }: { title: string; rows: T[]; columns: Column<T>[]; actions?: (row: T) => ReactNode; filters?: string[]; onFilter?: (value: string) => void; filterValue?: string; searchPlaceholder?: string; summary?: string }) {
    const {data}=useDemo();const minimum=Number(data.globalSettings.searchMin);const initialSize=Number(data.globalSettings.pageSize);
    const [query, setQuery] = useState(''); const [localFilter, setLocalFilter] = useState('Semua'); const [page, setPage] = useState(1); const [size, setSize] = useState(initialSize); const [sort, setSort] = useState(''); const [direction, setDirection] = useState(1);
    const effectiveQuery = query.trim().length >= minimum ? query.trim().toLocaleLowerCase('id') : '';
    const filter = onFilter ? filterValue : localFilter;
    const filtered = useMemo(() => rows.filter(row => (!effectiveQuery || JSON.stringify(row).toLocaleLowerCase('id').includes(effectiveQuery)) && (filter === 'Semua' || Object.values(row).some(value => String(value) === filter))).sort((a, b) => {
        if (!sort) return 0; const left = a[sort as keyof T]; const right = b[sort as keyof T];
        return (typeof left === 'number' && typeof right === 'number' ? left-right : String(left).localeCompare(String(right), 'id', { numeric: true })) * direction;
    }), [rows, effectiveQuery, filter, sort, direction]);
    const last = Math.max(1, Math.ceil(filtered.length / size)); const current = Math.min(page, last); const visible = filtered.slice((current - 1) * size, current * size);
    return <section className="shell-card nn-table-panel" aria-label={title}><div className="nn-table-toolbar"><div className="nn-search"><Search size={17} aria-hidden="true" /><input name="mockup_table_search" type="search" aria-label={`Cari ${title.toLowerCase()}`} placeholder={searchPlaceholder} value={query} onChange={e => { setQuery(e.target.value); setPage(1); }} />{query && <button className="icon-button" aria-label="Hapus pencarian" onClick={() => setQuery('')}><X size={15} /></button>}</div><div className="nn-table-tools">{filters && <label><SlidersHorizontal size={16} aria-hidden="true" /><span className="sr-only">Saring status</span><select name="mockup_table_filter" aria-label={`Saring ${title.toLowerCase()}`} value={filter} onChange={e => { onFilter ? onFilter(e.target.value) : setLocalFilter(e.target.value); setPage(1); }}>{['Semua', ...filters].map(value => <option key={value}>{value}</option>)}</select></label>}<span className="nn-record-count">{filtered.length} data</span></div></div>
        {query.trim().length > 0 && query.trim().length < minimum && <p className="nn-search-help" role="status">Ketik minimal {minimum} karakter untuk mencari.</p>}
        {summary && <p className="nn-table-summary">{summary}</p>}
        {visible.length ? <div className="nn-table-scroll" tabIndex={0} role="region" aria-label={`Tabel ${title}; geser untuk melihat kolom lainnya`}><table className="nusa-table"><caption className="sr-only">{title}</caption><thead><tr>{columns.map(column => <th key={column.key} scope="col" className={column.numeric ? 'nn-numeric' : ''} aria-sort={sort === column.key ? direction === 1 ? 'ascending' : 'descending' : 'none'}><button type="button" onClick={() => { setSort(column.key); setDirection(sort === column.key ? -direction : 1); }}><span>{column.label}</span>{sort === column.key ? direction === 1 ? <ArrowUp size={13} /> : <ArrowDown size={13} /> : <ArrowUpDown size={13} />}</button></th>)}{actions && <th scope="col" className="nn-row-action">Tindakan</th>}</tr></thead><tbody>{visible.map(row => <tr key={row.id}>{columns.map(column => <td key={column.key} className={column.numeric ? 'nn-numeric' : ''}>{column.render ? column.render(row) : String(row[column.key] ?? '—')}</td>)}{actions && <td className="nn-row-action"><div className="nn-inline-actions">{actions(row)}</div></td>}</tr>)}</tbody></table></div> : <NusaEmptyState variant={rows.length ? 'search' : 'empty'} action={query || filter !== 'Semua' ? <Button variant="secondary" onClick={() => { setQuery(''); setLocalFilter('Semua'); onFilter?.('Semua'); }}>Reset pencarian</Button> : undefined} />}
        <NusaPagination meta={{ current_page: current, last_page: last, per_page: size, total: filtered.length, from: filtered.length ? (current - 1) * size + 1 : 0, to: Math.min(current * size, filtered.length) }} settings={{ search_min_chars: minimum, search_debounce_ms: 300, page_size_default: initialSize, page_size_options: [5, 10, 20, 50], show_total_records: true }} onPage={setPage} onSize={n => { setSize(n); setPage(1); }} />
    </section>;
}
export type FieldSpec = { name: string; label: string; type?: 'text' | 'email' | 'number' | 'date' | 'select' | 'textarea'; required?: boolean; options?: (string | { value: string; label: string })[]; hint?: string; min?: number; max?: number };
export type EditorSpec = { title: string; description: string; fields: FieldSpec[]; initial?: Record<string, string>; label?: string; extra?: ReactNode; onSave: (values: Record<string, string>) => string | void; mode?: 'create' | 'edit' };
export function Editor({ spec, onClose }: { spec: EditorSpec; onClose: () => void }) {
    const initial = Object.fromEntries(spec.fields.map(f => [f.name, spec.initial?.[f.name] ?? (typeof f.options?.[0] === 'string' ? f.options[0] : f.options?.[0]?.value) ?? '']));
    const [values, setValues] = useState(initial); const [errors, setErrors] = useState<Record<string, string>>({}); const [error, setError] = useState('');
    return <NusaFormSheet open onOpenChange={value => { if (!value) onClose(); }} mode={spec.fields.length===0?'view':spec.mode ?? 'create'} title={spec.title} description={spec.description} presentation="dialog" dirty={JSON.stringify(values) !== JSON.stringify(initial)} error={error} errors={errors} submitLabel={spec.label ?? 'Simpan contoh'} onDiscard={() => setValues(initial)} onSubmit={() => {
        const nextErrors: Record<string, string> = {};
        for (const field of spec.fields) {
            const value = values[field.name].trim();
            if (field.required && !value) nextErrors[field.name] = 'Bagian ini wajib diisi.';
            else if (field.type === 'email' && value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) nextErrors[field.name] = 'Masukkan alamat email yang benar.';
            else if (field.type === 'number' && value && (!Number.isSafeInteger(Number(value)) || (field.min !== undefined && Number(value) < field.min) || (field.max !== undefined && Number(value) > field.max))) nextErrors[field.name] = `Isi bilangan bulat${field.min !== undefined ? ` minimal ${field.min}` : ''}${field.max !== undefined ? ` dan maksimal ${field.max}` : ''}.`;
        }
        setErrors(nextErrors); if (Object.keys(nextErrors).length) return;
        const result = spec.onSave(values); if (result) setError(result); else onClose();
    }}>{spec.fields.map(field => <NusaFormField key={field.name} id={`edit-${field.name}`} label={field.label} required={field.required} description={field.hint} error={errors[field.name]}>{control => field.type === 'select' ? <select {...control} value={values[field.name]} onChange={e => setValues({ ...values, [field.name]: e.target.value })}>{field.options?.map(option => typeof option === 'string' ? <option key={option}>{option}</option> : <option key={option.value} value={option.value}>{option.label}</option>)}</select> : field.type === 'textarea' ? <textarea {...control} rows={3} value={values[field.name]} onChange={e => setValues({ ...values, [field.name]: e.target.value })} /> : <input {...control} type={field.type ?? 'text'} min={field.min} max={field.max} step={field.type === 'number' ? 1 : undefined} value={values[field.name]} onChange={e => setValues({ ...values, [field.name]: e.target.value })} />}</NusaFormField>)}{spec.extra}</NusaFormSheet>;
}
export function Steps({ steps, active }: { steps: string[]; active: number }) { return <ol className="nn-steps">{steps.map((step, index) => <li key={step} data-active={index === active} data-done={index < active}><span>{index < active ? <Check size={14} /> : index + 1}</span>{step}{index !== steps.length - 1 && <ChevronRight size={14} />}</li>)}</ol>; }
export function QuickLink({ path, title, description, icon }: { path: string; title: string; description: string; icon: ReactNode }) { return <LinkButton path={path} className="nn-quick-link"><span className="nn-quick-icon">{icon}</span><div><strong>{title}</strong><p>{description}</p></div><ArrowRight size={17} /></LinkButton>; }
