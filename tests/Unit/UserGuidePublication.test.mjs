import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { createHash } from 'node:crypto';
import { test } from 'node:test';

const source = await readFile('resources/content/user-guide.json');
const guide = JSON.parse(source);
const manifest = JSON.parse(await readFile('output/pdf/user-guide/manifest.json', 'utf8'));
const sha = bytes => createHash('sha256').update(bytes).digest('hex');

test('publikasi tidak tertinggal dari sumber isi dan screenshot yang dikirim ke aplikasi', async () => {
    assert.equal(manifest.sourceSha256, sha(source));
    assert.equal(new Set(guide.chapters.map(chapter => chapter.id)).size, guide.chapters.length);
    assert.equal(guide.roles.length, 7);
    for (const image of manifest.images) {
        const bytes = await readFile('public' + image.file);
        assert.equal(sha(bytes), image.sha256, image.id);
        assert.equal(bytes.subarray(1, 4).toString(), 'PNG');
    }
    const md = await readFile('docs/user-guides/USER_GUIDE.md', 'utf8');
    for (const chapter of guide.chapters) {
        assert.ok(chapter.steps.length >= 3, chapter.id);
        assert.ok(chapter.actor && chapter.prerequisite && chapter.menu && chapter.result && chapter.check && chapter.problem, chapter.id);
        assert.ok(md.includes(chapter.title) && md.includes(chapter.result), chapter.id);
        if (chapter.image) assert.ok(guide.images[chapter.image], chapter.id);
    }
});

test('ketujuh PDF sah, cocok hash dan berisi pemilihan bab peran yang tepat', async () => {
    assert.equal(manifest.publications.length, 7);
    for (const role of guide.roles) {
        const publication = manifest.publications.find(item => item.edition === role.id);
        const bytes = await readFile(publication.file);
        assert.equal(bytes.subarray(0, 5).toString(), '%PDF-');
        assert.equal(sha(bytes), publication.sha256, role.id);
        assert.deepEqual(publication.chapters, guide.chapters.filter(chapter => role.id === 'lengkap' || chapter.audiences.includes(role.id)).map(chapter => chapter.id));
        if (role.id !== 'lengkap') assert.deepEqual(publication.chapters.filter(id => id.startsWith('peran-')), ['peran-' + role.id]);
    }
});

test('panduan membedakan batas keuangan, akses pelanggan dan fitur perangkat yang tertunda', () => {
    const text = source.toString();
    for (const phrase of ['Pembayaran tidak otomatis', 'pengujian perangkat', 'VS-024 belum dibuka', 'customer_accounts', 'Kasir hanya', 'tanpa nominal', 'Super System tetap satu peran']) assert.ok(text.includes(phrase), phrase);
    const network = manifest.publications.find(item => item.edition === 'admin-jaringan');
    assert.ok(!network.chapters.includes('pembayaran'));
    const cashier = manifest.publications.find(item => item.edition === 'kasir');
    assert.ok(!cashier.chapters.includes('pelanggan') && cashier.chapters.includes('kuitansi'));
});
