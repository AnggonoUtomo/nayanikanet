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
    for (const alias of ['../../../Support/DisplayFormat', '../../Support/DisplayFormat', '../Support/DisplayFormat']) source = source.replaceAll("'" + alias + "'", JSON.stringify(displayFormatModule));
    for (const [from, to] of Object.entries(replacements)) source = source.replaceAll(from, to);
    return file((await transformWithOxc(source, path, { jsx: { runtime: 'automatic' } })).code);
}
const displayFormatModule = await file((await transformWithOxc(await readFile('resources/js/Support/DisplayFormat.ts', 'utf8'), 'format.ts')).code);
const inertia = await file(`import {createElement} from 'react'; export const router={}; export const usePage=()=>globalThis.__customerPage; export const useForm=data=>({data,errors:{},processing:false}); export const Head=()=>null; export const Link=({children,href})=>createElement('a',{href},children);`);
const route = await file(`export const useRoute=()=>name=>'/'+name;`);
const layout = await file(`export default ({children})=>children;`);
const header = await file(`import {createElement,Fragment} from 'react'; export default ({title,actions})=>createElement(Fragment,null,title,actions);`);
const hidden = await file(`export default ()=>null;`);
const dataTable = await file(`import {createElement} from 'react'; export default ({table,renderCell})=>createElement('div',null,...(table.data??[]).map(row=>createElement('div',{key:row.id},...Object.keys(row).map(key=>createElement('span',{key},renderCell(key,row))))));`);
const permissions = await load('resources/js/Support/Permissions.ts');
const guard = await load('resources/js/Components/NusaPermissionGuard.tsx', { '@inertiajs/react': inertia, '../Support/Permissions': permissions });
const permissionLink = await load('resources/js/Components/NusaPermissionLink.tsx', { '@inertiajs/react': inertia, './NusaPermissionGuard': guard });
const { default: PermissionLink } = await import(permissionLink);
const badge = await load('resources/js/Components/NusaStatusBadge.tsx');
const types = await load('resources/js/Pages/NusaNet/Customers/CustomerTypes.ts');
const rupiahInput = await load('resources/js/Components/NusaRupiahInput.tsx');
const common = { '../../../Components/NusaRupiahInput': rupiahInput, '../../../Components/NusaPermissionLink': permissionLink, '@inertiajs/react': inertia, 'ziggy-js': route, '../../../Layouts/ApplicationLayout': layout, '../../../Components/NusaPageHeader': header, '../../../Components/NusaPermissionGuard': guard, '../../../Components/NusaStatusBadge': badge, './CustomerEditor': hidden, './CustomerTypes': types };
const { default: Index } = await import(await load('resources/js/Pages/NusaNet/Customers/Index.tsx', { ...common, '../../../Components/NusaDataTable': dataTable }));
const catalogCommon = { ...common, '../../../Components/NusaConfirmDialog': hidden, '../../../Components/NusaFormField': hidden, '../../../Components/NusaFormSheet': hidden, '../../../Hooks/useUnsavedChanges': hidden };
const accessPanelModule = await load('resources/js/Pages/NusaNet/Customers/CustomerAccessPanel.tsx', catalogCommon);
const { default: CustomerAccessPanel } = await import(accessPanelModule);
common['./CustomerAccessPanel'] = accessPanelModule;
const locationModule = await load('resources/js/Pages/NusaNet/Customers/LocationPanel.tsx', catalogCommon);
const { default: LocationPanel } = await import(locationModule);
common['./LocationPanel'] = locationModule;
const packageEditor = await load('resources/js/Pages/NusaNet/Packages/PackageEditor.tsx', catalogCommon);
const { default: Packages } = await import(await load('resources/js/Pages/NusaNet/Packages/Index.tsx', { ...common, '../../../Components/NusaDataTable': dataTable, './PackageEditor': packageEditor }));
const subscriptionTypes = await load('resources/js/Pages/NusaNet/Subscriptions/SubscriptionTypes.ts');
const subscriptionCommon = { ...common, './SubscriptionTypes': subscriptionTypes, './SubscriptionEditor': hidden, './SubscriptionStatusDialog': hidden };
const { default: RealSubscriptionEditor } = await import(await load('resources/js/Pages/NusaNet/Subscriptions/SubscriptionEditor.tsx', { ...catalogCommon, './SubscriptionTypes': subscriptionTypes }));
const subscriptionPanel = await load('resources/js/Pages/NusaNet/Subscriptions/SubscriptionPanel.tsx', subscriptionCommon);
common['../Subscriptions/SubscriptionPanel'] = subscriptionPanel;
const { default: SubscriptionPanel } = await import(subscriptionPanel);
const { default: SubscriptionIndex } = await import(await load('resources/js/Pages/NusaNet/Subscriptions/Index.tsx', { ...subscriptionCommon, '../../../Components/NusaDataTable': dataTable }));
const { default: SubscriptionShow } = await import(await load('resources/js/Pages/NusaNet/Subscriptions/Show.tsx', subscriptionCommon));
const { default: Show } = await import(await load('resources/js/Pages/NusaNet/Customers/Show.tsx', { ...common, '../../../Components/NusaConfirmDialog': hidden }));
const { default: Import } = await import(await load('resources/js/Pages/NusaNet/Customers/Import.tsx', common));
const { workspaceGuide } = await import(await load('resources/js/Support/WorkspaceGuides.ts', { './Permissions': permissions }));
const props = { operator: { id: 'op', name: 'Operator Contoh', code: 'OP' }, customer: { id: 'customer', customer_number: 'PLG-001', name: '<script>Pelanggan</script>', phone: '081234567890', notes: 'Catatan <b>contoh</b>', status: 'ACTIVE', revision: 1 }, table: {} };
const actor = permissions => { globalThis.__customerPage = { props: { auth: { user: { id: 'actor' }, permissions }, ziggy: { location: 'http://nayanikabillingnet.test/tenant/customers' } } }; };
const render = Component => renderToStaticMarkup(createElement(Component, props));




