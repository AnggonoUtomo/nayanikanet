import { readFile, writeFile, mkdir, stat } from 'node:fs/promises';
import { createHash } from 'node:crypto';
import { spawn } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const source = await readFile(path.join(root, 'resources/content/user-guide.json'));
const guide = JSON.parse(source);
const scratch = path.join(root, 'storage/framework/testing/user-guide');
const output = path.join(root, 'output/pdf/user-guide');
const browser = process.env.GUIDE_CHROME ?? 'C:/Program Files/Google/Chrome/Application/chrome.exe';
await mkdir(scratch, { recursive: true });
await mkdir(output, { recursive: true });
const hash = bytes => createHash('sha256').update(bytes).digest('hex');
const esc = text => String(text).replace(/[&<>"']/g, character => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character]);
const imageData = {};
const imageManifest = [];
for (const [id, image] of Object.entries(guide.images)) {
    const bytes = await readFile(path.join(root, 'public', image.file));
    if (bytes.subarray(1, 4).toString() !== 'PNG') throw new Error(`Gambar bukan PNG: ${id}`);
    imageData[id] = `data:image/png;base64,${bytes.toString('base64')}`;
    imageManifest.push({ id, file: image.file, sha256: hash(bytes), bytes: bytes.length });
}
const caption = image => `Gambar ${image.number}. ${image.caption} Akun: ${image.actor}. Data contoh; bukan bukti perangkat nyata.`;
const table = value => `<table><thead><tr>${value.headers.map(text => `<th>${esc(text)}</th>`).join('')}</tr></thead><tbody>${value.rows.map(row => `<tr>${row.map(text => `<td>${esc(text)}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
const chapterHtml = chapter => {
    const image = chapter.image ? guide.images[chapter.image] : null;
    const context = [['Pelaksana', chapter.actor], ['Sebelum mulai', chapter.prerequisite], ['Letak menu', chapter.menu]];
    return [
        `<section class="chapter" id="${chapter.id}"><p class="eyebrow">BAB ${guide.chapters.indexOf(chapter) + 1}</p>`,
        `<h1>${esc(chapter.title)}</h1><p class="intro">${esc(chapter.intro)}</p>`,
        `<dl>${context.map(([label, text]) => `<div><dt>${label}</dt><dd>${esc(text)}</dd></div>`).join('')}</dl>`,
        chapter.table ? table(chapter.table) : '',
        `<h2>Langkah kerja</h2><ol class="steps">${chapter.steps.map(step => `<li><h3>${esc(step.title)}</h3><p>${esc(step.body)}</p></li>`).join('')}</ol>`,
        `<aside><h2>Hasil yang diharapkan</h2><p>${esc(chapter.result)}</p><h2>Periksa hasil</h2><p>${esc(chapter.check)}</p><h2>Jika ada kendala</h2><p>${esc(chapter.problem)}</p></aside>`,
        ...(chapter.notes ?? []).map(note => `<p class="note">${esc(note)}</p>`),
        image ? `<figure><img src="${imageData[chapter.image]}" alt="${esc(image.alt)}"><figcaption>${esc(caption(image))}</figcaption></figure>` : '',
        '</section>',
    ].join('');
};
const css = `
@page { size:A4; margin:16mm 17mm 17mm; @top-left {content:'NusaNet Cloud | Panduan pengguna'; font:8pt Arial; color:#57677b} @bottom-left {content:'Edisi ${guide.edition}';font:8pt Arial;color:#57677b} @bottom-right {content:counter(page);font:9pt Arial;color:#203a50} }
*{box-sizing:border-box} html{font-family:Arial,'Segoe UI',sans-serif;color:#192c42;font-size:9.5pt;line-height:1.4} body{margin:0} p{margin:0 0 10pt;orphans:3;widows:3} h1,h2,h3{break-after:avoid;page-break-after:avoid} h1{font-size:23pt;line-height:1.18;letter-spacing:-.6pt;margin:0 0 12pt} h2{font-size:12pt;margin:13pt 0 6pt;color:#194e65} h3{font-size:10.5pt;margin:0 0 5pt} .eyebrow{font-size:9pt;letter-spacing:1.5pt;color:#397486;font-weight:bold;margin-bottom:9pt} .intro{font-size:10pt;line-height:1.45;color:#40556a} .cover{height:247mm;break-after:page;padding:18mm 11mm 10mm;background:#122c40;color:#fff;display:flex;flex-direction:column;justify-content:space-between;-webkit-print-color-adjust:exact;print-color-adjust:exact} .cover .brand{font-size:14pt;font-weight:bold;letter-spacing:1pt} .cover h1{font-size:40pt;line-height:1.06;max-width:130mm} .cover .role{color:#91d9db;font-size:21pt;margin:0 0 18pt} .cover p{color:#deebf1;font-size:12pt;max-width:130mm} .cover .small{font-size:9pt;line-height:1.7;color:#c4d8e2} .cover .rule{width:28mm;height:3px;background:#87d8d9;margin-bottom:20pt} .toc{break-after:page} .toc ol{columns:2;column-gap:12mm;padding-left:18pt;font-size:9.5pt} .toc li{break-inside:avoid;margin:0 0 9pt;padding-left:3pt} a{color:#1a526b;text-decoration:none} .chapter{break-before:page} dl{padding:9pt 12pt;background:#f1f5f8;border-left:3px solid #43808b;margin:12pt 0;break-inside:avoid;-webkit-print-color-adjust:exact;print-color-adjust:exact} dl div{margin-bottom:5pt} dl div:last-child{margin-bottom:0} dt{font-size:9pt;font-weight:bold;color:#37586c} dd{margin:2pt 0 0} .steps{padding-left:19pt;margin:0} .steps li{padding-left:5pt;margin-bottom:9pt;break-inside:avoid} .steps p{margin:0} aside{border-block:1px solid #bed0dc;padding:0 0 3pt;margin-top:10pt;break-inside:avoid} aside h2{margin-top:10pt} .note{border-left:3px solid #8daebb;padding-left:10pt;font-size:9.5pt;color:#365769} figure{margin:18pt 0 8pt;break-inside:avoid} figure img{width:100%;height:auto;max-height:135mm;object-fit:contain;object-position:left;border:1px solid #d5dfe7} figcaption{font-size:8.5pt;line-height:1.45;color:#4d6176;margin-top:7pt} table{border-collapse:collapse;width:100%;font-size:8.7pt;table-layout:fixed;margin:13pt 0} th,td{padding:8pt;border:1px solid #ccd9e3;vertical-align:top;overflow-wrap:anywhere} th{background:#eaf1f6;color:#21495f;text-align:left;-webkit-print-color-adjust:exact;print-color-adjust:exact} tr{break-inside:avoid} thead{display:table-header-group} .publication-note{font-size:9pt;color:#50677b;margin:14pt 0}
`;

const manifest = { title: guide.title, edition: guide.edition, sourceRevision: guide.sourceRevision, sourceSha256: hash(source), images: imageManifest, publications: [] };
for (const role of guide.roles) {
    const chapters = guide.chapters.filter(chapter => role.id === 'lengkap' || chapter.audiences.includes(role.id));
    const html = `<!doctype html><html lang="id"><head><meta charset="utf-8"><title>${esc(guide.title)} - ${esc(role.label)}</title><meta name="author" content="NusaNet Cloud"><style>${css}</style></head><body><section class="cover"><div class="brand">NUSANET CLOUD</div><div><div class="rule"></div><h1>Panduan<br>pengguna</h1><p class="role">${esc(role.label)}</p><p>Siklus kerja dari awal sampai akhir, langkah sederhana, screenshot dan pemeriksaan hasil.</p></div><div><p class="small">Edisi ${esc(guide.edition)}<br>${chapters.length} bab pilihan dari ${guide.chapters.length} bab lengkap<br>Bahasa Indonesia | Panduan staf</p><p class="small">${esc(role.description)}<br>Memilih bacaan tidak memberikan hak akses tambahan.</p></div></section><section class="toc"><p class="eyebrow">PETUNJUK MEMBACA</p><h1>Daftar isi</h1><p>Pilih judul untuk membuka bab. Nomor bab mengikuti panduan lengkap sehingga rujukan antarperan tetap sama.</p><ol>${chapters.map(chapter => `<li value="${guide.chapters.indexOf(chapter) + 1}"><a href="#${chapter.id}">${esc(chapter.title)}</a></li>`).join('')}</ol><p class="publication-note">Panduan mengikuti fitur yang tersedia pada edisi ini. VS-019 masih menunggu pengujian perangkat; VS-020 sampai VS-024 belum dibuka. Aplikasi Android belum dibuat. Screenshot memakai akun/data contoh dan tidak menunjukkan kesiapan perangkat produksi.</p><p class="publication-note">Untuk alur peran lain, buka Panduan pengguna dalam aplikasi dan pilih bacaan lain, atau gunakan PDF lengkap. Semua langkah transaksi tetap mengikuti izin akun serta status data.</p></section>${chapters.map(chapterHtml).join('')}</body></html>`;
    const htmlFile = path.join(scratch, `panduan-${role.id}.html`);
    const pdfFile = path.join(output, `panduan-${role.id}.pdf`);
    await writeFile(htmlFile, html);
    await new Promise((resolve, reject) => {
        const child = spawn(browser, ['--headless', '--disable-gpu', '--disable-background-networking', '--disable-sync', '--no-first-run', '--no-pdf-header-footer', '--allow-file-access-from-files', `--user-data-dir=${path.join(scratch, 'chrome-profile')}`, `--print-to-pdf=${pdfFile}`, pathToFileURL(htmlFile).href], { cwd: root, windowsHide: true, stdio: ['ignore', 'ignore', 'pipe'] });
        let error = ''; child.stderr.on('data', data => { error = (error + data).slice(-4000); });
        const timer = setTimeout(() => { child.kill(); reject(new Error('Pembuatan PDF melewati 90 detik.')); }, 90000);
        child.on('error', cause => { clearTimeout(timer); reject(cause); });
        child.on('close', code => { clearTimeout(timer); code === 0 ? resolve() : reject(new Error(`Chromium gagal (${code}): ${error}`)); });
    });
    const bytes = await readFile(pdfFile);
    if (bytes.subarray(0, 5).toString() !== '%PDF-' || bytes.length < 20000) throw new Error('PDF tidak sah: ' + role.id);
    manifest.publications.push({ edition: role.id, file: `output/pdf/user-guide/panduan-${role.id}.pdf`, chapters: chapters.map(chapter => chapter.id), images: chapters.filter(chapter => chapter.image).map(chapter => chapter.image), bytes: (await stat(pdfFile)).size, sha256: hash(bytes) });
    console.log(`PDF ${role.label}: ${chapters.length} bab, ${bytes.length} byte.`);
}
await writeFile(path.join(output, 'manifest.json'), JSON.stringify(manifest, null, 2) + '\n');
const md = [`# ${guide.title}`, '', `Edisi: ${guide.edition}. Versi: ${guide.version}.`, '', '> Naskah ini dibuat dari resources/content/user-guide.json. Ubah sumber tersebut lalu jalankan node scripts/docs/build-user-guide.mjs agar halaman, naskah dan PDF tetap sama.', '', guide.description, '', '## Daftar isi', '', ...guide.chapters.map((chapter, index) => `${index + 1}. [${chapter.title}](#${chapter.id})`), ''];
for (const chapter of guide.chapters) {
    md.push(`<a id="${chapter.id}"></a>`, '', `## ${guide.chapters.indexOf(chapter) + 1}. ${chapter.title}`, '', chapter.intro, '', `**Pelaksana:** ${chapter.actor}`, '', `**Sebelum mulai:** ${chapter.prerequisite}`, '', `**Letak menu:** ${chapter.menu}`, '');
    if (chapter.table) md.push('| ' + chapter.table.headers.join(' | ') + ' |', '| ' + chapter.table.headers.map(() => '---').join(' | ') + ' |', ...chapter.table.rows.map(row => '| ' + row.join(' | ') + ' |'), '');
    chapter.steps.forEach((step, index) => md.push(`${index + 1}. **${step.title}.** ${step.body}`, ''));
    md.push(`**Hasil yang diharapkan:** ${chapter.result}`, '', `**Periksa hasil:** ${chapter.check}`, '', `**Jika ada kendala:** ${chapter.problem}`, '', ...(chapter.notes ?? []).flatMap(note => ['> ' + note, '']));
    if (chapter.image) { const image = guide.images[chapter.image]; md.push(`![${image.alt}](../../public${image.file})`, '', caption(image), ''); }
}
await writeFile(path.join(root, 'docs/user-guides/USER_GUIDE.md'), md.join('\n'));
console.log('Naskah Markdown dan manifest publikasi tersimpan.');
