import { readFile, writeFile, mkdir } from 'node:fs/promises';
import { createHash } from 'node:crypto';
import { spawn } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { edition, pages, images, supportingSources } from '../../resources/content/installation-guide.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const sourceFile = 'resources/content/installation-guide.mjs';
const htmlFile = 'docs/installation/INSTALLATION_GUIDE.html';
const pdfFile = 'output/pdf/panduan-instalasi-lengkap-nusanet.pdf';
const scratch = path.join(root, 'storage/framework/testing/installation-guide');
const browser = process.env.GUIDE_CHROME ?? 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const hash = value => createHash('sha256').update(value).digest('hex');
const esc = value => String(value).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
await mkdir(scratch, { recursive: true });
await mkdir(path.join(root, 'docs/installation'), { recursive: true });
await mkdir(path.join(root, 'output/pdf'), { recursive: true });

const refs = {
 repo: ['Kode dan dokumentasi proyek pada 37527cb; revisi panduan gateway pada TASK-NN-DOC-005', '../../README.md'],
 'accel-common': ['Accel-PPP: batas sesi pada bagian common', 'https://docs.accel-ppp.org/configuration/common.html'],
 laravel: ['Laravel: penerapan, akar public, folder tulis dan cache', 'https://github.com/laravel/docs/blob/13.x/deployment.md'],
 inertia: ['Inertia 3: perenderan sisi server', 'https://laravel.com/inertia/docs/server-side-rendering'],
 laragon: ['Laragon: operasi dan penambahan versi PHP', 'https://laragon.org/docs/operations'],
 'laragon-ssl': ['Laragon: Auto SSL dan kepercayaan CA lokal', 'https://laragon.org/docs/auto-ssl'],
 debian: ['Debian 13: catatan rilis, PHP 8.4 dan PostgreSQL 17', 'https://wiki.debian.org/DebianTrixie'],
 'debian-php': ['Debian: paket PHP 8.4 PostgreSQL', 'https://packages.debian.org/trixie/php8.4-pgsql'],
 'debian-node': ['Debian: periksa versi Node.js bawaan', 'https://packages.debian.org/trixie/nodejs'],
 'debian-certbot': ['Debian: plugin Nginx untuk Certbot', 'https://packages.debian.org/trixie/python3-certbot-nginx'],
 node: ['Node.js: unduhan resmi dan pemilihan arsitektur', 'https://nodejs.org/en/download'],
 composer: ['Composer: install dan pemeriksaan kebutuhan platform', 'https://getcomposer.org/doc/03-cli.md'],
 'composer-download': ['Composer: installer dan verifikasi checksum', 'https://getcomposer.org/download/'],
 'pg-role': ['PostgreSQL 17: pembuatan role dengan createuser', 'https://www.postgresql.org/docs/17/app-createuser.html'],
 'pg-dump': ['PostgreSQL 17: pg_dump dan bentuk cadangan', 'https://www.postgresql.org/docs/17/app-pgdump.html'],
 github: ['GitHub: sidik kunci host SSH resmi', 'https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/githubs-ssh-key-fingerprints'],
 nginx: ['Nginx: aturan location dan akar berkas', 'https://nginx.org/en/docs/http/ngx_http_core_module.html#location'],
 certbot: ['Certbot: petunjuk HTTPS dan pembaruan untuk Nginx', 'https://certbot.eff.org/instructions'],
 systemd: ['systemd: unit layanan', 'https://www.freedesktop.org/software/systemd/man/latest/systemd.service.html'],
 'windows-service': ['Microsoft: layanan Windows', 'https://learn.microsoft.com/en-us/windows/win32/services/services'],
 'mt-pppoe': ['MikroTik: PPPoE, profil dan batas jaringan akses', 'https://manual.mikrotik.com/docs/virtual-private-networks/pppoe/'],
 'mt-server': ['MikroTik: pengaturan PPPoE Server', 'https://manual.mikrotik.com/docs/cli-reference/interface/pppoe-server/server/'],
 'mt-cert': ['MikroTik: sertifikat dan CA', 'https://manual.mikrotik.com/docs/authentication-authorization-accounting/certificates/'],
 'mt-services': ['MikroTik: layanan dan pembatasan sumber akses', 'https://help.mikrotik.com/docs/spaces/ROS/pages/103841820/Services'],
 'mt-secure': ['MikroTik: pengamanan router', 'https://manual.mikrotik.com/docs/getting-started/securing-your-router/'],
 'mt-api': ['MikroTik: API asli dan API-SSL', 'https://manual.mikrotik.com/docs/developer-guides/api/'],
 ont: ['TP-Link: contoh manual GPON Router, bagian sambungan internet', 'https://static.tp-link.com/upload/manual/2024/202402/20240206/1910020947_BBA%20GPON_UG_REV1.0.0.pdf'],
 cpe: ['TP-Link: contoh pengaturan router melalui browser', 'https://www.tp-link.com/eg/support/faq/3841/'],
};
const assets = [];
const imageCache = new Map();
async function embed(body) {
    for (const match of [...body.matchAll(/\{\{image:([a-z-]+)\}\}/g)]) {
        const id = match[1];
        if (!images[id]) throw new Error(`Gambar tidak dikenal: ${id}`);
        if (!imageCache.has(id)) {
            const bytes = await readFile(path.join(root, images[id].file));
            if (bytes.subarray(1, 4).toString() !== 'PNG') throw new Error(`Gambar bukan PNG: ${id}`);
            assets.push({id, file:images[id].file, sha256:hash(bytes), bytes:bytes.length});
            imageCache.set(id, `<img src="data:image/png;base64,${bytes.toString('base64')}" alt="${esc(images[id].alt)}">`);
        }
        body = body.replace(match[0], imageCache.get(id));
    }
    return body;
}

