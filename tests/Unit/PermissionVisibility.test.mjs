import assert from 'node:assert/strict';
import { after, test } from 'node:test';
import { mkdtemp, mkdir, readFile, writeFile, rm } from 'node:fs/promises';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { transformWithOxc } from 'vite';

const cache = resolve('node_modules/.cache');
await mkdir(cache, { recursive: true });
const temporary = await mkdtemp(resolve(cache, 'nusanet-visibility-'));
after(async () => { delete globalThis.__visibilityPage; await rm(temporary, { recursive: true }); });
let sequence = 0;
async function moduleFile(source) {
    const filename = resolve(temporary, `${sequence++}.mjs`);
    await writeFile(filename, source);
    return pathToFileURL(filename).href;
}
async function load(path, replacements = {}) {
    let source = await readFile(path, 'utf8');
    for (const alias of ['../../../Support/DisplayFormat', '../../Support/DisplayFormat', '../Support/DisplayFormat']) source = source.replaceAll("'" + alias + "'", JSON.stringify(displayFormatModule));
    for (const [from, to] of Object.entries(replacements)) source = source.replaceAll(from, to);
    return import(await moduleFile((await transformWithOxc(source, path, { jsx: { runtime: 'automatic' } })).code));
}
const displayFormatModule = await moduleFile((await transformWithOxc(await readFile('resources/js/Support/DisplayFormat.ts', 'utf8'), 'format.ts')).code);
const inertia = await moduleFile(`
    import { createElement } from 'react';
    export const usePage = () => globalThis.__visibilityPage;
    export const useForm = data => ({ data, errors: {}, isDirty: true, processing: false });
    export const Head = () => null;
    export const router = {};
    export const Link = ({children, href, ...props}) => createElement('a', {...props, href}, children);
`);
const route = await moduleFile(`export const useRoute = () => name => '/' + name;`);
const layout = await moduleFile(`export default function Layout({children}) { return children; }`);
const header = await moduleFile(`export default function Header({actions}) { return actions; }`);
const unsaved = await moduleFile(`export default () => submit => submit();`);
const permission = await moduleFile((await transformWithOxc(await readFile('resources/js/Support/Permissions.ts', 'utf8'), 'permissions.ts')).code);
const guardSource = (await readFile('resources/js/Components/NusaPermissionGuard.tsx', 'utf8')).replace('@inertiajs/react', inertia).replace('../Support/Permissions', permission);
const guard = await moduleFile((await transformWithOxc(guardSource, 'guard.tsx', { jsx: { runtime: 'automatic' } })).code);
const permissionLinkSource = (await readFile('resources/js/Components/NusaPermissionLink.tsx', 'utf8')).replace('@inertiajs/react', inertia).replace('./NusaPermissionGuard', guard);
const permissionLink = await moduleFile((await transformWithOxc(permissionLinkSource, 'permission-link.tsx', { jsx: { runtime: 'automatic' } })).code);
const common = { '../../../Components/NusaPermissionLink': permissionLink, '@inertiajs/react': inertia, 'ziggy-js': route, '../../../Layouts/ApplicationLayout': layout, '../../../Components/NusaPageHeader': header, '../../../Hooks/useUnsavedChanges': unsaved, '../../../Components/NusaPermissionGuard': guard };
const field = await moduleFile((await transformWithOxc(await readFile('resources/js/Components/NusaFormField.tsx', 'utf8'), 'field.tsx', { jsx: { runtime: 'automatic' } })).code);
const badge = await moduleFile((await transformWithOxc(await readFile('resources/js/Components/NusaStatusBadge.tsx', 'utf8'), 'badge.tsx', { jsx: { runtime: 'automatic' } })).code);
const fieldsSource = (await readFile('resources/js/Pages/NusaNet/OperatorManagement/SettingsFields.tsx', 'utf8')).replace('../../../Components/NusaFormField', field);
const fields = await moduleFile((await transformWithOxc(fieldsSource, 'fields.tsx', { jsx: { runtime: 'automatic' } })).code);
const values = await moduleFile((await transformWithOxc(await readFile('resources/js/Pages/NusaNet/OperatorManagement/SettingsForm.ts', 'utf8'), 'values.ts')).code);
const { default: Settings } = await load('resources/js/Pages/NusaNet/OperatorManagement/Settings.tsx', { ...common, '../../../Components/NusaStatusBadge': badge, './SettingsFields': fields, './SettingsForm': values, '../../../Support/FormNavigation': await moduleFile('export const focusFirstInvalid = () => {};') });
const { default: Fields } = await import(fields);
const dashboardPart = await moduleFile('export default () => null; export const money = value => value; export const statusLabel = value => value;');
const { default: Dashboard } = await load('resources/js/Pages/NusaNet/OperatorManagement/Dashboard.tsx', { ...common, '../../../Components/NusaFormField': field, '../../../Components/NusaStatCard': dashboardPart, '../Reports/SnapshotNotice': dashboardPart, '../Reports/EligibilityNotice': dashboardPart, '../Invoices/InvoiceTypes': dashboardPart, '../Subscriptions/SubscriptionTypes': dashboardPart });
const { default: Select } = await load('resources/js/Pages/NusaNet/OperatorManagement/Select.tsx', { ...common, '../../../Components/NusaFormField': field, '../../../Components/NusaStatusBadge': badge });
const { default: Grid } = await load('resources/js/Pages/System/Access/PermissionGrid.tsx');
const { default: Matrix } = await load('resources/js/Pages/System/Access/PermissionMatrix.tsx');
const empty = await moduleFile((await transformWithOxc(await readFile('resources/js/Components/NusaEmptyState.tsx', 'utf8'), 'empty.tsx', { jsx: { runtime: 'automatic' } })).code);
const { default: Timeline } = await load('resources/js/Components/NusaActivityTimeline.tsx', { './NusaEmptyState': empty, './NusaStatusBadge': badge });
const hidden = await moduleFile('export default () => null; export const MenuContent = () => null;');
const { default: GlobalSettings } = await load('resources/js/Pages/System/Settings/Index.tsx', { ...common, '../../../Components/NusaFormField': field, '../../../Components/NusaStatusBadge': badge, '../../../Components/NusaStatCard': hidden, './BackupPanel': hidden, './EmailPanel': hidden, '../../../Support/FormNavigation': await moduleFile('export const focusFirstInvalid = () => {};') });
const { default: UserRoles } = await load('resources/js/Pages/System/Access/UserRolesEditor.tsx', { ...common, '../../../Components/NusaFormField': field, '../../../Components/NusaFormSheet': layout });
const navigation = await moduleFile((await transformWithOxc(await readFile('resources/js/Support/TableNavigation.ts', 'utf8'), 'navigation.ts')).code);
const { default: DataTable } = await load('resources/js/Components/NusaDataTable.tsx', { '@inertiajs/react': inertia, '../Hooks/useUnsavedChanges': unsaved, '../Support/TableNavigation': navigation, './NusaConfirmDialog': hidden, './NusaEmptyState': empty, './NusaFilterToolbar': hidden, './NusaFormField': field, './NusaFormSheet': hidden, './NusaPagination': hidden, './ui/overlays': hidden });
const { default: SystemDashboard } = await load('resources/js/Pages/System/Dashboard.tsx', { '@inertiajs/react': inertia, 'ziggy-js': route, '../../Layouts/ApplicationLayout': layout, '../../Components/NusaPageHeader': header, '../../Components/NusaPermissionGuard': guard, '../../Components/WorkspaceIcon': hidden, '../../Components/NusaStatCard': hidden, '../../Components/NusaActivityTimeline': hidden });
const render = (Component, props) => renderToStaticMarkup(createElement(Component, props));
const actor = permissions => { globalThis.__visibilityPage = { props: { auth: { user: { id: 'actor' }, permissions }, ziggy: { location: 'http://nayanikabillingnet.test/tenant' }, impersonation: null } }; };
const option = { id: 'read', name: 'system.users.view', label: 'Lihat pengguna', group: 'Pengguna', grantable: true };

