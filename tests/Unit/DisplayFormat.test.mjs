import assert from 'node:assert/strict';
import { after, test } from 'node:test';
import { mkdtemp, mkdir, readFile, writeFile, rm } from 'node:fs/promises';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { execFileSync } from 'node:child_process';
import { transformWithOxc } from 'vite';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';

const cache = resolve('node_modules/.cache');
await mkdir(cache, { recursive: true });
const temporary = await mkdtemp(resolve(cache, 'display-format-'));
after(async () => { assert.ok(temporary.startsWith(cache)); await rm(temporary, { recursive: true }); });
const path = resolve(temporary, 'format.mjs');
await writeFile(path, (await transformWithOxc(await readFile('resources/js/Support/DisplayFormat.ts', 'utf8'), 'format.ts')).code);
const moduleUrl = pathToFileURL(path).href;
const { formatRupiah, formatDate, formatMonth, formatDateTime, rupiahDigits, parseRupiahInput } = await import(moduleUrl);
const inputSource = (await readFile('resources/js/Components/NusaRupiahInput.tsx', 'utf8')).replace('../Support/DisplayFormat', moduleUrl);
const inputPath = resolve(temporary, 'input.mjs');
await writeFile(inputPath, (await transformWithOxc(inputSource, 'input.tsx', { jsx: { runtime: 'automatic' } })).code);
const { default: RupiahInput } = await import(pathToFileURL(inputPath).href);

test('rupiah memakai pemisah ribuan tanpa pecahan atau pembulatan diam-diam', () => {
    assert.equal(formatRupiah(150000), 'Rp150.000');
    assert.equal(formatRupiah(0), 'Rp0');
    assert.equal(formatRupiah(999999999999), 'Rp999.999.999.999');
    for (const invalid of [null, undefined, NaN, Infinity, 1.5, Number.MAX_SAFE_INTEGER + 1]) assert.equal(formatRupiah(invalid), '—');
});

test('tanggal kalender dan periode memakai nama bulan lengkap tanpa pergeseran hari', () => {
    assert.equal(formatDate('2026-12-21'), '21 Desember 2026');
    assert.equal(formatDate('2024-02-29'), '29 Februari 2024');
    assert.equal(formatMonth('2026-12'), 'Desember 2026');
    assert.equal(formatMonth('2026-12-01'), 'Desember 2026');
    for (const invalid of ['2026-02-29', '2026-04-31', '2026-13-01', 'tidak sah', null]) assert.equal(formatDate(invalid), '—');
    assert.equal(formatMonth('2026-13'), '—');
});

test('waktu kejadian menyebut zona dan menangani peralihan hari', () => {
    assert.equal(formatDateTime('2026-12-21T17:30:00Z'), '22 Desember 2026, 00.30.00 WIB');
    assert.equal(formatDateTime('2026-12-21T17:30:00Z', 'Asia/Makassar'), '22 Desember 2026, 01.30.00 WITA');
    assert.equal(formatDateTime('2026-12-21T17:30:00Z', 'Asia/Jayapura'), '22 Desember 2026, 02.30.00 WIT');
    assert.equal(formatDateTime('2026-12-21 17:30:00.123456+00'), '22 Desember 2026, 00.30.00 WIB');
    assert.equal(formatDateTime('2026-12-21 17:30:00'), '22 Desember 2026, 00.30.00 WIB');
    assert.equal(formatDateTime('2026-12-21T17:30:00Z', 'zona-tidak-sah'), '—');
    assert.equal(formatDateTime('bukan tanggal'), '—');
    assert.equal(formatDateTime(null), '—');
});

test('format konsisten pada zona proses SSR dan browser yang berbeda', () => {
    const code = `import {formatDate,formatDateTime} from ${JSON.stringify(moduleUrl)}; console.log(JSON.stringify([formatDate('2026-12-21'),formatDateTime('2026-12-21 17:30:00')]));`;
    const render = TZ => execFileSync(process.execPath, ['--input-type=module', '-e', code], { env: { ...process.env, TZ }, encoding: 'utf8' });
    assert.equal(render('UTC'), render('Pacific/Honolulu'));
});

test('isian rupiah memisahkan tampilan dari digit yang dikirim', () => {
    assert.equal(rupiahDigits('150000'), '150.000');
    assert.equal(rupiahDigits('0'), '0');
    assert.equal(rupiahDigits(''), '');
    assert.equal(parseRupiahInput('Rp150.000'), '150000');
    assert.equal(parseRupiahInput('1.50'), '150');
    assert.equal(parseRupiahInput(''), '');
    for (const invalid of ['1,5', '-500', '1e5', 'Infinity', 'abc']) assert.equal(parseRupiahInput(invalid), null);
});

test('isian rupiah dirender ramah baca dengan atribut bidang dan galat', () => {
    const html = renderToStaticMarkup(createElement(RupiahInput, { value: '150000', onValueChange() {}, name: 'amount', id: 'payment-amount', required: true, 'aria-invalid': true, 'aria-describedby': 'payment-error' }));
    assert.match(html, /value="150\.000"/);
    assert.match(html, /inputMode="numeric"/);
    assert.match(html, /id="payment-amount"/);
    assert.match(html, /aria-invalid="true"/);
    assert.match(html, /aria-describedby="payment-error"/);
});
