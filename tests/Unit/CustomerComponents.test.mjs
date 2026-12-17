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
const { default: Show } = await import(await load('resources/js/Pages/NusaNet/Customers/Show.tsx', { ...common, '../../../Components/NusaConfirmDialog': hidden }));
const { default: Import } = await import(await load('resources/js/Pages/NusaNet/Customers/Import.tsx', common));
const { workspaceGuide } = await import(await load('resources/js/Support/WorkspaceGuides.ts', { './Permissions': permissions }));
const props = { operator: { id: 'op', name: 'Operator Contoh', code: 'OP' }, customer: { id: 'customer', customer_number: 'PLG-001', name: '<script>Pelanggan</script>', phone: '081234567890', notes: 'Catatan <b>contoh</b>', status: 'ACTIVE', revision: 1 }, table: {} };
const actor = permissions => { globalThis.__customerPage = { props: { auth: { user: { id: 'actor' }, permissions }, ziggy: { location: 'http://nayanikabillingnet.test/tenant/customers' } } }; };
const render = Component => renderToStaticMarkup(createElement(Component, props));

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