const ids = pages.map(p=>p.id);
if (new Set(ids).size !== ids.length || ids.length < 50) throw new Error('Periksa kelengkapan dan ID bab.');
for (const p of pages) for (const ref of p.sources) if (!refs[ref]) throw new Error(`Sumber tidak dikenal: ${ref}`);
const tocPageSize = 20;
const tocCount = Math.ceil(pages.length / tocPageSize);
const totalPages = 1 + tocCount + pages.length + 2;
const css = `
@page{size:A4;margin:15mm 17mm 17mm;@top-left{content:'NUSANET / PANDUAN INSTALASI';font:8pt Arial;color:#657781}@bottom-left{content:'Edisi ${edition} | Nilai contoh wajib disesuaikan';font:7.5pt Arial;color:#657781}@bottom-right{content:counter(page);font:bold 9pt Arial;color:#126d74}}
*{box-sizing:border-box;print-color-adjust:exact;-webkit-print-color-adjust:exact}html{font:10pt/1.43 Arial,'Segoe UI',sans-serif;color:#233a48}body{margin:0}section.page{break-before:page;min-height:245mm}section.page:first-child{break-before:auto}h1{font:700 25pt/1.12 Arial;margin:0 0 10pt;color:#133b50;letter-spacing:-.5pt}h2{font-size:12.2pt;color:#126d74;margin:12pt 0 6pt}p{margin:0 0 8pt}ol,ul{padding-left:19pt;margin:8pt 0 10pt}li{padding-left:2pt;margin:0 0 7pt}li::marker{font-weight:bold;color:#126d74}a{color:#126d74;text-decoration:none}strong,b{color:#173f52}.kicker{font-size:8pt;letter-spacing:1.1pt;font-weight:bold;color:#126d74;text-transform:uppercase;margin-bottom:8pt}.intro{font-size:11.2pt;line-height:1.4;color:#597181;margin-bottom:12pt}.box{border-left:3pt solid #23958f;background:#eff7f5;padding:10pt 12pt;margin:11pt 0}.box p{margin:4pt 0 0}.warn{background:#fff5e2;border-left-color:#bb832f}.done{border:1px solid #adceca;border-radius:5pt;padding:9pt 11pt;margin-top:12pt;background:#f6faf9;font-size:9.4pt}.done b{color:#126d74}table{width:100%;border-collapse:collapse;table-layout:fixed;font-size:9.2pt;line-height:1.37;margin:10pt 0 12pt}th,td{padding:6.5pt 7pt;text-align:left;vertical-align:top;border-bottom:1px solid #d6e1e6;overflow-wrap:anywhere}th{background:#eaf2f6;color:#1a4d60}th:first-child{width:30%}thead{display:table-header-group}tr,figure,.box,.done{break-inside:avoid}h1,h2{break-after:avoid}code{font:9pt Consolas,monospace;overflow-wrap:anywhere;background:#f1f5f8}pre{font:8.6pt/1.42 Consolas,'Courier New',monospace;white-space:pre-wrap;overflow-wrap:anywhere;background:#eef3f7;border-left:3px solid #88a9b8;padding:9pt 10pt;margin:0 0 10pt}.terminal-label{font-size:7.7pt;color:#577281;margin-top:9pt;margin-bottom:3pt;font-weight:bold}figure{margin:11pt 0}figure img{display:block;width:100%;max-height:108mm;object-fit:contain;object-position:left top;border:1px solid #d9e4e9}figure svg{display:block;width:100%;height:auto;max-height:152mm}svg text{font-family:Arial,sans-serif}figcaption{font-size:8pt;line-height:1.4;color:#627985;margin-top:5pt}.form-example{border:1px solid #a9c0cd;border-radius:6pt;background:#f8fbfd;padding:9pt}.form-title{background:#173e52;color:white;padding:9pt;font-weight:bold;margin:-9pt -9pt 7pt;border-radius:5pt 5pt 0 0}.form-title span{float:right;font-size:7pt;color:#abe1da}.form-row{display:grid;grid-template-columns:37% 1fr;gap:9pt;align-items:start;font-size:9pt;padding:6pt 1pt;border-bottom:1px solid #dde7ed}.form-row>span{background:white;border:1px solid #d3dfe6;padding:4pt 6pt;overflow-wrap:anywhere}.form-actions{text-align:right;color:#46717e;font-size:8pt;padding-top:8pt}.refs{font-size:7.5pt;color:#78909d;margin-top:9pt}.toc a{display:grid;grid-template-columns:1fr 25pt;gap:10pt;border-bottom:1px solid #e0e8ed;padding:5pt 0;font-size:9.5pt}.toc a span:last-child{text-align:right;font-weight:bold}.toc .part{color:#126d74;font-size:8pt;margin:9pt 0 3pt;font-weight:bold}.cover{background:#123b4e;color:white;height:250mm;padding:16mm 12mm;display:flex;flex-direction:column;justify-content:space-between}.cover h1{font-size:38pt;color:white;margin:16pt 0 15pt;line-height:1.1;max-width:145mm}.cover .intro{color:#cce3eb;font-size:15pt}.cover .kicker{color:#88d9cf}.cover strong{color:#9ae3d8}.brand{letter-spacing:2pt;font-size:13pt;font-weight:bold}.cover .small{font-size:9.2pt;line-height:1.5;color:#c1dbe4}.pill{display:inline-block;border:1px solid #5b8998;border-radius:20pt;padding:5pt 9pt;margin:4pt 4pt 0 0;font-size:9pt}.sources{font-size:8.7pt}.sources div{padding:6pt 0;border-bottom:1px solid #dce6ec}.sources a{display:block;overflow-wrap:anywhere;font-size:8pt}.source-note{font-size:9pt;color:#607985}.book-nav{position:fixed;bottom:18px;right:18px;background:#126d74;color:white;padding:10px 15px;border-radius:20px;font-size:13px;z-index:5}
#connector-diagnostik figure img{max-height:96mm}#lembar-serah td{padding:4.5pt 7pt}
#gateway-pilihan figure img{max-height:90mm}
@media screen{body{background:#e4ebef;margin:auto;max-width:210mm}section.page{background:white;padding:15mm 17mm 17mm;margin:14px 0;min-height:297mm}section.cover{background:#123b4e}.book-nav{display:block}}
@media print{.book-nav{display:none}}
`;
let sections = `<section class="page cover" id="sampul"><div class="brand">NUSANET CLOUD</div><div><p class="kicker">Buku pemasangan / dari awal sampai rumah pelanggan</p><h1>Pasang sistem.<br>Hubungkan jaringan.<br>Layani pelanggan.</h1><p class="intro">Panduan instalasi lengkap dengan bahasa sederhana, gambar dan pemeriksaan setiap tahap.</p><span class="pill">Windows / lokal</span><span class="pill">Linux / VPS</span><span class="pill">Laravel + connector</span><span class="pill">MikroTik + OLT + modem</span></div><div><p><strong>Server → aplikasi → connector → MikroTik → rumah pelanggan</strong></p><p class="small">${edition} | ${totalPages} halaman<br>Jalur utama: Local Connector, API-SSL dan PPPoE.<br>Contoh ISP DHCP dan jaringan optik OLT/ONT.</p><p class="small">Ilustrasi isian diberi label. Tangkapan layar berasal dari dokumentasi data contoh, bukan pemasangan baru. Secure Tunnel tersedia dengan batas lab; dua CHR sudah diuji pada satu gateway. Beberapa gateway hidup dan produksi belum diterima.</p></div></section>`;
for (let n = 0; n < tocCount; n++) {
    let previous = '';
    const items = pages.slice(n*tocPageSize, (n+1)*tocPageSize).map((p,i)=>{
        const heading = p.part !== previous ? `<p class="part">${esc(p.part)}</p>` : '';
        previous = p.part;
        return `${heading}<a href="#${p.id}"><span>${esc(p.title)}</span><span>${1+tocCount+n*tocPageSize+i+1}</span></a>`;
    }).join('');
    sections += `<section class="page toc" id="isi-${n+1}"><p class="kicker">Peta bacaan ${n+1}/${tocCount}</p><h1>Temukan langkah Anda</h1><p class="intro">Nomor di kanan adalah halaman PDF. Klik judul untuk berpindah pada HTML.</p>${items}<p class="source-note">Dua halaman terakhir berisi sumber dan petunjuk pemeliharaan. Semua isian alamat/kata sandi contoh harus disesuaikan.</p></section>`;
}
for (const p of pages) {
    sections += `<section class="page" id="${p.id}"><p class="kicker">${esc(p.part)}</p><h1>${esc(p.title)}</h1><p class="intro">${esc(p.intro)}</p>${await embed(p.body)}<div class="done"><b>Tanda tahap selesai:</b> ${esc(p.done)}</div>${p.sources.length?`<p class="refs">Acuan: ${p.sources.map(key=>`<a href="${esc(refs[key][1])}">${esc(refs[key][0].split(':')[0])}</a>`).join(' · ')}.</p>`:''}</section>`;
}
const referenceRows = Object.entries(refs);
for (let n=0;n<2;n++) {
    const rows=referenceRows.slice(n*14,(n+1)*14).map(([id,[title,url]])=>`<div id="ref-${id}"><b>${esc(title)}</b><a href="${esc(url)}">${esc(url)}</a></div>`).join('');
    sections += `<section class="page sources" id="sumber-${n+1}"><p class="kicker">Sumber dan pemeliharaan ${n+1}/2</p><h1>Acuan yang dapat diperiksa</h1><p class="source-note">Bab gateway diperbarui pada ${edition}; acuan lain memakai pemeriksaan edisi 24 Desember 2026. Kode proyek menjadi acuan batas fitur. Periksa manual tepat model perangkat Anda.</p>${rows}${n===1?`<p class="source-note">Sumber naskah: resources/content/installation-guide.mjs. Buat ulang: node scripts/docs/build-installation-guide.mjs. Halaman, aset dan hash dicatat dalam output/pdf/installation-guide-manifest.json. Buku ini tidak menetapkan kesiapan produksi dan tidak mengubah bukti perangkat lama.</p>`:''}</section>`;
}
const html=`<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="author" content="NusaNet"><title>Panduan instalasi lengkap NusaNet</title><style>${css}</style></head><body>${sections}<a class="book-nav" href="#isi-1">Daftar isi</a></body></html>`;
if (/\{\{image:/.test(html)) throw new Error('Ada gambar yang belum dirakit.');
await writeFile(path.join(root, htmlFile), html);

let chromeRuns = 0;
function chrome(args) {
    return new Promise((resolve,reject)=>{
        const profile = path.join(scratch, `chrome-profile-${process.pid}-${++chromeRuns}`);
        const child=spawn(browser,['--headless','--disable-gpu','--disable-background-networking','--disable-sync','--no-first-run','--no-pdf-header-footer',`--user-data-dir=${profile}`,...args],{cwd:root,windowsHide:true,stdio:['ignore','pipe','pipe']});
        let out='',err='';
        const timer=setTimeout(()=>{child.kill();reject(new Error('Chrome melewati 90 detik.'));},90000);
        child.stdout.on('data',b=>out+=b);
        child.stderr.on('data',b=>err=(err+b).slice(-2000));
        child.on('error',error=>{clearTimeout(timer);reject(error);});
        child.on('close',code=>{clearTimeout(timer);code===0?resolve(out):reject(new Error(`Chrome gagal (${code}): ${err}`));});
    });
}
const qa=`<script>const items=[...document.querySelectorAll('section.page')];const r={pageCount:items.length,expectedPages:${totalPages},pages:items.map((p,i)=>({page:i+1,id:p.id,heightMm:+(p.getBoundingClientRect().height*25.4/96).toFixed(2),overflowX:p.scrollWidth>p.clientWidth+1})),images:[...document.images].map(i=>({ok:i.complete&&i.naturalWidth>0,alt:i.alt})),missingLinks:[...document.querySelectorAll('a[href^="#"]')].filter(a=>!document.getElementById(a.hash.slice(1))).map(a=>a.hash)};document.body.setAttribute('data-layout',JSON.stringify(r));</script>`;
const printHtml=html.replace(/@media screen\{[\s\S]*?\}\s*@media print/,'@media print').replace('</style>','body{width:176mm}section.page{width:176mm}</style>').replace('</body>',qa+'</body>');
const layoutFile=path.join(scratch,'layout.html');
await writeFile(layoutFile,printHtml);
const dom=await chrome(['--virtual-time-budget=3000','--dump-dom',pathToFileURL(layoutFile).href]);
const encoded=dom.match(/data-layout="([^"]+)"/)?.[1];
if (!encoded) throw new Error('Tidak ada pengukuran tata letak dari Chrome.');
const layout=JSON.parse(encoded.replaceAll('&quot;','"').replaceAll('&amp;','&').replaceAll('&#39;',"'"));
await writeFile(path.join(scratch,'layout.json'),JSON.stringify(layout,null,2)+'\n');
const failures=layout.pages.filter(p=>p.heightMm>263 || p.overflowX);
if (layout.pageCount!==totalPages || failures.length || layout.images.some(i=>!i.ok) || layout.missingLinks.length) throw new Error(`Tata letak belum lulus: ${JSON.stringify({failures,images:layout.images,missingLinks:layout.missingLinks})}`);
await chrome([`--print-to-pdf=${path.join(root,pdfFile)}`,pathToFileURL(path.join(root,htmlFile)).href]);
const pdf=await readFile(path.join(root,pdfFile));
if (pdf.subarray(0,5).toString()!=='%PDF-' || pdf.length<50000) throw new Error('PDF tidak sah.');
const manifest={title:'Panduan instalasi lengkap NusaNet',edition,source:sourceFile,sourceSha256:hash(await readFile(path.join(root,sourceFile))),html:htmlFile,htmlSha256:hash(Buffer.from(html)),file:pdfFile,sha256:hash(pdf),bytes:pdf.length,expectedPages:totalPages,chapters:pages.length,screenshots:assets.length,diagrams:(html.match(/<svg\b/g)||[]).length,illustratedForms:(html.match(/class="form-example"/g)||[]).length,pageIds:layout.pages.map(p=>p.id),assets,layout};
manifest.supportingSources = await Promise.all(supportingSources.map(async file => ({file, sha256: hash(await readFile(path.join(root,file)))})));
await writeFile(path.join(root,'output/pdf/installation-guide-manifest.json'),JSON.stringify(manifest,null,2)+'\n');
console.log(`PASS: ${totalPages} halaman, ${pages.length} bab, ${assets.length} screenshot, ${manifest.diagrams} diagram, ${manifest.illustratedForms} ilustrasi isian; PDF ${pdf.length} byte.`);