test('tombol simpan tersembunyi tanpa hak ubah dan tetap tersedia bagi pengguna berhak', () => {
    actor(['tenant.settings.view']);
    const props = { operator: { id: 'op', name: 'Operator', code: 'OP' }, settings: { version: 'v1', groups: { profile: 'Profil usaha' }, definitions: [], values: {}, canUpdate: false, canUpdatePaymentMethods: false, allowedGroups: ['profile'] } };
    assert.doesNotMatch(render(Settings, props), /<button[^>]*type="submit"/);
    assert.match(render(Settings, { ...props, settings: { ...props.settings, canUpdate: true } }), /<button[^>]*type="submit"/);
    assert.doesNotMatch(render(Settings, { ...props, settings: { ...props.settings, canUpdate: true, allowedGroups: ['billing'] } }), /<button[^>]*type="submit"/);
});

test('nilai pengaturan baca saja tampil tanpa kotak centang atau kontrol perubahan', () => {
    const html = render(Fields, { definitions: [{ key: 'payment.methods', label: 'Metode pembayaran', type: 'string_array', options: { cash: 'Tunai', bank: 'Transfer manual' } }], values: { 'payment.methods': ['cash'] }, errors: {}, disabled: false, readOnly: true, onChange() {} });
    assert.doesNotMatch(html, /<input|<select|<textarea/);
    assert.match(html, /Tunai/);
    assert.doesNotMatch(html, /Transfer manual/);
});

test('tautan cepat mengikuti izin masing-masing walaupun penanda lama mengizinkan pengaturan', () => {
    const props = { operator: { name: 'Operator', code: 'OP' }, role: 'Owner', canSettings: true };
    actor([]);
    assert.doesNotMatch(render(Dashboard, props), /href="\/tenant\.(members|settings)\.index"/);
    actor(['tenant.members.view']);
    const membersOnly = render(Dashboard, props);
    assert.match(membersOnly, /href="\/tenant\.members\.index"/);
    assert.doesNotMatch(membersOnly, /href="\/tenant\.settings\.index"/);
    actor(['tenant.settings.view']);
    assert.match(render(Dashboard, props), /href="\/tenant\.settings\.index"/);
});