const invoiceTypes = await load('resources/js/Pages/NusaNet/Invoices/InvoiceTypes.ts');
const eligibilityNotice = await load('resources/js/Pages/NusaNet/Reports/EligibilityNotice.tsx', { '../../../Components/NusaStatusBadge': badge });
const invoiceCommon = { '../Reports/EligibilityNotice': eligibilityNotice, ...common, './InvoiceTypes': invoiceTypes, './GenerateDialog': hidden, '../Payments/PaymentEditor': hidden, './InvoiceActionDialog': hidden, '../../../Components/NusaDataTable': dataTable };
const { default: InvoiceIndex } = await import(await load('resources/js/Pages/NusaNet/Invoices/Index.tsx', invoiceCommon));
const { default: InvoiceShow } = await import(await load('resources/js/Pages/NusaNet/Invoices/Show.tsx', invoiceCommon));
const invoice = { id: 'invoice', number: 'INV/202612/000001', status: 'DRAFT', period: '2026-12', due_at: '2026-12-10', issue_at: '2026-12-01', grace_until: '2026-12-10', timezone: 'Asia/Jakarta', total: 150000, outstanding: 150000, snapshot: { operator_name: 'Operator contoh', customer_name: '<script>Pelanggan</script>', customer_number: 'PLG-001' } };

const invoiceSheet = await file(`export default props => { globalThis.__invoiceSheetProps=props; return null; };`);
const { default: RealGenerateDialog } = await import(await load('resources/js/Pages/NusaNet/Invoices/GenerateDialog.tsx', { ...catalogCommon, './InvoiceTypes': invoiceTypes, '../../../Components/NusaFormSheet': invoiceSheet }));

