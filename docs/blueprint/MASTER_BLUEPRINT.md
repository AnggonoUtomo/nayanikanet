# NusaNet Cloud — Cetak Biru Proyek dan Pegangan Pengembangan MVP

## Tambahan disetujui — Akses penuh Super System, 21 Desember 2026

Pengguna mengonfirmasi **Super System — akun developer** sebagai peran dengan seluruh menu dan hak akses tanpa pembatasan role/permission. [TASK-NN-UI-006/CHANGE_REQUEST](../../tasks/plans/TASK-NN-UI-006/CHANGE_REQUEST.md) mengganti penolakan tenant langsung bagi peran ini. Super System aktif/terverifikasi dapat memilih operator aktif tanpa membership tambahan dan mengelola data operator tersebut. Semua menu tersedia sebelum pemilihan; halaman tenant meminta pilihan operator terlebih dahulu. Super Admin dan empat peran tenant tetap mengikuti kewenangan semula.

Pengecualian ini tidak berlaku selama impersonasi: akun efektif dan batas dukungan tetap menjadi acuan. Isolasi operator, validasi data/status, perlindungan Owner terakhir, audit dan keselamatan jaringan tetap berlaku. Kontrol berizin bagi akun lain wajib tidak dirender bila Policy menolak. Tidak ada peran, membership, VS atau cakupan bisnis baru.

## Tambahan disetujui ? API Android pelanggan, 19 Desember 2026

TASK-NN-API-001/CHANGE_REQUEST disetujui melalui instruksi pengguna "setuju bro. lanjutkan". Pengecualian terbatas terhadap portal pelanggan dan akses API yang sebelumnya hanya Web: REST `/api/customer/v1` untuk autentikasi serta pembacaan profil, langganan, tagihan terbit dan pembayaran sendiri oleh pelanggan akhir. Owner/Admin mengelola akses melalui popup; kode Android, portal Web pelanggan, pendaftaran publik, pembayaran baru dan operasi router tidak termasuk. Ketentuan lama di bawah tetap berlaku di luar pengecualian ini.

Identitas pelanggan terpisah pada customer_accounts per operator/pelanggan, tanpa role staf atau operator_memberships. Users tetap identitas global staf/platform. Token pelanggan dan staf saling ditolak; kewenangan setiap resource dibatasi operator/pelanggan dari akun terautentikasi. Data bisnis tetap dimiliki domain asal.

Katalog bertambah menjadi 25 VS: VS-025 mandiri dari jaringan. Pengguna menunda lab VS-019, sehingga VS-025 boleh dikerjakan sementara VS-019 tetap IN_PROGRESS/NOT_VERIFIED; dependensi VS-020?024 tidak berubah. [Rencana dan persetujuan](../../tasks/plans/TASK-NN-API-001/APPROVAL.md) menjadi bukti keputusan ini.

**Versi:** 1.2  
**Status:** ACUAN AKHIR MVP — PAKET KERJA CODEX YANG DIPERLUAS  
**Tanggal:** 15 Desember 2026  
**Produk:** NusaNet Cloud — aplikasi penagihan berbasis layanan cloud dan operasi jaringan MikroTik untuk operator RT/RW Net  
**Fondasi:** Implementasi aktual NusaCore, bukan pembangunan ulang dari proyek kosong  
**Salinan sumber NusaCore:** `Nusacore.zip` · SHA-256 `ed7e8482f7f3e7704351896212bbdf02755d0935d0e4b458de6088e75288029c`

> **Perluasan v1.2:** cakupan produk tetap sama dengan v1.1. Versi ini memecah keputusan final menjadi paket dengan banyak file untuk Codex: ADR, kontrak, kebutuhan, ruang kerja, syarat penerimaan, dan bagian fitur.
>
> **Kontrak utama:** NusaNet Cloud adalah aplikasi **berfokus pada penagihan dengan operasi jaringan terbatas**. MVP mengelola tenant/operator, pelanggan, paket dan layanan, tagihan, pembayaran manual, serta integrasi PPPoE MikroTik RouterOS 6 dan 7 secara terbatas dan aman. **Local Connector termasuk MVP dan menjadi jalur pengujian pertama**, dengan Secure Tunnel dan Direct API-SSL sebagai mode koneksi lain yang tetap didukung. NusaNet tidak menggantikan Winbox, tidak menjadi ERP, dan tidak mengelola seluruh konfigurasi jaringan tenant.

---

## Aturan bahasa dokumentasi

**WAJIB: mulai sekarang, semua dokumen baru dan pembaruan dokumen harus menggunakan Bahasa Indonesia sederhana, jelas, dan mudah dipahami.** Nama file tetap seperti semula. Identifier, enum, kode izin, nama rute, kode kesalahan, nama komponen, perintah, dan struktur yang dibaca alat tetap mengikuti bentuk teknis aslinya. Istilah teknis yang harus dipertahankan wajib dijelaskan secara singkat saat pertama digunakan. Lihat juga `AGENTS.md`.

## Istilah penting

- MVP: versi awal produk dengan fitur utama.
- Tenant: operator RT/RW Net atau badan usaha pengguna aplikasi; datanya dipisahkan dari operator lain.
- VS (vertical slice): bagian fitur yang diselesaikan dari awal sampai akhir.
- ADR: catatan keputusan arsitektur. PLAN adalah rencana, APPROVAL adalah persetujuan, REPORT adalah laporan hasil.
- Local Connector: program pendamping di jaringan operator yang menghubungkan aplikasi dengan router.
- Secure Tunnel: jalur koneksi terenkripsi dari jaringan operator ke NusaNet. Direct API-SSL: akses langsung ke API router melalui TLS.
- SSR: perenderan antarmuka di sisi server. UI/UX: antarmuka dan pengalaman pengguna.
- DDD-lite modular monolith: satu aplikasi bermodul dengan aturan domain yang terpisah.
- Policy/Gate: pemeriksaan izin di sisi server; Action/Query: pelaksana tindakan dan pembacaan data.
- PPP secret: akun PPP pada RouterOS. Istilah profile dan active merujuk profil PPP serta sesi aktif.
- Float: bilangan pecahan yang ketelitiannya terbatas; tidak dipakai untuk nominal uang.
- TTL: masa berlaku. RPO/RTO: target batas kehilangan data dan waktu pemulihan.

## Metadata dan riwayat keputusan

| Elemen | Ketetapan final |
|---|---|
| Aktor tertinggi | **Super System** — pemegang hak tertinggi fondasi dan seluruh sistem NusaNet |
| Operator pusat | **Super Admin** — staf/operator internal NusaNet pusat, bukan pengguna tenant |
| Tenant | Satu operator RT/RW Net atau badan usaha pengguna NusaNet Cloud |
| Peran tenant MVP | Owner, Admin, Kasir, Admin Jaringan |
| Perangkat | MikroTik milik/dikelola tenant; satu tenant boleh memiliki banyak router campuran RouterOS 6 dan 7 |
| Integrasi MVP | PPPoE lokal: `/ppp/secret`, `/ppp/profile`, `/ppp/active` |
| Mode koneksi MVP | **Local Connector** (mode uji coba pertama), **Secure Tunnel**, dan **Direct API-SSL** |
| Local Connector | Termasuk MVP; berjalan keluar dari jaringan tenant, tanpa kebutuhan IP publik; satu connector dapat menangani beberapa router yang dapat dijangkau |
| Penghentian/pemulihan layanan | Manual per pelanggan, dengan validasi dan pembacaan ulang hasil pada router; penghentian layanan otomatis dan tindakan massal ditunda |
| Basis aplikasi | Kode sumber NusaCore aktual; modul fondasi tidak dibuat ulang |
| Basis data | PostgreSQL, satu basis data dan skema bersama dengan isolasi `operator_id` |
| Arsitektur | DDD-lite modular monolith, satu aplikasi Laravel, tanpa layanan bisnis terpisah (microservices) |
| Perutean | Rute bernama Ziggy konvensional; tanpa Wayfinder |
| Laravel Boost | Tidak digunakan |

Dokumen ini menggantikan draf ringkas sebelumnya dan menyederhanakan cetak biru NusaNet lama yang dijalankan di server sendiri serta terlalu luas. **Revisi v1.1 memasukkan Local Connector ke dalam MVP dan menetapkannya sebagai jalur pengujian jaringan pertama. Revisi v1.2 mempertahankan keputusan tersebut dan menambahkan kerangka kerja Codex dengan banyak file.** Cetak biru lama tetap dapat dibaca sebagai referensi jangka panjang, tetapi tidak menjadi cakupan MVP aktif.

---

# 1. Tujuan, otoritas, dan cara penggunaan

## 1.1 Tujuan

Dokumen ini menjadi pegangan bersama bagi pengembang, pemeriksa, Codex, dan pemilik produk ketika membangun NusaNet Cloud dari kode sumber NusaCore. Dokumen menentukan:

- batas produk MVP;
- pembagian aktor platform dan tenant;
- modul yang diwarisi, diadaptasi, dan dibuat baru;
- kontrak pengelolaan banyak tenant dan isolasi data;
- model penagihan sederhana;
- integrasi MikroTik RouterOS 6 dan 7;
- keselamatan operasi jaringan;
- urutan implementasi dan kriteria penyelesaian.

## 1.2 Urutan otoritas

Jika terdapat konflik, gunakan urutan berikut:

1. keputusan eksplisit pengguna yang paling baru;
2. dokumen `PROJECT-BLUEPRINT.md` ini;
3. implementasi aktual NusaCore pada salinan sumber yang disetujui;
4. dokumen implementasi NusaCore terbaru (`docsNusacore/implementation/` dan perubahan tambahan terbaru);
5. cetak biru NusaCore dan NusaNet lama sebagai latar belakang;
6. rencana tugas per bagian yang sudah disetujui.

