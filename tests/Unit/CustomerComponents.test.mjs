import assert from 'node:assert/strict';
import { test, after } from 'node:test';
import { mkdtemp, mkdir, readFile, writeFile, rm } from 'node:fs/promises';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { transformWithOxc } from 'vite';

await mkdir('node_modules/.cache', { recursive: true });
const temporary = await mkdtemp(resolve('node_modules/.cache/nusanet-customers-'));
after(async () => { delete globalThis.__customerPage; await rm(temporary, { recursive: true }); });
let index = 0;
async function file(source) {
    const path = resolve(temporary, `${index++}.mjs`);
    await writeFile(path, source);
    return pathToFileURL(path).href;
}
async function load(path, replacements = {}) {
    let source = await readFile(path, 'utf8');
    for (const [from, to] of Object.entries(replacements)) source = source.replaceAll(from, to);
    return file((await transformWithOxc(source, path, { jsx: { runtime: 'automatic' } })).code);
}
const inertia = await file(`import {createElement} from 'react'; export const usePage=()=>globalThis.__customerPage; export const useForm=data=>({data,errors:{},processing:false}); export const Head=()=>null; export const Link=({children,href})=>createElement('a',{href},children);`);
const route = await file(`export const useRoute=()=>name=>'/'+name;`);
const layout = await file(`export default ({children})=>children;`);
const header = await file(`export default ({title,actions})=>[title,actions];`);
const hidden = await file(`export default ()=>null;`);
const permissions = await load('resources/js/Support/Permissions.ts');
const guard = await load('resources/js/Components/NusaPermissionGuard.tsx', { '@inertiajs/react': inertia, '../Support/Permissions': permissions });
const badge = await load('resources/js/Components/NusaStatusBadge.tsx');
const types = await load('resources/js/Pages/NusaNet/Customers/CustomerTypes.ts');
const common = { '@inertiajs/react': inertia, 'ziggy-js': route, '../../../Layouts/ApplicationLayout': layout, '../../../Components/NusaPageHeader': header, '../../../Components/NusaPermissionGuard': guard, '../../../Components/NusaStatusBadge': badge, './CustomerEditor': hidden, './CustomerTypes': types };
const { default: Index } = await import(await load('resources/js/Pages/NusaNet/Customers/Index.tsx', { ...common, '../../../Components/NusaDataTable': hidden }));
const catalogCommon = { ...common, '../../../Components/NusaConfirmDialog': hidden, '../../../Components/NusaFormField': hidden, '../../../Components/NusaFormSheet': hidden, '../../../Hooks/useUnsavedChanges': hidden };
const locationModule = await load('resources/js/Pages/NusaNet/Customers/LocationPanel.tsx', catalogCommon);
const { default: LocationPanel } = await import(locationModule);
common['./LocationPanel'] = locationModule;
const packageEditor = await load('resources/js/Pages/NusaNet/Packages/PackageEditor.tsx', catalogCommon);
const { default: Packages } = await import(await load('resources/js/Pages/NusaNet/Packages/Index.tsx', { ...common, '../../../Components/NusaDataTable': hidden, './PackageEditor': packageEditor }));
const subscriptionTypes = await load('resources/js/Pages/NusaNet/Subscriptions/SubscriptionTypes.ts');
const subscriptionCommon = { ...common, './SubscriptionTypes': subscriptionTypes, './SubscriptionEditor': hidden, './SubscriptionStatusDialog': hidden };
const { default: RealSubscriptionEditor } = await import(await load('resources/js/Pages/NusaNet/Subscriptions/SubscriptionEditor.tsx', { ...catalogCommon, './SubscriptionTypes': subscriptionTypes }));
const subscriptionPanel = await load('resources/js/Pages/NusaNet/Subscriptions/SubscriptionPanel.tsx', subscriptionCommon);
common['../Subscriptions/SubscriptionPanel'] = subscriptionPanel;
const { default: SubscriptionPanel } = await import(subscriptionPanel);
const { default: SubscriptionIndex } = await import(await load('resources/js/Pages/NusaNet/Subscriptions/Index.tsx', { ...subscriptionCommon, '../../../Components/NusaDataTable': hidden }));
const { default: SubscriptionShow } = await import(await load('resources/js/Pages/NusaNet/Subscriptions/Show.tsx', subscriptionCommon));
const { default: Show } = await import(await load('resources/js/Pages/NusaNet/Customers/Show.tsx', { ...common, '../../../Components/NusaConfirmDialog': hidden }));
const { default: Import } = await import(await load('resources/js/Pages/NusaNet/Customers/Import.tsx', common));
const { workspaceGuide } = await import(await load('resources/js/Support/WorkspaceGuides.ts', { './Permissions': permissions }));
const props = { operator: { id: 'op', name: 'Operator Contoh', code: 'OP' }, customer: { id: 'customer', customer_number: 'PLG-001', name: '<script>Pelanggan</script>', phone: '081234567890', notes: 'Catatan <b>contoh</b>', status: 'ACTIVE', revision: 1 }, table: {} };
const actor = permissions => { globalThis.__customerPage = { props: { auth: { user: { id: 'actor' }, permissions }, ziggy: { location: 'http://nayanikabillingnet.test/tenant/customers' } } }; };
const render = Component => renderToStaticMarkup(createElement(Component, props));