const paymentTypes = await load('resources/js/Pages/NusaNet/Payments/PaymentTypes.ts');
const paymentCommon = { ...common, './PaymentTypes': paymentTypes, '../Invoices/InvoiceTypes': invoiceTypes, './PaymentVoidDialog': hidden, '../../../Components/NusaDataTable': dataTable };
const { default: PaymentIndex } = await import(await load('resources/js/Pages/NusaNet/Payments/Index.tsx', paymentCommon));
const { default: PaymentShow } = await import(await load('resources/js/Pages/NusaNet/Payments/Show.tsx', paymentCommon));
const { default: Receipt } = await import(await load('resources/js/Pages/NusaNet/Payments/Receipt.tsx', paymentCommon));
const { default: RealPaymentEditor } = await import(await load('resources/js/Pages/NusaNet/Payments/PaymentEditor.tsx', { ...catalogCommon, './PaymentTypes': paymentTypes, '../Invoices/InvoiceTypes': invoiceTypes, '../../../Components/NusaFormSheet': invoiceSheet }));

const statCard = await load('resources/js/Components/NusaStatCard.tsx');
const snapshotNotice = await load('resources/js/Pages/NusaNet/Reports/SnapshotNotice.tsx', {'@inertiajs/react':inertia});
const reportField = await load('resources/js/Components/NusaFormField.tsx');
const reportCommon = {...common, '../../../Components/NusaFormField':reportField, '../../../Components/NusaStatCard': statCard, '../Invoices/InvoiceTypes':invoiceTypes, './SnapshotNotice':snapshotNotice, '../../../Components/NusaDataTable':dataTable};
const {default:ReportIndex} = await import(await load('resources/js/Pages/NusaNet/Reports/Index.tsx', reportCommon));
const {default:TenantDashboard} = await import(await load('resources/js/Pages/NusaNet/OperatorManagement/Dashboard.tsx', {...reportCommon, '../Reports/SnapshotNotice':snapshotNotice, '../Reports/EligibilityNotice':eligibilityNotice, '../Subscriptions/SubscriptionTypes':subscriptionTypes}));

const connectionTypes=await load('resources/js/Pages/NusaNet/NetworkConnections/ConnectionTypes.ts');
const writerDialogModule=await file('export const WriterDialog=()=>null;');
const networkWritePanel=await load('resources/js/Pages/NusaNet/NetworkJobs/NetworkWritePanel.tsx',{...catalogCommon,'./Index':writerDialogModule});
const connectionSwitchHistory=await load('resources/js/Pages/NusaNet/NetworkConnections/ConnectionSwitchHistory.tsx',{...catalogCommon,'./ConnectionTypes':connectionTypes});
const connectionCommon={...common,'./ConnectionTypes':connectionTypes,'./ConnectionEditor':hidden,'./ConnectionActionDialog':hidden,'./TunnelProvisionDialog':hidden,'./DirectProvisionDialog':hidden,'./ConnectionSwitchHistory':connectionSwitchHistory,'../../../Components/NusaDataTable':dataTable,'../NetworkJobs/NetworkWritePanel':networkWritePanel};
const {default:ConnectionIndex}=await import(await load('resources/js/Pages/NusaNet/NetworkConnections/Index.tsx',connectionCommon));
const {default:ConnectionShow}=await import(await load('resources/js/Pages/NusaNet/NetworkConnections/Show.tsx',connectionCommon));
const {default:RealConnectionEditor}=await import(await load('resources/js/Pages/NusaNet/NetworkConnections/ConnectionEditor.tsx',{...catalogCommon,'./ConnectionTypes':connectionTypes,'../../../Components/NusaFormField':reportField,'../../../Components/NusaFormSheet':invoiceSheet}));

const connectorTypes=await load('resources/js/Pages/NusaNet/Connectors/Types.ts');
const {default:ConnectorIndex}=await import(await load('resources/js/Pages/NusaNet/Connectors/Index.tsx',{...catalogCommon,'./Types':connectorTypes,'./TokenDialog':hidden,'./RevokeDialog':hidden,'../../../Components/NusaDataTable':dataTable}));

const {default:ConnectorJobsIndex}=await import(await load('resources/js/Pages/NusaNet/ConnectorJobs/Index.tsx',{...catalogCommon,'../Connectors/Types':connectorTypes,'../../../Components/NusaDataTable':dataTable}));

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
    actor(['tenant.subscriptions.view', 'tenant.subscriptions.view_sensitive', 'tenant.subscriptions.create', 'tenant.subscriptions.update', 'tenant.subscriptions.change_status', 'tenant.customers.view']);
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