Perbedaan antara kode sumber aktual dan dokumen lama dicatat sebagai **perbedaan implementasi**. Jangan mengubah kode sumber hanya agar terlihat sama dengan dokumen lama tanpa evaluasi dan persetujuan.

## 1.3 Bahasa ketetapan

- **WAJIB**: tidak boleh dilewati tanpa perubahan cetak biru/ADR yang disetujui.
- **DILARANG**: tidak boleh diterapkan dalam cakupan yang dinyatakan.
- **DISARANKAN**: bawaan yang boleh diganti dengan alasan dan bukti.
- **DITUNDA**: bukan cakupan MVP; jangan membuat kerangka kode yang tidak digunakan.

## 1.4 Cara kerja pengembangan

- Satu modul atau bagian fitur aktif pada satu waktu.
- Rancangan tampilan keseluruhan aplikasi diperiksa sebelum penulisan kode domain.
- Modul dianggap selesai hanya bila sisi server, UI/UX, izin akses, audit, pengisi data contoh lokal, panduan pengguna, pengujian terarah, dan laporan selesai.
- Perubahan arsitektur, pengelolaan banyak tenant, penagihan, atau operasi MikroTik memerlukan keputusan tertulis.
- Jangan memperluas cakupan karena sebuah pustaka atau paket menyediakan fitur tambahan.

---

# 2. Definisi produk dan target keberhasilan MVP

## 2.1 Posisi produk

**NusaNet Cloud** adalah aplikasi penagihan berbasis layanan cloud dan operasi jaringan ringan untuk operator RT/RW Net Indonesia. Nilai utamanya:

1. data pelanggan, paket, layanan, tagihan, dan pembayaran berada dalam satu aplikasi;
2. operator dapat melihat pemetaan layanan ke akun PPPoE MikroTik;
3. Admin Jaringan dapat melakukan penghentian/pemulihan layanan individual dengan audit dan verifikasi;
4. tenant tidak wajib membeli IP publik bila memakai Local Connector atau Secure Tunnel;
5. platform pusat dapat mengelola pendaftaran awal, kesehatan koneksi, dan dukungan tenant secara terkontrol.

## 2.2 Prinsip produk

```text
Penagihan adalah sumber keputusan kewajiban.
Layanan adalah sumber status bisnis pelanggan.
Jaringan hanya menerapkan keputusan yang diotorisasi.
MikroTik tetap mengendalikan autentikasi PPPoE dan trafik.
Gangguan NusaNet tidak boleh memutus pelanggan aktif secara massal.
```

## 2.3 Target pengguna

- operator RT/RW Net kecil hingga menengah;
- uji coba dapat mencakup sekitar 100–800 pelanggan per tenant;
- tenant dapat mempunyai satu atau beberapa router;
- router tenant dapat menggunakan campuran RouterOS 6 dan RouterOS 7.

Angka pelanggan adalah target pengujian, bukan jaminan kapasitas perangkat MikroTik tertentu.

## 2.4 Bukti keberhasilan MVP

MVP dianggap berhasil bila dapat membuktikan alur berikut:

1. Super Admin membuat tenant dan akun Owner.
2. Owner menyelesaikan aktivasi akun dan mengelola staf tenant.
3. Tenant membuat atau mengimpor pelanggan, paket, dan layanan.
4. Tenant membuat tagihan bulanan dan mencatat pembayaran manual tanpa duplikasi.
5. Tenant membuat profil koneksi **Local Connector**, memasangkan connector, dan mendaftarkan router RouterOS 6 atau 7.
6. Connector mengirim sinyal berkala dan NusaNet membaca akun PPPoE tanpa mengubah router.
7. Secure Tunnel dan Direct API-SSL dapat divalidasi sebagai mode koneksi alternatif.
8. Admin Jaringan memetakan akun PPPoE ke layanan pelanggan.
9. Penghentian/pemulihan layanan individual dapat dijalankan melalui connector, dibaca ulang, dan diaudit.
10. Data tenant A tidak dapat dibaca atau diubah oleh tenant B.
11. Pencadangan, email aktivasi, audit, proses aplikasi, dan kondisi NusaCore tetap berfungsi setelah adaptasi SaaS.

---

# 3. Aktor, organisasi, dan batas kewenangan

## 3.1 Aktor platform

### Super System

Super System adalah peran tertinggi seluruh NusaNet. Tanggung jawabnya:

- menjaga fondasi NusaCore dan arsitektur NusaNet;
- mengelola konfigurasi global kritis;
- mengelola Pencadangan dan Pemulihan platform;
- mengelola administrasi darurat;
- melihat seluruh kondisi, audit, dan konfigurasi sesuai kebutuhan sistem;
- menyetujui perubahan yang dapat memengaruhi seluruh tenant.

Super System tetap harus tercatat dalam audit. Peran ini tidak boleh melewati aturan integritas data, transaksi, atau keselamatan jaringan.

### Super Admin

Super Admin adalah operator internal NusaNet pusat, bukan anggota tenant. Tanggung jawabnya:

- pendaftaran awal dan aktivasi tenant;
- pengelolaan status layanan tenant;
- pemeriksaan dan penyiapan koneksi jaringan;
- pemantauan konektivitas tenant;
- dukungan operasional;
- pengiriman ulang aktivasi akun dan administrasi akun yang diizinkan;
- akses dukungan yang terkontrol ke tenant dengan alasan dan audit.

Super Admin tidak boleh secara diam-diam menjadi Owner tenant atau mengubah transaksi tenant di luar alur dukungan yang diotorisasi.

## 3.2 Aktor tenant

| Peran | Tanggung jawab utama | Batas utama |
|---|---|---|
| Owner | Profil operator, pengguna tenant, kebijakan penagihan, koneksi jaringan, laporan | Tidak dapat menjalankan pemulihan sistem platform |
| Admin | Pelanggan, paket, layanan, administrasi operasional | Tidak otomatis memiliki hak jaringan atau pembalikan pembayaran |
| Kasir | Tagihan, penerimaan pembayaran, kuitansi, laporan kas | Tidak mengubah router/PPPoE |
| Admin Jaringan | Profil koneksi, router, penemuan data, pemetaan, penghentian/pemulihan layanan | Tidak mengubah nominal tagihan/pembayaran |

Peran tenant MVP bersifat tetap. Peran tenant khusus dan penyusun izin akses ditunda agar adaptasi pengelolaan banyak tenant tidak mengubah fondasi RBAC lebih luas dari yang diperlukan.

## 3.3 Relasi platform–tenant–router

```text
SUPER SYSTEM
└── NusaNet Cloud dan seluruh fondasi
    ├── SUPER ADMIN NusaNet Pusat
    │   ├── pendaftaran awal tenant
    │   ├── penyiapan koneksi
    │   └── dukungan terkontrol
    │
    ├── TENANT A / Operator A
    │   ├── Owner, Admin, Kasir, Admin Jaringan
    │   ├── Pelanggan, layanan, tagihan, pembayaran
    │   ├── Profil Koneksi A
    │   └── MikroTik RouterOS 6 dan/atau 7
    │
    └── TENANT B / Operator B
        ├── data dan pengguna terpisah
        ├── Profil Koneksi B
        └── MikroTik RouterOS 6 dan/atau 7
```

RouterOS 6 dan 7 bukan jenis tenant. Versi RouterOS adalah atribut masing-masing router yang dimiliki atau dikelola oleh tenant.

---

# 4. Kondisi awal NusaCore dan sinkronisasi implementasi

## 4.1 Prinsip pewarisan

NusaNet Cloud dibangun dari kode sumber NusaCore aktual. Modul fondasi berikut **DIWARISI**, bukan dibuat ulang:

- Kerangka Aplikasi;
- Identitas;
- Pengelolaan Pengguna;
- Kontrol Akses;
- Pengaturan Global;
- Catatan Audit;
- Catatan Login;
- Impersonation;
- Daftar Modul;
- Kondisi Sistem;
- Media Inti;
- Tabel, tampilan tersimpan, penyaring, paginasi, ekspor;
- notifikasi dan preferensi antarmuka;
- Pencadangan dan Pemulihan;
- konfigurasi email dan aktivasi akun;
- perangkat bantu proses aplikasi, SSR, pekerja antrean, dan penjadwal.

## 4.2 Komponen UI yang diwarisi

Komponen aktual yang tersedia antara lain:

`NusaDataTable`, `NusaFormSheet`, `NusaConfirmDialog`, `NusaPageHeader`, `NusaStatCard`, `NusaPermissionGuard`, `NusaCommandPalette`, `NusaUserGuide`, `NusaActivityTimeline`, `NusaFormField`, `NusaStatusBadge`, `NusaEmptyState`, `NusaFilterToolbar`, `NusaPagination`, dan `NusaAvatar`.

NusaNet harus menggunakan komponen ini sebelum membuat komponen domain baru. Komponen baru hanya dibuat bila perilaku domain tidak dapat diwakili oleh komponen fondasi.

## 4.3 Klasifikasi perubahan

| Kategori | Contoh | Tindakan |
|---|---|---|
| Diwarisi tanpa perubahan | kerangka antarmuka, tema, tabel, audit, catatan login, media | Gunakan tanpa perancangan ulang |
| Diwarisi dan disesuaikan | Pengguna, RBAC, impersonation, Pengaturan Global | Tambahkan konteks operator tanpa merusak kontrak fondasi |
| Bagian baru NusaNet | Tenant, pelanggan, penagihan, jaringan, **Local Connector**, laporan | Dibangun sebagai modul domain/program pendamping baru |
| Ditunda | Gerbang pembayaran, portal pelanggan, pembaruan otomatis connector, penagihan mandiri saat terputus | Jangan dibuat pada MVP |

## 4.4 Temuan sinkronisasi kode sumber

