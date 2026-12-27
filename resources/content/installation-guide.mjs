// Satu sumber naskah. HTML dan PDF dibuat melalui scripts/docs/build-installation-guide.mjs.
import { gatewayPages, gatewayExampleFiles } from './gateway-guide.mjs';
export const edition = '27 Desember 2026';
export const supportingSources = ['resources/content/gateway-guide.mjs', ...gatewayExampleFiles];
const e = value => String(value).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
const p = text => `<p>${text}</p>`;
const h = text => `<h2>${text}</h2>`;
const list = (...items) => `<ol>${items.map(item => `<li>${item}</li>`).join('')}</ol>`;
const bullets = (...items) => `<ul>${items.map(item => `<li>${item}</li>`).join('')}</ul>`;
const pre = (label, text) => `<div class="terminal-label">${label}</div><pre>${e(text.trim())}</pre>`;
const box = (title, text, kind = '') => `<aside class="box ${kind}"><strong>${title}</strong><p>${text}</p></aside>`;
const table = (heads, rows) => `<table><thead><tr>${heads.map(x=>`<th>${x}</th>`).join('')}</tr></thead><tbody>${rows.map(row=>`<tr>${row.map(x=>`<td>${x}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
const image = (id, caption) => `<figure>{{image:${id}}}<figcaption>${caption}</figcaption></figure>`;
const flow = (title, rows) => `<figure><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 680 ${rows.length*80+62}" role="img" aria-label="${e(title)}"><title>${e(title)}</title>${rows.map((row,i)=>`<rect x="16" y="${i*80+8}" width="648" height="60" rx="9" fill="${i%2?'#edf6f4':'#eef3fb'}" stroke="#bacdd9"/><circle cx="44" cy="${i*80+38}" r="15" fill="#126d74"/><text x="44" y="${i*80+43}" text-anchor="middle" fill="white" font-size="14">${i+1}</text><text x="73" y="${i*80+33}" font-size="17" fill="#153b50" font-weight="bold">${e(row[0])}</text><text x="73" y="${i*80+54}" font-size="13" fill="#516c7c">${e(row[1])}</text>${i<rows.length-1?`<path d="M340 ${i*80+69}v15m-5-5 5 5 5-5" fill="none" stroke="#126d74" stroke-width="2"/>`:''}`).join('')}<text x="18" y="${rows.length*80+24}" fill="#617681" font-size="12">Ilustrasi alur, bukan tangkapan layar perangkat.</text></svg><figcaption>${title}</figcaption></figure>`;
const form = (title, rows) => `<figure><div class="form-example"><div class="form-title">${title} <span>ILUSTRASI ISIAN</span></div>${rows.map(([label,value])=>`<div class="form-row"><b>${label}</b><span>${value}</span></div>`).join('')}<div class="form-actions">Periksa nilai terlebih dahulu &nbsp; | &nbsp; Apply &nbsp; | &nbsp; OK</div></div><figcaption>Ilustrasi untuk mengenali isian. Nama menu dan susunan dapat berbeda menurut versi atau merek.</figcaption></figure>`;
const page = (id, part, title, intro, body, done, sources = []) => ({id, part, title, intro, body, done, sources});

export const images = {
 operasi: {file:'public/guides/manual/17-operasi.png',alt:'Ringkasan operasi pada data sintetis'},
 operator: {file:'public/guides/manual/02-operator.png',alt:'Tangkapan layar pilihan operator dengan data contoh'},
 koneksi: {file:'public/guides/manual/10-koneksi.png',alt:'Tangkapan layar halaman Koneksi jaringan'},
 diagnostik: {file:'public/guides/manual/11-diagnostik.png',alt:'Tangkapan layar Tugas dan diagnostik connector'},
 router: {file:'public/guides/manual/12-router.png',alt:'Tangkapan layar daftar Router'},
 pemetaan: {file:'public/guides/manual/pemetaan-pppoe.png',alt:'Tangkapan layar pemetaan akun PPPoE dengan data contoh'},
 pelanggan: {file:'public/guides/manual/04-pelanggan.png',alt:'Tangkapan layar daftar pelanggan dengan data contoh'},
 langganan: {file:'public/guides/manual/05-langganan.png',alt:'Tangkapan layar langganan dengan data contoh'},
 pengaturan: {file:'public/guides/pengaturan.png',alt:'Tangkapan layar Pengaturan Global dari dokumentasi sebelumnya'},
 'tunnel-popup': {file:'tasks/plans/TASK-NN-021/evidence/tunnel-popup-desktop.png',alt:'Popup penyiapan Secure Tunnel dengan data sintetis'},
};

export const pages = [
page('mulai','A / Kenali sistem','Mulai dari jalur yang sesuai',
'Tidak perlu memasang semua pilihan sekaligus. Selesaikan satu jalur server, lalu satu pelanggan uji.',
table(['Pilihan Anda','Urutan yang dibaca'],[
 ['Belajar di komputer Windows','Bagian A, B, D, E, F, G dan H. Bagian C hanya ketika pindah ke VPS.'],
 ['Memasang di VPS baru','Bagian A, C, D, E, F, G dan H. Server connector tetap berada dekat MikroTik.'],
 ['Server web sudah berjalan','Mulai dari pemeriksaan akhir server, kemudian bagian D. Jangan membuat ulang database atau APP_KEY.'],
 ['Hanya memasang modem pelanggan','Baca peta jaringan, bagian F dan G. Akun PPPoE disediakan Admin Jaringan.'],
]) + box('Siapa yang mengerjakan?', 'Pemilik aplikasi/teknisi server memasang Laravel. Super System atau Super Admin menyiapkan operator serta memeriksa koneksi pusat. Owner mengatur usaha. Admin Jaringan menangani connector, router dan pelanggan uji.') +
h('Cara membaca perintah') + p('Kotak <b>PowerShell</b> hanya untuk Windows. Kotak <b>Linux</b> hanya untuk terminal Linux. Kotak <b>Tinker</b> hanya di dalam konsol Laravel. Menu <b>Winbox</b> dikerjakan di MikroTik. Jangan menyalin perintah dari satu lingkungan ke lingkungan lain.') +
p('Untuk menyalin perintah, gunakan versi <b>HTML</b> lalu salin satu blok utuh. Baris panjang dapat terbungkus saat disalin dari PDF. Baca petunjuk penggantian nilai sebelum menekan Enter.') +
box('Semua alamat latihan harus diganti', 'Domain <code>billing.example.net</code>, nama akun, port OLT dan VLAN 100 merupakan contoh. Isilah lembar kerja sebelum menerapkan. Dokumen ini tidak mengubah perangkat atau server Anda.'),
'Anda sudah memilih server lokal atau VPS, dan mengetahui siapa yang membantu pada setiap tahap.'),

page('istilah','A / Kenali sistem','Istilah tanpa bahasa rumit',
'Gunakan halaman ini ketika menemukan istilah baru.',
table(['Istilah','Artinya'],[
 ['Server lokal / VPS','Komputer milik sendiri / komputer sewaan di pusat data. Keduanya dapat menjalankan aplikasi web.'],
 ['Laravel, PHP, Nginx/Apache','Laravel adalah aplikasi web; PHP menjalankan logikanya; Nginx/Apache menerima kunjungan browser.'],
 ['PostgreSQL','Tempat menyimpan pelanggan, tagihan, pembayaran dan pengaturan. Bukan folder foto atau PDF.'],
 ['Node.js / SSR','Node.js menjalankan perender tampilan awal (SSR). Port SSR hanya untuk proses di server, bukan untuk umum.'],
 ['Connector','Program pada komputer lokal yang membaca MikroTik dan berkomunikasi keluar ke aplikasi melalui HTTPS.'],
 ['IP / subnet / gateway / DNS','Alamat perangkat / kelompok alamat / pintu keluar jaringan / penerjemah nama domain.'],
 ['DHCP / PPPoE','DHCP memberi IP otomatis. PPPoE meminta nama pengguna serta kata sandi sebelum sesi internet terbentuk.'],
 ['OLT / ONT / CPE','OLT berada di pusat optik. ONT mengakhiri serat di rumah. CPE berarti perangkat di sisi pelanggan.'],
 ['VLAN / tagged / untagged','Nomor jalur virtual / paket membawa nomor VLAN / paket tanpa nomor VLAN. Kedua ujung harus sesuai.'],
 ['CA / TLS / API-SSL','CA menerbitkan sertifikat. TLS mengenkripsi dan memeriksa identitas. API-SSL adalah pintu integrasi MikroTik yang memakai TLS.'],
 ['Service / antrean / penjadwal','Program latar yang terus hidup / daftar pekerjaan / pelaksana pekerjaan berdasarkan waktu.'],
]), 'Anda dapat membedakan aplikasi billing, connector dan jalur internet pelanggan.'),

page('topologi','A / Kenali sistem','Dua alur yang berbeda',
'Aplikasi mengurus data usaha. Jalur internet tetap berjalan melalui MikroTik dan jaringan pelanggan.',
flow('Jalur data internet pelanggan',[
 ['Modem ISP → ether1 MikroTik','Internet hulu memakai DHCP dari modem ISP.'],
 ['MikroTik → ether3 → OLT','Contoh jalur pelanggan VLAN 100; port dan VLAN harus dikonfirmasi.'],
 ['OLT → splitter/serat → ONT','ONT harus terdaftar pada OLT dan profil layanan harus cocok.'],
 ['ONT/router pelanggan → Wi-Fi/LAN','PPPoE di ONT atau router tambahan, hanya pada satu perangkat.'],
]) + flow('Jalur pengelolaan Local Connector',[
 ['Browser → HTTPS → server Laravel','Server lokal atau VPS; database dan SSR tetap privat.'],
 ['Connector lokal → HTTPS keluar → Laravel','Tidak membutuhkan penerusan API MikroTik ke internet.'],
 ['Connector lokal → API-SSL → MikroTik','Contoh IP manajemen 192.168.88.1:8729; hanya baca.'],
]), 'Anda mengetahui bahwa VPS aplikasi tidak perlu mengakses API router secara publik.'),

page('kebutuhan','A / Kenali sistem','Siapkan perangkat dan program',
'Daftar ini mengikuti kebutuhan proyek, bukan semua bawaan paket Laragon.',
table(['Komponen','Kebutuhan panduan'],[
 ['Server aplikasi','Windows 64-bit/Laragon untuk lokal; contoh VPS memakai Debian 13 amd64. Pilih kapasitas setelah menilai jumlah pengguna/data.'],
 ['Kapasitas latihan','Titik awal perencanaan: 2 vCPU, RAM 4 GB dan SSD 40 GB untuk web+DB+build. Ini perkiraan latihan, bukan hasil uji kapasitas. Sediakan ruang cadangan terpisah.'],
 ['PHP / Composer','PHP 8.4 sesuai composer.json, Composer 2. Ekstensi lengkap diperiksa lewat composer check-platform-reqs.'],
 ['Node.js / npm','Node.js 22.12 atau lebih baru yang memenuhi package-lock.json; gunakan versi LTS yang masih dipelihara. Node bawaan OS belum tentu cukup.'],
 ['PostgreSQL','Gunakan versi yang masih didukung; contoh VPS Debian 13 menyediakan PostgreSQL 17. Utilitas pg_dump dan pg_restore juga dibutuhkan.'],
 ['Komputer connector','Windows/Linux amd64 yang selalu hidup, dekat jaringan MikroTik. Connector bukan program untuk dipasang langsung pada RouterOS MIPS.'],
 ['Jaringan','MikroTik, akses Winbox lokal, modem ISP DHCP, OLT/ONT yang cocok, kabel dan catu daya benar. UPS membantu saat listrik padam.'],
 ['Akses resmi','Izin membaca repo privat, domain/DNS untuk VPS, email SMTP dan akun administrasi perangkat. Simpan rahasia di pengelola kata sandi.'],
]) + box('Ubuntu 12.04 pada lab bukan server produksi', 'VM lama hanya dipakai menguji gateway yang sudah ada. Jangan menjadikannya dasar server web baru. Panduan VPS tidak memasang atau mengganti image lab Anda.', 'warn'),
'Perangkat, akses dan versi program sudah dicatat; Anda tidak menganggap MySQL sebagai pengganti PostgreSQL.', ['repo','debian','node','composer']),

page('lembar-alamat','A / Kenali sistem','Isi lembar alamat dahulu',
'Contoh dipilih agar jalur manajemen, pelanggan dan rumah tidak tercampur.',
table(['Kegunaan','Contoh latihan','Nilai milik Anda'],[
 ['Domain web lokal','nayanikabillingnet.test','________________'],
 ['Domain web VPS','billing.example.net','________________'],
 ['IP administrasi MikroTik','192.168.88.1/24','________________'],
 ['IP komputer connector','192.168.88.254/24, reservasi DHCP atau statis aman','________________'],
 ['Hulu ISP / WAN','ether1; DHCP dari modem ISP','________________'],
 ['Uplink OLT / VLAN pelanggan','ether3; VLAN 100 (contoh)','________________'],
 ['Alamat sisi PPP router','10.20.0.1','________________'],
 ['Pool PPP pelanggan','10.20.0.10-10.20.0.250','________________'],
 ['LAN rumah pelanggan','192.168.10.1/24','________________'],
 ['Referensi rahasia lokal','router-utama','________________'],
 ['ID operator / profil','Salin dari popup aplikasi, bukan nama tampilan','________________'],
]) + box('Periksa bentrok', 'Alamat WAN, manajemen, sesi PPP dan LAN rumah tidak boleh tumpang tindih. Pastikan .254 belum dipakai. Jangan mengambil alamat dari pool DHCP tanpa reservasi. IP privat bukan alamat publik VPS.') +
p('Kata sandi, token, kunci privat CA dan APP_KEY tidak ditulis pada lembar ini. Catat hanya nama entri pada pengelola kata sandi.'),
'Anda memiliki nilai pasti untuk mengganti seluruh contoh sebelum memasang.'),

page('lokal-program','B / Server lokal Windows','Pasang dan pilih program lokal',
'Gunakan komputer sendiri. Langkah ini bukan untuk server yang sudah berisi data pelanggan.',
list('Unduh Laragon dari situs resminya dan pasang, misalnya pada <code>C:\\laragon</code>. Buka Laragon lalu <b>Start All</b>.',
 'Pilih PHP 8.4 lewat menu versi PHP. Jika belum tersedia, gunakan <b>Tools → Quick add</b> atau paket PHP Windows resmi yang cocok dengan web server. Pilihan menu dapat berbeda antarversi.',
 'Sediakan PostgreSQL. MySQL yang ikut Laragon tidak dipakai aplikasi ini. Boleh memakai paket PostgreSQL Laragon atau installer PostgreSQL terpisah; jalankan satu layanan pada port yang dipilih.',
 'Sediakan Git, Composer 2, Node.js dan npm. Buka <b>Terminal Laragon</b> baru setelah mengganti PATH/versi agar terminal memakai program yang benar.',
 'Jalankan pemeriksaan di bawah. <code>where.exe</code> menunjukkan berkas program yang dipakai. PHP terminal dan PHP Apache/Nginx harus cocok.') +
pre('PowerShell - pemeriksaan saja', String.raw`where.exe php
php -v
php --ini
php -m
composer --version
node -v
npm -v
git --version
psql --version`) +
box('Jika ekstensi PostgreSQL belum aktif', 'Pada php.ini yang benar aktifkan <code>pdo_pgsql</code> serta <code>pgsql</code>. Lengkapi curl, mbstring, openssl, xml/dom, fileinfo dan ekstensi yang diminta Composer. Mulai ulang PHP/web server. Jangan memakai --ignore-platform-reqs.', 'warn'),
'PHP menunjukkan 8.4; Node memenuhi minimal 22.12; psql dan Composer dapat dipanggil.', ['laragon','composer','node']),

page('lokal-database','B / Server lokal Windows','Buat database khusus NusaNet',
'Database proyek ini terpisah dari NusaCore dan proyek lain.',
list('Buka pgAdmin atau alat PostgreSQL yang tersedia. Hubungkan ke <code>127.0.0.1</code>, port <code>5432</code> (atau port pemasangan Anda), sebagai administrator PostgreSQL.',
 'Pada <b>Login/Group Roles</b>, buat role <code>nayanikanet</code>. Isi kata sandi unik pada tab Definition. Izinkan <b>Can login</b>; jangan beri Superuser, Create roles atau Create databases.',
 'Pada <b>Databases</b>, buat database <code>nayanikanet</code>. Pilih owner <code>nayanikanet</code>, encoding UTF8. Jika nama sudah ada, pastikan itu database tujuan; jangan menghapusnya.',
 'Uji koneksi memakai akun aplikasi. Saat diminta kata sandi, ketik langsung pada prompt tersembunyi, bukan di baris perintah.') +
pre('PowerShell - pengujian koneksi', String.raw`psql -h 127.0.0.1 -p 5432 -U nayanikanet -d nayanikanet -W
`) + pre('Di dalam psql', String.raw`SELECT current_database(), current_user;
\q`) +
form('Ringkasan koneksi database', [['Jenis','PostgreSQL / pgsql'],['Host : port','127.0.0.1 : 5432'],['Database / pengguna','nayanikanet / nayanikanet'],['Kata sandi','Masukkan sendiri; jangan dibagikan']]) +
p('Jika psql tidak ditemukan, gunakan jalur penuh folder <code>PostgreSQL\\17\\bin</code> sesuai pemasangan atau tambahkan folder bin ke PATH. Jangan membuka port 5432 ke internet.'),
'Query mengembalikan database dan pengguna nayanikanet, tanpa memakai akun postgres untuk aplikasi.', ['pg-role']),

page('lokal-kode','B / Server lokal Windows','Ambil kode dari repo privat',
'Nama folder lokal berbeda dari nama repository. Keduanya memang boleh berbeda.',
list('Pastikan akun GitHub Anda diberi akses ke repository privat. Pakai Git Credential Manager atau login browser resmi saat Git meminta akses.',
 'Buka Terminal Laragon pada <code>C:\\laragon\\www</code>. Jika folder <code>nayanikabillingnet</code> belum ada, jalankan clone. Bila workspace ini sudah ada, gunakan folder tersebut dan lewati clone.',
 'Masuk ke folder proyek, lalu pasang dependensi dari berkas kunci. Jangan menjalankan <code>composer update</code> atau mengganti nama folder NusaCore.',
 'Salin .env.example hanya jika .env belum ada. Jangan menimpa konfigurasi instalasi lama.') +
pre('PowerShell - hanya pemasangan baru', String.raw`Set-Location C:\laragon\www
git clone https://github.com/AnggonoUtomo/nayanikanet.git nayanikabillingnet
Set-Location C:\laragon\www\nayanikabillingnet
composer install
npm ci
if (!(Test-Path .env)) { Copy-Item .env.example .env }`) +
box('Jika muncul Repository not found', 'Biasanya akun belum diberi akses atau Git memakai akun yang berbeda. Periksa akses melalui browser. Jangan menjadikan repository publik, menaruh token pada URL clone atau menyalin kredensial NusaCore.') +
p('<code>vendor</code> dibuat oleh Composer, <code>node_modules</code> dibuat oleh npm. Folder privat, .env serta paket connector siap unduh tidak ikut clone. Penyiapan paket connector dijelaskan pada bagian D.'),
'Anda berada di folder yang memiliki artisan, composer.json dan package.json.', ['repo','composer']),

page('lokal-env','B / Server lokal Windows','Isi konfigurasi lokal .env',
'Buka .env dengan editor teks. Jangan unggah atau mengambil screenshot isinya.',
pre('Berkas .env - nilai contoh lokal', String.raw`APP_NAME="NusaNet Cloud"
APP_ENV=local
APP_DEBUG=true
APP_URL=https://nayanikabillingnet.test
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=nayanikanet
DB_USERNAME=nayanikanet
DB_PASSWORD="ISI_SENDIRI"
DB_URL=
SESSION_DRIVER=file
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=file
INERTIA_SSR_URL=http://127.0.0.1:13716`) +
list('Ganti DB_PASSWORD secara privat. Jika berisi simbol khusus, gunakan format kutip .env yang benar. Nilai <code>ISI_SENDIRI</code> bukan kata sandi yang dapat dipakai.',
 'Pertahankan <code>APP_KEY</code> kosong pada instalasi baru sampai perintah berikut. Pada instalasi lama, pertahankan kunci yang sudah ada.',
 'Simpan .env, lalu jalankan perintah dari folder proyek. File ini tetap privat; <code>APP_DEBUG=true</code> hanya untuk komputer latihan yang tidak dibuka ke publik.') +
pre('PowerShell - instalasi baru saja', String.raw`php artisan key:generate
php artisan config:clear
composer check-platform-reqs
php artisan nusacore:setup --check`) +
box('Arti peringatan SSR/penjadwal', 'Pada tahap ini layanan latar belum dinyalakan. Peringatan keduanya wajar sementara. Kesalahan PHP, ekstensi, kunci, penyimpanan atau database harus diperbaiki sebelum lanjut.'),
'Pemeriksaan tidak memiliki masalah kritis; database yang terhubung benar.', ['repo']),

page('lokal-setup','B / Server lokal Windows','Pasang tabel dan akun pertama',
'Perintah setup hanya untuk lingkungan lokal, meminta konfirmasi dan tidak menyediakan kata sandi bawaan.',
pre('PowerShell - jalankan dari folder proyek', String.raw`php artisan nusacore:setup
php artisan nusacore:permissions-sync
npm run build`) +
list('Pada pertanyaan migrasi, periksa lagi nama database dan jawab ya hanya untuk database tujuan. Migrasi menambah struktur yang belum ada; jangan memakai migrate:fresh.',
 'Jika belum ada administrator, setujui pembuatan akun pertama. Isi nama, email dan kata sandi kuat minimal 12 karakter, dengan huruf besar/kecil, angka dan simbol. Kata sandi dimasukkan secara tersembunyi.',
 'Akun pertama mendapat peran <b>Super System</b>. Simpan aksesnya secara privat. Jika akun administrator valid sudah ada, setup mempertahankannya dan tidak mengganti kata sandi.',
 'Sinkronisasi izin membaca manifest modul; peran/izin lama tidak dihapus. Build menyiapkan tampilan browser dan bundel SSR sekaligus.',
 'Jangan menjalankan seeder Demo pada data usaha sungguhan. Akun/data contoh dari workspace lama bukan syarat instalasi baru.') +
box('Jangan buat ulang APP_KEY', 'Kunci ini diperlukan untuk membaca data terenkripsi. Membuat kunci baru pada instalasi lama dapat membuat pengaturan, cadangan atau rahasia tidak dapat dibaca.', 'warn') +
p('Jika build gagal karena Node lama, betulkan Node dan ulangi hanya build yang gagal. Jika PHP salah versi, pilih PHP yang benar. Jangan menghapus database untuk mengatasi masalah program.'),
'Migrasi selesai, akun pertama tersimpan dan public/build/manifest.json serta bootstrap/ssr/app.js tersedia.', ['repo']),

page('lokal-https','B / Server lokal Windows','Arahkan web dan aktifkan HTTPS',
'Connector wajib HTTPS. Halaman web yang bisa dibuka melalui HTTP saja belum cukup.',
list('Di Laragon, buat atau periksa virtual host untuk <code>nayanikabillingnet.test</code>. DocumentRoot/root wajib <code>C:/laragon/www/nayanikabillingnet/public</code>, bukan akar proyek.',
 'Pastikan nama lokal diarahkan ke 127.0.0.1 pada komputer web. Laragon biasanya mengatur hosts untuk proyek. Mulai ulang/reload web server setelah mengubah virtual host.',
 'Aktifkan Auto SSL. Pada Laragon Apache, menu <b>Apache → SSL → Add laragon.crt to Trust Store</b> dapat memasang CA lokal. Menu dapat berbeda untuk Nginx/versi lain.',
 'Buka <code>https://nayanikabillingnet.test/login</code>. Browser harus menerima sertifikat untuk nama tersebut tanpa peringatan. Jangan memilih pengabaian sertifikat sebagai cara pemasangan.',
 'Jika connector berada di komputer lain, nama harus mengarah ke IP server lokal yang benar dan sertifikat harus mencakup nama itu. CA publik Laragon dapat diimpor sebagai kepercayaan pada komputer connector atau diberikan lewat --ca. Jangan menyalin kunci privat CA.') +
form('Virtual host lokal', [['ServerName','nayanikabillingnet.test'],['DocumentRoot','C:/laragon/www/nayanikabillingnet/public'],['Alamat aplikasi','https://nayanikabillingnet.test'],['Sertifikat','Nama cocok; CA dipercaya klien']]) +
box('Batasi jangkauan', 'Untuk latihan satu komputer, cukup loopback. Jika dipakai LAN, buka HTTPS hanya dari jaringan staf/connector yang dibutuhkan. Jangan meneruskan port web latihan atau database ke internet.'),
'Halaman login HTTPS terbuka tanpa peringatan sertifikat; file .env dan direktori storage tidak dapat dibaca lewat web.', ['laragon-ssl','laravel']),

page('lokal-runtime','B / Server lokal Windows','Nyalakan layanan latar lokal',
'Web server, PostgreSQL dan pengawas runtime harus berjalan. Menutup jendela browser tidak menghentikan layanan ini.',
pre('PowerShell - uji interaktif dahulu', String.raw`php artisan nusacore:runtime`) +
p('Biarkan terminal itu hidup saat menguji. Pengawas bawaan menjalankan pekerja ekspor, SSR dan penjadwal aplikasi ini. Jangan menjalankan SSR, schedule:work atau worker yang sama lagi secara bersamaan.') +
h('Agar hidup setelah login Windows') +
list('Hentikan runtime interaktif dengan Ctrl+C dan tunggu selesai. Pastikan Node/PHP yang dipilih benar.',
 'Jalankan installer autostart dari folder proyek menggunakan akun Windows pemilik aplikasi. Jika kebijakan Windows menolak skrip, gunakan prosedur persetujuan skrip organisasi; jangan mematikan perlindungan seluruh komputer.',
 'Installer memakai HKCU Run: baru berjalan setelah pengguna tersebut login. Ini bukan layanan web yang otomatis tersedia sebelum login. Laragon/PostgreSQL juga harus diatur mulai sendiri sesuai kebutuhan.') +
pre('PowerShell - pemasangan autostart', String.raw`powershell -NoProfile -ExecutionPolicy RemoteSigned -File .\tools\runtime\install-windows.ps1
php artisan nusacore:readiness`) +
pre('PowerShell - berhenti teratur', String.raw`php artisan nusacore:runtime --stop`) +
box('Jangan menghentikan pemulihan di tengah jalan', 'Perintah berhenti dapat menunggu pekerjaan pemulihan selesai. Jangan paksa menutup PHP atau mematikan komputer ketika proses pemulihan masih berjalan.', 'warn'),
'Sesudah login ulang terencana, runtime dan web/database benar-benar hidup; readiness menjelaskan pemeriksaan yang belum sehat.', ['repo']),

page('lokal-selesai','B / Server lokal Windows','Periksa pemasangan lokal',
'Lewati bagian VPS bila Anda masih memakai server lokal. Lanjutkan ke penyiapan operator dan connector.',
table(['Periksa','Cara dan hasil yang diharapkan'],[
 ['Login','Buka /login melalui HTTPS dan masuk dengan akun pertama. Tidak ada kata sandi contoh publik.'],
 ['Tampilan','Menu dan ikon tampil rapi. Build klien/SSR sudah ada; port 13716 tidak dibuka ke jaringan luar.'],
 ['Kondisi sistem','Jalankan nusacore:setup --check dan nusacore:readiness. Periksa setiap peringatan, termasuk cadangan yang belum diatur.'],
 ['Penyimpanan','storage dan bootstrap/cache dapat ditulis akun aplikasi; folder privat tidak dijadikan alias web.'],
 ['Email lokal','Boleh memakai Mailpit lokal 127.0.0.1:1025, kotak masuk 127.0.0.1:8025 bila tersedia. Email latihan tidak dikirim ke pelanggan nyata.'],
 ['Siklus hidup','Tutup/buka browser tidak mematikan server. Uji login ulang/restart komputer secara terjadwal, bukan saat ada pekerjaan aktif.'],
 ['Akun','Buat akun staf sesuai tugas. Menu yang tidak diizinkan memang disembunyikan; jangan meminjam akun developer sehari-hari.'],
]) +
box('Panduan ini bukan bukti instalasi ulang', 'Langkah ditulis dari kode dan acuan resmi. Penyusunan buku tidak menjalankan migrate, setup, reboot, reset atau perubahan jaringan pada workspace/perangkat Anda.') +
flow('Pintu keluar bagian lokal', [['Server lokal sehat','Web HTTPS, PostgreSQL dan runtime tersedia.'],['Lanjut ke bagian D','Atur operator → profil Local Connector → pemasangan program.']]),
'Server lokal siap dipakai untuk penyiapan aplikasi dan Local Connector.', ['repo']),
];

pages.push(
page('vps-pilihan','C / Server VPS Linux','Rencanakan VPS sebelum memasang',
'Contoh perintah Linux berikut untuk Debian 13 amd64 baru. Ini tidak mengganti atau memasang ulang VM Ubuntu lab.',
list('Minta VPS dengan OS yang masih didukung, akses konsol pemulihan dan penyimpanan cadangan terpisah. Panduan memakai Debian 13 karena paket resminya menyediakan PHP 8.4 serta PostgreSQL 17.',
 'Siapkan domain milik Anda, misalnya <code>billing.example.net</code>. Pada pengelola DNS buat A record menuju IPv4 publik VPS. Tambahkan AAAA hanya jika IPv6 VPS, firewall dan web benar-benar siap.',
 'Catat alamat IP, akun SSH dan sidik kunci server dari panel penyedia. Simpan akses konsol pemulihan sebelum mengubah firewall.',
 'Untuk Ubuntu yang masih didukung, alur sama, tetapi nama paket/repositori PHP dapat berbeda. Periksa <code>apt-cache policy php8.4-fpm</code>. Jika tidak ada kandidat, gunakan image resmi/paket yang didukung penyedia untuk PHP 8.4; jangan memasang paket Debian pada Ubuntu.',
 'Jangan pindahkan gateway Ubuntu 12.04 lab ke internet. Alur Secure Tunnel sudah tersedia dengan batas penerimaan lab; VPS web dengan Local Connector tetap jalur utama bagian awal buku ini. Penyiapan gateway dijelaskan pada bagian H.') +
table(['Komponen pada VPS','Akses'],[['HTTPS web','Dari pengguna/connector yang diizinkan.'],['PostgreSQL, SSR, berkas privat','Hanya lokal/server; bukan port publik.'],['API MikroTik','Tidak diteruskan ke VPS/internet pada mode Local Connector.']]) +
box('Bukan jaminan kapasitas', 'Angka 2 vCPU/RAM 4 GB merupakan perkiraan awal latihan. Pantau penggunaan CPU, RAM, ruang disk, waktu ekspor serta cadangan sebelum menambah pelanggan. Build dapat memerlukan kapasitas lebih besar.'),
'OS, domain, akses pemulihan dan batas port telah disepakati.', ['debian','repo']),

page('vps-ssh','C / Server VPS Linux','Masuk dan batasi akses VPS',
'Jalankan melalui akun administrator VPS yang sah. Jangan menutup sesi lama sebelum sesi pengganti berhasil.',
pre('PowerShell pada komputer Anda - ganti alamat contoh', String.raw`ssh akun-admin@203.0.113.10`) +
list('Cocokkan sidik kunci SSH dengan panel penyedia sebelum menerima sambungan pertama. Alamat 203.0.113.10 hanya contoh dokumentasi.',
 'Buat akun pemasangan <code>nusanet</code>. Tambahkan kunci publik SSH milik teknisi lewat panel/akun sah, lalu uji login baru. Kunci privat tetap pada komputer teknisi.',
 'Pasang pembaruan keamanan OS dalam jendela pemeliharaan. Pastikan waktu sinkron. Kata sandi bukan ditempel pada perintah.',
 'Atur firewall OS dan firewall penyedia secara konsisten. Izinkan SSH hanya dari IP administrasi bila tetap. Izinkan HTTPS; HTTP dipakai validasi sertifikat/pengalihan. Jangan membuka PostgreSQL atau SSR.') +
pre('Linux - administrator, contoh VPS baru', String.raw`sudo adduser nusanet
sudo usermod -aG sudo nusanet
sudo apt update
sudo apt upgrade
timedatectl status`) +
table(['Port TCP','Sumber yang diizinkan'],[['22 atau port SSH nyata','IP administrasi; pertahankan konsol pemulihan.'],['80 / 443','Untuk web/domain sesuai kebijakan; 80 bagi ACME dan redirect.'],['5432 / 13716 / 5176','Tidak dipublikasikan.'],['8728 / 8729','Tidak dibuka pada VPS web Local Connector.']]) +
p('Firewall berbeda menurut penyedia. Terapkan daftar ini melalui panelnya; jangan menyalin aturan yang dapat mengunci SSH tanpa memeriksa port/jalur yang sedang dipakai.'),
'Sesi SSH kedua bekerja dan daftar port publik telah diperiksa.', ['repo']),

page('vps-paket','C / Server VPS Linux','Pasang web, PHP dan PostgreSQL',
'Hanya pada Debian 13 baru. Semua perintah pemasangan di buku ini adalah petunjuk, bukan yang sedang dijalankan agen.',
pre('Linux - administrator VPS', String.raw`sudo apt update
sudo apt install nginx postgresql postgresql-client \
  php8.4-fpm php8.4-cli php8.4-pgsql php8.4-mbstring \
  php8.4-xml php8.4-curl php8.4-zip php8.4-bcmath \
  php8.4-gd php8.4-intl php8.4-opcache \
  git unzip curl xz-utils ca-certificates composer
sudo systemctl enable --now nginx postgresql php8.4-fpm
php -v
php -m
psql --version
composer --version`) +
list('Pastikan PHP terminal 8.4 dan FPM 8.4 benar-benar aktif. Nginx nanti diarahkan ke socket PHP yang sama.',
 'File <code>php.ini</code> CLI dan FPM berbeda. Periksa <code>php --ini</code> untuk CLI; perubahan FPM perlu restart layanan PHP-FPM.',
 'Pastikan pgsql/PDO, mbstring, DOM/XML, curl, fileinfo dan openssl tersedia. GD dibutuhkan konfigurasi media bawaan. Composer akan memberi daftar kekurangan yang lebih tepat.',
 'Atur batas unggahan dan post pada PHP sesuai kebutuhan aplikasi. Cocokkan dengan <code>client_max_body_size</code> Nginx. Jangan sekadar menaikkan semua batas tanpa kebutuhan.') +
box('Jika paket tidak ditemukan', 'Berhenti dan cek OS, repositori resmi serta hasil apt update. Jangan memakai PHP 8.3, --ignore-platform-reqs atau repositori acak sebagai jalan pintas. Installer Composer manual harus diverifikasi dengan checksum resmi yang berlaku saat pemasangan.', 'warn'),
'Nginx, PostgreSQL dan PHP-FPM aktif; Composer berjalan tanpa mengabaikan syarat platform.', ['debian','debian-php','composer-download']),

page('vps-node','C / Server VPS Linux','Pasang Node yang sesuai',
'Node bawaan Debian 13 dapat lebih tua dari syarat proyek. Periksa sebelum memakai apt install nodejs.',
p('Contoh ini memakai arsip resmi Node.js 22.24.0 Linux x64 yang tersedia saat penulisan. Pilih pembaruan keamanan LTS yang sesuai dari situs resmi, lalu sesuaikan nomor versi pada seluruh baris. Jangan mencampur dua instalasi Node yang tidak diketahui jalurnya.') +
pre('Linux - folder unduhan milik akun pemasangan', String.raw`mkdir -p ~/unduhan-nusanet
cd ~/unduhan-nusanet
NODE_VERSION=22.24.0
curl -fSLO https://nodejs.org/dist/v$NODE_VERSION/node-v$NODE_VERSION-linux-x64.tar.xz
curl -fSLO https://nodejs.org/dist/v$NODE_VERSION/SHASUMS256.txt
grep " node-v$NODE_VERSION-linux-x64.tar.xz$" SHASUMS256.txt | sha256sum -c -`) +
p('Lanjut hanya jika pemeriksaan arsip menampilkan OK. Verifikasi menggunakan metadata HTTPS resmi; jangan menamai pemeriksaan ini verifikasi tanda tangan jika tanda tangannya belum diperiksa.') +
pre('Linux - hanya jika jalur tujuan belum digunakan', String.raw`sudo tar -xJf node-v$NODE_VERSION-linux-x64.tar.xz -C /opt
sudo ln -s /opt/node-v$NODE_VERSION-linux-x64/bin/node /usr/local/bin/node
sudo ln -s /opt/node-v$NODE_VERSION-linux-x64/bin/npm /usr/local/bin/npm
sudo ln -s /opt/node-v$NODE_VERSION-linux-x64/bin/npx /usr/local/bin/npx
node -v
npm -v
command -v node`) +
box('Jika symlink sudah ada', 'Periksa targetnya, jangan menimpa diam-diam. Catat jalur absolut Node untuk layanan systemd. Jika memakai ARM64, arsip x64 di atas tidak sesuai.'),
'Node memenuhi minimal 22.12 dan jalur binarinya diketahui akun build serta layanan.', ['node','debian-node']),

page('vps-kode-db','C / Server VPS Linux','Siapkan kode dan database VPS',
'Pisahkan akun sistem operasi, akun database dan akun aplikasi. Ketiganya tidak otomatis sama.',
pre('Linux - administrator VPS', String.raw`sudo -u postgres createuser --no-superuser --no-createdb \
  --no-createrole --pwprompt nayanikanet
sudo -u postgres createdb --owner=nayanikanet \
  --encoding=UTF8 nayanikanet
sudo install -d -o nusanet -g www-data -m 2750 /var/www/nusanet`) +
list('Masukkan kata sandi database pada prompt tersembunyi. Jika role/database sudah ada, periksa kepemilikan; jangan membuat ulang atau menghapus data.',
 'Masuk sebagai akun <code>nusanet</code>. Buat kunci deploy dengan <code>ssh-keygen -t ed25519 -C nusanet-deploy</code> jika belum mempunyai kunci yang sesuai; jangan timpa kunci lama. Salin isi <code>~/.ssh/id_ed25519.pub</code> ke Settings → Deploy keys repository GitHub. Biarkan izin tulis tidak dicentang. Kunci tanpa akhiran .pub tetap privat; jangan disalin ke GitHub.',
 'Cocokkan sidik host GitHub dengan dokumentasi resminya pada sambungan pertama. Jangan menonaktifkan StrictHostKeyChecking.',
 'Folder /var/www/nusanet harus kosong sebelum clone berikut. Composer dan npm dijalankan sebagai akun pemasangan, bukan root.') +
pre('Linux - akun nusanet', String.raw`git clone git@github.com:AnggonoUtomo/nayanikanet.git /var/www/nusanet
cd /var/www/nusanet
composer install --no-dev --optimize-autoloader
npm ci
npm run build
cp .env.example .env`) +
p('Perintah cp hanya untuk pemasangan baru yang belum memiliki .env. Jika memilih unduhan ZIP resmi repo privat, pastikan berkas berasal dari commit yang disetujui dan jangan menyalin .env/akun dari instalasi orang lain.'),
'Kode, vendor, build klien/SSR dan database khusus tersedia; .env belum dipublikasikan.', ['pg-role','github','composer']),

page('vps-env','C / Server VPS Linux','Isi .env produksi dan izin folder',
'Sebelum domain dibuka, aktifkan mode produksi dan simpan rahasia hanya pada server.',
pre('Berkas /var/www/nusanet/.env - ringkasan', String.raw`APP_ENV=production
APP_DEBUG=false
APP_URL=https://billing.example.net
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=nayanikanet
DB_USERNAME=nayanikanet
DB_PASSWORD="ISI_SENDIRI"
DB_URL=
SESSION_DRIVER=file
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=file
INERTIA_SSR_URL=http://127.0.0.1:13716
RUNTIME_SERVICE_UNIT=nusanet-runtime.service
BACKUP_POSTGRES_BIN=/usr/bin
LOG_LEVEL=warning`) +
pre('Linux - akun nusanet; key:generate hanya instalasi baru', String.raw`cd /var/www/nusanet
php artisan key:generate
chmod 640 .env
chmod -R g+rX .
chmod 640 .env
chmod -R g+rwX storage bootstrap/cache
find storage bootstrap/cache -type d -exec chmod g+s {} +
composer check-platform-reqs --no-dev`) +
p('Pastikan owner kode nusanet dan group www-data. Hanya storage serta bootstrap/cache yang boleh ditulis proses web/runtime; kode dan .env tidak boleh ditulis akun web. Jangan memakai chmod 777. Jika owner/group berbeda, minta teknisi membetulkan sasaran yang tepat.') +
box('Periksa URL dan kunci', 'Gunakan domain final untuk tautan email/cookie. APP_KEY dibuat sekali dan dicadangkan privat. Jangan menyalin nilai lab ke produksi.', 'warn'),
'Mode produksi aktif, kunci tersedia, database terhubung dan hak tulis dibatasi.', ['repo','laravel']),

page('vps-admin','C / Server VPS Linux','Migrasi dan admin pertama di VPS',
'Setup bawaan menolak pemasangan produksi. Jangan mengganti APP_ENV untuk melewati penolakan itu.',
p('Prosedur ini untuk teknisi tepercaya pada instalasi baru yang belum dibuka ke publik. Siapkan cadangan bila database sudah berisi data. Perintah pembuatan akun di bawah memakai Action resmi aplikasi dan tidak membuat kata sandi bawaan.') +
pre('Linux - akun pemasangan, hanya database tujuan', String.raw`cd /var/www/nusanet
php artisan migrate --force
php artisan db:seed --force
php artisan nusacore:permissions-sync
php artisan tinker`) +
p('<code>db:seed</code> standar hanya memasang izin/peran fondasi. Jangan menambahkan kelas Demo. Di dalam Tinker, salin <b>satu blok utuh</b> berikut. Kata sandi diminta secara tersembunyi; jangan mengganti prompt dengan kata sandi literal.') +
pre('Tinker - bukan terminal Linux', String.raw`(function () {
    $data = [
        'name' => \Laravel\Prompts\text('Nama admin'),
        'email' => \Laravel\Prompts\text('Email admin'),
        'password' => \Laravel\Prompts\password('Kata sandi kuat'),
    ];
    try {
        $action = app(\App\Modules\System\UserManagement\Application\Actions\CreateFirstAdministrator::class);
        $created = $action($data);
        echo $created ? 'Admin dibuat.' : 'Admin sudah ada; tetap.';
    } catch (\Throwable $e) {
        echo 'Belum berhasil. Periksa isian dan kebijakan kata sandi.';
    } finally { unset($data); }
})()
exit`) +
p('Akun pertama mendapat Super System, hanya jika belum ada administrator valid. Gunakan kata sandi minimal 12 karakter sesuai aturan. Jika Tinker/terminal tidak mendukung prompt tersembunyi, hentikan dan minta bantuan teknisi; jangan memakai argumen proses atau SQL berisi kata sandi.'),
'Akun pertama dibuat melalui aturan aplikasi; kredensial tidak tertulis pada riwayat perintah.', ['repo']),

page('vps-nginx','C / Server VPS Linux','Arahkan Nginx ke folder public',
'Contoh berkas /etc/nginx/sites-available/nusanet. Ganti domain dan cocokkan socket PHP.',
pre('Berkas konfigurasi Nginx - contoh sebelum HTTPS', String.raw`server {
    listen 80;
    server_name billing.example.net;
    root /var/www/nusanet/public;
    index index.php;
    charset utf-8;
    client_max_body_size 20m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    location ~ ^/index\.php(/|$) {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        internal;
    }
    location ~ \.php$ { return 404; }
    location ~ /\.(?!well-known).* { deny all; }
}`) +
pre('Linux - administrator VPS', String.raw`sudo ln -s /etc/nginx/sites-available/nusanet /etc/nginx/sites-enabled/nusanet
sudo nginx -t
sudo systemctl reload nginx`) +
p('Buat symlink hanya jika belum ada. Jangan mengubah situs lain pada VPS bersama. Konfigurasi internal di atas menjalankan front controller melalui try_files; akses berkas PHP lain ditolak. Port 80 belum untuk login pelanggan/staf; lanjutkan HTTPS terlebih dahulu.') +
box('Akar web tidak boleh salah', 'Jika root menunjuk /var/www/nusanet tanpa /public, rahasia dan kode dapat terbuka. Jangan membuat alias web ke storage/app/private atau repo .git.', 'warn'),
'nginx -t lulus, domain menuju situs yang benar dan hanya public yang menjadi akar web.', ['laravel','nginx']),

page('vps-https','C / Server VPS Linux','Pasang HTTPS pada domain VPS',
'Domain harus sudah menuju VPS. Jangan login melalui HTTP sebelum sertifikat aktif.',
list('Periksa DNS A/AAAA dari jaringan luar. Jika ada proxy CDN, pastikan mode validasi sertifikat dan koneksi origin benar sesuai penyedianya; gunakan jalur sederhana tanpa proxy dahulu bila belum paham.',
 'Buka port 80/443 pada firewall penyedia dan OS sesuai kebijakan. Validasi HTTP sertifikat memerlukan domain dapat dicapai; nama .test lokal tidak memakai Let\'s Encrypt.',
 'Pada Debian 13, pasang Certbot dan plugin Nginx dari repositori resmi. Jangan mencampur metode apt/snap/pip pada server yang sama.',
 'Jalankan Certbot dengan domain nyata, isi email admin dan pilih pengalihan ke HTTPS. Tinjau hasil perubahan Nginx, lalu uji pembaruan sertifikat.') +
pre('Linux - administrator VPS, domain contoh wajib diganti', String.raw`sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d billing.example.net
sudo nginx -t
sudo certbot renew --dry-run
systemctl list-timers --all`) +
list('Buka https://domain-Anda/login dari komputer lain. Nama, rantai penerbit dan masa berlaku sertifikat harus benar.',
 'Pastikan tugas pembaruan Certbot tersedia/aktif. Jika tidak, pasang jadwal sesuai metode paket resminya, kemudian buktikan pembaruan, jangan sekadar menganggap otomatis.',
 'Jika memakai reverse proxy, atur proxy tepercaya hanya untuk alamat penyedia yang sah; jangan mempercayai header semua klien demi mengatasi pengalihan berulang.') +
box('Tidak boleh mematikan verifikasi', 'TLS web dan TLS MikroTik adalah dua sambungan berbeda. Keduanya memerlukan identitas sertifikat yang benar. Tidak ada langkah curl -k, insecure atau verifikasi sertifikat dimatikan di buku ini.'),
'HTTPS diterima browser dan pembaruan sertifikat berhasil diuji.', ['certbot','debian-certbot']),

page('vps-runtime','C / Server VPS Linux','Jadikan runtime layanan systemd',
'Gunakan satu pengawas bawaan. Contoh ini menggabungkan SSR, pekerja ekspor dan penjadwal.',
pre('Berkas /etc/systemd/system/nusanet-runtime.service', String.raw`[Unit]
Description=Layanan latar NusaNet
After=network-online.target postgresql.service
Wants=network-online.target

[Service]
Type=simple
User=www-data
Group=www-data
WorkingDirectory=/var/www/nusanet
ExecStart=/usr/bin/php /var/www/nusanet/artisan nusacore:runtime --node=/opt/node-v22.24.0-linux-x64/bin/node
ExecStop=/usr/bin/php /var/www/nusanet/artisan nusacore:runtime --stop
Restart=on-failure
RestartSec=10
TimeoutStopSec=7200
KillMode=mixed
UMask=0077

[Install]
WantedBy=multi-user.target`) +
pre('Linux - administrator VPS', String.raw`sudo systemctl daemon-reload
sudo systemctl enable --now nusanet-runtime
sudo systemctl status nusanet-runtime
sudo journalctl -u nusanet-runtime -n 30 --no-pager`) +
p('Ganti jalur Node sesuai versi yang dipasang. Beri www-data akses baca kode/.env dan akses tulis hanya pada folder yang ditetapkan. Jangan menambahkan cron schedule:run, queue:work atau SSR kedua untuk tugas yang sama. Jika memilih layanan terpisah, pengawas gabungan harus dihentikan dahulu.') +
box('Berhenti dapat menunggu', 'Pengawas menunggu pekerjaan pemulihan selesai agar data tidak rusak. Timeout yang panjang disengaja. Rencanakan restart, jangan paksa kill saat pemulihan berjalan.'),
'Layanan aktif, penjadwal memberikan sinyal dan SSR merespons hanya pada loopback.', ['repo','systemd']),

page('vps-pemeriksaan','C / Server VPS Linux','Selesaikan dan periksa web VPS',
'Lakukan sebelum memberikan alamat aplikasi kepada staf atau connector.',
pre('Linux - akun pemasangan, dari folder proyek', String.raw`composer check-platform-reqs --no-dev
php artisan config:cache
php artisan view:cache
php artisan nusacore:setup --check
php artisan nusacore:readiness`) +
p('Gunakan akun yang mempunyai hak folder cache yang benar. Setelah mengganti konfigurasi, restart runtime terencana agar proses lama membaca nilai baru. Perintah setup --check hanya memeriksa; jangan memanggil setup pemasangan produksi.') +
table(['Pemeriksaan','Hasil yang diperlukan'],[
 ['Tautan login','HTTPS dengan domain final; tidak menampilkan galat debug.'],
 ['Kode dan folder','public/build/manifest.json serta bootstrap/ssr/app.js ada. Kode tidak bisa ditulis akun web.'],
 ['Data dan rahasia','DB tidak publik; .env, .git dan berkas privat tidak dapat diunduh. Jangan menguji URL berkas cadangan nyata.'],
 ['Layanan','Nginx, PHP-FPM, PostgreSQL dan runtime aktif. Autostart diuji dalam jendela pemeliharaan.'],
 ['SMTP dan cadangan','Atur pada bab berikut. Readiness yang memberi peringatan harus ditindaklanjuti, bukan diubah agar terlihat hijau.'],
 ['Kesiapan','Dokumen ini belum membuktikan kapasitas, pemulihan server atau penerimaan produksi proyek. Catat pemeriksaan aktual di server Anda.'],
]) +
box('Paket connector tidak ikut clone', 'Aplikasi bisa berhasil login tetapi tombol unduhan connector belum tersedia. Sediakan paket resmi beserta manifest sesuai bagian D; jangan menyebarkan paket tanpa memeriksa checksum.'),
'Web VPS dapat dipakai staf dan semua peringatan pemasangan memiliki tindak lanjut.', ['repo','laravel']),
);


pages.push(
page('pengaturan-awal','D / Aplikasi dan connector','Atur email, identitas dan cadangan',
'Masuk sebagai Super System atau pengelola pusat yang memiliki izin. Jangan memakai akun ini untuk pekerjaan kasir harian.',
list('Buka <b>Pengaturan Global</b>. Atur nama aplikasi dan identitas pengirim. Pengaturan pusat berbeda dari Pengaturan Operator.',
 'Untuk lokal, gunakan Mailpit/MailHog loopback bila dipasang. Untuk VPS, pilih SMTP dan isi host, port, nama pengguna serta kata sandi dari penyedia email. Gunakan STARTTLS/TLS sesuai port penyedia, bukan tebak-tebakan.',
 'Kirim email uji ke alamat milik sendiri. Pastikan pesan tiba, nama pengirim benar dan tautan memakai domain HTTPS final. Atur DNS pengirim sesuai petunjuk penyedia SMTP.',
 'Aktifkan kewajiban aktivasi email hanya setelah pengiriman berhasil. Verifikasi akun staf melalui tautan email bila diminta; jangan menandai verifikasi secara massal melalui database.',
 'Atur jadwal cadangan pada Pengaturan Global. Sediakan pg_dump/pg_restore yang cocok versinya. Simpan salinan terenkripsi dan kunci pemulihan di luar mesin; langkah rinci ada pada bagian H.') +
form('Contoh pengaturan SMTP', [['Mode','SMTP'],['Host','smtp.penyedia-anda.example'],['Port / enkripsi','587 + STARTTLS, atau sesuai penyedia'],['Username / kata sandi','Isi sendiri pada formulir; tidak dicatat di panduan'],['Alamat pengirim','Alamat/domain yang telah disetujui penyedia']]) +
box('Pengaturan tersimpan dapat mengalahkan .env', 'Aplikasi menyimpan pengaturan emailnya sendiri. Jika mengganti .env tetapi email tidak berubah, periksa Pengaturan Global. Jangan membuka password tersimpan melalui database atau screenshot.'),
'Email uji tiba dan jalur pencadangan telah ditentukan.', ['repo']),

page('operator-peran','D / Aplikasi dan connector','Buat operator dan pengguna staf',
'Operator berarti usaha RT/RW Net yang memakai aplikasi, bukan modem atau satu pelanggan internet.',
list('Pada menu pusat <b>Operator</b>, buat data usaha dan Owner sesuai alur pendaftaran yang tersedia. Isi identitas/kontak yang benar, lalu selesaikan pemeriksaan serta aktivasi operator.',
 'Owner melengkapi Pengaturan Operator dan mengundang/menetapkan pengguna staf sesuai kewenangannya: Admin, Kasir dan Admin Jaringan.',
 'Pilih operator aktif sebelum membuka menu tenant. Super System boleh memilih operator aktif tanpa membership; tetap wajib memilih konteks yang tepat.',
 'Pusat mengelola profil koneksi seluruh operator. Admin Jaringan menangani pendaftaran/pembacaan router; Owner dapat membaca. Admin dan Kasir tidak mendapat menu operasi jaringan yang tidak diizinkan.') +
image('operator','Tangkapan layar dokumentasi sebelumnya dengan operator contoh, bukan data usaha Anda atau bukti pemasangan baru.') +
box('Jika menu tidak muncul', 'Periksa akun, status aktif/verifikasi, peran serta operator yang dipilih. Kontrol tanpa hak memang disembunyikan. Jangan memberi Super System kepada semua staf agar menu terlihat.'),
'Operator aktif dan akun Admin Jaringan tersedia untuk langkah connector.', ['repo']),

page('profil-lokal','D / Aplikasi dan connector','Ajukan profil Local Connector',
'Persetujuan profil, pemasangan connector dan aktivasi koneksi adalah tiga tahap berbeda.',
list('Masuk sebagai Owner/Admin Jaringan pada operator yang benar. Buka <b>Koneksi jaringan → Buat profil koneksi</b>. Pilih <b>Local Connector</b> dan isi informasi yang diminta; jangan isi alasan dengan rahasia.',
 'Ajukan profil. Pengelola pusat membuka Koneksi jaringan pusat, memeriksa persyaratan dan menyetujui profil tersebut untuk pemasangan.',
 'Setelah profil disetujui dan tidak dinonaktifkan, pasangkan connector. Setelah sinyal serta diagnostik baru tersedia, pusat melakukan verifikasi dan aktivasi terpisah.',
 'Jangan menunggu profil ACTIVE untuk meminta token jika profil yang disetujui memang masih tahap pemasangan. Sebaliknya, router baru didaftarkan setelah profil benar-benar aktif.') +
image('koneksi','Tangkapan layar dokumentasi halaman Koneksi jaringan. Kartu alternatif tidak berarti seluruh jalur sudah selesai diterapkan.') +
box('Jalur bagian ini', 'Bagian D menjelaskan Local Connector. Secure Tunnel sudah memiliki alur aplikasi dan bukti lab terbatas; lihat bagian H untuk gateway serta penyiapannya. Direct API-SSL tersedia pada aplikasi dengan TLS dan sumber ketat; endpoint publik nyata belum terverifikasi. Jangan membuka API router ke internet untuk melewati proses persetujuan.'),
'Profil sudah disetujui pusat dan dapat dipilih pada permintaan token pemasangan.', ['repo']),

page('paket-connector','D / Aplikasi dan connector','Sediakan paket connector di server',
'Bagian ini untuk pemilik aplikasi/teknisi server. Operator biasa cukup mengunduh melalui aplikasi.',
p('Repo tidak menyertakan executable atau storage privat. Setelah clone baru, halaman unduhan dapat kosong. Rilis aplikasi saat ini membaca paket pada lokasi berikut:') +
pre('Susunan folder pada server Laravel', String.raw`storage/app/private/connector-releases/0.5.0/
  nusanet-connector-windows-amd64.exe
  nusanet-connector-linux-amd64
  manifest.json`) +
list('Gunakan paket rilis yang disetujui beserta manifest asli. Jangan mengambil binary dari situs lain. Cocokkan SHA-256 dan sumber commit sebelum mengunggah.',
 'Jika paket perlu dibangun ulang, teknisi memakai toolchain sesuai <code>connector/go.mod</code> (Go 1.27 pada sumber ini). Pada Windows build host, jalankan skrip di bawah. Proses menghasilkan paket pada storage privat, bukan folder public.',
 'Pindahkan hanya dua program dan manifest rilis melalui saluran privat ke lokasi server di atas. Jangan ikut menyalin direktori identitas connector, router-vault.key, job-journal.dat atau kredensial router.',
 'Atur izin agar akun web bisa membaca paket dan manifest, tetapi tidak mengubah kode rilis. Aplikasi akan menolak unduhan bila hash tidak cocok.') +
pre('PowerShell - teknisi build, bukan komputer router', String.raw`powershell -NoProfile -ExecutionPolicy RemoteSigned -File .\connector\build.ps1`) +
p('Manifest memiliki kunci <code>windows-amd64</code> dan <code>linux-amd64</code>, masing-masing menyimpan sha256 serta bytes. Jangan mengarang hash. Versi baru harus mengikuti metadata server dan kompatibilitas protokol, bukan sekadar mengganti nama folder.') +
box('Bukti rilis berbeda dari layanan OS', 'Build Linux tersedia. Pemasangan otomatis systemd/SCM tetap harus diperiksa di komputer tujuan; contoh unit bukan bukti layanan sudah diuji di semua OS.'),
'Halaman Pemasangan Connector menawarkan rilis 0.5.0 dan SHA-256 yang sesuai.', ['repo']),

page('connector-windows-awal','D / Aplikasi dan connector','Siapkan komputer connector Windows',
'Komputer ini berada pada jaringan yang dapat menjangkau IP manajemen MikroTik dan HTTPS aplikasi.',
list('Gunakan Windows amd64, jam otomatis dan akun Windows khusus yang akan menjalankan connector. Sisihkan IP tetap/reservasi DHCP untuk komputer ini.',
 'Dari aplikasi, unduh program Windows 0.5.0 ke folder yang tidak dapat diubah pengguna biasa, misalnya <code>C:\\Program Files\\NusaNetConnector</code>. Untuk latihan interaktif boleh menggunakan folder privat milik akun Anda.',
 'Buat folder identitas privat, misalnya <code>C:\\ProgramData\\NusaNetConnector</code>. Batasi ACL melalui Properties → Security untuk akun connector, SYSTEM dan administrator yang dipercaya.',
 'Jangan membuat identitas sebagai akun A lalu menjalankan layanan sebagai akun B. Proteksi DPAPI Windows mengikat rahasia pada akun pemilik.',
 'Periksa hash program dan akses HTTPS. Jika SmartScreen/antivirus memberi peringatan, cocokkan asal/hash serta prosedur organisasi; jangan menonaktifkan antivirus.') +
pre('PowerShell 7 - akun connector, dari folder program', String.raw`Get-FileHash .\nusanet-connector-windows-amd64.exe -Algorithm SHA256
.\nusanet-connector-windows-amd64.exe version
Test-NetConnection billing.example.net -Port 443
Test-NetConnection 192.168.88.1 -Port 8729`) +
box('Port terbuka belum membuktikan TLS', 'Test-NetConnection hanya memeriksa sambungan TCP. Sertifikat, nama, waktu serta akun tetap diperiksa saat connector membaca router. Untuk web lokal, gunakan nama lokal dan CA yang benar.'),
'Hash sesuai aplikasi, versi 0.5.0, akun OS dan lokasi identitas sudah pasti.', ['repo']),

page('connector-windows-pair','D / Aplikasi dan connector','Pasangkan identitas connector Windows',
'Token pemasangan berlaku sepuluh menit dan sekali pakai. Jangan memasukkannya ke URL atau argumen proses.',
list('Pada Pemasangan Connector, tekan <b>Minta token pemasangan</b>. Pilih profil yang telah disetujui, isi nama perangkat dan alasan.',
 'Catat ID operator serta ID profil dari popup. Inilah ID yang dipakai di perintah init; jangan mengganti dengan nama/kode usaha.',
 'Jalankan init sebagai akun pemilik folder privat. Ganti OPERATOR_ID, PROFILE_ID dan domain contoh. Untuk CA web lokal, tambahkan <code>--ca C:/jalur/ca-web.crt</code> saat init, memakai berkas CA publik yang dipercaya.',
 'Buka token hanya saat akan memasukkan. Jalankan blok masukan tersembunyi, tempel token pada prompt, kemudian tutup popup. Jangan mengambil screenshot token.') +
pre('PowerShell 7 - akun connector', String.raw`Set-Location 'C:/Program Files/NusaNetConnector'
.\nusanet-connector-windows-amd64.exe init --cloud https://billing.example.net --operator OPERATOR_ID --profile PROFILE_ID --state-dir C:/ProgramData/NusaNetConnector
$tokenPemasangan = Read-Host 'Token pemasangan' -AsSecureString
[System.Net.NetworkCredential]::new('', $tokenPemasangan).Password | .\nusanet-connector-windows-amd64.exe pair --state-dir C:/ProgramData/NusaNetConnector
Remove-Variable tokenPemasangan
.\nusanet-connector-windows-amd64.exe identity --state-dir C:/ProgramData/NusaNetConnector`) +
box('Jika respons pair terputus', 'Periksa daftar instalasi di web dahulu. Token mungkin sudah digunakan. Jika instalasi ada tetapi identitas lokal belum tersimpan, cabut instalasi itu lalu buat pemasangan baru pada direktori baru. Jangan menghapus atau menimpa identitas tanpa pemeriksaan.'),
'ID instalasi/sidik publik di web cocok dengan identitas lokal; kata sandi router belum dimasukkan.', ['repo']),

page('connector-windows-rahasia','D / Aplikasi dan connector','Simpan akun router hanya secara lokal',
'Lakukan setelah akun baca serta CA MikroTik selesai disiapkan pada bagian E. Selama itu connector boleh dipasangkan dahulu.',
list('Hentikan run/service agar penyimpanan tidak dipakai bersamaan. Gunakan akun Windows yang sama dengan pemasangan.',
 'Simpan CA publik router di jalur absolut yang dapat dibaca akun connector. CA web dan CA router mungkin berbeda; jangan tertukar.',
 'Jalankan blok berikut di PowerShell 7. Isian kata sandi diberikan lewat Get-Credential, bukan ditulis sebagai teks pada perintah. Gunakan IP/nama sertifikat yang tepat.',
 'Referensi <code>router-utama</code> hanya alias lokal, bukan kata sandi. Nama ini harus sama ketika router didaftarkan di web.') +
pre('PowerShell 7 - akun connector; contoh jalur perlu disesuaikan', String.raw`$kredensial = Get-Credential -Message 'Akun baca MikroTik'
$rekaman = @{
    host = '192.168.88.1'
    port = 8729
    username = $kredensial.UserName
    password = $kredensial.GetNetworkCredential().Password
    ca = 'C:/ProgramData/NusaNetConnector/ca-router.crt'
    server_name = '192.168.88.1'
}
$rekaman | ConvertTo-Json -Compress | & 'C:/Program Files/NusaNetConnector/nusanet-connector-windows-amd64.exe' secret-put --state-dir C:/ProgramData/NusaNetConnector --ref router-utama
$rekaman.Clear()
Remove-Variable rekaman, kredensial`) +
box('Sertifikat harus cocok', 'Jika SAN sertifikat berisi DNS, gunakan nama DNS itu pada server_name; host tetap alamat tujuan yang benar. Jangan memakai akun admin, CA palsu, screenshot password atau unggahan vault ke cloud.', 'warn') +
p('Setelah berhasil, nyalakan lagi connector. Perintah secret-put menyimpan lokal dan belum membuktikan login router berhasil. Pembacaan Router dilakukan pada bab berikut.'),
'Referensi router-utama tersimpan privat dan tidak ada kredensial router yang diisikan ke cloud.', ['repo']),

page('connector-windows-layanan','D / Aplikasi dan connector','Jalankan connector sebagai layanan Windows',
'Uji run interaktif dahulu. Pemasangan layanan membutuhkan administrator komputer dan akun layanan yang sudah dipasangkan.',
pre('PowerShell - akun connector, uji dahulu', String.raw`& 'C:/Program Files/NusaNetConnector/nusanet-connector-windows-amd64.exe' run --state-dir C:/ProgramData/NusaNetConnector`) +
p('Periksa sinyal di web. Setelah benar, tekan Ctrl+C dan tunggu proses berhenti. Berikutnya gunakan akun layanan yang <b>sama</b> pemilik identitas. Akun itu perlu hak Log on as a service; teknisi Windows dapat mengaturnya melalui kebijakan lokal/domain.') +
pre('PowerShell administrator - bukan token pemasangan', String.raw`$akunLayanan = Get-Credential -Message 'Akun Windows pemilik identitas connector'
New-Service -Name NusaNetConnector -DisplayName 'NusaNet Local Connector' -BinaryPathName '"C:\Program Files\NusaNetConnector\nusanet-connector-windows-amd64.exe" service --state-dir "C:\ProgramData\NusaNetConnector"' -Credential $akunLayanan -StartupType Automatic
Remove-Variable akunLayanan
sc.exe failure NusaNetConnector reset= 86400 actions= restart/10000/restart/30000/restart/60000
sc.exe failureflag NusaNetConnector 0
Start-Service NusaNetConnector
Get-Service NusaNetConnector`) +
p('Gunakan Stop-Service/Restart-Service NusaNetConnector untuk berhenti/mulai ulang terencana. Jangan menjalankan run bersamaan dengan service. Perintah service ditujukan untuk Windows SCM, bukan dijalankan langsung sebagai uji terminal.') +
box('Buktikan di komputer tujuan', 'Layanan harus kembali aktif sesudah restart terencana dan sinyal diterima web. Jika error DPAPI, periksa akun pemilik dan izin folder; jangan menyalin identitas lintas akun atau memasangkan ulang tanpa pemeriksaan.'),
'Layanan berjalan dengan akun pemilik identitas dan sinyal diperbarui web.', ['repo','windows-service']),

page('connector-linux','D / Aplikasi dan connector','Pasang connector pada Linux',
'Ini komputer Linux dekat MikroTik, bukan VM gateway lawas. Gunakan sistem yang masih didukung dan arsitektur amd64.',
pre('Linux - administrator komputer connector', String.raw`sudo useradd --system --user-group --create-home --home-dir /var/lib/nusanet-connector --shell /bin/bash nusanet-connector
sudo install -d -o root -g root -m 755 /opt/nusanet-connector
sudo install -d -o nusanet-connector -g nusanet-connector -m 700 /var/lib/nusanet-connector`) +
p('Unduh binary Linux 0.5.0 dari aplikasi. Dari folder unduhan, cocokkan <code>sha256sum nusanet-connector-linux-amd64</code> dengan nilai web. Setelah cocok, administrator menjalankan <code>sudo install -o root -g root -m 755 ./nusanet-connector-linux-amd64 /opt/nusanet-connector/nusanet-connector-linux-amd64</code>. Identitas tidak ikut disalin.') +
pre('Linux - jalankan sebagai akun connector', String.raw`sudo -iu nusanet-connector
/opt/nusanet-connector/nusanet-connector-linux-amd64 init --cloud https://billing.example.net --operator OPERATOR_ID --profile PROFILE_ID --state-dir /var/lib/nusanet-connector
read -r -s -p 'Token pemasangan: ' token_pemasangan
printf '%s\n' "$token_pemasangan" | /opt/nusanet-connector/nusanet-connector-linux-amd64 pair --state-dir /var/lib/nusanet-connector
unset token_pemasangan
/opt/nusanet-connector/nusanet-connector-linux-amd64 identity --state-dir /var/lib/nusanet-connector`) +
list('Minta token dari web tepat sebelum pair. Jangan meletakkan token pada argumen. Jika CA web privat, tambahkan --ca dengan jalur absolut saat init.',
 'Pastikan direktori identitas 0700 dan berkas privat 0600 milik akun tersebut. Kunci Linux berada pada perangkat; jangan menyalin vault ke server web.',
 'Untuk memasukkan kredensial router tanpa memasang Python/alat tambahan, gunakan blok PowerShell dari komputer administrasi hanya pada connector Windows. Untuk Linux, ikuti masukan tersembunyi di halaman berikut; jangan mengetik JSON rahasia di terminal rekaman.'),
'Identitas Linux terpasang pada akun yang akan dipakai unit systemd.', ['repo']),

page('connector-linux-rahasia','D / Aplikasi dan connector','Masukkan rahasia Linux dan pasang unit',
'Contoh masukan privat berikut membutuhkan Python 3 pada komputer connector. Jika belum tersedia, teknisi memasangnya dari paket OS resmi.',
p('Hentikan run/service sebelum secret-put. Sebagai akun nusanet-connector, jalankan blok utuh berikut. Nama pengguna dapat terlihat di prompt, tetapi kata sandi dimasukkan tersembunyi. Isi CA dan server_name sesuai bagian E.') +
pre('Linux - akun connector, tidak mencetak JSON rahasia', String.raw`python3 - <<'PY'
import getpass, json, subprocess
record = {
    "host": "192.168.88.1", "port": 8729,
    "username": input("Nama akun baca: "),
    "password": getpass.getpass("Kata sandi: "),
    "ca": "/var/lib/nusanet-connector/ca-router.crt",
    "server_name": "192.168.88.1"
}
result = subprocess.run([
    "/opt/nusanet-connector/nusanet-connector-linux-amd64",
    "secret-put", "--state-dir", "/var/lib/nusanet-connector",
    "--ref", "router-utama"
], input=json.dumps(record).encode("utf-8"))
record.clear()
raise SystemExit(result.returncode)
PY`) +
p('Sebagai administrator, salin unit resmi <code>connector/nusanet-connector.service</code> dari repo ke lokasi di bawah. Periksa User, Group, ExecStart serta ReadWritePaths. CA harus dapat dibaca akun layanan.') +
pre('Linux - administrator komputer connector', String.raw`sudo systemctl daemon-reload
sudo systemctl enable --now nusanet-connector
sudo systemctl status nusanet-connector
sudo journalctl -u nusanet-connector -n 30 --no-pager`) +
p('Lokasi unit: <code>/etc/systemd/system/nusanet-connector.service</code>. Kode keluar 2 tidak dimulai ulang otomatis: periksa pencabutan, versi atau kerusakan penyimpanan. Jangan menghapus jurnal untuk menghindari pemeriksaan.'),
'Unit aktif dan menggunakan identitas/kredensial yang sama dengan akun pemasangan.', ['repo','systemd']),

page('connector-diagnostik','D / Aplikasi dan connector','Diagnostik, verifikasi dan aktivasi',
'Kembali ke aplikasi setelah connector mulai mengirim sinyal.',
list('Di Pemasangan Connector, muat ulang kondisi. ONLINE berarti sinyal terbaru diterima paling lama 90 detik lalu; STALE sampai 300 detik; OFFLINE sesudahnya/belum ada sinyal.',
 'Admin Jaringan membuka <b>Tugas Jaringan → Minta diagnostik</b>, memilih instalasi yang benar dan mengisi alasan tanpa rahasia.',
 'Biarkan run/service berjalan lalu muat ulang tugas sampai hasil selesai. Diagnostik hanya memeriksa program dan penyimpanan lokal, bukan koneksi router.',
 'Pusat membuka profil koneksi, menjalankan <b>Verifikasi</b> ketika hasil diagnostik serta sinyal masih baru, kemudian <b>Aktifkan</b> jika pemeriksaan mengizinkan.',
 'Jika profil dinonaktifkan/revisi berubah atau bukti kedaluwarsa, ikuti hasil baru; jangan memakai gambar/hasil lama sebagai bukti aktivasi.') +
image('diagnostik','Tangkapan layar dokumentasi sebelumnya. Daftar kosong pada gambar hanya contoh keadaan belum terpasang; baca status aktual pada web Anda.') +
box('Jangan salah mengartikan ONLINE', 'ONLINE pada connector, ACTIVE pada profil, dan hasil baca router adalah tiga kondisi berbeda. Pembayaran juga tidak otomatis memulihkan layanan pelanggan.'),
'Profil Local Connector ACTIVE melalui pemeriksaan nyata, siap untuk pendaftaran router.', ['repo']),

page('router-daftar','D / Aplikasi dan connector','Daftarkan dan baca MikroTik',
'Selesaikan API-SSL dan akun baca pada bagian E sebelum meminta pembacaan router.',
list('Masuk sebagai Admin Jaringan pada operator yang benar. Buka <b>Router → Daftarkan router</b>. Isi nama router, pilih instalasi connector pada profil aktif, dan referensi tepat <code>router-utama</code>.',
 'Pendaftaran hanya menyimpan keterikatan aplikasi, bukan kata sandi atau bukti dukungan. Klik <b>Periksa kemampuan</b>, isi alasan dan kirim.',
 'Muat ulang kondisi setelah connector memproses tugas. Periksa model, versi RouterOS, waktu pengamatan dan hasil. Terbatas/LIMITED tetap dapat menjadi hasil baca yang sah; itu bukan sertifikasi operasi tulis.',
 'Klik <b>Temukan data PPP</b> bila diizinkan. Baca profil, akun PPPoE dan sesi aktif. Nol baris dapat berarti memang belum ada akun/sesi; jangan menambahkan pelanggan palsu hanya untuk mengisi tampilan.') +
image('router','Tangkapan layar dokumentasi daftar Router. Keadaan belum ada connector pada gambar adalah contoh historis, bukan kondisi terbaru lab.') +
box('Hasil bermasalah', 'Jika Tidak terjangkau, baca kode gagal: referensi lokal, jaringan, TLS, akun atau izin. Jangan menyatakan pelanggan OFFLINE hanya karena connector/router tidak dapat dihubungi. Hasil lama tidak mengalahkan permintaan atau revisi terbaru.'),
'Periksa kemampuan dan penemuan PPP selesai pada router yang benar, dengan waktu pengamatan terbaru.', ['repo']),
);

pages.push(
page('mikrotik-persiapan','E / MikroTik dan jaringan optik','Mulai dari cadangan dan akses admin',
'Jangan reset router yang sudah dipakai. Lakukan pada jaringan uji dahulu dan jadwalkan perubahan bila ada pelanggan.',
list('Sambungkan laptop administrasi melalui kabel ke port manajemen yang sudah diketahui. Buka Winbox resmi, pilih perangkat dan cocokkan model/identitas; jangan hanya mengandalkan nama yang mirip.',
 'Buka <b>System → Resources</b>, catat versi RouterOS, arsitektur dan memori. Acuan lab proyek RB951Ui-2HnD/mipsbe dengan RouterOS 7.25.3, bukan jaminan semua model/versi sama.',
 'Pada <b>System → Clock</b>, betulkan tanggal, jam dan zona waktu sebelum membuat sertifikat. Gunakan sumber waktu tepercaya; jam keliru dapat menggagalkan TLS.',
 'Buat backup biner <b>Files → Backup</b> dengan kata sandi unik, unduh ke lokasi privat. Simpan ekspor konfigurasi tanpa rahasia secara privat juga; ekspor bukan pengganti kunci/sertifikat maupun backup biner.',
 'Catat jalur pemulihan, kabel dan port admin yang harus tetap tersedia. Gunakan Safe Mode Winbox ketika mengubah jalur akses; pahami cara membatalkan/menerima perubahan sebelum menerapkannya.') +
pre('Terminal Winbox - hanya baca', String.raw`/system resource print
/system clock print
/ip address print
/ip route print
/interface bridge port print
/ip service print detail`) +
box('Backup tetap rahasia', 'Backup atau ekspor dapat mengandung informasi sensitif. Jangan kirim lewat chat, masukkan Git, taruh pada folder web atau biarkan berkas sementara di router setelah salinan privat dipastikan. Pemulihan harus dilatih terpisah.', 'warn'),
'Anda punya cadangan, data perangkat dan jalur admin yang tidak ikut diubah.', ['repo','mt-cert']),

page('mikrotik-port','E / MikroTik dan jaringan optik','Kenali port dan pisahkan jalur',
'Contoh peta RB951Ui-2HnD. Cocokkan kabel sebenarnya sebelum mengubah bridge atau VLAN.',
flow('Peta port latihan',[
 ['ether1 / WAN','Kabel dari modem ISP; menerima DHCP. Jangan dijadikan bridge pelanggan.'],
 ['ether2 / manajemen','Laptop/komputer connector; pertahankan jalur Winbox.'],
 ['ether3 / uplink OLT','Jalur optik pelanggan; contoh VLAN 100.'],
 ['ether4 / cadangan','Tetap mengikuti rancangan yang disepakati; tidak dipakai tanpa kebutuhan.'],
 ['ether5 / perhatian PoE','Periksa fungsi dan tegangan PoE-out sebelum menyambungkan perangkat.'],
]) +
list('Beri label kabel di kedua ujung, bukan hanya mengganti nama interface.',
 'Periksa <b>Bridge → Ports</b>. Pada konfigurasi bawaan, beberapa ether dapat tergabung dalam satu bridge. Mengeluarkan ether3 dari bridge bisa memutus perangkat yang sedang memakainya.',
 'Jangan mengeluarkan port yang sedang dipakai admin atau connector. Pilih port OLT khusus setelah memastikan tidak ada layanan lama di sana.',
 'Port Ethernet model acuan hanya 100 Mbps. Kecepatan paket, total pelanggan dan uji internet akan dibatasi link/perangkat; jangan menafsirkannya sebagai kegagalan aplikasi.') +
box('OLT berbeda dari ONT', 'Uplink Ethernet OLT menuju MikroTik. Port PON OLT menuju splitter/serat ONT. Jangan menyambungkan port optik atau daya hanya berdasarkan bentuk konektornya.'),
'Port WAN, administrasi dan OLT telah ditandai tanpa memutus akses lama.', ['repo']),

page('mikrotik-wan','E / MikroTik dan jaringan optik','Terima internet ISP melalui DHCP',
'PPPoE ISP tidak dipakai pada topologi yang dikonfirmasi. MikroTik menerima alamat otomatis dari modem ISP.',
list('Pasang kabel LAN modem ISP ke ether1. Di Winbox buka <b>IP → DHCP Client</b>. Periksa dahulu apakah ether1 sudah memiliki klien DHCP.',
 'Jika sudah ada, periksa/edit baris itu. Jika belum, tambah satu klien pada ether1 dengan Add Default Route aktif; gunakan DNS ISP bila sesuai kebijakan.',
 'Tunggu status <b>bound</b>. Catat IP WAN, gateway dan DNS yang diterima. IP WAN privat dapat berarti modem ISP juga melakukan NAT; Local Connector tetap dapat bekerja lewat koneksi keluar.',
 'Pada <b>IP → Routes</b>, periksa rute default aktif melalui WAN. Uji dari Tools → Ping menggunakan IP uji tepercaya, kemudian nama domain.',
 'Jika router belum dapat mengakses internet, perbaiki kabel, DHCP/modem atau jalur ISP dahulu. Jangan lanjut mengubah akun pelanggan.') +
form('IP → DHCP Client - contoh', [['Interface','ether1 (WAN ke modem ISP)'],['Add Default Route','yes'],['Use Peer DNS','yes bila memakai DNS ISP'],['Status yang diharapkan','bound; alamat/gateway muncul']]) +
box('Jangan membuat DHCP server di jalur pelanggan PPPoE', 'DHCP Client WAN berbeda dari DHCP Server rumah. Jalur pelanggan akan memakai autentikasi PPPoE. DHCP/IP bebas pada interface akses dapat menjadi jalur pintas tanpa login.'),
'MikroTik mendapat DHCP dan dapat menjangkau IP serta nama domain di internet.', ['mt-pppoe']),

page('mikrotik-vlan','E / MikroTik dan jaringan optik','Tentukan VLAN dari MikroTik ke OLT',
'VLAN 100 hanyalah contoh. Nomornya harus sama dengan rancangan layanan OLT.',
list('Konfirmasi ke teknisi OLT: port uplink, VLAN internet, apakah paket menuju ONT diberi tag, dan apakah ONT akan menambah/melepas tag.',
 'Untuk contoh uplink tagged, buka <b>Interfaces → VLAN → +</b>. Isi Name <code>vlan100-pelanggan</code>, VLAN ID <code>100</code>, Interface <code>ether3</code>. Jangan buat bila nama/VLAN sudah ada.',
 'PPPoE Server nanti ditempel pada interface <code>vlan100-pelanggan</code>, bukan ether1. Tidak perlu menambahkan IP/DHCP bebas pada interface akses PPPoE ini.',
 'Jika uplink menggunakan bridge VLAN filtering atau ada banyak port, rancangan PVID, tagged/untagged dan bridge/CPU port harus dibuat teknisi sesuai topologi. Resep VLAN pada ether3 saja tidak cukup untuk rancangan bridge yang berbeda.',
 'Jika jaringan benar-benar untagged, pilih interface akses khusus yang benar dan sesuaikan OLT/ONT. Jangan menambahkan VLAN pada dua ujung tanpa memahami siapa yang memasangnya.') +
form('Interfaces → VLAN - contoh', [['Name','vlan100-pelanggan'],['VLAN ID','100 (contoh)'],['Interface','ether3 khusus OLT'],['PPPoE Server nantinya','Pada vlan100-pelanggan']]) +
box('Jangan menyentuh VLAN manajemen OLT', 'Jalur pengelolaan OLT dapat memiliki VLAN/IP sendiri. Pisahkan dari lalu lintas internet pelanggan dan pertahankan akses teknisi.', 'warn'),
'Penanggung jawab OLT dan MikroTik menyepakati satu jalur VLAN yang sama.', ['repo']),

page('mikrotik-pool','E / MikroTik dan jaringan optik','Buat pool IP dan profil paket PPP',
'Pool membagikan IP sesi internet. Ini berbeda dari nomor IP Wi-Fi di dalam rumah.',
list('Buka <b>IP → Pool → +</b>. Buat <code>pool-pppoe</code> dengan range contoh <code>10.20.0.10-10.20.0.250</code>. Pastikan tidak bentrok dengan WAN/manajemen/LAN.',
 'Buka <b>PPP → Profiles → +</b>. Buat profil <code>paket-10m</code>. Isi Local Address <code>10.20.0.1</code>, Remote Address <code>pool-pppoe</code>.',
 'Isi DNS Server yang boleh dipakai pelanggan. Contoh dua resolver publik: 1.1.1.1 dan 1.0.0.1; gunakan resolver ISP/internal hanya jika memang terjangkau serta diizinkan.',
 'Pada Rate Limit, contoh paket simetris 10 Mbps ditulis <code>10M/10M</code>. Batas arah dilihat dari router; untuk paket asimetris periksa arti rx/tx dan buktikan kedua arah sebelum dijual.',
 'Aktifkan Change TCP MSS sesuai profil PPP. Jangan mewajibkan enkripsi PPP yang tidak didukung modem PPPoE. Autentikasi dan enkripsi SSTP tidak disamakan dengan PPPoE pelanggan.') +
form('PPP → Profiles - contoh paket simetris', [['Name','paket-10m'],['Local Address','10.20.0.1'],['Remote Address','pool-pppoe'],['DNS Server','1.1.1.1, 1.0.0.1 (contoh)'],['Rate Limit (rx/tx)','10M/10M']]) +
box('Harga bukan batas kecepatan otomatis', 'Paket internet di aplikasi menyimpan penawaran/harga. Menambah paket billing tidak otomatis membuat profil MikroTik atau membatasi kecepatan. Selaraskan nama dan kecepatan secara manual.'),
'Pool dan satu profil paket tersedia; rentang IP tidak tumpang tindih.', ['repo','mt-pppoe']),

page('mikrotik-pppoe','E / MikroTik dan jaringan optik','Buat PPPoE Server dan satu akun uji',
'Pembuatan akun router dilakukan manual oleh Admin Jaringan. Aplikasi saat ini tidak membuat akun PPPoE.',
list('Buka <b>PPP → PPPoE Servers → +</b>. Pilih interface akses yang sudah disepakati, contoh <code>vlan100-pelanggan</code>. Isi Service Name <code>nusanet-pppoe</code> dan Default Profile <code>paket-10m</code>.',
 'Gunakan MTU/MRU awal 1492 jika perangkat/jalur mendukungnya. Cocokkan metode autentikasi dengan CPE; hindari PAP bila tidak diperlukan. Jangan mengubah autentikasi semua pelanggan pada jaringan aktif tanpa pemeriksaan.',
 'Pada <b>PPP → Secrets → +</b>, buat satu akun uji unik, contoh nama <code>uji-rumah-001</code>. Service <b>pppoe</b>, Profile <b>paket-10m</b>, kata sandi unik melalui bidang tersembunyi Winbox.',
 'Biarkan Local/Remote Address pada akun kosong bila akan memakai profil/pool. Jika memilih IP tetap, gunakan alamat sah yang tidak bisa dibagikan ulang oleh pool.',
 'Cocokkan akun ini pada CPE pelanggan uji. Jangan memakai nama pelanggan yang sama pada router lain tanpa pencatatan identitas yang jelas.') +
form('PPP → PPPoE Servers - contoh', [['Service Name','nusanet-pppoe'],['Interface','vlan100-pelanggan'],['Default Profile','paket-10m'],['Max MTU / MRU','1492 / 1492, periksa dukungan jalur'],['One Session Per Host','Pilih sesuai kebijakan; berbasis MAC, bukan pengganti akun unik']]) +
box('Rahasia pelanggan berbeda dari akun API', 'Nama/kata sandi PPPoE hanya untuk internet pelanggan. Jangan memasukkan kata sandi admin MikroTik atau token connector ke modem pelanggan.', 'warn'),
'PPPoE Server aktif dan satu akun uji tersimpan; belum dianggap tersambung sampai ada sesi nyata.', ['mt-pppoe','mt-server']),

page('mikrotik-nat','E / MikroTik dan jaringan optik','Atur NAT, DNS dan pemeriksaan kecepatan',
'Jika router sudah memiliki NAT yang sesuai, jangan menambah aturan ganda.',
list('Buka <b>IP → Firewall → NAT</b>. Untuk WAN DHCP, cari masquerade yang keluar melalui ether1 atau interface-list WAN yang berisi ether1.',
 'Jika belum ada aturan yang sesuai, teknisi menambah srcnat/masquerade untuk sumber subnet PPP pelanggan menuju WAN. Contoh Source Address 10.20.0.0/24, Out Interface ether1, Action masquerade.',
 'Bila profil PPP mengirim resolver publik langsung ke pelanggan, router tidak harus menjadi DNS server bagi pelanggan. Jika memakai router sebagai DNS, izinkan hanya sumber tepercaya dan cegah resolver terbuka dari WAN.',
 'Saat pelanggan uji login, periksa <b>Queues → Simple Queues</b> untuk antrean dinamis profil PPP. Uji upload dan download melalui kabel.',
 'Periksa aturan FastTrack yang ada. Trafik yang di-FastTrack dapat melewati Simple Queue. Teknisi perlu mengecualikan trafik PPP yang dibatasi atau menyesuaikan rancangan, bukan sekadar menaikkan/menurunkan angka paket.') +
form('IP → Firewall → NAT - hanya jika belum tercakup', [['Chain','srcnat'],['Src. Address','10.20.0.0/24 (contoh subnet PPP)'],['Out. Interface','ether1 / daftar WAN yang benar'],['Action','masquerade']]) +
box('Uji bertahap', 'PPPoE connected tanpa internet bisa disebabkan NAT, forward firewall atau DNS. Kecepatan Wi-Fi rendah tidak langsung berarti profil MikroTik salah. Uji kabel dahulu dan perhatikan port 100 Mbps model acuan.'),
'Pelanggan uji memperoleh NAT dan DNS sesuai rancangan; antrean paket bekerja pada dua arah.', ['repo']),

page('mikrotik-firewall','E / MikroTik dan jaringan optik','Pisahkan pelanggan dari pengelolaan',
'Firewall salah urutan dapat mengunci admin atau membuka router. Halaman ini adalah peta pemeriksaan, bukan skrip pengganti seluruh aturan.',
table(['Bagian','Aturan yang perlu disiapkan teknisi'],[
 ['Input ke router','Pertahankan akses administrasi sah. Izinkan established/related dan ICMP yang diperlukan sesuai kebijakan. Tolak invalid.'],
 ['API-SSL','Izinkan TCP 8729 hanya dari IP connector yang pasti, sebelum aturan penolakan terkait. Batasi juga melalui IP Services dan user address.'],
 ['Winbox/SSH','Hanya dari jaringan/perangkat administrasi. Akun connector tidak diberi izin Winbox/SSH/tulis.'],
 ['DNS router','Jika digunakan, izinkan TCP/UDP 53 hanya dari sumber pelanggan/manajemen yang benar. Jangan membuka resolver dari WAN.'],
 ['Forward internet','Izinkan pelanggan yang terautentikasi menuju WAN dan balasan sahnya; sesuaikan FastTrack dengan antrean.'],
 ['Pemisahan','Tolak pelanggan menuju subnet administrasi MikroTik, OLT, connector/server dan jaringan privat lain yang tidak perlu. Tolak antar pelanggan sesuai kebijakan.'],
 ['Layer 2 optik','Aktifkan isolasi pelanggan pada OLT/bridge bila diperlukan. Firewall IP MikroTik tidak otomatis mengisolasi semua trafik langsung pada satu segmen Ethernet.'],
 ['Terakhir','Tolak akses yang tidak diizinkan. Periksa aturan IPv6 terpisah jika IPv6 digunakan; aturan IPv4 tidak melindunginya.'],
]) +
list('Simpan jalur Winbox yang diketahui dan cadangan sebelum mengubah aturan. Terapkan satu perubahan, lalu periksa kembali akses administrasi.',
 'Periksa urutan aturan dan hit counter. Aturan allow di bawah drop tidak akan menolong.',
 'Uji bahwa pelanggan uji bisa internet tetapi tidak membuka Winbox/API/OLT/komputer connector. Simpan hasil pada catatan pemasangan sendiri.') +
box('Jangan menyalin firewall lab mentah', 'Sumber alamat dan interface Anda bisa berbeda. Pembatasan di IP Services saja tidak menggantikan firewall dan akun berizin minimum.', 'warn'),
'Jalur admin/connector bekerja; pelanggan tidak dapat mengakses jaringan pengelolaan.', ['mt-secure','mt-services']),

page('mikrotik-ca','E / MikroTik dan jaringan optik','Buat CA untuk API-SSL MikroTik',
'Bagian ini hanya untuk router yang belum memiliki sertifikat yang sesuai. Pertahankan sertifikat lama yang masih sah.',
list('Pastikan waktu router benar. Buka <b>System → Certificates</b> dan periksa daftar. Jika sertifikat API/CA sudah cocok dengan alamat yang dipakai connector, gunakan itu dan lewati pembuatan.',
 'Untuk router latihan baru, buat CA (penerbit sertifikat) dengan nama unik. CA memiliki kunci privat, sehingga hanya administrator tepercaya yang mengelolanya.',
 'Contoh Terminal Winbox di bawah membuat CA baru. Jangan jalankan jika nama itu sudah ada; jangan mengganti CA aktif instalasi lama.',
 'Tunggu penandatanganan selesai. Pada daftar harus ada penanda kunci privat/authority dan masa berlaku yang sesuai. Nama flag berubah menurut versi.') +
pre('Terminal Winbox - contoh objek baru, bukan router lab yang sudah terpasang', String.raw`/certificate add name=nn-panduan-ca common-name=NN-Panduan-CA key-usage=key-cert-sign,crl-sign days-valid=3650
/certificate sign nn-panduan-ca name=nn-panduan-ca
/certificate set [find name="nn-panduan-ca"] trusted=yes
/certificate print detail where name="nn-panduan-ca"`) +
box('Yang dibagikan hanya CA publik', 'CA publik dipakai connector untuk memeriksa server. Kunci privat CA tidak disalin ke komputer connector, server web, folder publik atau PDF. Jangan mengekspor PKCS#12/kunci privat hanya agar koneksi bekerja.', 'warn') +
p('Organisasi yang sudah mempunyai CA internal dapat memakai sertifikat yang diterbitkan CA tersebut. Pastikan kebijakan penerbitan, penyimpanan kunci, masa berlaku dan pembaruan jelas. Jangan membuat CA baru pada tiap percobaan gagal.'),
'CA yang dipercaya tersedia, waktunya benar dan kunci privat tetap terlindungi.', ['mt-cert']),

page('mikrotik-api-sertifikat','E / MikroTik dan jaringan optik','Terbitkan dan pasang sertifikat API',
'Nama sertifikat harus cocok dengan host/server_name yang digunakan connector.',
pre('Terminal Winbox - contoh IP manajemen, periksa dahulu', String.raw`/certificate add name=nn-panduan-api common-name=192.168.88.1 subject-alt-name=IP:192.168.88.1 key-usage=digital-signature,key-encipherment,tls-server days-valid=365
/certificate sign nn-panduan-api ca=nn-panduan-ca name=nn-panduan-api
/certificate export-certificate nn-panduan-ca type=pem`) +
list('Ganti alamat contoh pada Common Name dan SAN jika IP manajemen Anda berbeda. Untuk nama DNS, SAN harus memuat DNS yang benar. Jangan sekadar mengganti server_name agar pemeriksaan lolos.',
 'Unduh berkas CA publik dari <b>Files</b>. RouterOS dapat memberi awalan <code>cert_export_</code> pada nama. Pakai nama yang benar-benar muncul; jangan menganggap opsi file-name didukung semua versi.',
 'Salin CA publik ke folder privat/terbatas pada komputer connector. Catat sidik CA secara aman dan cocokkan melalui jalur administrasi yang dipercaya.',
 'Buka <b>IP → Services → api-ssl</b>. Aktifkan layanan, pilih port 8729 dan sertifikat server <code>nn-panduan-api</code>, bukan CA. Certificate tidak boleh none.',
 'Batasi Available From/Address hanya ke IP connector yang sah, contoh 192.168.88.254/32. Pertahankan sumber administrasi/integrasi lain yang masih sah. Pilih TLS 1.2 saja/minimum 1.2 bila opsi itu didukung versi; connector tetap memverifikasi TLS.',
 'Rencanakan pembaruan sertifikat sebelum kedaluwarsa. Berkas CA publik berbeda dari sertifikat server dan kunci privatnya.') +
form('IP → Services → api-ssl - contoh', [['Port','8729'],['Available From / Address','192.168.88.254/32 (IP connector)'],['Certificate','nn-panduan-api; bukan none'],['TLS','Versi yang aman dan didukung; verifikasi klien tetap aktif']]),
'API-SSL memiliki sertifikat server dan pembatasan sumber yang tepat.', ['mt-cert','mt-services','mt-api']),

page('mikrotik-akun-api','E / MikroTik dan jaringan optik','Buat akun baca khusus connector',
'Akun ini hanya untuk integrasi baca API, bukan admin penuh atau akun internet pelanggan.',
list('Di Winbox buka <b>System → Users → Groups</b>. Buat grup unik, contoh <code>nusanet-readonly</code>, dengan policy hanya <b>read</b> dan <b>api</b>. Jangan menyalin grup full/read bawaan tanpa memeriksa semua centang.',
 'Buka <b>Users → +</b>. Buat pengguna <code>nusanet-read</code>, grup nusanet-readonly, kata sandi unik yang dimasukkan pada bidang password. Batasi Address ke IP connector /32 yang benar.',
 'Periksa firewall input: koneksi TCP 8729 dari IP connector diizinkan pada urutan yang benar, dari sumber lain ditolak. Jangan membuka 0.0.0.0/0 atau meneruskan port 8729 dari modem ISP.',
 'Masukkan kredensial dan CA melalui secret-put pada komputer connector, sesuai bagian D. Jangan menyimpannya pada catatan/alasan web.',
 'Minta Periksa kemampuan dari aplikasi. Jika izin ditolak, baca rincian dan cocokkan akun/grup; jangan memberi write, policy, sensitive, password, ftp atau test hanya untuk menghilangkan pesan gagal.') +
form('System → Users - contoh', [['Name','nusanet-read'],['Group','nusanet-readonly: read, api'],['Allowed Address','192.168.88.254/32'],['Password','Unik; hanya disimpan lokal pada connector']]) +
box('Tiga password berbeda', 'Password admin router untuk teknisi, password nusanet-read untuk connector, password PPPoE untuk pelanggan. Tidak satu pun boleh ditukar fungsinya.', 'warn'),
'Pembacaan aplikasi berhasil memakai akun read,api tanpa memperluas hak akses.', ['repo','mt-api']),

page('olt-konfigurasi','F / OLT dan perangkat pelanggan','Siapkan OLT tanpa menebak CLI',
'Merek/tipe OLT serta VLAN nyata belum dikonfirmasi. Menu dan perintah produsen tidak dapat disamakan.',
list('Cocokkan teknologi PON OLT dan ONT: GPON/EPON yang digunakan harus sesuai, termasuk modul optik, splitter, konektor dan anggaran daya optik.',
 'Masuk lewat jalur manajemen OLT yang terpisah. Cadangkan konfigurasi sesuai manual produsen; jangan mengubah VLAN manajemen ketika menyiapkan internet pelanggan.',
 'Pada uplink menuju MikroTik, izinkan VLAN internet yang disepakati. Contoh VLAN 100 tagged di uplink. Jangan menghapus VLAN layanan yang sudah ada.',
 'Daftarkan satu ONT yang benar menggunakan metode otorisasi yang disepakati (serial/LOID/metode produsen). Data identitas ONT disimpan privat, bukan pada screenshot panduan.',
 'Tautkan profil layanan/line/service VLAN dan pemetaan port sesuai manual model. Pastikan alur Ethernet dari ONT mencapai PPPoE Server di MikroTik.',
 'Tentukan satu tempat penambahan/penghapusan tag pelanggan. Cocokkan dengan dua pilihan pada halaman berikut. Aktifkan isolasi pelanggan dan pembatasan akses manajemen sesuai rancangan.') +
table(['Yang harus dikonfirmasi ke teknisi OLT','Isi nyata'],[['Merek/model/versi firmware OLT dan ONT','________________________'],['Uplink OLT ke ether MikroTik','________________________'],['VLAN internet / VLAN manajemen','________________________'],['Pemetaan PON/ONT/port LAN layanan','________________________'],['ONT menerima tagged atau untagged','________________________']]) +
box('Ini pemasangan jaringan manual', 'Aplikasi NusaNet tidak mengelola OLT/ONT. Jangan membuat menu atau menganggap auto-provisioning tersedia karena konfigurasi OLT dijelaskan dalam buku ini.'),
'Satu ONT terdaftar dengan daya optik layak dan VLAN yang benar.', ['repo','ont']),

page('vlan-handoff','F / OLT dan perangkat pelanggan','Tentukan siapa yang memasang tag VLAN',
'Pelanggan sering gagal PPPoE karena tag dipasang dua kali atau justru hilang.',
table(['Pilihan','Jalur VLAN','Pengaturan CPE'],[
 ['A. Layanan pelanggan untagged','MikroTik↔OLT tagged 100; OLT/profil layanan melepas tag pada sisi pelanggan.','WAN PPPoE CPE tanpa VLAN tambahan.'],
 ['B. Layanan pelanggan tagged','MikroTik↔OLT tagged 100; tag layanan diteruskan ke WAN ONT/router.','WAN PPPoE CPE memakai VLAN 100 sesuai rancangan.'],
 ['Bridge ONT → router tambahan','Pemetaan ONT menentukan frame keluar port LAN tagged/untagged.','PPPoE dan penambahan tag hanya pada tempat yang sudah disepakati.'],
]) +
flow('Contoh pilihan A: pelanggan tanpa tag tambahan', [['MikroTik vlan100-pelanggan','PPPoE Server pada VLAN 100.'],['Uplink OLT tagged 100','Profil layanan mengubah ke untagged pada sisi yang ditentukan.'],['ONT WAN PPPoE tanpa VLAN tambahan','Akun uji-rumah-001 dimasukkan pada ONT.']]) +
list('Mintalah teknisi menulis pilihan A atau B pada lembar pemasangan. Jangan mengaktifkan VLAN hanya karena kolomnya tersedia.',
 'Gunakan satu pelanggan uji. Bila tidak ada balasan PPPoE, periksa VLAN/service mapping dahulu sebelum mengganti kata sandi.',
 'Jika jaringan memakai QinQ atau pemetaan VLAN berbeda per port, contoh sederhana ini tidak cukup; gunakan rancangan serta manual model yang tepat.'),
'Teknisi MikroTik, OLT dan CPE memahami tagged/untagged yang sama.', ['repo','ont']),
);

pages.push(
page('ont-router','F / OLT dan perangkat pelanggan','PPPoE langsung pada modem/ONT',
'Pilih cara ini bila ONT sekaligus menjadi router serta pemancar Wi-Fi rumah.',
list('Hubungkan laptop ke port LAN ONT. Baca alamat login dan prosedur admin dari label/manual perangkat, bukan dari tebakan password umum. Gunakan hak akses yang sah.',
 'Pastikan ONT sudah terdaftar di OLT, indikator PON normal dan LOS tidak menyala. Bila LOS merah, periksa serat/daya optik sebelum mengubah PPPoE.',
 'Buka menu WAN/Internet/Broadband. Tambah atau edit hanya sambungan layanan internet yang ditetapkan. Jangan menghapus profil manajemen, telepon atau layanan lain.',
 'Pilih mode <b>Route/Router</b>, tipe koneksi <b>PPPoE</b>. Masukkan nama/kata sandi akun PPPoE dari Admin Jaringan. Isian Service Name boleh kosong bila server menerima, atau harus sama dengan server jika diisi.',
 'Atur VLAN hanya sesuai pilihan tagged/untagged pada lembar kerja. Aktifkan NAT, default route dan sambungkan WAN ini ke SSID/port LAN pelanggan yang diinginkan.',
 'Pilih Connect Automatically/Always On bila tersedia. Simpan/Apply, lalu lihat halaman Status WAN. Jangan reset pabrik bila sambungan belum berhasil.') +
form('WAN / Internet ONT - contoh, bukan screenshot merek tertentu', [['Connection mode / Type','Route + PPPoE'],['Username','uji-rumah-001 (contoh)'],['Password','Rahasia PPPoE pelanggan, bukan password Wi-Fi'],['VLAN','Sesuai pilihan A/B; jangan selalu diisi 100'],['NAT / Default Route','Enabled'],['Port binding','SSID dan port LAN pelanggan yang benar']]),
'Status WAN connected dan mendapat IP PPP dari MikroTik, bukan hanya lampu Wi-Fi menyala.', ['ont','cpe']),

page('ont-menu','F / OLT dan perangkat pelanggan','Kenali menu modem berbagai merek',
'Nama menu bisa berbeda walaupun fungsi koneksinya sama. Cocokkan dengan manual model dan firmware.',
table(['Fungsi yang dicari','Contoh nama menu/label'],[
 ['Sambungan internet','WAN, Internet, Broadband, Network → WAN atau Connection Settings.'],
 ['Mode router/bridge','Connection Mode, WAN Mode, Route/Bridge atau Service Type.'],
 ['Akun PPPoE','PPP Username, Internet Account, Broadband Username; PPP Password.'],
 ['VLAN','802.1Q, VLAN Enable/ID, Internet VLAN, atau IPTV/VLAN. Jangan mengubah VLAN manajemen.'],
 ['Pemetaan port','Port Binding, LAN Binding, SSID Binding.'],
 ['Alamat dalam rumah','LAN, LAN Host, Local Network atau DHCP Server.'],
 ['Wi-Fi','WLAN, Wireless, SSID Settings atau Wi-Fi Settings.'],
 ['Status koneksi','WAN Status, Internet Status, PPP Status, Optical/PON Status.'],
]) +
list('Pada TP-Link yang sesuai manual, pengaturan dapat berada pada Advanced → Network atau Quick Setup. Pada merek lain, cari fungsi yang sama, bukan menyalin posisi tombol.',
 'Bila hanya ada akun pengguna terbatas dan menu WAN tidak tersedia, minta teknisi pemilik perangkat. Jangan menebak/mengambil kredensial super-admin pihak lain.',
 'Catat model dan versi firmware, lalu ambil panduan resmi untuk model itu. Gambar formulir di buku ini adalah ilustrasi umum, bukan screenshot Huawei/ZTE/FiberHome tertentu.') +
box('Jangan tertukar mode ISP', 'Fakta bahwa MikroTik menerima DHCP dari modem ISP tidak berarti modem pelanggan juga memakai DHCP pada WAN. Pada rancangan ini WAN pelanggan memakai PPPoE.'),
'Anda bisa menemukan isian yang benar tanpa bergantung satu merek modem.', ['ont','cpe']),

page('ont-bridge','F / OLT dan perangkat pelanggan','Alternatif: ONT bridge + router Wi-Fi',
'Pilih cara ini bila koneksi PPPoE dijalankan router tambahan di rumah.',
flow('PPPoE hanya pada router tambahan', [['ONT mode bridge','Terdaftar OLT; layanan internet dipetakan ke satu port LAN.'],['Kabel ONT LAN → router tambahan WAN','Contoh port LAN1 ONT, sesuai pemetaan nyata.'],['Router tambahan: WAN PPPoE','Username/password PPPoE dan VLAN sesuai handoff.'],['Router tambahan: NAT + DHCP LAN + Wi-Fi','Perangkat rumah menerima IP privat dari router ini.']]) +
list('Pada ONT, pilih mode Bridge untuk layanan internet yang ditetapkan, kemudian pilih port LAN keluar. Pengaturan tag VLAN harus jelas di titik ini.',
 'Sambungkan port LAN terpilih ONT ke port WAN/Internet router tambahan. Jangan ke port LAN router kecuali modelnya memang mengubah fungsi port melalui menu.',
 'Pada router tambahan pilih WAN PPPoE, masukkan akun, atur VLAN bila diperlukan. NAT/default route serta DHCP LAN aktif pada router tambahan.',
 'Jangan menjalankan PPPoE yang sama sekaligus pada ONT dan router tambahan. Jangan mengaktifkan dua DHCP server pada segmen rumah yang sama.') +
box('Jalur masuk admin ONT', 'Setelah bridge, cara membuka halaman ONT dapat berubah. Catat akses manajemen ONT sesuai manual dan tetap pisahkan dari pelanggan. Jangan mengubahnya sembarang agar mudah diakses dari internet.'),
'Router tambahan memiliki sesi PPPoE; ONT hanya meneruskan layanan internet.', ['repo','ont']),

page('pelanggan-wifi','F / OLT dan perangkat pelanggan','Atur LAN dan Wi-Fi rumah',
'Koneksi PPPoE selesai di sisi WAN. Perangkat rumah perlu alamat LAN dan Wi-Fi sendiri.',
list('Pilih alamat LAN rumah yang tidak bentrok, contoh <code>192.168.10.1/24</code>. Jangan memakai subnet WAN, manajemen MikroTik atau pool PPP sebagai LAN rumah.',
 'Aktifkan satu DHCP Server pada router rumah, contoh rentang <code>192.168.10.100-192.168.10.200</code>. Gateway/DNS LAN mengikuti router rumah atau rancangan yang disepakati.',
 'Buat nama Wi-Fi yang mudah dikenali pelanggan tanpa membuka data pribadinya. Gunakan WPA2-AES atau WPA3 bila seluruh perangkat mendukungnya. Buat kata sandi Wi-Fi unik, berbeda dari PPPoE dan admin modem.',
 'Matikan WPS bila tidak diperlukan. Gunakan sandi admin modem yang unik, batasi manajemen jarak jauh dari WAN dan simpan akses dalam catatan privat.',
 'Letakkan perangkat terbuka/berventilasi, bukan di dalam lemari logam atau dekat sumber panas. Untuk 2,4 GHz mulai lebar 20 MHz dan pilih kanal yang sesuai kondisi/regulasi setempat. Jangan menganggap angka sinyal penuh menjamin internet.') +
form('Contoh pengaturan rumah', [['LAN IP','192.168.10.1 / 255.255.255.0'],['DHCP LAN','192.168.10.100 - 192.168.10.200'],['SSID','NusaNet-Rumah001 (contoh)'],['Keamanan','WPA2-AES / WPA3 sesuai dukungan'],['Tiga rahasia terpisah','Admin modem, PPPoE, Wi-Fi']]) +
p('Bila memakai access point tambahan, gunakan mode AP/bridge yang benar dan hindari DHCP kedua. Simpan konfigurasi setelah memastikan semua perangkat rumah mendapat IP yang benar.'),
'Ponsel/laptop mendapat IP LAN rumah, dapat membuka gateway lokal dan memakai internet.', ['cpe','ont']),

page('pelanggan-cek','G / Sambungkan dengan data usaha','Periksa satu pelanggan dari ujung ke ujung',
'Ini langkah pemeriksaan manual saat pemasangan Anda sendiri, bukan klaim pengujian perangkat baru dalam proyek.',
table(['Urutan','Periksa','Jika belum benar'],[
 ['1. Fisik','ONT PON normal, LOS mati; link Ethernet menyala.','Periksa kabel, port, registrasi ONT dan daya optik.'],
 ['2. Jalur PPPoE','CPE menemukan layanan dan tidak berhenti pada timeout.','Periksa interface server, OLT/VLAN serta port binding.'],
 ['3. Autentikasi','Username/password PPPoE diterima.','Cocokkan huruf besar/kecil, service, profile dan status secret.'],
 ['4. Sesi','Winbox PPP → Active menampilkan pengguna yang tepat.','Cek akun digunakan di perangkat lain dan hasil log terbaru.'],
 ['5. Alamat','WAN CPE mendapat IP pool PPP; LAN mendapat subnet rumah.','Cek pool habis/bentrok, profil PPP dan DHCP rumah.'],
 ['6. Internet','Dari pelanggan dapat mengakses IP, DNS dan situs HTTPS.','Periksa forward firewall, NAT, DNS, MTU/MSS.'],
 ['7. Kecepatan','Uji kabel dua arah sesuai paket serta kapasitas WAN.','Periksa antrean, FastTrack, link 100 Mbps dan beban CPU.'],
 ['8. Isolasi','Pelanggan tidak mengakses Winbox/API/OLT/server/klien lain.','Perbaiki aturan IP serta isolasi Layer 2; jangan anggap NAT cukup.'],
]) +
box('Status proyek tetap jujur', '26 Desember 2026: dua CHR 6.49.24/7.25.3 dan sesi PPPoE berisi data sudah lulus pada lab virtual. Sesi pelanggan fisik, kapasitas internet dan jaringan akses Anda tetap harus dibuktikan; panduan ini tidak menjalankan uji tersebut.'),
'Hasil pemasangan dicatat berdasarkan pemeriksaan aktual, bukan hanya indikator connected.', ['repo']),

page('data-pelanggan','G / Sambungkan dengan data usaha','Masukkan pelanggan, paket dan langganan',
'Internet pelanggan dan penagihan harus menunjuk orang serta layanan yang sama.',
list('Owner/Admin yang memiliki izin membuka <b>Paket Internet</b>. Buat paket/harga bulanan rupiah bulat. Nama/kecepatan harus konsisten dengan profil PPP manual, tetapi tidak otomatis tersinkron.',
 'Buka <b>Pelanggan → Tambah</b>. Isi data dan kontak seperlunya melalui popup. Hindari menyimpan password PPPoE pada kolom catatan umum.',
 'Buat langganan pada pelanggan serta paket yang tepat. Isi tanggal dan keadaan awal sesuai formulir aplikasi. Periksa operator aktif sebelum menyimpan.',
 'Admin Jaringan membaca ulang router/PPP setelah konfigurasi manual benar. Nama akun PPPoE harus persis seperti di router; jangan memangkas spasi atau mengganti huruf tanpa pemeriksaan.') +
image('pelanggan','Tangkapan layar dokumentasi pelanggan dengan data contoh. Formulir tambah/edit menggunakan popup sesuai hak akses.') +
box('Pisahkan rahasia dan data usaha', 'Data kontak/tagihan berada di aplikasi. Pada Local Connector, akses router tetap lokal; pada Secure Tunnel, isi melalui popup pusat terenkripsi. Jangan memakai catatan umum. Akun PPPoE dibuat manual; pendaftaran pelanggan tidak otomatis membuat secret.'),
'Satu pelanggan dan langganan tersimpan pada operator yang benar.', ['repo']),

page('pemetaan-akun','G / Sambungkan dengan data usaha','Cocokkan akun PPPoE ke langganan',
'Pemetaan menghubungkan identitas layanan aplikasi dengan akun router. Ini bukan perintah mengubah router.',
list('Admin Jaringan membuka <b>Akun PPPoE</b> setelah pengamatan router terbaru tersedia. Pilih langganan dan akun dari router yang benar.',
 'Periksa nama PPPoE persis, identitas perangkat, operator serta tidak ada konflik kepemilikan. Jangan mengadopsi akun milik pelanggan/operator lain.',
 'Ikuti permintaan persetujuan Owner sebelum menetapkan pemetaan Dikelola/MANAGED. Data/revisi usang harus dimuat ulang.',
 'Jika dilepas, riwayat tetap tercatat. Pelepasan pemetaan pada aplikasi tidak menghapus akun PPPoE di router.') +
image('pemetaan','Tangkapan layar alur pemetaan dari database testing. Bukan bukti akun PPPoE berisi data pada router fisik.') +
box('Batas fungsi saat ini', 'Pemetaan VS-020 hanya mengubah data aplikasi. Operasi manual per pelanggan tersedia melalui Operasi Pelanggan dan akun tulis terpisah. Pembayaran tidak otomatis menyalakan atau mematikan internet. Baca tambahan penyiapan serta batas produksi.'),
'Langganan menunjuk akun dan router yang tepat, dengan persetujuan serta jejak audit yang diperlukan.', ['repo']),

page('billing-awal','G / Sambungkan dengan data usaha','Mulai penagihan tanpa salah asumsi',
'Pemasangan teknis selesai ketika layanan dan catatan usaha cocok, bukan sekadar web bisa dibuka.',
list('Periksa periode bulanan, tanggal tagihan serta harga pada langganan. Gunakan rupiah bulat tanpa angka pecahan yang tidak perlu.',
 'Buat tagihan melalui alur yang tersedia, lalu periksa nama pelanggan, periode, jatuh tempo dan nominal sebelum diserahkan.',
 'Kasir/akun yang berizin mencatat pembayaran manual untuk satu tagihan. Pembayaran sebagian boleh; kelebihan pembayaran tidak boleh dipaksakan.',
 'Konfirmasi dan cetak/unduh kuitansi sesuai hak. Simpan bukti pembayaran menurut prosedur usaha. Jangan menghapus data hanya karena router sedang tidak terjangkau.',
 'Jika ada gangguan jaringan, tangani sebagai masalah jaringan. Pembayaran terkonfirmasi tidak dibatalkan otomatis oleh kegagalan router; pemulihan layanan juga tidak otomatis berjalan.') +
image('langganan','Tangkapan layar dokumentasi langganan dengan data contoh; nilai dan tanggal bukan data pelanggan Anda.') +
p('Petunjuk penggunaan per peran lebih rinci tetap tersedia pada <b>Akun → Panduan pengguna</b> dan tujuh PDF peran yang sudah ada. Buku instalasi ini melengkapi, tidak mengganti, panduan tersebut.'),
'Petugas mengetahui alur paket → pelanggan → langganan → tagihan → pembayaran → kuitansi.', ['repo']),

page('tunnel-status','H / Pemeliharaan dan bantuan','Secure Tunnel: status dan batas pemasangan',
'Alur aplikasi sudah tersedia dengan penerimaan terbatas. Keberhasilan lab tidak menjadi penerimaan produksi penuh.',
flow('Bukti yang sudah tersedia pada 26 Desember 2026', [['Satu RB951Ui-2HnD / RouterOS 7.25.3','Pembacaan nyata melalui SSTP/API-SSL; sesi pelanggan fisik belum dibuktikan.'],['Dua CHR 6.49.24 dan 7.25.3 / satu gateway salinan','Dua SSTP serta sesi PPPoE berisi data; isolasi API dua arah lulus.'],['Laravel dan pembaca server Linux','Verifikasi, aktivasi, pembacaan per operator dan perubahan sesi 1 → 0 → 1 lulus.']]) +
table(['Status','Makna untuk pemasang'],[
 ['VS-021 COMPLETE','Integrasi diterima dengan pengecualian. Jumlah gateway tidak dibatasi satu/dua oleh aplikasi; contoh pengelolaan ada pada bab berikut.'],
 ['VIRTUAL_LAB_VERIFIED','Dua router virtual lulus pada satu gateway. Bukan bukti tiga gateway hidup, MIPS, beban atau pemulihan produksi.'],
 ['LIMITED','Bukti satu versi/model tidak membuktikan seluruh perangkat, operasi tulis atau kesiapan produksi.'],
 ['Direct API-SSL','VS-022 diterima dengan pengecualian; endpoint publik tetap belum diuji. TLS/sumber akses tetap wajib dan tidak boleh dilonggarkan.'],
]) +
box('VM lama tetap lab', 'Tidak ada petunjuk memindahkan Ubuntu 12.04 ke produksi. File/sumber startup lab bergantung konfigurasi privat dan hanya boleh dipakai pada target yang sudah cocok, bukan disalin ke VPS baru tanpa rancangan.'),
'Anda memahami jalur yang sudah tersedia dan tidak mencoba melewati verifier/aktivasi aplikasi.', ['repo']),

...gatewayPages({page, p, h, list, box, table, pre, flow, image}),

page('tunnel-lab','H / Pemeliharaan dan bantuan','Memahami gateway lab yang sudah ada',
'Tabel berikut adalah lab asal, bukan batas jumlah gateway produk. Salinan dua CHR dijelaskan sesudah tabel.',
table(['Komponen lab','Keterangan'],[
 ['VM asal','DFIR-RTR2-01 tetap dipertahankan; salinan dan dua CHR berizin tersendiri.'],
 ['Jalur SSTP','Router menuju 192.168.88.254:24443, diteruskan ke gateway. Ini alamat lab lokal, bukan endpoint VPS umum.'],
 ['Jalur SSH','Penerusan localhost 127.0.0.1:22221 menuju SSH VM; kunci dan known_hosts privat. SSH forwarding tetap tidak diaktifkan.'],
 ['Daemon aktif','/opt/nusanet-lab/vs021/candidate/runtime/sbin/accel-pppd'],
 ['Pekerjaan startup','/etc/init/nn-vs021-gateway.conf memanggil candidate/active-start.py. Ini Upstart Ubuntu lama, bukan systemd.'],
 ['Berkas privat','candidate/private/active.conf dan chap-secrets. Jangan dicetak, dikirim ke browser atau disalin ke dokumentasi.'],
 ['CA/akun','Identitas peer dan sertifikat yang sudah dipasang dipertahankan; akun API tetap read,api.'],
]) +
pre('Terminal Ubuntu lab - hanya baca, akun administrasi sah', String.raw`status nn-vs021-gateway
ip route get 10.203.21.3
sysctl net.ipv4.ip_forward`) +
p('Perintah di atas hanya untuk VM asal. Salinan bernama <code>NN-LAB004-GATEWAY</code>, SSH 22224, pengelola 10.203.24.1, peer .6/.7. Panduan: <code>tasks/plans/TASK-NN-LAB-004/README.md</code>. Jalur/PID/port kedua VM berbeda.') +
box('Batas lab salinan', 'max-sessions=2 membatasi dua SSTP, bukan server gateway. Daemon baru belum menjadi layanan boot. Kedua VM Ubuntu 12.04 tetap LAB_ONLY.' ) +
box('Jangan hidupkan gateway lama', 'SoftEther sudah dihentikan. Jangan jalankan configure-gateway.py start atau helper lama untuk memperbaiki gangguan: tindakan itu dapat mengganti firewall/startup yang sudah benar. Hubungi teknisi dengan catatan keadaan terbaru.', 'warn'),
'Teknisi mengenali gateway aktif dan tahu sumber petunjuk pemeliharaannya.', ['repo']),

page('cadangan','H / Pemeliharaan dan bantuan','Cadangkan seluruh bagian penting',
'Cadangan database saja tidak cukup untuk memulihkan sistem lengkap.',
table(['Yang dicadangkan','Mengapa dan cara menjaganya'],[
 ['Database PostgreSQL','Pelanggan, langganan, tagihan, pembayaran, audit dan pengaturan. Gunakan pg_dump/aplikasi, simpan terenkripsi.'],
 ['APP_KEY dan .env','Diperlukan untuk membuka data terenkripsi. Simpan privat di luar server, dengan akses terbatas. Jangan buat kunci baru saat memulihkan.'],
 ['Berkas aplikasi yang diunggah','Foto/media/dokumen dan penyimpanan privat yang relevan. Cocokkan dengan konfigurasi disk aplikasi.'],
 ['Kode + commit + paket rilis','Membantu memasang ulang versi yang tepat. Sertakan manifest/checksum, bukan hanya nama main.'],
 ['Identitas/rahasia connector','Disimpan terpisah dan privat di lokasi connector. DPAPI Windows terikat akun/mesin; copy folder belum tentu dapat dipulihkan pada mesin lain.'],
 ['Router/OLT/ONT','Backup perangkat dan ekspor yang sesuai, sertifikat/kunci sesuai kebijakan, serta peta kabel/VLAN. Jangan taruh pada web.'],
 ['Konfigurasi server','Nginx, systemd, jadwal, firewall serta prosedur DNS/sertifikat. Simpan tanpa kredensial terbuka.'],
]) +
list('Aktifkan jadwal cadangan pada Pengaturan Global dan periksa riwayat berhasil yang baru. Sinyal penjadwal saja bukan bukti backup selesai.',
 'Pindahkan salinan terenkripsi ke lokasi di luar server dengan akses terbatas. Pisahkan kunci pemulihan dari file backup.',
 'Latih pemulihan di lingkungan terisolasi yang berizin. Jangan menguji restore dengan menimpa data produksi.') +
box('Kunci connector bukan cadangan cloud', 'Jangan mengunggah vault lokal, token pemasangan atau password RouterOS ke server Laravel sebagai cadangan biasa.', 'warn'),
'Anda tahu lokasi salinan, pemegang kunci dan kapan pemulihan terakhir benar-benar diuji.', ['repo','pg-dump']),

page('pemulihan','H / Pemeliharaan dan bantuan','Pemulihan dan penggantian perangkat',
'Gunakan teknisi tepercaya. Pemulihan merupakan tindakan yang dapat mengganti data, bukan tombol percobaan.',
list('Tentukan dulu bagian yang rusak: aplikasi web, database, berkas, komputer connector atau router. Jangan reset semua perangkat sekaligus.',
 'Simpan keadaan terakhir yang masih bisa diambil. Pilih cadangan serta commit kode yang cocok. Catat dampak kehilangan data setelah waktu cadangan.',
 'Latih pada server terisolasi: pasang versi kode, kembalikan APP_KEY lama dan rahasia secara privat, pulihkan database/berkas lalu periksa jumlah data dan alur penting.',
 'Jangan menyalakan salinan aplikasi/connector uji terhadap router pelanggan nyata. Putuskan jalur keluar yang tidak diperlukan pada lingkungan latihan.',
 'Jika komputer connector diganti, cabut instalasi lama lewat aplikasi dan pasangkan identitas baru secara sengaja. Jangan mengharapkan file DPAPI akun lama dapat dibuka oleh akun/mesin baru.',
 'Jika hanya binary connector diperbarui pada akun/mesin yang sama, hentikan layanan, verifikasi rilis, ganti binary dan jalankan kembali memakai state-dir lama. Jangan menghapus jurnal/vault.',
 'Pulihkan router/OLT/ONT memakai panduan model serta backup yang sesuai. Pertahankan jalur administrasi dan konfirmasi konfigurasi sebelum menghubungkan pelanggan.') +
box('Lulus pemulihan harus ada buktinya', 'Arsip bisa dibuka atau pg_restore --list dapat membaca daftar belum membuktikan data berhasil dipulihkan. Catat pengujian pemulihan nyata secara terpisah.') +
p('Dokumen ini tidak menyertakan perintah restore destruktif siap tempel. Tentukan sasaran dan persetujuan pemulihan terlebih dahulu; hindari menimpa database yang masih dipakai.'),
'Prosedur pemulihan memiliki sasaran, cadangan, penanggung jawab dan pemeriksaan hasil.', ['repo','pg-dump']),

page('pembaruan','H / Pemeliharaan dan bantuan','Memperbarui aplikasi dengan teratur',
'Pembaruan bukan clone ulang atau mengganti APP_KEY. Jadwalkan ketika staf mengetahui dampaknya.',
list('Baca perubahan versi dan migrasi. Pastikan tidak ada tugas pemulihan aktif. Buat cadangan baru dan catat commit yang sedang dipakai.',
 'Uji rilis pada lingkungan terpisah. Siapkan dependensi/build dengan lock file yang sama; jangan menjalankan composer update pada server hanya agar pemasangan lolos.',
 'Saat jendela pemeliharaan, hentikan penerimaan perubahan pengguna sesuai prosedur, lalu hentikan runtime secara teratur. Mode maintenance saja belum tentu menghentikan semua proses latar.',
 'Pasang commit yang disetujui, composer install --no-dev --optimize-autoloader, npm ci serta npm run build. Jangan menimpa .env, storage privat atau paket rilis lama tanpa alasan.',
 'Jalankan migrasi yang ditinjau dengan cadangan; jangan gunakan migrate:fresh/reset. Sinkronkan izin dari manifest jika diperlukan. Bangun ulang cache konfigurasi/tampilan.',
 'Mulai kembali runtime/web yang perlu dimuat ulang. Periksa HTTPS, login, DB, penjadwal, unduhan connector dan pembacaan aman yang terdampak. Baru buka pemeliharaan.') +
pre('Pemeriksaan setelah pembaruan - dari folder proyek', String.raw`php artisan migrate:status
php artisan nusacore:permissions-sync --dry-run
php artisan nusacore:setup --check
php artisan nusacore:readiness`) +
box('Jika gagal', 'Hentikan langkah yang bergantung kegagalan itu dan periksa log yang sudah disamarkan. Jangan rollback skema atau memulihkan backup secara spontan ke database aktif. Pemulihan mengikuti prosedur terpisah.'),
'Rilis dan hasil pemeriksaannya tercatat; layanan tidak bergantung terminal yang lupa dibuka.', ['repo','composer']),

page('kendala-web','H / Pemeliharaan dan bantuan','Jika web belum bekerja',
'Mulai dari gejala yang paling dekat. Jangan menjalankan ulang seluruh instalasi.',
table(['Gejala','Periksa dan tindakan terarah'],[
 ['Repo tidak ditemukan / 403 Git','Akses akun ke repo privat, deploy key hanya baca dan akun Git yang aktif. Jangan jadikan repo publik.'],
 ['Composer menolak PHP','php -v, php --ini dan composer check-platform-reqs. Periksa CLI dan FPM; jangan abaikan syarat platform.'],
 ['could not find driver','Aktifkan/pasang pdo_pgsql pada PHP yang benar; restart FPM/Apache bila perlu.'],
 ['Database connection refused','Layanan PostgreSQL, host/port, nama DB/user dan autentikasi lokal. Jangan membuka port DB publik.'],
 ['500 / permission denied','Periksa log privat, APP_KEY, koneksi DB serta izin storage/bootstrap/cache. Jangan chmod 777 atau menyalakan debug publik.'],
 ['502 Bad Gateway','Nginx tidak terhubung ke PHP-FPM; periksa layanan dan socket php8.4-fpm yang benar.'],
 ['404 selain halaman awal','Root harus public dan try_files/rewrite harus menuju index.php. Periksa virtual host yang sedang aktif.'],
 ['Tampilan polos / manifest tidak ada','npm ci/build berhasil? public/build ada? Hapus public/hot yang tertinggal hanya jika memang mode build produksi dan Vite dev sudah tidak dipakai.'],
 ['419 / login berulang','APP_URL HTTPS, cookie domain/secure, sesi dapat ditulis dan jam benar. Setelah memperbaiki config, bangun ulang cache/restart proses yang terkait.'],
 ['SSR / penjadwal peringatan','Bundel bootstrap/ssr/app.js, Node absolut, runtime tunggal, port loopback 13716 dan sinyal penjadwal. Jangan membuka SSR ke publik.'],
 ['Email tidak sampai','Pengaturan email tersimpan, SMTP/enkripsi/pengirim, DNS pengirim serta kotak spam. .env saja belum tentu mengubah pengaturan tersimpan.'],
]) +
p('Saat meminta bantuan, sertakan waktu, halaman, kode galat yang aman dan langkah terakhir. Jangan mengirim .env, dump database, email bertoken atau kata sandi.'),
'Masalah dipersempit ke komponen yang gagal tanpa merusak data.', ['repo']),

page('kendala-connector','H / Pemeliharaan dan bantuan','Jika connector atau TLS gagal',
'Kembalikan pemeriksaan sertifikat yang benar; jangan mematikan TLS untuk mempercepat pemasangan.',
table(['Gejala','Kemungkinan dan langkah'],[
 ['Token ditolak/kedaluwarsa','Token sepuluh menit/sekali pakai, ID operator/profil salah, profil belum disetujui atau jam perangkat keliru. Periksa daftar instalasi sebelum token baru.'],
 ['DPAPI/local state unavailable','Akun Windows berbeda, izin berkas salah, penyimpanan rusak atau proses ganda. Hentikan duplikat dan cek pemilik; jangan hapus jurnal/vault.'],
 ['TLS web gagal','Nama domain, CA publik/privat, rantai sertifikat, waktu dan koneksi keluar 443. --ca menambah CA tepercaya; bukan menonaktifkan pemeriksaan.'],
 ['TLS router gagal','api-ssl memakai certificate=none, CA salah, SAN/nama tidak cocok, masa berlaku atau versi TLS. TCP 8729 terbuka tidak cukup.'],
 ['API login/izin gagal','Username/password referensi lokal, grup tepat read,api dan user source address. Jangan memberi sensitive/write atau memakai admin penuh.'],
 ['ONLINE tetapi profil tidak aktif','Minta diagnostik baru, pusat melakukan verifikasi lalu aktivasi terpisah. Sinyal saja tidak cukup.'],
 ['OFFLINE/STALE','Proses/layanan berhenti, komputer tidur, internet/DNS keluar putus, jam atau CA bermasalah. Lihat keadaan layanan dan pesan aman.'],
 ['Unduhan program kosong','Paket privat 0.5.0/manifest hilang atau hash tidak cocok setelah clone. Sediakan rilis sah, bukan bypass unduhan.'],
 ['Router konflik identitas','Sidik sudah diikat atau target berbeda. Periksa operator/router, jangan memindahkan kepemilikan otomatis.'],
 ['EXECUTION_UNKNOWN','Pelaksanaan sebelumnya belum pasti. Periksa hasil/keadaan sebelum meminta baru; jangan hapus jurnal agar dijalankan ulang.'],
]) +
box('Bedakan referensi dan identitas', 'router-utama adalah alias rahasia lokal. ID instalasi, operator dan profil adalah identitas aplikasi. Nama tampilan bukan pengganti ID.'),
'Anda mengetahui apakah masalah berada pada pemasangan, proses, HTTPS web atau API-SSL router.', ['repo']),

page('kendala-pelanggan','H / Pemeliharaan dan bantuan','Jika internet pelanggan gagal',
'Mulai dari fisik, lanjut PPPoE, lalu IP/DNS. Jangan mengganti semua konfigurasi sekaligus.',
table(['Gejala','Periksa'],[
 ['LOS merah / PON tidak normal','Serat, konektor, daya optik, registrasi ONT dan kompatibilitas GPON/EPON. Jangan menatap ujung serat optik.'],
 ['PPPoE timeout / tidak ada server','VLAN/handoff, OLT service mapping, port ONT binding, kabel ke WAN, interface PPPoE Server.'],
 ['Authentication failed','Nama/kata sandi persis, secret service=pppoe, profil dan status akun, metode autentikasi yang sama.'],
 ['Putus saat router kedua login','Akun dipakai ganda atau kebijakan sesi berbasis MAC/user. Pastikan hanya satu perangkat dial PPPoE untuk satu rumah.'],
 ['Connected tetapi tidak internet','IP pool, rute default, firewall forward, NAT keluar WAN dan koneksi ISP.'],
 ['Bisa IP tetapi tidak nama situs','DNS yang diterima CPE/perangkat, jalur DNS dan pembatasan resolver.'],
 ['Sebagian situs macet','Periksa MTU/MRU PPPoE, MSS dan path MTU; jangan menurunkan MTU sembarang pada seluruh jaringan.'],
 ['Kecepatan tidak sesuai','Uji kabel, kapasitas ISP, link 100 Mbps, CPU, antrean dinamis serta FastTrack. Pisahkan masalah Wi-Fi dari WAN.'],
 ['HP mendapat 169.254.x.x','Perangkat rumah tidak mendapat DHCP LAN. Periksa DHCP server rumah, kabel/SSID dan jangan jalankan dua DHCP.'],
 ['ONT bisa diakses pelanggan lain','Isolasi manajemen/Layer 2 belum benar. Perbaiki OLT/bridge dan aturan akses; NAT bukan pengganti isolasi.'],
]) +
p('Buka Winbox PPP → Active untuk sesi, IP → DHCP Client untuk hulu dan Log untuk galat terbaru. Hindari membagikan output penuh yang mengandung data pelanggan/identitas perangkat.'),
'Perbaikan menyasar penyebab nyata dan perubahan dicatat satu per satu.', ['repo','ont']),

page('daftar-terima','H / Pemeliharaan dan bantuan','Daftar periksa serah terima instalasi',
'Centang hanya setelah dibuktikan pada instalasi Anda. Kotak kosong bukan berarti boleh dilewati diam-diam.',
table(['Status','Pemeriksaan'],[
 ['[ ]','Domain dan HTTPS benar; tidak ada debug publik; rahasia tidak dapat diunduh.'],
 ['[ ]','PHP/ekstensi, Node, PostgreSQL, build klien dan SSR sesuai kebutuhan.'],
 ['[ ]','Web, database dan runtime mempunyai autostart yang terbukti di lingkungan tujuan.'],
 ['[ ]','Akun admin pertama privat; staf memakai peran masing-masing dan konteks operator benar.'],
 ['[ ]','Email uji berhasil; aktivasi akun sesuai kebijakan; cadangan di luar server tersedia.'],
 ['[ ]','Paket connector/manifest sah, identitas terpasang sebagai akun layanan yang benar.'],
 ['[ ]','API-SSL memverifikasi CA/nama/waktu; akun hanya read,api; sumber akses terbatas.'],
 ['[ ]','Diagnostik baru selesai; pusat memverifikasi serta mengaktifkan profil secara terpisah.'],
 ['[ ]','Router terdaftar pada referensi tepat dan pembacaan terbaru berhasil.'],
 ['[ ]','WAN DHCP, VLAN/OLT/ONT, PPPoE, NAT, DNS dan Wi-Fi pelanggan cocok.'],
 ['[ ]','Pelanggan uji hanya dapat akses yang diizinkan, termasuk isolasi pengelolaan.'],
 ['[ ]','Data pelanggan/paket/langganan serta pemetaan akun cocok; penagihan dijelaskan ke staf.'],
 ['[ ]','Lokasi cadangan/kunci, kontak teknisi dan prosedur pemulihan sudah diserahkan privat.'],
]) +
box('Batas penerimaan', 'VS-021 COMPLETE dengan pengecualian. Dua CHR 6.49.24/7.25.3, PPPoE berisi data dan isolasi dua arah lulus pada satu gateway virtual. Router tetap LIMITED; sesi pelanggan fisik, beberapa gateway hidup serta produksi belum diterima.'),
'Penanggung jawab menandatangani hasil aktual dan daftar pekerjaan yang masih tersisa.', ['repo']),

page('lembar-serah','H / Pemeliharaan dan bantuan','Lembar serah terima tanpa rahasia',
'Cetak dan isi. Kata sandi serta token tetap berada pada pengelola kata sandi, bukan lembar ini.',
table(['Informasi','Isian'],[
 ['Nama usaha / operator','________________________________________'],
 ['Tanggal dan teknisi pemasang','________________________________________'],
 ['Domain web / commit rilis','________________________________________'],
 ['OS server / PHP / Node / PostgreSQL','________________________________________'],
 ['Akun OS runtime / nama unit layanan','________________________________________'],
 ['Lokasi database / backup luar mesin','________________________________________'],
 ['Pemegang kunci pemulihan (bukan isinya)','________________________________________'],
 ['Komputer connector / akun OS pemilik','________________________________________'],
 ['ID instalasi / profil / referensi router','________________________________________'],
 ['IP manajemen / model / versi MikroTik','________________________________________'],
 ['Uplink OLT / VLAN / pilihan handoff A-B','________________________________________'],
 ['Model ONT/CPE / mode router-bridge','________________________________________'],
 ['Lokasi catatan rahasia pelanggan','________________________________________'],
 ['Pemeriksaan yang belum selesai','________________________________________'],
 ['Kontak bantuan dan jam pemeliharaan','________________________________________'],
 ['Persetujuan pemilik / teknisi','________________________________________'],
]) +
p('Simpan catatan identitas instalasi dengan akses terbatas. Bila perangkat dipindah atau operator berubah, tinjau kembali konteks/izin dan jangan memakai identitas lama tanpa proses penggantian yang sah.'),
'Dokumen serah terima siap dipakai untuk pemeliharaan berikutnya.', ['repo']),
);

// Tambahan hasil pemeriksaan VS-023, memakai sumber naskah yang sama.
pages.push(
page('operasi-pelanggan','H / Operasi dan kesiapan','Operasi jaringan satu pelanggan',
'Gunakan akun API tulis terpisah dan paket connector 0.5.x bila memakai jalur lokal. Akun baca tidak dinaikkan haknya.',
list('Pastikan pemetaan disetujui Owner dan berstatus MANAGED, pelanggan aktif, profil aktif dan target persis.','Local Connector: simpan akun tulis lewat writer-put dengan referensi router yang sama. JSON rahasia melalui stdin; tetap terenkripsi lokal.','Jalur server: pengelola menetapkan NETWORK_JOB_REGISTRY privat dan program network-job yang tepercaya. Pusat membuka rincian koneksi lalu Akses tulis terpisah.','Admin Jaringan membuka Operasi Pelanggan, memeriksa target, memilih Hentikan/Pulihkan layanan, lalu mengisi alasan dan konfirmasi pada popup.','Tunggu hasil akun/sesi yang dibaca ulang. Jika belum pasti, pilih Periksa hasil; jangan mengulang penulisan atau mengubah status database.')+
box('Pembayaran dan akun aktif','Pembayaran tidak memulihkan jaringan otomatis. Akun aktif juga belum tentu berarti modem pelanggan telah tersambung.')+
p('Petunjuk registry, akun, pekerja antrean dan masalah: docs/network/NETWORK_JOBS_SETUP.md.'),
'Target dan akses terpisah jelas, riwayat diperiksa dan hasil belum pasti tidak dipaksa berhasil.', ['repo']),
page('kesesuaian-produksi','H / Operasi dan kesiapan','Pemeriksaan lab sebelum produksi',
'Dua CHR 6.49.24/7.25.3 telah diuji memakai binary pelaksana aplikasi dan sesi PPPoE hidup. Ini bukan jaminan semua pemasangan nyata bebas kendala.',
list('Samakan commit, berkas lock, migrasi, checksum dan platform Windows/Linux amd64. Jangan menyalin kredensial atau sertifikat lab ke produksi.','Periksa PHP ^8.4 sesuai composer.json, PostgreSQL, HTTPS, jam, direktori privat, antrean, penjadwal, SSR dan email pada mesin tujuan.','Periksa TLS, nama/IP sertifikat, sumber API, identitas router dan jalur publik sebenarnya. Endpoint publik saat ini tetap NOT_VERIFIED.','Dengan otorisasi, uji satu akun pelanggan serta modem/ONT nyata pada VLAN dan jalur tujuan. Pastikan pelanggan lain tetap hidup.','Selesaikan pemulihan cadangan penuh, beban, layanan boot/reboot, pemantauan dan penerimaan VS-024 sebelum produksi.')+
box('Temuan nyata reboot','Gateway salinan Ubuntu kembali memuat konfigurasi lab lama setelah reboot dan dipulihkan manual. Ubuntu tersebut LAB_ONLY; jangan menjadikannya layanan produksi siap pakai.','warning')+
p('Matriks bukti, perbedaan lingkungan dan langkah penerimaan: docs/network/PRODUCTION_COMPATIBILITY.md.'),
'Keputusan produksi tetap TUNDA sampai pekerjaan operasional dan lingkungan tujuan diterima.', ['repo'])
);

pages.push(
page('operasi-vs024','H / Operasi dan kesiapan','Membaca kondisi setiap lapisan',
'Kondisi halaman, program lokal dan router harus dibaca terpisah. Status satu lapisan tidak membuktikan lapisan lain sehat.',
image('operasi','Ringkasan operasi menggunakan data sintetis; bukan penerimaan produksi.')+
list('Buka Ringkasan operasi pada operator yang benar. Pengelola pusat membuka Kesiapan operasi.','Cocokkan waktu data; muat ulang ringkasan yang lebih dari lima menit. Bukti perangkat tetap mengikuti waktu pengamatan aslinya.','Periksa antrean default untuk tugas jaringan dan table-exports untuk ekspor. Pekerja yang hidup pada satu antrean tidak membuktikan antrean lainnya hidup.','Owner/Admin dapat mengekspor daftar pelanggan, tagihan dan pembayaran sesuai penyaring. Hasil besar menunggu pekerja table-exports; tautan privat berlaku satu jam.')+
box('Jangan menebak kondisi pelanggan','Connector yang memberi kabar tidak membuktikan router dapat dijangkau. Belum diketahui harus ditindaklanjuti dengan pembacaan yang berwenang.'),
'Setiap lapisan dibaca bersama waktu dan keterbatasannya.', ['repo']),
page('restore-vs024','H / Operasi dan kesiapan','Pemulihan yang tidak menghidupkan izin lama',
'Latih pemulihan hanya pada database dan media khusus uji. Pemulihan aplikasi aktif memerlukan jendela pemeliharaan serta otorisasi tersendiri.',
list('Simpan arsip terenkripsi beserta kunci yang dikelola terpisah. Pertahankan APP_KEY yang benar untuk data terenkripsi. Jangan menaruh rahasia dalam laporan.','Pastikan daftar migrasi pada arsip cocok dengan kode. nusanet.json memeriksa tambahan skema aplikasi turunan; nomor skema fondasi NusaCore tidak diganti.','Penanda RECOVERY_ROOT harus privat, tahan kehilangan saat rilis ulang dan berada di luar isi cadangan. Jangan mengembalikan penanda lama bersama database.','Gunakan alur Cadangan yang mengunci aplikasi, menyiapkan arsip pengaman dan memulihkan database/media. Kegagalan yang belum pasti mempertahankan pemeliharaan.','Setelah berhasil, masuk ulang; sesi, token dan connector lama dicabut. Periksa transaksi, lalu pasangkan dan verifikasi ulang setiap jalur jaringan serta router.','Bila penanda hilang atau tidak cocok, hentikan operasi. Jangan menghapus penanda atau memaksa aplikasi hidup untuk melewati pengaman.')+
box('Usulan sasaran pemulihan','RPO 24 jam berarti paling banyak satu hari perubahan data yang dapat hilang; RTO 60 menit berarti sasaran waktu layanan pulih. Ini masih usulan yang harus disetujui pemilik operasi.')+
p('Prosedur dan batas bukti: docs/operations/PILOT_READINESS.md. Arsip lama tanpa daftar migrasi ditolak oleh versi ini; pertahankan arsip dan pulihkan pada kode yang sesuai di lingkungan terpisah.'),
'Transaksi cocok, token lama ditolak dan jaringan menunggu bukti baru.', ['repo']),
page('penerimaan-vs024','H / Operasi dan kesiapan','Menentukan lanjut atau tunda uji coba',
'Pemasangan aplikasi tidak otomatis berarti produksi diterima. Keputusan harus dibuat oleh pemilik operator dan pengelola platform yang sebenarnya.',
list('Tetapkan commit yang akan diuji dan kumpulkan bukti G01 sampai G15. Gunakan hasil sebenarnya; pengujian yang belum dilakukan tetap Belum diverifikasi.','Owner dan pengelola platform memakai akun berbeda, tanpa impersonasi. Buka Catat keputusan uji coba dan pilih operator yang sama.','Isi rujukan bukti serta alasan. Catat Bersyarat terlebih dahulu bila menunggu pasangan. Lanjut memerlukan semua pemeriksaan lulus dan catatan pasangan yang cocok dalam 24 jam.','Pada mesin tujuan, uji HTTPS, TLS API-SSL, antrean, penjadwal, SSR, email, cadangan/pemulihan serta layanan setelah reboot. Jalankan satu pelanggan uji yang mendapat izin.','Catat kekurangan endpoint publik, modem/ONT nyata, kapasitas VPS dan gateway yang belum terpelihara. Hasil lab virtual tidak menggantikan bukti ini.')+
box('Keadaan proyek saat panduan dibuat','Audit Composer menemukan peringatan dependensi yang perlu dinilai dan ditangani; jangan melewati pemeriksaan keamanan. Produksi tetap TUNDA. Dua CHR dan pemulihan terisolasi memberi bukti lab; endpoint publik, server tujuan serta penerimaan operator nyata belum tersedia. Router LIMITED dan Ubuntu lama LAB_ONLY.','warning'),
'Keputusan dapat ditelusuri, batas lingkungan nyata tetap terlihat dan tidak ada persetujuan yang dibuat atas nama pengguna.', ['repo'])
);