test('pembayaran menyembunyikan kontrol tanpa izin dan pembatalan menutup kuitansi baru', () => {
    const payment = { id: 'pay', status: 'CONFIRMED', amount: 50000, has_proof: true, receipt_number: 'KWT/202612/000001', receipt_snapshot: { customer_name: '<script>Nama</script>', outstanding_after: 100000 } };
    actor(['tenant.payments.view']);
    assert.doesNotMatch(renderToStaticMarkup(createElement(PaymentShow, { payment })), /Batalkan pembayaran|Lihat kuitansi|Unduh bukti privat/);
    assert.doesNotMatch(renderToStaticMarkup(createElement(PaymentIndex, { table: {} })), /Catat pembayaran/);
    actor(['tenant.payments.view', 'tenant.payments.create', 'tenant.payments.receipt', 'tenant.payments.proof', 'tenant.invoices.view']);
    assert.match(renderToStaticMarkup(createElement(PaymentIndex, { table: {} })), /Catat pembayaran/);
    const cashier = renderToStaticMarkup(createElement(PaymentShow, { payment }));
    assert.match(cashier, /Lihat kuitansi/); assert.match(cashier, /Unduh bukti privat/); assert.doesNotMatch(cashier, /Batalkan pembayaran/);
    actor(['tenant.payments.view', 'tenant.payments.void', 'tenant.payments.receipt']);
    assert.match(renderToStaticMarkup(createElement(PaymentShow, { payment })), /Batalkan pembayaran/);
    assert.doesNotMatch(renderToStaticMarkup(createElement(PaymentShow, { payment: { ...payment, status: 'VOIDED' } })), /<button|Lihat kuitansi/);
    assert.match(renderToStaticMarkup(createElement(Receipt, { payment })), /Cetak|Unduh HTML/);
    assert.equal(workspaceGuide('NusaNet/Payments/Index', []), null);
    assert.equal(workspaceGuide('NusaNet/Payments/Index', ['tenant.payments.view']).steps.length, 1);
});
test('popup pembayaran memakai UUID server dan dapat diisi pada HTTP', () => {
    actor(['tenant.payments.create']);
    const original = globalThis.crypto.randomUUID;
    try { globalThis.crypto.randomUUID = undefined; renderToStaticMarkup(createElement(RealPaymentEditor, { invoice, options: { idempotency_key: 'server-key', today: '2026-12-17', methods: ['cash'] }, onClose() {} })); assert.notEqual(globalThis.__invoiceSheetProps.disabled, true); assert.equal(globalThis.__invoiceSheetProps.submitDisabled, true); }
    finally { globalThis.crypto.randomUUID = original; delete globalThis.__invoiceSheetProps; }
});

test('laporan menyembunyikan ekspor dan panduan mengikuti izin', () => {
    const table = { summary: { total:150000, paid:100000, outstanding:50000, count:1, overdue:1, inconsistent:0, aging:[] }, as_of:'2026-12-17', observed_at:'2026-12-17T10:00:00+07:00', stale_at:'2026-12-17T10:05:00+07:00' };
    actor(['tenant.reports.billing']);
    assert.doesNotMatch(renderToStaticMarkup(createElement(ReportIndex, { table, exportToken:'contoh' })), /Ekspor CSV/);
    actor(['tenant.reports.billing','tenant.reports.export']);
    assert.match(renderToStaticMarkup(createElement(ReportIndex, { table, exportToken:'contoh' })), /Ekspor CSV/);
    assert.equal(workspaceGuide('NusaNet/Reports/Index', []), null);
    assert.equal(workspaceGuide('NusaNet/Reports/Index', ['tenant.reports.billing']).steps.some(s => s.title === 'Unduh CSV'), false);
});