Salinan NusaCore yang diperiksa memiliki 262 file PHP aplikasi, 79 file TypeScript/TSX, 15 migrasi, 22 pengisi data, dan dokumentasi tugas hingga TASK-034. Temuan yang harus diselesaikan pada bagian fitur awal:

1. `nusacore.json` masih menyatakan `schema_version: 13`, sedangkan kode sumber memuat 15 migrasi. Metadata versi dan pemeriksaan kompatibilitas harus diselaraskan setelah migrasi baru diterima.
2. Implementasi aktivasi email dan pengaturan email tersedia, tetapi TASK-034 baru memiliki PLAN dan belum memiliki REPORT/penutupan pemeriksaan penerimaan pada paket.
3. Beberapa dokumentasi autentikasi lama masih menyatakan verifikasi email belum aktif; dokumentasi harus diperbarui mengikuti kode sumber aktual.
4. Direktori `tests/` tidak disertakan dalam ZIP, walaupun dokumentasi tugas menyimpan bukti pengujian historis. Kode sumber pengujian harus dimasukkan kembali atau dipulihkan dari repositori sebelum pengembangan domain dimulai.
5. Paket tidak menyertakan `.git`; commit/tag sumber tidak dapat diverifikasi dari ZIP. Repositori asal dan commit dasar harus dicatat saat penyiapan awal proyek NusaNet.

## 4.5 Aturan sinkronisasi

- Jangan menyalin `.env`, APP_KEY, kredensial, basis data, media privat, cache, sesi, atau cadangan NusaCore sumber.
- Gunakan repositori dan lingkungan baru untuk NusaNet.
- Catat commit/tag NusaCore yang menjadi dasar.
- Setelah kode sumber pengujian tersedia, jalankan pengujian kondisi awal sebelum adaptasi pengelolaan banyak tenant.
- Setiap perubahan fondasi diberi label `NUSACORE-DELTA`; setiap perubahan domain diberi label `NUSANET-DOMAIN`.

---

# 5. Arsitektur dan batasan teknologi

## 5.1 Teknologi aktual

| Area | Kondisi awal |
|---|---|
| Sisi server | Laravel 13, PHP 8.4 |
| Web | Inertia 3, React 19, TypeScript |
| Gaya tampilan | Tailwind CSS 4, komponen Radix/shadcn-style, Sonner |
| Perutean | rute bernama Ziggy konvensional |
| Basis data | PostgreSQL |
| Pengenal | ULID untuk entitas aplikasi |
| Autentikasi | Sesi Laravel/Fortify untuk Web; Sanctum untuk API yang diizinkan |
| RBAC platform | Spatie Laravel Permission |
| Audit | Spatie Activitylog + struktur audit NusaCore |
| Media | Spatie Media Library pada penyimpanan privat |
| SSR | Proses Node untuk SSR Inertia |
| Antrean | Antrean berbasis basis data sebagai kondisi awal; Redis opsional setelah kebutuhan terukur |
| Penerapan | Server/VPS langsung tanpa kewajiban Docker |

## 5.2 Bentuk arsitektur

```text
Presentasi
    ↓
Action / Query / DTO Aplikasi
    ↓
Aturan / Kontrak Domain
    ↑
Adapter Infrastruktur / Penyimpanan
```

Aplikasi cloud tetap satu Laravel modular monolith dan satu PostgreSQL. **Local Connector adalah program pendamping milik tenant**, bukan layanan bisnis terpisah (microservice) dan bukan sumber kebenaran penagihan. Kode sumber connector boleh berada dalam repositori yang sama agar kontrak/protokol terversi bersama, tetapi dirilis sebagai berkas program/layanan sistem terpisah. Infrastruktur tunnel/VPN tetap dapat berjalan sebagai komponen jaringan terpisah.

## 5.3 Konvensi modul

```text
app/Modules/NusaNet/<Module>/
├── Application/
│   ├── Actions/
│   ├── Queries/
│   └── DTOs/
├── Domain/
│   ├── Rules/
│   └── Contracts/
├── Infrastructure/
│   ├── Persistence/
│   └── Integrations/
├── Http/
│   ├── Web/
│   ├── Requests/
│   └── Resources/
├── Policies/
├── Providers/
├── database/
│   ├── migrations/
│   ├── factories/
│   └── seeders/
├── Routes/
├── Tests/
└── module.php
```

Folder dibuat hanya ketika dipakai. Hindari kerangka kosong yang tidak digunakan.

## 5.4 Larangan teknis

- Laravel Boost dan Wayfinder.
- Layanan bisnis terpisah (microservices) pada MVP.
- REST RouterOS sebagai adapter utama karena target mencakup RouterOS 6.
- Menyimpan saldo finansial di Redis.
- Perintah RouterOS arbitrer dari UI.
- Menulis ke router produksi melalui pengujian otomatis.
- Mengandalkan pembatasan pada antarmuka sebagai otorisasi.
- Penulisan langsung lintas modul tanpa kontrak aplikasi.

---

# 6. Pengelolaan banyak tenant, konteks operator, dan isolasi data

## 6.1 Model pengelolaan banyak tenant

MVP menggunakan:

```text
Satu aplikasi
Satu basis data PostgreSQL
Satu skema
Banyak operator/tenant
Isolasi melalui operator_id + Policy + pembatasan kueri + batasan data
```

Basis data per tenant dan paket pengelolaan banyak tenant berat tidak digunakan pada MVP.

## 6.2 Identitas dan keanggotaan

- `users` tetap menjadi identitas global NusaCore.
- `super-system` dan `super-admin` tetap peran platform global.
- Akses tenant disimpan pada `operator_memberships`.
- Satu pengguna dapat mempunyai keanggotaan ke lebih dari satu operator bila diperlukan.
- Permintaan tenant harus mempunyai `current_operator_id` yang valid terhadap keanggotaan aktif.
- Peran tenant MVP disimpan sebagai `role_key`: `owner`, `admin`, `cashier`, `network-admin`.

Struktur minimum:

```text
operators
operator_memberships
operator_settings
```

`operator_memberships` memiliki batasan unik `(operator_id, user_id)`. Satu operator wajib mempunyai minimal satu Owner aktif.

## 6.3 Konteks operator

Middleware konteks operator wajib:

1. memastikan pengguna aktif dan terverifikasi bila diwajibkan;
2. memastikan operator aktif;
3. memastikan pengguna memiliki keanggotaan aktif atau sesi dukungan yang valid;
4. menyimpan konteks operator pada lingkup permintaan/aplikasi;
5. menolak ID operator dari masukan antarmuka yang tidak sesuai konteks.

## 6.4 Isolasi berlapis

Setiap entitas tenant wajib memiliki `operator_id` secara langsung, termasuk tabel yang secara teoritis dapat diturunkan melalui relasi. Ini memperjelas kueri, audit, batasan data, dan pemulihan.

Isolasi tidak boleh hanya berupa pembatasan global Eloquent. Gunakan kombinasi:

- middleware konteks operator;
- Policy/Gate;
- Action/Query yang menerima konteks operator;
- pembatasan kueri eksplisit;
- batasan unik/kunci asing gabungan sesuai kebutuhan;
- pengujian fitur untuk menolak akses tanpa izin lintas tenant;
- audit yang selalu menyimpan ID operator.

## 6.5 Akses dukungan yang terkontrol

Super Admin tidak mendapat akses diam-diam ke seluruh data tenant. Dukungan dilakukan melalui mekanisme impersonation/sesi dukungan NusaCore yang diadaptasi:

- alasan wajib;
- tenant target wajib;
- target pengguna tenant aktif;
- durasi terbatas;
- banner terlihat;
- pelaku asli dan efektif dicatat;
- operasi keamanan tertentu dilarang selama impersonation;
- sesi dapat dihentikan paksa.

Super System dapat melakukan dukungan darurat sesuai izin akses, tetapi audit tetap wajib.

---

# 7. Peta modul dan kepemilikan

## 7.1 Modul sistem yang diwarisi

```text
app/Modules/System/
├── Identity
├── UserManagement
├── AccessControl
├── GlobalSettings
├── AuditLog
├── LoginLog
├── Impersonation
├── ModuleRegistry
└── SystemHealth
```

Fitur Pencadangan dan Pemulihan serta Pengaturan Email tetap berada di bawah Pengaturan Global sesuai implementasi NusaCore aktual.

## 7.2 Modul baru NusaNet

```text
app/Modules/NusaNet/
├── OperatorManagement
├── CustomerManagement
├── Billing
├── Network
└── Reports
```

### OperatorManagement

Memiliki `operators`, keanggotaan, pengaturan operator, pendaftaran awal, siklus hidup, dan konteks operator.

### CustomerManagement

Memiliki pelanggan, lokasi layanan, paket, langganan/layanan, dan impor/ekspor.

### Billing — Penagihan

Memiliki tagihan, rincian tagihan, pembayaran, kuitansi, perhitungan jatuh tempo/masa tenggang, dan laporan penagihan.

### Network — Jaringan

Memiliki profil koneksi, pendaftaran/pemasangan/sinyal berkala connector, router, referensi kredensial, pemetaan akun PPPoE, pengamatan, tugas jaringan, dan adapter jalur koneksi.

### Reports — Laporan

Menyediakan model baca/dasbor tanpa menjadi sumber kebenaran transaksi.

## 7.3 Aturan dependensi

```text
OperatorManagement → menyediakan konteks operator
CustomerManagement → memakai konteks operator
Billing → membaca salinan data layanan saat transaksi, tidak menulis router
Network → membaca keputusan layanan yang telah diotorisasi, tidak mengubah tagihan
Reports → membaca seluruh domain melalui kueri/model baca
```

Penagihan tidak memanggil RouterOS. Jaringan tidak menentukan apakah utang pelanggan sah. Pengatur alur UI tidak menjadi sumber kebenaran baru.

---

# 8. Model data inti dan aturan yang selalu harus terpenuhi