const invoiceTypes = await load('resources/js/Pages/NusaNet/Invoices/InvoiceTypes.ts');
const invoiceCommon = { ...common, './InvoiceTypes': invoiceTypes, './GenerateDialog': hidden, './InvoiceActionDialog': hidden, '../../../Components/NusaDataTable': hidden };
const { default: InvoiceIndex } = await import(await load('resources/js/Pages/NusaNet/Invoices/Index.tsx', invoiceCommon));
const { default: InvoiceShow } = await import(await load('resources/js/Pages/NusaNet/Invoices/Show.tsx', invoiceCommon));
const invoice = { id: 'invoice', number: 'INV/202612/000001', status: 'DRAFT', period: '2026-12', due_at: '2026-12-10', issue_at: '2026-12-01', grace_until: '2026-12-10', timezone: 'Asia/Jakarta', total: 150000, outstanding: 150000, snapshot: { operator_name: 'Operator contoh', customer_name: '<script>Pelanggan</script>', customer_number: 'PLG-001' } };

const invoiceSheet = await file(`export default props => { globalThis.__invoiceSheetProps=props; return null; };`);
const { default: RealGenerateDialog } = await import(await load('resources/js/Pages/NusaNet/Invoices/GenerateDialog.tsx', { ...catalogCommon, './InvoiceTypes': invoiceTypes, '../../../Components/NusaFormSheet': invoiceSheet }));

test('daftar dan rincian baca saja tidak merender tombol perubahan atau impor', () => {
    actor(['tenant.customers.view']);
    assert.doesNotMatch(render(Index), /Tambah pelanggan|Impor CSV/);
    const html = render(Show);
    assert.doesNotMatch(html, /Ubah pelanggan|Arsipkan|Hapus pelanggan/);
    assert.match(html, /&lt;script&gt;/);
    assert.match(html, /Catatan &lt;b&gt;contoh&lt;\/b&gt;/);
    actor(['tenant.customers.view', 'tenant.customers.create', 'tenant.customers.update', 'tenant.customers.delete', 'tenant.customers.import']);
    assert.match(render(Index), /Tambah pelanggan/);
    assert.match(render(Index), /Impor CSV/);
    assert.match(render(Show), /Ubah pelanggan/);
    assert.match(render(Show), /Hapus pelanggan/);
});

test('formulir impor dan panduan tidak ditawarkan tanpa izin; batas berkas dijelaskan', () => {
    actor([]);
    assert.doesNotMatch(render(Import), /<input/);
    actor(['tenant.customers.import']);
    assert.match(render(Import), /type="file"/);
    assert.match(render(Import), /1 MiB/);
    for (const page of ['Index', 'Show', 'Import']) {
        assert.equal(workspaceGuide(`NusaNet/Customers/${page}`, []), null);
        assert.ok(workspaceGuide(`NusaNet/Customers/${page}`, ['tenant.customers.view', 'tenant.customers.import']));
    }
});

test('paket dan lokasi hanya merender tindakan yang diizinkan dan teks tetap aman', () => {
    const locations = [{ id: 'location', address: '<script>alamat</script>', notes: 'Catatan <b>lokasi</b>', revision: 1 }];
    const renderLocations = customer => renderToStaticMarkup(createElement(LocationPanel, { customer, locations }));
    actor(['tenant.packages.view', 'tenant.locations.view']);
    assert.doesNotMatch(render(Packages), /Tambah paket/);
    let html = renderLocations(props.customer);
    assert.doesNotMatch(html, /Tambah lokasi|Ubah lokasi|Hapus lokasi/);
    assert.match(html, /&lt;script&gt;alamat/);
    actor(['tenant.packages.view', 'tenant.packages.create', 'tenant.locations.view', 'tenant.locations.create', 'tenant.locations.update', 'tenant.locations.delete']);
    assert.match(render(Packages), /Tambah paket/);
    html = renderLocations(props.customer);
    assert.match(html, /Tambah lokasi/);
    assert.match(html, /Ubah lokasi 1/);
    assert.match(html, /Hapus lokasi 1/);
    html = renderLocations({ ...props.customer, status: 'ARCHIVED' });
    assert.doesNotMatch(html, /Tambah lokasi|Ubah lokasi/);
    assert.match(html, /Aktifkan pelanggan/);
});

test('panduan paket mengikuti izin efektif', () => {
    assert.equal(workspaceGuide('NusaNet/Packages/Index', []), null);
    const read = workspaceGuide('NusaNet/Packages/Index', ['tenant.packages.view']);
    assert.ok(read);
    assert.equal(read.steps.length, 1);
    assert.equal(workspaceGuide('NusaNet/Packages/Index', ['tenant.packages.view', 'tenant.packages.create', 'tenant.packages.update']).steps.length, 3);
});