test('dasbor jaringan tidak merender nominal atau penyaring keuangan meski props salah berisi angka', () => {
    actor(['tenant.workspace.view','tenant.billing.eligibility']);
    const overview = { customers:1, subscriptions:1, period:'2026-12', observed_at:'2026-12-17T10:00:00+07:00', stale_at:'2026-12-17T10:05:00+07:00', finance:{total:998877,paid:0,outstanding:998877,overdue:1}, trend:[{period:'2026-12',amount:998877}], services:[] };
    const html = renderToStaticMarkup(createElement(TenantDashboard,{...props,role:'Admin Jaringan',overview}));
    assert.doesNotMatch(html, /998|Periode tagihan|Pembayaran terkonfirmasi|Lihat laporan/);
    assert.match(html, /Belum tersedia/);
    assert.match(html, /Kelayakan penagihan layanan/);
});

test('profil koneksi baca saja menyembunyikan perubahan dan aktivasi palsu', () => {
    actor(['tenant.network-connections.view']);
    assert.doesNotMatch(renderToStaticMarkup(createElement(ConnectionIndex,{table:{},requestKey:'server'})),/Buat profil koneksi/);
    const profile={id:'profil',name:'Profil contoh',mode:'local_connector',operator_code:'OP',operator_name:'Operator',status:'PAIRING',verified_at:null,actions:['update','submit','activate','disable'],requirements:{},checklist:{},events:[],request_keys:{},verification:{outcome:'UNKNOWN',code:'ADAPTER_UNAVAILABLE',observed_at:'2026-12-18T00:00:00+07:00',expires_at:null}};
    const html=renderToStaticMarkup(createElement(ConnectionShow,{profile,platform:false}));
    assert.doesNotMatch(html,/<button[^>]*>Ubah draf|<button[^>]*>Ajukan pemeriksaan|<button[^>]*>Aktifkan profil|<button[^>]*>Nonaktifkan/);
    assert.match(html,/Belum diketahui/);assert.match(html,/profil tetap belum aktif/);
    assert.equal(workspaceGuide('NusaNet/NetworkConnections/Index',[]),null);
    assert.equal(workspaceGuide('NusaNet/NetworkConnections/Index',['tenant.network-connections.view']).steps.length,1);
    assert.equal(workspaceGuide('NusaNet/NetworkConnections/Show',['platform.network-connections.view']).title,'Pemeriksaan koneksi pusat');
});

test('popup koneksi menggunakan kunci server serta menjelaskan batas rahasia dan mode', () => {
    actor(['tenant.network-connections.create']);
    renderToStaticMarkup(createElement(RealConnectionEditor,{mode:'direct_api_ssl',requestKey:'server',onClose(){}}));
    const html=renderToStaticMarkup(createElement('div',null,globalThis.__invoiceSheetProps.children));
    assert.match(html,/Host API-SSL/);assert.match(html,/Verifikasi sertifikat TLS wajib aktif/);
    assert.doesNotMatch(html,/type="password"|private_key|api_password/);
    assert.equal(globalThis.__invoiceSheetProps.presentation,'dialog');delete globalThis.__invoiceSheetProps;
});

test('pemasangan connector menyembunyikan token dan unduhan tanpa izin serta membedakan sinyal',()=>{
 const props={table:{},profiles:[],tokens:[],events:[],requestKey:'server',observedAt:'2026-12-19T00:00:00+07:00',downloads:{'windows-amd64':{name:'contoh',version:'0.1.0',sha256:'contoh'}}};
 actor(['tenant.connectors.view']);let html=renderToStaticMarkup(createElement(ConnectorIndex,props));assert.doesNotMatch(html,/Minta token pemasangan|Unduh Windows/);assert.match(html,/ONLINE hanya membuktikan program mengirim sinyal/);assert.match(html,/Muat ulang kondisi/);assert.match(html,/0.2.0/);
 actor(['tenant.connectors.view','tenant.connectors.pair','tenant.connectors.download']);html=renderToStaticMarkup(createElement(ConnectorIndex,props));assert.match(html,/Minta token pemasangan/);assert.match(html,/Unduh Windows/);
 assert.equal(workspaceGuide('NusaNet/Connectors/Index',[]),null);assert.equal(workspaceGuide('NusaNet/Connectors/Index',['tenant.connectors.view']).steps.length,1);
});