## 8.1 Entitas minimum

| Tabel | Kolom penting |
|---|---|
| `operators` | id, code, name, status, timezone, activated_at |
| `operator_memberships` | id, operator_id, user_id, role_key, status |
| `operator_settings` | id, operator_id, key, type, value, updated_by |
| `customers` | id, operator_id, customer_number, name, phone, status |
| `service_locations` | id, operator_id, customer_id, address, notes |
| `internet_packages` | id, operator_id, code, name, speed_label, monthly_price, active |
| `subscriptions` | id, operator_id, customer_id, location_id, package_id, status, billing_start_at |
| `invoices` | id, operator_id, subscription_id, number, period, due_at, total, outstanding, status |
| `invoice_items` | id, operator_id, invoice_id, description, quantity, unit_amount, total_amount |
| `payments` | id, operator_id, invoice_id, receipt_number, method, amount, paid_at, status |
| `network_connections` | id, operator_id, name, mode, status, is_default, approved_by |
| `connectors` | id, operator_id, network_connection_id, name, installation_id, platform, version, public_key_fingerprint, status, paired_at, last_seen_at, revoked_at |
| `connector_pairing_tokens` | id, operator_id, network_connection_id, token_hash, expires_at, used_at, issued_by |
| `routers` | id, operator_id, network_connection_id, connector_id nullable, identity, model, routeros_version, status |
| `router_credentials` | id, operator_id, router_id, storage_mode, encrypted_payload nullable, connector_secret_ref nullable, rotated_at |
| `network_accounts` | id, operator_id, subscription_id, router_id, ppp_username, profile, managed_status |
| `network_jobs` | id, operator_id, network_connection_id, connector_id nullable, router_id, account_id, type, status, idempotency_key, lease_id nullable, leased_until nullable, requested_by |
| `network_observations` | id, operator_id, router_id, account_id, observed_at, enabled, profile, session_state, quality |

## 8.2 Uang dan waktu

- Seluruh nominal MVP menggunakan IDR.
- Simpan uang sebagai bilangan bulat rupiah (`bigint`) atau desimal yang tidak memakai float.
- Penanda waktu disimpan UTC dan ditampilkan menggunakan zona waktu operator.
- Nomor tagihan dan kuitansi unik dalam cakupan operator.

## 8.3 Aturan wajib yang selalu harus terpenuhi

1. Data tenant tidak boleh silang operator.
2. Satu pengguna tidak boleh memiliki keanggotaan ganda pada operator yang sama.
3. Satu operator wajib memiliki minimal satu Owner aktif.
4. Tagihan yang telah diterbitkan tidak diubah diam-diam; koreksi memakai pembatalan/penerbitan ulang atau penyesuaian yang berjejak.
5. Satu penerimaan uang tidak dicatat dua kali.
6. Pembayaran terkonfirmasi tidak dihapus; koreksi melalui pembalikan transaksi/pembatalan terotorisasi bila fitur tersedia.
7. Pembayaran tidak dianggap gagal hanya karena router tidak dapat dipulihkan.
8. Satu router aktif hanya dimiliki/dikelola oleh satu operator dalam NusaNet.
9. Satu router hanya memakai satu profil koneksi aktif pada satu waktu.
10. Satu connector hanya terikat pada satu operator dan satu profil koneksi; connector pada suatu profil dapat diganti melalui pencabutan akses dan pemasangan yang diotorisasi.
11. Connector hanya boleh mengambil tugas latar milik operator dan profil koneksi yang sama.
12. Pada mode Local Connector, kredensial router tidak meninggalkan host connector; cloud hanya menyimpan referensi/sidik digital.
13. Connector terputus menahan tugas latar sebagai tertunda dan tidak boleh menghasilkan keberhasilan palsu.
14. Satu akun PPPoE yang dikelola diidentifikasi oleh `(router_id, ppp_username)`, bukan `.id` RouterOS.
15. Hanya pemetaan PPPoE yang telah disetujui menjadi `MANAGED` yang boleh ditulis.
16. Router tidak terjangkau berarti keadaan observasi `UNKNOWN`, bukan pelanggan `OFFLINE`.
17. Penghentian/pemulihan layanan harus memakai target router dan nama pengguna yang tepat serta pembacaan ulang hasil pada router.
18. Tugas jaringan lama tidak boleh mengalahkan keputusan terbaru.
19. Pencadangan/pemulihan platform tidak boleh menjadi alat pemulihan satu tenant secara sembarang.

## 8.4 Penghapusan logis

Dapat dipertimbangkan untuk:

- operator;
- pelanggan;
- paket;
- pengguna/keanggotaan tertentu.

Jangan menghapus secara logis fakta transaksi sah seperti:

- tagihan yang telah diterbitkan;
- pembayaran terkonfirmasi;
- catatan audit;
- catatan operasi jaringan.

Gunakan status, pembatalan, pembalikan transaksi, atau kebijakan pengarsipan.

---

# 9. Pendaftaran awal operator dan siklus hidup akun

## 9.1 Siklus hidup operator

```text
DRAFT → PENDING_ACTIVATION → ACTIVE → SUSPENDED → CLOSED
```

- `DRAFT`: data operator dibuat oleh Super Admin.
- `PENDING_ACTIVATION`: Owner sudah dibuat tetapi pendaftaran awal belum selesai.
- `ACTIVE`: tenant dapat menggunakan layanan.
- `SUSPENDED`: akses tenant dibatasi karena administrasi platform; tindakan ini tidak otomatis memutus pelanggan MikroTik.
- `CLOSED`: tenant ditutup melalui prosedur ekspor dan retensi.

## 9.2 Alur pendaftaran awal

1. Super Admin membuat operator.
2. Super Admin membuat atau menghubungkan akun Owner.
3. Jika aktivasi email aktif, NusaCore mengirim tautan aktivasi.
4. Owner login dan melengkapi profil operator.
5. Owner/Admin mengundang staf tenant.
6. Owner membuat paket dan mengimpor pelanggan.
7. Owner/Admin Jaringan mengajukan profil koneksi.
8. Super Admin melakukan pemeriksaan/penyiapan.
9. Tenant memulai penemuan data tanpa perubahan dan pemetaan.

Tidak ada pendaftaran mandiri terbuka pada MVP.

## 9.3 Aktivasi email

Gunakan implementasi NusaCore aktual:

- SMTP atau MailHog;
- URL bertanda tangan dengan masa berlaku;
- pengiriman ulang yang dibatasi;
- `email_verification_required` per pengguna;
- akun yang sudah ada tidak dikunci massal saat opsi diaktifkan;
- perubahan email dapat meminta verifikasi ulang;
- token API dan impersonation mengikuti status verifikasi.

Konfigurasi email adalah pengaturan platform. Tenant tidak menyimpan kredensial SMTP masing-masing pada MVP.

---

# 10. Pelanggan, paket, dan layanan

## 10.1 Pelanggan

Data minimum:

- nomor pelanggan;
- nama;
- nomor telepon;
- alamat atau lokasi layanan;
- catatan;
- status.

Satu pelanggan dapat mempunyai beberapa lokasi dan beberapa langganan. UI MVP boleh memudahkan kasus satu pelanggan–satu layanan, tetapi model data tidak boleh mengunci relasi satu ke satu.

## 10.2 Paket

Data minimum:

- kode paket;
- nama paket;
- label kecepatan;
- harga bulanan;
- status aktif;
- deskripsi.

NusaNet tidak menjanjikan kualitas layanan (QoS) hanya berdasarkan label paket. Profil PPP dan konfigurasi jaringan tenant tetap harus diperiksa.

## 10.3 Langganan/layanan

Status:

```text
PENDING
ACTIVE
SUSPENDED
TERMINATED
```

Langganan memiliki salinan harga saat penagihan dan dapat memiliki satu pemetaan akun jaringan aktif. Pembuatan PPP secret baru dari NusaNet ditunda; tenant membuat akun melalui Winbox lalu melakukan penemuan data/pemetaan.

## 10.4 Impor

Impor CSV pelanggan harus:

- memakai format contoh resmi;
- menampilkan pratinjau;
- memvalidasi nomor pelanggan, telepon, paket, dan duplikasi;
- tidak membuat pemetaan router otomatis;
- menyediakan hasil per baris;
- dapat diulang tanpa menduplikasi data yang sama berdasarkan kunci yang disepakati.

---

# 11. Penagihan dan pembayaran

## 11.1 Model penagihan MVP

MVP hanya mendukung siklus bulanan tetap per operator.

Pengaturan Operator menentukan:

- tanggal penerbitan tagihan;
- tanggal jatuh tempo;
- masa tenggang;
- awalan nomor tagihan;
- awalan kuitansi;
- informasi bagian bawah tagihan.

Penagihan mengikuti tanggal mulai berlangganan, hak layanan prabayar, prorata otomatis, pajak kompleks, diskon kompleks, dan banyak mata uang ditunda.

## 11.2 Tagihan

Status:

```text
DRAFT
UNPAID
PARTIAL
PAID
VOID
```

`OVERDUE` adalah atribut turunan ketika `due_at < now` dan `outstanding > 0`, bukan status yang menggantikan `UNPAID/PARTIAL`.

Aturan:

- tagihan bulanan memiliki kunci kewajiban tagihan unik agar percobaan ulang tidak membuat duplikat;
- harga, periode, dan item disalin sebagai data tetap saat tagihan diterbitkan;
- tagihan berstatus PAID tidak dapat diubah menjadi status UNPAID tanpa pembalikan transaksi terotorisasi;
- pembatalan memerlukan alasan dan audit;
- tagihan tidak dihapus permanen.

## 11.3 Pembayaran

Metode MVP:

- tunai;
- transfer manual;
- metode manual lain yang dikonfigurasi terbatas.

Kontrak sederhana:

- satu pembayaran terkait ke satu tagihan;
- satu tagihan boleh mempunyai beberapa pembayaran;
- pembayaran tidak boleh melebihi sisa tagihan pada MVP;
- tidak ada saldo kredit pelanggan;
- tidak ada alokasi satu pembayaran ke banyak tagihan;
- tidak ada rekonsiliasi bank otomatis;
- tidak ada panggilan balik gerbang pembayaran;
- bukti transfer dapat disimpan sebagai media privat bila dibutuhkan.

Status pembayaran:

```text
CONFIRMED
VOIDED
```

Pencatatan pembayaran wajib transaksional dengan pembaruan sisa tagihan dan audit.

## 11.4 Hubungan pembayaran dan jaringan

Pada MVP:

- pembayaran tidak otomatis menjalankan pemulihan;
- UI dapat menunjukkan bahwa pelanggan sudah layak dipulihkan;
- Admin Jaringan atau aktor berwenang menjalankan pemulihan manual;
- kegagalan pemulihan tidak membatalkan pembayaran;
- tugas jaringan harus membaca kondisi tagihan terbaru sebelum eksekusi.

---

# 12. Profil Koneksi Jaringan dan pilihan tenant

## 12.1 Konsep

Pilihan koneksi bukan sekadar satu daftar pilihan Pengaturan Global. Buat entitas `network_connections` milik operator.

Tenant dapat memiliki beberapa profil koneksi, misalnya pusat dan cabang. Satu router hanya terikat pada satu profil koneksi aktif. Untuk uji coba pertama, tenant menggunakan **Local Connector**; Secure Tunnel dan Direct API-SSL tetap tersedia sebagai mode alternatif dalam MVP.

## 12.2 Mode MVP

### Local Connector — mode uji coba pertama

Local Connector termasuk cakupan MVP dan menjadi jalur pertama untuk pengujian integrasi RouterOS 6/7.

Karakteristik:

- connector berjalan sebagai layanan/daemon pada host yang dapat menjangkau router tenant;
- connector membuat koneksi **keluar HTTPS melalui port 443** ke NusaNet Cloud; tenant tidak memerlukan IP publik dan tidak membuka API router ke internet;
- satu connector dapat menangani beberapa router selama seluruh router dapat dijangkau dari jaringan host connector;
- tenant tidak wajib membeli komputer baru bila sudah memiliki PC/server/VM yang stabil dan selalu aktif;
- kredensial RouterOS disimpan terenkripsi secara lokal dan tidak dikirim ke cloud;
- connector hanya menjalankan operasi dalam daftar izin yang diterbitkan oleh modul Network (Jaringan);
- setiap penulisan wajib diawali validasi, diikuti pembacaan ulang hasil pada router, dan mengembalikan hasil yang disamarkan untuk melindungi data rahasia;
- connector terputus tidak memutus pelanggan aktif; tugas latar tetap `PENDING_CONNECTION` sampai koneksi pulih dan kondisi terbaru divalidasi ulang.

Cakupan connector MVP:

1. berkas program/layanan sistem dengan identitas instalasi unik;
2. pemasangan memakai token sekali pakai dan kedaluwarsa;
3. sinyal berkala, versi, platform, dan kondisi minimum;
4. pengambilan/peminjaman tugas melalui HTTPS, konfirmasi penerimaan, percobaan ulang terbatas, dan kunci pencegah efek ganda;
5. klien API asli RouterOS untuk RouterOS 6 dan 7;
6. penyimpanan data rahasia lokal terenkripsi;
7. daftar perintah yang diizinkan: `inspect` (periksa perangkat), baca daftar profile/secret/active, aktifkan/nonaktifkan akun secret per pelanggan, akhiri sesi dengan target tepat;
8. catatan lokal teredaksi dan ekspor diagnostik terbatas;
9. pembaruan manual terkontrol serta versi minimum yang kompatibel dan ditetapkan server.

Yang **ditunda dari connector**, bukan connector-nya:

- pembaruan otomatis tanpa pengawasan;
- penagihan mandiri atau keputusan penghentian layanan ketika cloud tidak tersedia;
- dukungan vendor selain MikroTik;
- administrasi web lokal yang kompleks;
- penyimpanan lokal dan penerusan transaksi keuangan.

Implementasi connector disarankan berbentuk satu berkas program yang mudah dijalankan sebagai Windows Service dan Linux `systemd`. Bahasa pemrograman dan lingkungan eksekusi akhir dikunci pada tugas penjajakan teknis connector; Go menjadi kandidat utama karena distribusi satu berkas program, tetapi keputusan tidak boleh mengubah kontrak protokol.

### Secure Tunnel — mode alternatif

Karakteristik:

- tenant tidak memerlukan IP publik;
- tenant tidak memerlukan komputer connector;
- MikroTik membuka tunnel keluar ke gateway NusaNet;
- API router hanya dapat diakses melalui jaringan manajemen tunnel;
- cocok untuk tenant di balik NAT/CGNAT.

Protokol tunnel dan implementasi gateway harus ditetapkan melalui pemeriksaan kompatibilitas RouterOS 6/7. Kandidat awal dapat diuji menggunakan SSTP atau teknologi lain yang tersedia pada kedua keluarga versi. Jangan menjanjikan protokol tertentu sebelum matriks pengujian laboratorium lulus.

### Direct API-SSL — mode alternatif

Karakteristik:

- tidak memerlukan komputer connector;
- tenant menyediakan IP publik/FQDN yang dapat dijangkau;
- `api-ssl` RouterOS digunakan dengan sertifikat/TLS yang tervalidasi;
- firewall membatasi sumber hanya dari NusaNet;
- kredensial router disimpan terenkripsi di cloud.

## 12.3 Alur konfigurasi Local Connector

```text
Tenant memilih Local Connector
→ membuat profil koneksi dan mengajukan aktivasi
→ PENDING_REVIEW
→ Super Admin menyetujui profil
→ sistem menerbitkan token pemasangan sekali pakai
→ tenant mengunduh/menjalankan connector
→ connector membuat kunci instalasi dan melakukan pemasangan melalui koneksi keluar
→ PAIRING / VERIFYING
→ tenant menambahkan router lokal
→ pemeriksaan kemampuan tanpa perubahan
→ ACTIVE atau DEGRADED
```

Status profil koneksi minimum:

```text
DRAFT
PENDING_REVIEW
PROVISIONING
PAIRING
VERIFYING
ACTIVE
DEGRADED
OFFLINE
DISABLED
```

Status connector minimum:

```text
UNPAIRED
ONLINE
STALE
OFFLINE
REVOKED
INCOMPATIBLE_VERSION
```

## 12.4 Alur konfigurasi mode lain

Secure Tunnel dan Direct API-SSL tetap mengikuti alur:

```text
Tenant memilih mode dan mengisi persyaratan
→ PENDING_REVIEW
→ Super Admin memeriksa/menyiapkan
→ uji pembacaan data dan identitas tanpa perubahan
→ VERIFYING
→ ACTIVE atau DEGRADED
```

## 12.5 Izin akses

Tenant:

- Owner dapat membuat, mengubah draf, mengajukan, mengunduh connector, dan meminta token pemasangan.
- Admin Jaringan dapat memasangkan connector, menambah router, menjalankan tes, dan melihat diagnostik sesuai izin.
- Admin dapat melihat bila diberi izin akses.
- Kasir tidak mengakses konfigurasi jaringan atau connector.

Platform:

- Super Admin dapat memeriksa, menyiapkan, menerbitkan/mencabut token pemasangan, melihat sinyal berkala/versi, memverifikasi, mengaktifkan, dan menonaktifkan koneksi.
- Super System mempunyai seluruh hak termasuk administrasi darurat dan mencabut akses seluruh instalasi bermasalah.

## 12.6 Kontrak komunikasi connector

Cloud dan connector menggunakan kontrak versi yang eksplisit. Kondisi awal MVP:

```text
Connector → Cloud: pasangkan, sinyal berkala, pinjam tugas, konfirmasi penerimaan, kirim hasil
Cloud → Connector: konfigurasi minimum connector, daftar tugas yang dipinjamkan dan diizinkan, versi minimum yang kompatibel
Connector → Router: API asli RouterOS pada jaringan tenant
```

Aturan wajib:

- semua komunikasi cloud menggunakan TLS;
- token pemasangan tidak disimpan sebagai teks biasa tanpa enkripsi dan hanya dapat digunakan sekali;
- kredensial connector dapat dicabut tanpa mengubah pengguna tenant;
- peminjaman tugas memiliki batas waktu (TTL); tugas latar yang masa peminjamannya habis dapat diambil ulang secara aman;
- pengiriman ganda menghasilkan satu dampak bisnis melalui kunci pencegah efek ganda dan pembacaan ulang hasil pada router;
- data kiriman tidak membawa kata sandi PPP atau perintah RouterOS bebas;
- connector menolak operator, profil, router, jenis perintah, atau versi protokol yang tidak sesuai;
- cloud tidak menganggap sinyal berkala sebagai bukti bahwa router sehat; pemeriksaan kemampuan/pembacaan ulang hasil tetap diperlukan.

## 12.7 Migrasi mode

Mode koneksi aktif tidak diubah langsung. Tenant membuat permintaan migrasi:

```text
koneksi lama ACTIVE
→ koneksi baru PROVISIONING/PAIRING
→ pengujian tanpa perubahan
→ pindahkan router secara terkontrol
→ koneksi baru ACTIVE
→ selesaikan tugas latar lama atau gantikan dengan keputusan baru
→ cabut akses kredensial/pemasangan lama
→ koneksi lama DISABLED
```

---

# 13. Integrasi MikroTik RouterOS 6 dan 7

## 13.1 Cakupan

MVP mendukung MikroTik dengan PPPoE lokal melalui:

- `/ppp/secret`;
- `/ppp/profile`;
- `/ppp/active`;
- pembacaan identitas, versi, dan sumber daya tanpa perubahan.

Hotspot, FreeRADIUS, OLT/ONT, banyak vendor, pembuatan Simple Queue secara massal, pengelolaan firewall, eksekusi skrip, penjadwal RouterOS, dan terminal arbitrer tidak termasuk MVP.

## 13.2 Adapter

Gunakan API asli RouterOS sebagai kontrak bersama RouterOS 6 dan 7. REST API RouterOS 7 tidak menjadi adapter utama. Domain Jaringan tidak mengetahui jalur koneksi aktual.

```text
RouterAccessGateway
├── inspectRouter
├── listPppProfiles
├── listPppSecrets
├── inspectPppAccount
├── listActiveSessions
├── disableAccount
├── enableAccount
└── terminateExactSession

Implementasi jalur koneksi
├── LocalConnectorGateway   → protokol tugas cloud → connector → RouterOS API
├── SecureTunnelGateway     → cloud → IP tunnel → RouterOS API
└── DirectApiSslGateway     → cloud → alamat akses publik → API-SSL
```

Pada Local Connector, API asli RouterOS dijalankan di host connector dan kredensial tetap lokal. Mode langsung wajib memakai API-SSL. Pada Secure Tunnel, API-SSL tetap direkomendasikan; pilihan cadangan API non-TLS hanya dapat dipertimbangkan di dalam tunnel terenkripsi, dibatasi antarmuka/alamat, dan memerlukan keputusan keamanan eksplisit.

## 13.3 Pemeriksaan kemampuan

Saat router didaftarkan, sistem melakukan pemeriksaan kemampuan hanya baca:

- identitas;
- versi RouterOS;
- model/arsitektur;
- lama perangkat menyala;
- dukungan `/ppp/secret`;
- dukungan `/ppp/profile`;
- dukungan `/ppp/active`;
- izin akses pengguna integrasi;
- sinyal berkala/versi connector dan keterjangkauan router, atau keterjangkauan TLS/sertifikat/tunnel sesuai mode;
- waktu pengamatan.

Status dukungan:

```text
UNTESTED
SUPPORTED
LIMITED
UNREACHABLE
UNSUPPORTED
```

Jangan menyatakan semua RouterOS 6 atau semua RouterOS 7 didukung tanpa catatan kompatibilitas untuk versi yang tepat.

## 13.4 Kepemilikan yang dikelola

Alur pemetaan:

```text
DISCOVERED → MATCHED → APPROVED → MANAGED
             ├→ UNMATCHED
             ├→ CONFLICT
             └→ RELEASED
```

- Penemuan data tidak mengubah router.
- Pencocokan memakai `router_id + ppp_username` dan bukti pelanggan.
- `.id` RouterOS hanya pengenal hasil pengamatan sementara.
- Kata sandi PPP tidak ditampilkan atau diekspor.
- Hanya kolom yang diadopsi yang boleh dikelola.
- Akun tidak terkait tetap tidak disentuh.

## 13.5 Operasi yang diizinkan

| Operasi | MVP |
|---|---|
| Baca identitas/versi | Ya |
| Baca profile/secret/active | Ya |
| Pemetaan akun | Ya |
| Aktifkan akun secret per pelanggan | Ya |
| Nonaktifkan akun secret per pelanggan | Ya |
| Akhiri sesi aktif dengan target tepat | Ya |
| Buat akun secret | Ditunda |
| Hapus akun secret | Dilarang pada MVP |
| Ubah kata sandi PPP | Ditunda |
| Ubah firewall/antrean/skrip | Dilarang |
| Penghentian layanan massal | Ditunda |
| Penghentian layanan otomatis | Ditunda |

---

# 14. Keselamatan operasi jaringan dan alur kerja

## 14.1 Tugas jaringan

Status minimum:

```text
PENDING
VALIDATING
RUNNING
VERIFYING
SUCCEEDED
PENDING_CONNECTION
FAILED
CANCELLED
SUPERSEDED
```

Setiap tugas latar menyimpan:

- operator;
- profil koneksi dan connector/jalur koneksi yang dipilih;
- router;
- akun jaringan;
- jenis operasi;
- kunci pencegah efek ganda;
- pelaku;
- alasan;
- salinan keputusan;
- status dan penanda waktu;
- hasil disamarkan untuk melindungi data rahasia;
- kondisi teramati sebelum/sesudah tindakan.

## 14.2 Penghentian layanan manual

```text
Admin Jaringan membuka layanan
→ sistem menampilkan pelanggan, tagihan, router, nama pengguna, kondisi koneksi
→ pelaku mengisi alasan dan konfirmasi
→ tugas latar dibuat
→ validasi operator/akun/pemetaan terbaru
→ baca keadaan router
→ nonaktifkan akun PPP secret dengan target tepat
→ akhiri sesi dengan target tepat bila diperlukan
→ pembacaan ulang hasil pada router
→ SUCCEEDED atau PENDING_CONNECTION/FAILED
```

Penghentian layanan tidak boleh dijalankan bila:

- pemetaan tidak MANAGED;
- router/akun ambigu;
- profil koneksi tidak aktif;
- operator tidak cocok;
- tugas latar lebih baru sudah ada;
- izin akses pelaku dicabut;
- sistem dalam penghentian sementara darurat.

## 14.3 Pemulihan manual

```text
Pembayaran/otorisasi bisnis tersedia
→ pelaku meminta pemulihan
→ sistem memeriksa seluruh penahanan dan status terbaru
→ aktifkan akun PPP secret dengan target tepat
→ baca ulang aktif/profil
→ SUCCEEDED
```

`SUCCEEDED` berarti akun secret aktif sesuai target. Pelanggan belum tentu ONLINE karena perangkat pelanggan atau jalur fisik dapat mati.

## 14.4 Percobaan ulang dan keadaan ambigu

- Batas waktu habis setelah penulisan wajib diikuti pembacaan ulang hasil pada router sebelum percobaan ulang.
- Jangan melakukan pengulangan tanpa mengetahui hasil sebelumnya.
- Connector/router/tunnel tidak terjangkau menghasilkan `PENDING_CONNECTION` atau hasil pengamatan `UNKNOWN`.
- Tugas latar lama harus `SUPERSEDED` bila keputusan lebih baru tersedia.
- Pembayaran yang masuk ketika penghentian layanan berjalan harus menghasilkan evaluasi ulang; keadaan terbaru menang.
- Jangan menahan transaksi basis data selama panggilan jaringan.
- Connector yang terhubung kembali wajib mengambil keputusan/tugas latar terbaru; masa peminjaman lama yang kedaluwarsa tidak boleh menang.

## 14.5 Penghentian sementara darurat

Super System atau Super Admin berizin dapat mengaktifkan penghentian sementara darurat untuk menahan permintaan penghentian layanan baru. Pembacaan data dan pemulihan layanan yang aman dapat tetap diizinkan sesuai kebijakan. Penghentian sementara darurat tidak otomatis memulihkan seluruh pelanggan yang sudah dihentikan sementara.

---

# 15. Lingkup konfigurasi: Sistem, Operator, dan Pengguna

## 15.1 Pengaturan Global Sistem

Diwarisi dari NusaCore dan dikelola platform:

- tema/aksen bawaan;
- jumlah minimum karakter pencarian;
- jeda pencarian;
- nilai bawaan dan pilihan jumlah baris per halaman;
- tampilkan jumlah seluruh data;
- retensi catatan;
- penanda fitur;
- konfigurasi email dan aktivasi;
- Pencadangan dan Pemulihan;
- konfigurasi proses aplikasi/sistem tertentu.

Pengaturan Global NusaCore tidak diberi `operator_id`.

## 15.2 Pengaturan Operator

Modul baru, selalu memiliki `operator_id`:

- profil operator;
- alamat, kontak, logo tagihan;
- zona waktu;
- awalan tagihan/kuitansi;
- tanggal penagihan dan jatuh tempo;
- masa tenggang;
- metode pembayaran yang tampil;
- mode koneksi bawaan;
- preferensi domain tenant lain yang disetujui.

## 15.3 Preferensi Pengguna

Diwarisi dari NusaCore:

- tema/aksen;
- keadaan bilah samping;
- jumlah baris per halaman pribadi;
- tampilan tersimpan;
- kolom tabel;
- preferensi ruang kerja.

## 15.4 Urutan pilihan cadangan

```text
Preferensi Pengguna
→ Pengaturan Operator (untuk domain tenant yang relevan)
→ Pengaturan Global Sistem
→ Nilai Bawaan Kode
```

Profil koneksi, identitas connector, token pemasangan, alamat akses router, kredensial, sertifikat, dan identitas tunnel bukan pengaturan umum. Simpan pada model Network (Jaringan) dengan enkripsi, pembuatan hash, dan kebijakan khusus.

## 15.5 Pengelolaan data rahasia

- Kata sandi SMTP memakai data terenkripsi NusaCore.
- Kredensial router pada Direct/Tunnel memakai data terenkripsi cloud; pada Local Connector tersimpan terenkripsi di host connector dan cloud hanya menyimpan referensi/sidik digital.
- Kredensial connector, kunci privat, dan token pemasangan tidak pernah dikirim ulang ke antarmuka setelah aktivasi.
- Audit hanya menyimpan sidik digital atau status disamarkan untuk melindungi data rahasia.
- Rotasi dan pencabutan akses harus tersedia.
- Data rahasia tidak boleh berada dalam data peristiwa, catatan, laporan, tangkapan layar, atau pengisi data.

---

# 16. Email, pencadangan/pemulihan, dan proses aplikasi

## 16.1 Email

Gunakan implementasi NusaCore:

- mode MailHog lokal;
- SMTP;
- host, port, enkripsi, nama pengguna, kata sandi;
- nama/alamat pengirim;
- pengiriman uji ke akun operator platform sendiri;
- sakelar aktivasi akun;
- pengaturan email terenkripsi.

