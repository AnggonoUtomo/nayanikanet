import { Head } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import NusaDataTable from '../../../Components/NusaDataTable';
import NusaPageHeader from '../../../Components/NusaPageHeader';
import NusaPermissionGuard from '../../../Components/NusaPermissionGuard';
import NusaStatusBadge from '../../../Components/NusaStatusBadge';
import ApplicationLayout from '../../../Layouts/ApplicationLayout';
import type { TablePayload } from '../../../Types/tables';
import type { Operator } from '../Customers/CustomerTypes';
import PackageEditor, { rupiah, type InternetPackage } from './PackageEditor';

export default function Index({ operator, table }: { operator: Operator; table: TablePayload<InternetPackage> }) {
    const [editor, setEditor] = useState<InternetPackage | 'new' | null>(null);
    return <ApplicationLayout title="Paket internet" commands={[{ id: 'packages.create', label: 'Tambah paket', group: 'Halaman ini', icon: 'layers', shortcut: 'n', permission: 'tenant.packages.create', run: () => setEditor('new') }]}><Head title="Paket internet" />
        <NusaPageHeader title="Paket internet" eyebrow="NUSANET / OPERATOR" icon="layers" description={`${operator.name} · Katalog paket dan harga bulanan.`} actions={<NusaPermissionGuard permission="tenant.packages.create"><button className="primary-button" onClick={() => setEditor('new')}><Plus size={16} />Tambah paket</button></NusaPermissionGuard>} />
        <p className="settings-preview">Harga memakai rupiah bulat. Paket nonaktif tidak ditawarkan untuk layanan baru; layanan lama tetap tercatat. Mengubah paket tidak mengubah tagihan terbit atau router.</p>
        <NusaDataTable title="Daftar paket internet" table={table} result={null} tableExport={null} defaultViewLabel="Semua paket" searchDescription="Cari kode, nama atau kecepatan" description="Paket nonaktif tidak dapat dipilih untuk layanan baru. Kode unik per operator." renderCell={(key, row) => key === 'monthly_price' ? rupiah(row.monthly_price) : key === 'active' ? <NusaStatusBadge tone={row.active ? 'success' : 'neutral'}>{row.active ? 'Aktif' : 'Nonaktif'}</NusaStatusBadge> : key === 'in_use' ? <span>{row.in_use ? 'Sedang digunakan' : 'Belum digunakan layanan berjalan'}</span> : key === 'actions' ? <NusaPermissionGuard permission="tenant.packages.update"><button className="text-button" aria-label={`Ubah paket ${row.code}`} onClick={() => setEditor(row)}>Ubah</button></NusaPermissionGuard> : key === 'name' ? <span>{row.name}<small className="catalog-description">{row.description}</small></span> : String(row[key as keyof InternetPackage] ?? '')} />
        <NusaPermissionGuard permission={editor === 'new' ? 'tenant.packages.create' : 'tenant.packages.update'}>{editor && <PackageEditor key={editor === 'new' ? 'new' : `${editor.id}-${editor.revision}`} item={editor === 'new' ? null : editor} onClose={() => setEditor(null)} />}</NusaPermissionGuard>
    </ApplicationLayout>;
}
