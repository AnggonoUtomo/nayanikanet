import assert from 'node:assert/strict';
import { test, after } from 'node:test';
import { mkdtemp, mkdir, readFile, writeFile, unlink, rmdir } from 'node:fs/promises';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { transformWithOxc } from 'vite';

const cache = resolve('node_modules/.cache');
await mkdir(cache, { recursive: true });
const temporary = await mkdtemp(resolve(cache, 'nusanet-settings-'));
const files = [];
after(async () => { for (const file of files) await unlink(file); await rmdir(temporary); });
async function load(path, imports = {}) {
    let source = await readFile(path, 'utf8');
    for (const [name, target] of Object.entries(imports)) source = source.replaceAll(name, target);
    const filename = resolve(temporary, `${files.length}.mjs`); files.push(filename);
    await writeFile(filename, (await transformWithOxc(source, path, { jsx: { runtime: 'automatic' } })).code);
    return { module: await import(pathToFileURL(filename).href), url: pathToFileURL(filename).href };
}
const { module: { operatorGroupValues } } = await load('resources/js/Pages/NusaNet/OperatorManagement/SettingsForm.ts');
const field = await load('resources/js/Components/NusaFormField.tsx');
const { module: { default: Fields } } = await load('resources/js/Pages/NusaNet/OperatorManagement/SettingsFields.tsx', { '../../../Components/NusaFormField': field.url });
const definitions = [
    { key: 'billing.issue_day', group: 'billing', label: 'Tanggal terbit', type: 'integer', max: 28 },
    { key: 'payment.methods', group: 'methods', label: 'Metode pembayaran manual', type: 'string_array', max: 2, options: { cash: 'Tunai', bank_transfer: 'Transfer manual' } },
];

test('hanya kelompok aktif dikirim dan angka yang tidak sah tidak diam-diam dibulatkan', () => {
    assert.deepEqual(operatorGroupValues(definitions, 'billing', { 'billing.issue_day': '7', 'payment.methods': ['cash'] }), { 'billing.issue_day': 7 });
    for (const value of ['1.5', '-1', '2x']) assert.equal(operatorGroupValues(definitions, 'billing', { 'billing.issue_day': value })['billing.issue_day'], value);
});

test('SSR bidang tanggal mempunyai batas, label, wajib dan pesan kesalahan yang terhubung', () => {
    const html = renderToStaticMarkup(createElement(Fields, { definitions: definitions.slice(0, 1), values: { 'billing.issue_day': 0 }, errors: { 'values.billing.issue_day': 'Tanggal tidak sah.' }, disabled: false, onChange() {} }));
    assert.match(html, /min="1"/); assert.match(html, /max="28"/); assert.match(html, /required=""/);
    assert.match(html, /aria-invalid="true"/); assert.match(html, /Tanggal tidak sah/);
});

test('kelompok metode terkunci bagi Admin dan pilihan metode mempunyai nama yang dapat dibaca', () => {
    const html = renderToStaticMarkup(createElement(Fields, { definitions: definitions.slice(1), values: { 'payment.methods': ['cash'] }, errors: {}, disabled: true, onChange() {} }));
    assert.match(html, /<fieldset[^>]*disabled=""/); assert.match(html, /Tunai/); assert.match(html, /Transfer manual/); assert.match(html, /checked=""/);
});