Super System memiliki hak penuh. Super Admin dapat diberi hak mengelola email operasional sesuai izin akses. Tenant tidak mengubah SMTP platform.

## 16.2 Pencadangan dan Pemulihan platform

Pencadangan dan Pemulihan adalah operasi platform, bukan fitur tenant.

- hanya Super System yang boleh menjalankan pemulihan penuh;
- cadangan mencakup basis data dan media privat sesuai implementasi NusaCore;
- pemulihan memerlukan autentikasi ulang dan konfirmasi;
- sesi/token/cache sementara tidak dihidupkan kembali;
- audit kritis wajib;
- arsip disimpan privat dan memiliki pemeriksaan integritas;
- salinan di luar server utama dan retensi produksi harus ditambahkan pada penerapan NusaNet.

## 16.3 Dampak SaaS

Setelah adaptasi multi-tenant, cadangan penuh berisi seluruh tenant. Karena itu:

- Owner tenant tidak dapat mengunduh cadangan penuh;
- tenant memperoleh ekspor domain mereka sendiri, bukan pemulihan basis data;
- pemulihan satu tenant dari cadangan penuh tidak didukung MVP;
- setelah pemulihan, profil koneksi dan router ditandai `NEEDS_REVALIDATION` atau status ekuivalen;
- perintah jaringan baru ditahan sampai pemeriksaan kondisi tanpa perubahan selesai;
- keadaan proses saat berjalan connector/tunnel/koneksi tidak dipercaya hanya dari data cadangan; seluruh connector harus mengirim sinyal berkala dan profil koneksi harus diverifikasi ulang.

## 16.4 Proses aplikasi

Produksi membutuhkan:

- PHP-FPM/web server;
- PostgreSQL;
- proses Node SSR;
- pekerja antrean;
- penjadwal;
- endpoint/API connector dan distribusi berkas program/layanan sistem;
- gerbang tunnel bila Secure Tunnel aktif;
- HTTPS;
- pemantauan catatan dan disk;
- cadangan di luar server utama;
- kebijakan mulai ulang/pengelola layanan.

Tidak ada klaim siap produksi sebelum uji pemulihan cadangan dan uji coba RouterOS lulus.

---

# 17. UI/UX, ruang kerja, dan navigasi

## 17.1 Sistem desain

Warisi NusaCore:

- 11 tema warna aksen: `default`, `clean-default`, `grey`, `stone`, `forest`, `ruby`, `quartz`, `aurora`, `cooper`, `safron`, `plum`;
- palet perintah `Ctrl/Cmd+K`;
- ikon berwarna yang menunjukkan makna;
- notifikasi singkat Sonner;
- kerangka antarmuka responsif;
- panduan pengguna mengambang;
- tabel data bersama, penyaring, paginasi, keadaan kosong/gagal/memuat;
- aksesibilitas papan ketik dan peringatan perubahan formulir yang belum disimpan.

Referensi visual tetap `react.tailwind-admin.com` sebagai inspirasi, bukan sumber kode/aset.

## 17.2 Ruang kerja platform

Super System/Super Admin melihat sesuai izin akses:

```text
Dasbor Platform
Operator
Pendaftaran Awal Tenant
Koneksi Jaringan
Pengguna Platform
Kontrol Akses
Pengaturan Global
Pencadangan dan Pemulihan
Catatan Audit
Catatan Login
Daftar Modul
Kondisi Sistem
```

Pencadangan dan Pemulihan hanya tampil untuk Super System.

## 17.3 Ruang kerja tenant

```text
Dasbor
Pelanggan
Paket & Layanan
Penagihan
Pembayaran
Jaringan
Laporan
Pengaturan Operator
Pengguna Operator
```

Navigasi disaring oleh izin akses tetapi sisi server tetap menjadi acuan kewenangan.

## 17.4 Kontrak tabel

- paginasi, pengurutan, penyaringan, dan pencarian di sisi server;
- jumlah minimum karakter pencarian dari Pengaturan Global;
- jeda pengiriman permintaan dari Pengaturan Global;
- halaman pertama, sebelumnya, nomor halaman, elipsis, berikutnya, terakhir;
- jumlah baris per halaman dapat diatur;
- kueri dibatasi pada tenant terkait;
- setiap penyaring/pencarian reset ke halaman 1;
- permintaan lama diabaikan;
- ekspor mengikuti penyaring dan izin akses.

## 17.5 Panduan pengguna dan data contoh

Setiap ruang kerja harus mempunyai:

- data contoh lokal yang manusiawi dan aman diulang tanpa efek ganda;
- tangkapan layar aktual komputer/perangkat seluler;
- langkah penggunaan;
- prasyarat peran dan izin akses;
- konsekuensi tindakan jaringan;
- pemecahan masalah status tertunda/menurun;
- tidak memakai data pelanggan nyata.

---

# 18. Keamanan, audit, pemantauan, dan pengujian

## 18.1 Acuan keamanan

- HTTPS wajib di produksi.
- Sesi, CSRF, pembatasan laju permintaan, kebijakan kata sandi, aktivasi email sesuai NusaCore.
- Pendaftaran terbuka nonaktif.
- Policy/Gate pada setiap perubahan data.
- Kredensial terenkripsi dan disamarkan untuk melindungi data rahasia.
- Pengelolaan router dibatasi ke tunnel atau IP NusaNet.
- API-SSL langsung tidak boleh terbuka ke seluruh internet.
- Tidak ada perintah RouterOS bebas.
- Dukungan/penyamaran pengguna memiliki banner, masa berlaku, dan dua identitas pelaku.

## 18.2 Peristiwa audit minimum

Platform:

- operator dibuat/diaktifkan/dinonaktifkan sementara/ditutup;
- Owner diundang/diaktifkan;
- sesi dukungan dimulai/dihentikan;
- koneksi diajukan/disetujui/disiapkan/dinonaktifkan;
- kredensial dirotasi;
- pencadangan/pemulihan;
- pengaturan email diubah.

Tenant:

- perubahan pelanggan/paket/langganan;
- tagihan diterbitkan/dibatalkan;
- pembayaran dikonfirmasi/dibatalkan;
- pemetaan PPP disetujui/dilepas;
- permintaan/hasil penghentian atau pemulihan layanan;
- kegagalan kondisi router/kredensial yang relevan.

Audit menyimpan pelaku asli, pelaku efektif, ID operator, subjek, alasan, penanda waktu, dan rincian perubahan yang menyamarkan data rahasia.

## 18.3 Pemantauan kondisi sistem

Metrik/status minimum:

- koneksi jaringan aktif/menurun;
- tunnel terputus;
- alamat akses langsung tidak terjangkau;
- keberhasilan akses router terakhir;
- kredensial tidak valid;
- kegagalan penemuan data;
- tugas jaringan tertunda/gagal;
- kegagalan penerbitan tagihan;
- konflik pencegahan duplikasi;
- tugas antrean yang gagal;
- kondisi SSR, pekerja antrean, dan penjadwal;
- pencadangan terakhir yang selesai dan uji pemulihan cadangan terakhir.

## 18.4 Lapisan pengujian

### Pengujian regresi NusaCore

- autentikasi dan verifikasi email;
- peran `super-system`/`super-admin`;
- Pengaturan Global;
- pencadangan/pemulihan;
- catatan audit/login;
- SSR dan UI bersama.

### Isolasi tenant

- tenant A tidak dapat melihat ID tenant B;
- ID operator yang dipaksakan ditolak;
- ekspor dan API tetap dibatasi sesuai konteks;
- akses dukungan harus aktif dan diaudit;
- tugas dalam antrean tetap memeriksa operator saat eksekusi.

### Billing — Penagihan

- tagihan percobaan ulang tidak duplikat;
- penagihan yang berjalan bersamaan;
- pembayaran sebagian;
- pembayaran ganda;
- tanpa kelebihan pembayaran;
- izin pembatalan/pembalikan transaksi;
- uang tidak memakai float.

### Network — Jaringan

- data uji RouterOS 6 dan 7;
- Local Connector pemasangan, sinyal berkala, masa peminjaman, konfirmasi penerimaan, terhubung kembali, cabut akses, dan versi yang tidak cocok;
- percobaan connector tenant A mengambil tugas latar tenant B harus ditolak;
- kredensial lokal tidak muncul pada cloud/catatan/audit;
- connector terputus lalu terhubung kembali wajib memvalidasi ulang tugas latar terbaru;
- koneksi tunnel/langsung;
- nama pengguna ganda pada router berbeda;
- router tidak diketahui;
- kredensial/sertifikat tidak valid;
- batas waktu habis setelah penulisan;
- perubahan manual melalui Winbox yang berbeda dari data sistem;
- tugas lama digantikan keputusan baru;
- pembayaran saat penghentian layanan berlangsung;
- pengakhiran sesi dengan target tepat;
- tidak ada penulisan ke akun yang belum dikelola.

Pengujian otomatis menggunakan adapter tiruan atau CHR/lab terisolasi. Jangan menulis ke router produksi.

## 18.5 Kekurangan pengujian kondisi awal

Paket NusaCore tidak menyertakan folder `tests/`. Sebelum penulisan kode NusaNet:

1. pulihkan kode sumber pengujian dari repositori NusaCore;
2. catat commit dasar;
3. jalankan rangkaian pengujian kondisi awal;
4. simpan hasil dan kegagalan yang sudah diketahui;
5. jangan mengklaim keamanan terhadap regresi hanya dari `.phpunit.result.cache` atau laporan historis.

---

# 19. Peta jalan bagian fitur dan kriteria penyelesaian

## 19.1 Fase implementasi tingkat produk