test('tugas connector menyembunyikan permintaan tanpa izin dan panduan mengikuti peran',()=>{
 const props={table:{},options:[{id:'c',name:'Contoh',operator_name:'Operator',revision:1}],requestKey:'server',observedAt:'2026-12-19T12:00:00+00:00',platform:false,canCreate:true};
 actor(['tenant.connector-jobs.view']);let html=renderToStaticMarkup(createElement(ConnectorJobsIndex,props));assert.doesNotMatch(html,/Minta diagnostik/);assert.match(html,/Muat ulang tugas/);assert.match(html,/Kondisi router tetap Belum diketahui/);
 actor(['tenant.connector-jobs.view','tenant.connector-jobs.create']);html=renderToStaticMarkup(createElement(ConnectorJobsIndex,props));assert.match(html,/Minta diagnostik/);
 assert.equal(workspaceGuide('NusaNet/ConnectorJobs/Index',[]),null);assert.equal(workspaceGuide('NusaNet/ConnectorJobs/Index',['tenant.connector-jobs.view']).steps.length,1);assert.equal(workspaceGuide('NusaNet/ConnectorJobs/Index',['platform.connectors.view']).steps.length,1);assert.equal(workspaceGuide('NusaNet/ConnectorJobs/Index',['platform.connectors.view','platform.connectors.diagnose']).steps.length,4);
});


test('router menyembunyikan pendaftaran tanpa izin dan panduan mengikuti peran', async()=>{
 actor(['tenant.routers.view']);
 const connectorTypes019=await load('resources/js/Pages/NusaNet/Connectors/Types.ts');
 const {default:Routers019,ReadRequest}=await import(await load('resources/js/Pages/NusaNet/Routers/Index.tsx',{...catalogCommon,'../../../Components/NusaDataTable':dataTable,'../../../Components/NusaPagination':hidden,'../NetworkConnections/ConnectionSwitchDialog':hidden,'../Connectors/Types':connectorTypes019}));
 const props019={table:{},options:[],canCreate:true,requestKey:'contoh'};
 renderToStaticMarkup(createElement(ReadRequest,{device:{id:'router',name:'Uji',revision:1},type:'ROUTER_INSPECT',requestKey:'server-uuid',close(){}}));
 actor(['tenant.routers.view']);let html=renderToStaticMarkup(createElement(Routers019,props019));assert.doesNotMatch(html,/Daftarkan router/);assert.match(html,/Pemeriksaan tanpa perubahan/);
 actor(['tenant.routers.view','tenant.routers.create']);html=renderToStaticMarkup(createElement(Routers019,props019));assert.match(html,/Daftarkan router/);
 assert.equal(workspaceGuide('NusaNet/Routers/Index',[]),null);assert.equal(workspaceGuide('NusaNet/Routers/Index',['tenant.routers.view']).steps.length,1);assert.equal(workspaceGuide('NusaNet/Routers/Index',['tenant.routers.view','tenant.routers.create','tenant.routers.inspect','tenant.network-accounts.discover']).steps.length,4);
});


test('akses Android menampilkan informasi baca tetapi kontrol hanya bagi pengelola', () => {
    const accessProps = { ...props, access: { exists: true, is_active: true, revision: 2, password_changed_at: null, active_devices: 1 } };
    actor(['tenant.customer-access.view']);
    const readOnly = renderToStaticMarkup(createElement(CustomerAccessPanel, accessProps));
    assert.match(readOnly, /Akses aktif/);
    assert.doesNotMatch(readOnly, /<button/);
    actor(['tenant.customer-access.view', 'tenant.customer-access.manage']);
    assert.match(renderToStaticMarkup(createElement(CustomerAccessPanel, accessProps)), /Ganti kata sandi pelanggan/);
    assert.match(renderToStaticMarkup(createElement(CustomerAccessPanel, accessProps)), /Nonaktifkan akses Android/);
    assert.equal(renderToStaticMarkup(createElement(CustomerAccessPanel, { ...accessProps, access: null })), '');
});