test('langganan baca jaringan menyembunyikan nominal, alasan dan tindakan meskipun props berisi nilai', () => {
    const service = { id: 'sub', number: 'LAY-SUB', customer_id: 'c', customer_number: 'PLG-001', customer_name: '<script>nama</script>', location_id: 'l', location_address: '<b>alamat</b>', package_id: 'p', package_code: 'NET20', package_name: 'Rumah', speed_label: '20 Mbps', status: 'PENDING', billing_start_at: '2026-12-01', revision: 1, transitions: ['ACTIVE', 'TERMINATED'], monthly_price: 987654, status_reason: 'ALASAN-PRIVAT' };
    const options = { locations: [], packages: [] };
    const html = () => renderToStaticMarkup(createElement(SubscriptionShow, { operator: props.operator, subscription: service, options }));
    actor(['tenant.subscriptions.view']);
    assert.doesNotMatch(html(), /Rp|987|ALASAN-PRIVAT|Perbaiki data awal|Aktifkan bisnis|Akhiri layanan/);
    assert.match(html(), /&lt;script&gt;nama/);
    assert.match(html(), /&lt;b&gt;alamat/);
    assert.doesNotMatch(render(SubscriptionIndex), /Tambah langganan/);
    actor(['tenant.subscriptions.view', 'tenant.subscriptions.view_sensitive', 'tenant.subscriptions.create', 'tenant.subscriptions.update', 'tenant.subscriptions.change_status']);
    assert.match(html(), /Harga bulanan tersalin/);
    assert.match(html(), /ALASAN-PRIVAT/);
    assert.match(html(), /Perbaiki data awal/);
    assert.match(html(), /Aktifkan bisnis/);
    assert.match(render(SubscriptionIndex), /Tambah langganan/);
    const terminal = renderToStaticMarkup(createElement(SubscriptionShow, { operator: props.operator, subscription: { ...service, status: 'TERMINATED', transitions: [] }, options }));
    assert.doesNotMatch(terminal, /Perbaiki data awal|Aktifkan bisnis|Tangguhkan bisnis|Akhiri layanan/);
    assert.equal(workspaceGuide('NusaNet/Subscriptions/Index', []), null);
    assert.equal(workspaceGuide('NusaNet/Subscriptions/Show', ['tenant.subscriptions.view']).steps.length, 1);
});

test('popup langganan dapat dibuka pada HTTP lokal tanpa crypto.randomUUID', () => {
    actor(['tenant.subscriptions.create']);
    const descriptor = Object.getOwnPropertyDescriptor(globalThis, 'crypto');
    try {
        Object.defineProperty(globalThis, 'crypto', { configurable: true, value: {} });
        assert.doesNotThrow(() => renderToStaticMarkup(createElement(RealSubscriptionEditor, { customer: props.customer, subscription: null, options: { locations: [], packages: [], request_key: '00000000-0000-4000-8000-000000000001' }, onClose: () => {} })));
    } finally {
        if (descriptor) Object.defineProperty(globalThis, 'crypto', descriptor);
        else delete globalThis.crypto;
    }
});
test('tagihan hanya merender tindakan yang diizinkan dan panduan mengikuti peran', () => {
    actor(['tenant.invoices.view']);
    const readOnly = renderToStaticMarkup(createElement(InvoiceShow, { invoice, items: [] }));
    assert.doesNotMatch(readOnly, /<button/);
    assert.match(readOnly, /&lt;script&gt;/);
    assert.doesNotMatch(renderToStaticMarkup(createElement(InvoiceIndex, { ...props, generation: null })), /Buat tagihan bulanan|Pengaturan penagihan operator/);
    actor(['tenant.invoices.view', 'tenant.invoices.generate']);
    assert.match(renderToStaticMarkup(createElement(InvoiceIndex, { ...props, generation: null })), /Buat tagihan bulanan/);
    assert.doesNotMatch(renderToStaticMarkup(createElement(InvoiceShow, { invoice, items: [] })), /Terbitkan tagihan|Batalkan tagihan/);
    actor(['tenant.invoices.view', 'tenant.invoices.publish', 'tenant.invoices.void']);
    assert.match(renderToStaticMarkup(createElement(InvoiceShow, { invoice, items: [] })), /Terbitkan tagihan/);
    assert.match(renderToStaticMarkup(createElement(InvoiceShow, { invoice, items: [] })), /Batalkan tagihan/);
    assert.doesNotMatch(renderToStaticMarkup(createElement(InvoiceShow, { invoice: { ...invoice, status: 'PAID' }, items: [] })), /Terbitkan tagihan|Batalkan tagihan/);
    assert.equal(workspaceGuide('NusaNet/Invoices/Index', []), null);
    const guide = workspaceGuide('NusaNet/Invoices/Index', ['tenant.invoices.view']);
    assert.equal(guide.steps.length, 1);
});

test('generator tetap dapat diisi sebelum simulasi sementara tombol simpan ditahan', () => {
    actor(['tenant.invoices.generate']);
    renderToStaticMarkup(createElement(RealGenerateDialog, { onClose() {} }));
    assert.notEqual(globalThis.__invoiceSheetProps.disabled, true);
    assert.equal(globalThis.__invoiceSheetProps.submitDisabled, true);
    delete globalThis.__invoiceSheetProps;
});