| Fase | Cakupan | Syarat kelulusan |
|---|---|---|
| VS-00 | Audit dan sinkronisasi NusaCore | skema/dokumentasi/kode sumber pengujian selaras; pengujian kondisi awal tercatat |
| VS-01 | Fondasi Operator/Tenant | operator, keanggotaan, konteks, dan pengujian isolasi lulus |
| VS-02 | Pendaftaran Awal dan Akses Platform | pendaftaran awal oleh Super Admin, aktivasi Owner, akses dukungan |
| VS-03 | Pelanggan, Paket, Langganan | tambah, baca, ubah, hapus/impor, cakupan operator, UI lengkap |
| VS-04 | Penagihan dan Pembayaran | tagihan bulanan, pembayaran sebagian, kuitansi, laporan dasar |
| VS-05 | Fondasi Profil Koneksi Jaringan dan Local Connector | profil, token pemasangan, identitas layanan, sinyal berkala, protokol peminjaman tugas, isolasi tenant |
| VS-06 | Penemuan Data Router dan Pemetaan PPP melalui Connector | RouterOS 6/7 hanya baca, matriks kemampuan, banyak router, pemetaan yang dikelola |
| VS-07 | Secure Tunnel & Direct API-SSL | penyiapan jalur koneksi alternatif dan kesetaraan kontrak |
| VS-08 | Penghentian dan Pemulihan Layanan Manual | tugas per pelanggan pada seluruh mode, validasi ulang, pembacaan ulang hasil pada router, audit |
| VS-09 | Laporan, Penguatan Keamanan, dan Uji Coba | dasbor, uji pemulihan cadangan, pemulihan connector, isolasi tenant, pengujian beban/penerimaan uji coba oleh pengguna |

**Local Connector adalah fase jaringan pertama dan jalur uji coba awal.** Secure Tunnel dan Direct API-SSL diimplementasikan setelah kontrak gateway dan adapter RouterOS terbukti melalui connector. Sepuluh fase ini dipecah menjadi 24 bagian fitur atomik pada `docs/blueprint/vertical-slices/VS_CATALOG.md`; pemecahan tersebut tidak mengubah cakupan produk.

## 19.2 Kriteria penyelesaian per modul

Satu modul dinyatakan selesai (`COMPLETE`) bila:

- aturan bisnis dan kepemilikan jelas;
- migrasi dan batasan data tersedia;
- Policy/Gate dan pengujian penolakan akses tanpa izin lulus;
- Action/Query digunakan oleh Web/API yang disetujui;
- UI komputer/perangkat seluler selesai;
- notifikasi Sonner serta keadaan memuat, kosong, gagal, dan tertunda tersedia;
- tabel di sisi server mengikuti Pengaturan Global;
- peristiwa audit tercatat;
- pengisi data contoh lokal aman diulang tanpa efek ganda;
- panduan pengguna bergambar tersedia;
- pengujian terarah lulus;
- dokumen dan ketertelusuran diperbarui;
- REPORT dan catatan serah terima selesai;
- commit dibuat setelah modul selesai;
- push dilakukan hanya dengan izin serta repositori tujuan dan cabang yang benar.

## 19.3 Tugas pertama

Tugas implementasi pertama setelah cetak biru:

```text
TASK-NN-001 — Sinkronisasi NusaCore dan Pembuatan Basis NusaNet
```

Cakupan:

- buat repositori NusaNet dari commit NusaCore yang dipastikan;
- pulihkan folder `tests/`;
- perbarui metadata skema;
- tutup dokumentasi TASK-034/aktivasi email;
- jalankan pengujian kondisi awal/build/SSR;
- ganti identitas merek secara selektif;
- buat `AGENTS.md` NusaNet;
- belum membuat tabel tenant sebelum kondisi awal stabil.

Tugas jaringan pertama setelah VS-04 adalah `TASK-NN-CONN-001` — Protokol Local Connector dan Program Uji Coba, mencakup pemasangan, sinyal berkala, masa peminjaman tugas, penyimpanan data rahasia lokal, pemeriksaan RouterOS tanpa perubahan, dan pemulihan setelah terputus.

---

# 20. Di luar cakupan, keputusan terbuka terbatas, pemeriksaan penerimaan, dan referensi

## 20.1 Di luar cakupan MVP

- voucer Hotspot;
- FreeRADIUS;
- penyiapan OLT/ONT;
- router dari banyak vendor;
- portal pelanggan;
- aplikasi seluler khusus;
- otomatisasi WhatsApp;
- gerbang pembayaran/panggilan balik QRIS;
- penyelesaian setoran penagih;
- rekonsiliasi bank otomatis;
- buku besar/akuntansi;
- layanan lapangan/perintah kerja;
- inventaris perangkat;
- GIS;
- AI/ML;
- penghentian layanan otomatis;
- penghentian layanan massal;
- buat/hapus akun PPP secret;
- pengelolaan firewall/antrean/skrip;
- pembaruan otomatis connector tanpa pengawasan;
- penagihan/penghentian layanan mandiri oleh connector ketika cloud terputus;
- connector untuk banyak vendor dan konsol administrasi lokal kompleks.

## 20.2 Keputusan implementasi yang masih membutuhkan pemeriksaan wajib

Cakupan MVP sudah final, tetapi detail berikut wajib diputuskan melalui tugas/ADR setelah lab:

1. lingkungan eksekusi/bahasa pemrograman Local Connector dan paket uji coba pertama (Windows Service, Linux systemd, atau keduanya);
2. rincian protokol connector MVP (HTTPS polling/long-polling, TTL peminjaman tugas, penandatanganan, dan versi minimum yang kompatibel);
3. penyimpanan data rahasia lokal per OS dan prosedur rotasi/cabut akses;
4. protokol dan gateway Secure Tunnel yang resmi untuk RouterOS 6 dan 7;
5. matriks dukungan versi/model RouterOS yang tepat;
6. pustaka/klien API asli RouterOS yang digunakan;
7. strategi cadangan di luar server utama produksi NusaNet;
8. retensi dan RPO/RTO produksi;
9. model paket komersial tenant dan status langganan platform;
10. apakah Super Admin dapat mengelola SMTP atau hanya Super System;
11. kebijakan penonaktifan sementara operator terhadap akses aplikasi tanpa memutus router pelanggan.

Keputusan ini tidak mengubah fitur MVP, tetapi menentukan implementasi dan operasional produksi.

## 20.3 Pemeriksaan penerimaan akhir MVP

- [ ] Kode sumber dasar NusaCore teridentifikasi dengan commit/tag.
- [ ] Pengujian kondisi awal dan build lulus.
- [ ] Pengujian penolakan akses lintas tenant lulus.
- [ ] Super System dan Super Admin terpisah jelas.
- [ ] Owner/Admin/Kasir/Admin Jaringan berfungsi sesuai peran.
- [ ] Tagihan dan pembayaran tidak duplikat.
- [ ] Local Connector dapat dipasang sebagai layanan, dipasangkan dengan token sekali pakai, mengirim sinyal berkala, dan dicabut aksesnya.
- [ ] Connector hanya dapat mengambil tugas latar operator/profil miliknya dan menolak perintah di luar daftar yang diizinkan.
- [ ] Kredensial RouterOS mode connector tetap lokal dan tidak muncul pada cloud/catatan/audit.
- [ ] Connector terputus/terhubung kembali tidak menghasilkan efek ganda atau menjalankan keputusan usang.
- [ ] Satu connector dapat membaca beberapa router yang dapat dijangkau pada jaringan tenant.
- [ ] Secure Tunnel dan Direct API-SSL mempunyai alur penyiapan alternatif.
- [ ] RouterOS 6 dan 7 lulus matriks uji coba yang dinyatakan.
- [ ] Penemuan data hanya baca tidak memutasi router.
- [ ] Penghentian/pemulihan layanan individual terverifikasi dan diaudit.
- [ ] Tidak ada perintah RouterOS bebas.
- [ ] Pencadangan/pemulihan platform diuji pada lingkungan NusaNet.
- [ ] Aktivasi email diuji.
- [ ] UI, panduan, pengisi data contoh, dan laporan tersedia.
- [ ] Operator uji coba menyetujui mulai digunakan secara resmi.

## 20.4 Referensi teknis

Referensi eksternal digunakan untuk memvalidasi kontrak, bukan memperluas cakupan:

- MikroTik RouterOS API: `https://help.mikrotik.com/docs/spaces/ROS/pages/47579160/API`
- MikroTik RouterOS REST API: `https://help.mikrotik.com/docs/spaces/ROS/pages/47579162/REST+API`
- MikroTik PPP AAA: `https://help.mikrotik.com/docs/spaces/ROS/pages/132350049/PPP+AAA`
- MikroTik SSTP: `https://help.mikrotik.com/docs/spaces/ROS/pages/2031645/SSTP`
- Layanan MikroTik/API-SSL: `https://help.mikrotik.com/docs/spaces/ROS/pages/103841820/Services`
- Pengamanan router MikroTik: `https://help.mikrotik.com/docs/spaces/ROS/pages/328353/Securing+your+router`
- Kode sumber NusaCore dan `docsNusacore/implementation/` pada salinan yang disebutkan di bagian awal dokumen.

## 20.5 Pernyataan kondisi awal final

> NusaNet Cloud MVP dibangun dengan mewarisi NusaCore aktual, menambahkan isolasi operator/tenant, penagihan bulanan sederhana, dan integrasi PPPoE MikroTik RouterOS 6/7 melalui **Local Connector, Secure Tunnel, atau Direct API-SSL**. **Local Connector menjadi jalur pengujian pertama** dan menyimpan kredensial router di jaringan tenant. Super System memegang hak tertinggi sistem; Super Admin menjalankan operasi NusaNet pusat; router dan data pelanggan berada pada tenant. Penghentian layanan otomatis, penghentian layanan massal, keputusan mandiri connector saat terputus, dan fitur ISP/ERP yang luas tetap ditunda.