test('tautan connector tidak dirender tanpa izin halaman tujuan', () => {
    const props = { table: {}, options: [], platform: false, requestKey: 'uji', observedAt: '2026-12-21T00:00:00Z', canCreate: false };
    actor(['tenant.connector-jobs.view']);
    assert.doesNotMatch(renderToStaticMarkup(createElement(ConnectorJobsIndex, props)), /Lihat connector|href="\/tenant.connectors.index"/);
    actor(['tenant.connector-jobs.view', 'tenant.connectors.view']);
    assert.match(renderToStaticMarkup(createElement(ConnectorJobsIndex, props)), /href="\/tenant.connectors.index"/);
});

test('tautan tambah langganan perlu izin tindakan dan halaman pelanggan', () => {
    actor(['tenant.subscriptions.view', 'tenant.subscriptions.create']);
    assert.doesNotMatch(render(SubscriptionIndex), /href="\/tenant.customers.index"/);
    actor(['tenant.subscriptions.view', 'tenant.subscriptions.create', 'tenant.customers.view']);
    assert.match(render(SubscriptionIndex), /href="\/tenant.customers.index"/);
    actor(['tenant.subscriptions.view', 'tenant.customers.view']);
    assert.doesNotMatch(render(SubscriptionIndex), /href="\/tenant.customers.index"/);
});

test('tautan catat pembayaran perlu izin tindakan dan halaman tagihan', () => {
    actor(['tenant.payments.view', 'tenant.payments.create']);
    assert.doesNotMatch(render(PaymentIndex), /Catat pembayaran/);
    actor(['tenant.payments.view', 'tenant.payments.create', 'tenant.invoices.view']);
    assert.match(render(PaymentIndex), /Catat pembayaran/);
});

test('nomor tagihan tetap teks biasa saat tautannya tidak diizinkan', () => {
    const payment = { id: 'pay', invoice_id: 'invoice', invoice_number: 'INV-UJI', receipt_number: 'KWT-UJI', customer_name: 'Pelanggan', status: 'CONFIRMED', amount: 50000, method: 'CASH', receipt_snapshot: {}, has_proof: false };
    const html = () => renderToStaticMarkup(createElement(PaymentShow, { payment }));
    actor(['tenant.payments.view']);
    assert.match(html(), /INV-UJI/);
    assert.doesNotMatch(html(), /href="\/tenant.invoices.show"/);
    actor(['tenant.payments.view', 'tenant.invoices.view']);
    assert.match(html(), /href="\/tenant.invoices.show"/);
    actor(['tenant.payments.view']);
    assert.doesNotMatch(html(), /href="\/tenant.invoices.show"/);
});

test('komponen tautan menolak tamu, izin kosong, dan tombol tanpa izin', () => {
    const props = { href: '/rahasia', permission: 'tenant.invoices.view', children: 'Buka rahasia', as: 'button' };
    actor([]);
    assert.equal(renderToStaticMarkup(createElement(PermissionLink, props)), '');
    actor(['tenant.invoices.view']);
    assert.match(renderToStaticMarkup(createElement(PermissionLink, props)), /Buka rahasia/);
    assert.equal(renderToStaticMarkup(createElement(PermissionLink, { ...props, permission: '' })), '');
    globalThis.__customerPage.props.auth.user = null;
    assert.equal(renderToStaticMarkup(createElement(PermissionLink, props)), '');
});

