import { formatMonth } from '../../../Support/DisplayFormat';
import NusaPermissionLink from '../../../Components/NusaPermissionLink';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useRoute } from 'ziggy-js';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import type { FoundationPageProps } from '../../../Types';
import { useState } from 'react';
import NusaFormField from '../../../Components/NusaFormField';
import NusaStatCard from '../../../Components/NusaStatCard';
import SnapshotNotice from '../Reports/SnapshotNotice';
import EligibilityNotice from '../Reports/EligibilityNotice';
import type { Overview } from '../Reports/ReportTypes';
import { money } from '../Invoices/InvoiceTypes';
import { statusLabel as subscriptionStatus } from '../Subscriptions/SubscriptionTypes';
import type { Operator } from './OperatorTypes';

export default function Dashboard({ operator, role, overview = null }: { operator: Operator; role: string; overview?: Overview | null }) {
    const { ziggy, impersonation } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const [period, setPeriod] = useState(overview?.period ?? '');
    return <ApplicationLayout title="Beranda Operator"><Head title="Beranda Operator" />
        <NusaPageHeader title={operator.name} icon="home" eyebrow="NUSANET / OPERATOR" description={`${operator.code} · ${role}`} actions={!impersonation && <Link className="secondary-button" href={route('tenant.select', { reset: 1 })}>Pilih operator</Link>} />
        {overview && <><SnapshotNotice observed={overview.observed_at} staleAt={overview.stale_at} timeZone={operator.timezone} />
            <NusaPermissionGuard permission="tenant.reports.billing"><form className="shell-card settings-editor report-date-form" onSubmit={e => { e.preventDefault(); router.get(route('tenant.dashboard'), { period }, { preserveScroll: true }); }}><NusaFormField id="dashboard-period" label="Periode tagihan" description={formatMonth(period)} required>{control => <input {...control} type="month" value={period} onChange={e => setPeriod(e.target.value)} />}</NusaFormField><button className="secondary-button" type="submit">Terapkan periode</button></form></NusaPermissionGuard>
            <div className="shell-stat-grid report-dashboard-stats"><NusaStatCard title="Pelanggan aktif" value={overview.customers} description="Profil pelanggan pada operator ini" /><NusaStatCard title="Langganan aktif" value={overview.subscriptions} description="Status bisnis, bukan keadaan router" />{overview.finance && <NusaPermissionGuard permission="tenant.reports.billing"><NusaStatCard title="Tagihan diterbitkan" value={money(overview.finance.total)} description={`Periode ${formatMonth(overview.period)}`} /><NusaStatCard title="Pembayaran terkonfirmasi" value={money(overview.finance.paid)} description="Untuk tagihan periode terpilih" /><NusaStatCard title="Sisa tagihan" value={money(overview.finance.outstanding)} description={`${overview.finance.overdue} tagihan lewat tempo`} /></NusaPermissionGuard>}<NusaStatCard title="Keadaan jaringan" state="empty" description="Belum ada pengamatan router terverifikasi" /></div>
            {overview.finance && overview.finance.inconsistent > 0 && <NusaPermissionGuard permission="tenant.reports.billing"><p role="alert" className="settings-preview danger-text">Saldo perlu diperiksa. Buka laporan untuk meninjau ketidaksesuaian.</p></NusaPermissionGuard>}
            {overview.trend && <NusaPermissionGuard permission="tenant.reports.billing"><section className="shell-card settings-editor"><div className="catalog-section-header"><div><h2>Penerimaan untuk enam periode tagihan</h2><p className="field-description">Pembayaran terkonfirmasi untuk tagihan setiap periode, semua tanggal pembayaran.</p></div><NusaPermissionGuard permission="tenant.reports.billing"><NusaPermissionLink permission="tenant.reports.billing" className="secondary-button" href={route('tenant.billing-report.index', { filters: { period: overview.period } })}>Lihat laporan</NusaPermissionLink></NusaPermissionGuard></div><div className="report-trend">{overview.trend.map(t => <div key={formatMonth(t.period)}><span>{formatMonth(t.period)}</span><meter min="0" max={Math.max(1, ...overview.trend!.map(v => v.amount))} value={t.amount} aria-label={`Penerimaan periode ${formatMonth(t.period)}`} /><strong>{money(t.amount)}</strong></div>)}</div></section></NusaPermissionGuard>}
            <NusaPermissionGuard permission="tenant.billing.eligibility"><section className="shell-card settings-editor"><h2>Kelayakan penagihan layanan</h2><p>Lima layanan terbaru. Seluruh tagihan terbit setiap layanan diperiksa lintas periode; penyaring dasbor tidak membatasi pemeriksaan ini.</p>{overview.services.length ? <ul className="report-service-list">{overview.services.map(s => <li key={s.id}><h3>{s.customer_name}</h3><p className="subscription-number">LAY-{s.id}</p><p>Status bisnis: {subscriptionStatus(s.status)}</p><EligibilityNotice eligibility={s.eligibility} /></li>)}</ul> : <p>Belum ada layanan pada operator ini.</p>}</section></NusaPermissionGuard>
        </>}
        {!overview && <p className="settings-preview">Ringkasan penagihan belum tersedia pada konteks ini.</p>}
        <section className="shell-card settings-editor"><h2>Ruang operator siap digunakan</h2><p>Anda masuk sebagai {role}. Akses dibatasi pada {operator.name}.</p>
            <NusaPermissionGuard anyOf={['tenant.members.view', 'tenant.settings.view']}><div className="page-actions"><NusaPermissionGuard permission="tenant.members.view"><NusaPermissionLink permission="tenant.members.view" className="secondary-button" href={route('tenant.members.index')}>Pengguna Operator</NusaPermissionLink></NusaPermissionGuard><NusaPermissionGuard permission="tenant.settings.view"><NusaPermissionLink permission="tenant.settings.view" className="primary-button" href={route('tenant.settings.index')}>Buka Pengaturan Operator</NusaPermissionLink></NusaPermissionGuard></div></NusaPermissionGuard>
            <p className="field-description">Gunakan menu yang tersedia sesuai peran dan izin Anda.</p>
        </section>
    </ApplicationLayout>;
}