test('operator atau keanggotaan tidak aktif tidak mempunyai tombol masuk', () => {
    actor([]);
    const membership = { operator_id: 'op', name: 'Operator', code: 'OP', role: 'Kasir', status: 'ACTIVE', membership_status: 'ACTIVE' };
    assert.match(render(Select, { memberships: [membership] }), /<button/);
    for (const patch of [{ status: 'SUSPENDED' }, { membership_status: 'SUSPENDED' }, { membership_status: 'PENDING_ACTIVATION' }]) {
        const html = render(Select, { memberships: [{ ...membership, ...patch }] });
        assert.match(html, /Operator/);
        assert.doesNotMatch(html, /<button/);
    }
});

test('panel aktivitas tidak dirender tanpa akses dan keadaan kosong yang sah tetap terlihat', () => {
    assert.equal(render(Timeline, { activity: { state: 'forbidden', data: [], has_more: false } }), '');
    assert.match(render(Timeline, { activity: { state: 'ready', data: [], has_more: false } }), /Belum ada aktivitas/);
});

test('matriks tetap menampilkan status baca tanpa kontrol penugasan di luar wewenang', () => {
    const props = { options: [option], value: ['read'], onChange() {} };
    assert.match(render(Grid, props), /type="checkbox"/);
    assert.doesNotMatch(render(Grid, { ...props, readOnly: true }), /<input/);
    assert.match(render(Grid, { ...props, readOnly: true }), /Diizinkan/);
    assert.doesNotMatch(render(Grid, { ...props, options: [{ ...option, grantable: false }] }), /<input/);
    assert.doesNotMatch(render(Matrix, { ...props, options: [{ ...option, grantable: false }] }), /type="checkbox"/);
});

test('simpan tampilan pribadi tersembunyi selama dukungan dan ekspor mengikuti izin tabel', () => {
    actor([]);
    const props = { title: 'Anggota', table: { data: [], columns: [], views: [], filters: [], settings: {}, state: { columns: [], filters: {}, sort: [] }, meta: { total: 0 }, can: { bulk: false, export: false }, routes: {} }, renderCell() {} };
    assert.match(render(DataTable, props), /Simpan tampilan/);
    assert.doesNotMatch(render(DataTable, props), /Format ekspor/);
    globalThis.__visibilityPage.props.impersonation = { mode: 'read_only' };
    assert.doesNotMatch(render(DataTable, props), /Simpan tampilan/);
});

test('pengaturan global baca saja tidak merender editor dan peran terlarang tidak mempunyai kotak penugasan', () => {
    actor(['system.settings.view']);
    globalThis.__visibilityPage.url = '/system/settings';
    globalThis.__visibilityPage.props.settings = { groups: { appearance: 'Tampilan' }, version: 'v1', canUpdate: false, canUpdateFeatures: false, summary: {}, features: {}, values: { 'ui.accent': 'blue' }, definitions: [{ key: 'ui.accent', group: 'appearance', label: 'Warna aksen', type: 'enum', options: { blue: 'Biru' }, editable: true }] };
    const html = render(GlobalSettings, {});
    assert.match(html, /Biru/);
    assert.doesNotMatch(html, /<input|<select|type="submit"/);
    globalThis.__visibilityPage.props.settings.canUpdate = true;
    assert.match(render(GlobalSettings, {}), /<select/);
    const assignment = { name: 'Pengguna', role_ids: ['protected'], options: [{ id: 'protected', name: 'Peran dilindungi', protected: true, grantable: false }] };
    assert.doesNotMatch(render(UserRoles, { assignment }), /type="checkbox"/);
    assert.match(render(UserRoles, { assignment: { ...assignment, options: [{ ...assignment.options[0], grantable: true }] } }), /type="checkbox"/);
});


test('tautan token dasbor membutuhkan izin efektif dan penanda server', () => {
    const renderDashboard = () => {
        Object.assign(globalThis.__visibilityPage.props, { summary: { active_tokens: 0 }, ui: { notifications: { unread_count: 0 } }, activity: { state: 'empty', data: [], has_more: false } });
        return render(SystemDashboard);
    };
    actor([]);
    globalThis.__visibilityPage.props.auth.canManageTokens = true;
    assert.doesNotMatch(renderDashboard(), /href="\/tokens.index"/);
    actor(['system.tokens.view']);
    globalThis.__visibilityPage.props.auth.canManageTokens = true;
    assert.match(renderDashboard(), /href="\/tokens.index"/);
    globalThis.__visibilityPage.props.auth.canManageTokens = false;
    assert.doesNotMatch(renderDashboard(), /href="\/tokens.index"/);
});