test('sel tabel menyembunyikan href tanpa menghilangkan nomor transaksi', () => {
    const props = { table: { data: [{ id: 'pay', invoice_number: 'INV-TABEL', receipt_number: 'KWT-TABEL', invoice_id: 'invoice' }] } };
    actor([]);
    let html = renderToStaticMarkup(createElement(PaymentIndex, props));
    assert.match(html, /INV-TABEL/);
    assert.match(html, /KWT-TABEL/);
    assert.doesNotMatch(html, /<a/);
    actor(['tenant.payments.view']);
    html = renderToStaticMarkup(createElement(PaymentIndex, props));
    assert.match(html, /href="\/tenant.payments.show"/);
    assert.doesNotMatch(html, /href="\/tenant.invoices.show"/);
    actor(['tenant.payments.view', 'tenant.invoices.view']);
    assert.match(renderToStaticMarkup(createElement(PaymentIndex, props)), /href="\/tenant.invoices.show"/);
});

test('rincian tagihan dan kuitansi memakai rupiah serta tanggal Indonesia', () => {
    actor(['tenant.invoices.view', 'tenant.payments.view', 'tenant.payments.receipt']);
    const data = { ...invoice, status: 'UNPAID', issue_at: '2026-12-01', due_at: '2026-12-21', grace_until: '2026-12-25', subscription_id: 'sub' };
    const detail = renderToStaticMarkup(createElement(InvoiceShow, { invoice: data, items: [] }));
    assert.match(detail, /21 Desember 2026/);
    assert.match(detail, /25 Desember 2026/);
    assert.match(detail, /Rp150\.000/);
    assert.doesNotMatch(detail, /2026-12-21/);
    const payment = { id: 'pay', receipt_number: 'KWT-UJI', paid_at: '2026-12-21', amount: 100000, method: 'cash', receipt_snapshot: { period: '2026-12', outstanding_after: 50000 } };
    const receipt = renderToStaticMarkup(createElement(Receipt, { payment }));
    assert.match(receipt, /21 Desember 2026/);
    assert.match(receipt, /Desember 2026/);
    assert.match(receipt, /Rp100\.000/);
    assert.match(receipt, /Rp50\.000/);
});

test('penanda waktu dasbor mengikuti zona operator dengan nama bulan lengkap', () => {
    actor(['tenant.workspace.view']);
    const overview = { customers: 1, subscriptions: 1, observed_at: '2026-12-21T17:30:00Z', stale_at: '2026-12-21T17:35:00Z', period: '2026-12', services: [] };
    const html = renderToStaticMarkup(createElement(TenantDashboard, { operator: { ...props.operator, timezone: 'Asia/Makassar' }, role: 'Owner', overview }));
    assert.match(html, /22 Desember 2026, 01\.30\.00 WITA/);
});

test('aksi pemetaan PPPoE dirender hanya dengan izin dan kelayakan baris yang cocok', async () => {
    const mappingTypes = await load('resources/js/Pages/NusaNet/NetworkAccounts/Types.ts');
    const connectorTypes = await load('resources/js/Pages/NusaNet/Connectors/Types.ts');
    const dialog = await load('resources/js/Pages/NusaNet/NetworkAccounts/MappingDialog.tsx', { ...catalogCommon, './Types': mappingTypes });
    const { MappingActions } = await import(await load('resources/js/Pages/NusaNet/NetworkAccounts/Index.tsx', { ...catalogCommon, '../../../Components/NusaDataTable': dataTable, './MappingDialog': dialog, './Types': mappingTypes, '../Connectors/Types': connectorTypes }));
    const account = { can: { match: true, approve: true, manage: true, release: true } };
    const buttons = () => renderToStaticMarkup(createElement(MappingActions, { account, select() {} }));
    actor(['tenant.network-accounts.view']);
    assert.equal(buttons(), '');
    actor(['tenant.network-accounts.approve', 'tenant.network-accounts.release']);
    assert.match(buttons(), /Setujui pemetaan/);
    assert.doesNotMatch(buttons(), /Cocokkan langganan|Tetapkan dikelola|disabled=/);
    account.can.approve = false;
    assert.doesNotMatch(buttons(), /Setujui pemetaan/);
    assert.equal(workspaceGuide('NusaNet/NetworkAccounts/Index', []), null);
    assert.equal(workspaceGuide('NusaNet/NetworkAccounts/Index', ['tenant.network-accounts.view', 'tenant.network-accounts.approve', 'tenant.network-accounts.release']).steps.length, 3);
});
