import { readFile, writeFile, mkdir } from 'node:fs/promises';
import { createHash } from 'node:crypto';
import { spawn } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const sourceFile = 'docs/network/MIKROTIK_CUSTOMER_SETUP_GUIDE.html';
const outputFile = 'output/pdf/panduan-konfigurasi-mikrotik-olt-pelanggan.pdf';
const source = await readFile(path.join(root, sourceFile));
const html = source.toString('utf8');
const scratch = path.join(root, 'storage/framework/testing/network-setup-guide');
const browser = process.env.GUIDE_CHROME ?? 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const hash = value => createHash('sha256').update(value).digest('hex');
await mkdir(scratch, { recursive: true });
await mkdir(path.join(root, 'output/pdf'), { recursive: true });

const pageIds = [...html.matchAll(/<section class="page[^"\n]*" id="([^"]+)"/g)].map(match => match[1]);
if (pageIds.length !== 24 || new Set(pageIds).size !== pageIds.length) throw new Error('Naskah harus mempunyai 24 halaman unik.');
for (const link of html.matchAll(/href="#([^"]+)"/g)) {
    if (!pageIds.includes(link[1])) throw new Error(`Tujuan daftar isi tidak ada: ${link[1]}`);
}
if (/<(?:img|script|link)\b/i.test(html)) throw new Error('Naskah tidak boleh memuat aset atau skrip eksternal.');

const baseArgs = ['--headless', '--disable-gpu', '--disable-background-networking', '--disable-sync', '--no-first-run',
    '--no-pdf-header-footer', `--user-data-dir=${path.join(scratch, 'chrome-profile')}`];
function chrome(args) {
    return new Promise((resolve, reject) => {
        const child = spawn(browser, [...baseArgs, ...args], { cwd: root, windowsHide: true, stdio: ['ignore', 'pipe', 'pipe'] });
        let stdout = '', stderr = '';
        const timer = setTimeout(() => { child.kill(); reject(new Error('Pembuatan/pemeriksaan PDF melewati 90 detik.')); }, 90000);
        child.stdout.on('data', bytes => { stdout += bytes; });
        child.stderr.on('data', bytes => { stderr = (stderr + bytes).slice(-3000); });
        child.on('error', error => { clearTimeout(timer); reject(error); });
        child.on('close', code => { clearTimeout(timer); code === 0 ? resolve(stdout) : reject(new Error(`Chrome gagal (${code}): ${stderr}`)); });
    });
}

// Ukur pada lebar cetak, tanpa gaya pratinjau layar. Hasil tetap diperiksa lagi sebagai PDF.
const qaScript = `<script>
const pxPerMm=96/25.4;
const pages=[...document.querySelectorAll('section.page')].map((page,index)=>({
 page:index+1,id:page.id,heightMm:Number((page.getBoundingClientRect().height/pxPerMm).toFixed(2)),
 overflowX:page.scrollWidth>page.clientWidth+1
}));
const result={pageCount:pages.length,maxHeightMm:264,pages};
document.body.setAttribute('data-layout',JSON.stringify(result));
</script>`;
const qaHtml = html.replace(/@media screen\{[\s\S]*?\}\s*<\/style>/,
    'body{width:176mm}section.page{width:176mm}</style>').replace('</body>', qaScript + '</body>');
const qaFile = path.join(scratch, 'layout.html');
await writeFile(qaFile, qaHtml);
const dom = await chrome(['--dump-dom', pathToFileURL(qaFile).href]);
const encoded = dom.match(/data-layout="([^"]+)"/)?.[1];
if (!encoded) throw new Error('Chrome tidak mengembalikan hasil pengukuran halaman.');
const layout = JSON.parse(encoded.replaceAll('&quot;', '"').replaceAll('&amp;', '&'));
await writeFile(path.join(scratch, 'layout.json'), JSON.stringify(layout, null, 2) + '\n');
const failures = layout.pages.filter(page => page.heightMm > layout.maxHeightMm || page.overflowX);
if (failures.length) throw new Error(`Halaman melewati area cetak: ${JSON.stringify(failures)}`);

await chrome([`--print-to-pdf=${path.join(root, outputFile)}`, pathToFileURL(path.join(root, sourceFile)).href]);
const pdf = await readFile(path.join(root, outputFile));
if (pdf.subarray(0, 5).toString() !== '%PDF-' || pdf.length < 30000) throw new Error('Keluaran PDF tidak sah.');
const manifest = {
    title: 'Panduan konfigurasi MikroTik, OLT dan modem pelanggan', edition: '2026-12-23',
    source: sourceFile, sourceSha256: hash(source), file: outputFile, sha256: hash(pdf), bytes: pdf.length,
    expectedPages: pageIds.length, pageIds, layout,
};
await writeFile(path.join(root, 'output/pdf/network-setup-guide-manifest.json'), JSON.stringify(manifest, null, 2) + '\n');
console.log(`PASS: tata letak ${pageIds.length} halaman; PDF ${pdf.length} byte, SHA256 ${manifest.sha256}.`);
