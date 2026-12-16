# PLAN — Penerimaan fondasi aktual NusaNet

Status: DRAFT
Task-ID: TASK-NN-001
VS: VS-001
Base-Commit: bb8b73379f025b1fd93d2943aed4a3d78a7f5327
Label: NUSACORE-DELTA
Tanggal: 16 Desember 2026

## Konteks terbaru

Pengguna meminta pemetaan, identifikasi modul/penyesuaian, urutan tugas dan alur bisnis pertama yang bisa digunakan. [Pemetaan aktual](../../../docs/foundation/NUSACORE_REQUIREMENT_MAPPING.md) dan [inventaris kode](../../../docs/foundation/NUSACORE_CAPABILITY_EVIDENCE.json) sudah disusun. Draf ini dilengkapi dari kondisi sekarang; persetujuan impor/mockup tidak dipindahkan menjadi persetujuan rencana ini.

Penyalinan TASK-NN-IMPORT-001 dan mockup TASK-NN-MOCKUP-001 telah selesai. Sumber NusaCore adalah commit `5a0f6f20de673be60403d39ae0a3000bebe52329`; tests tersedia dan metadata skema sudah 15. Rencana ini tetap DRAFT dan APPROVAL tetap PENDING sampai pengguna menyetujui rencana konkret.

## Tujuan dan Cakupan <!-- Goal and Scope -->

Menerima fondasi di lingkungan NusaNet sampai aplikasi nyata dapat login, menyimpan data fondasi pada PostgreSQL tujuan dan melayani halaman Inertia melalui perenderan sisi server (SSR). Ini prasyarat pendaftaran operator/aktivasi Owner, bukan implementasi billing.

BR/CT/ADR terkait: BR-001–BR-006 dan BR-013–BR-016 sebatas penerimaan fondasi; CT-001/002/003/007/008; ADR-001/002/007/020/022. Penerimaan pemulihan cadangan/jaringan akhir tetap VS-024.

Di luar cakupan: penyesuaian merek penuh VS-002, migrasi tenant, operator/pelanggan/tagihan/pembayaran, program connector, operasi RouterOS, deployment, pemasangan autostart OS, penambahan/pembaruan dependensi, dan push.

## Dependensi dan Kondisi Repositori <!-- Dependencies and Repository State -->

- Tujuan `C:\laragon\www\nayanikabillingnet`, cabang `main`, origin `https://github.com/AnggonoUtomo/nayanikanet.git`. Folder sumber `C:\laragon\www\nusacore` tetap hanya dibaca.
- Sebelas manifest fondasi dan 15 migrasi sudah ada. Sumber tidak perlu disalin ulang. [REPORT impor](../TASK-NN-IMPORT-001/REPORT.md) menyediakan bukti TypeScript/build klien/SSR/bootstrap rute/38 pengujian komponen yang dipakai ulang selama masih cocok.
- PHP 8.4.16 tersedia. PostgreSQL lokal mendengarkan port 5432; autentikasi/kepemilikan/isi DB tujuan belum dibuktikan. Jangan memakai DB/akun NusaCore atau mengambil rahasia dari sumber.
- DB aplikasi `nayanikanet`, role aplikasi `nayanikanet`, DB pengujian `nayanikanet_testing`. `.env`, APP_KEY, cookie/prefix, dan port SSR 13716/Vite 5176 sudah dipisahkan. Kredensial baru hanya di konfigurasi lokal yang tidak dilacak Git.
- PHPUnit memaksa DB `nayanikanet_testing` dan mengosongkan DB_URL. Verifikasi koneksi efektif sebelum menjalankan pengujian yang membersihkan tabel DB uji.

## Rencana Perubahan <!-- Planned Changes -->

1. **Periksa tujuan tanpa mutasi.** Pastikan root/origin/status Git, versi runtime, konfigurasi efektif dan proses/port. Periksa keberadaan, kepemilikan serta isi DB tujuan memakai akses administrasi lokal yang sah. Jika akses belum tersedia, minta konfigurasi privat tanpa rahasia di chat. Jika ada data yang tidak diharapkan, berhenti sebelum perubahan data.
2. **Siapkan penyimpanan khusus tujuan.** Bila belum ada, buat role terbatas `nayanikanet` dan DB aplikasi/pengujian miliknya. Aplikasi tidak memakai superuser. Jangan mengubah konfigurasi PostgreSQL global atau role/DB lain. Tidak menjalankan reset, drop, `migrate:fresh`, atau rollback pada DB aplikasi.
3. **Terapkan fondasi dan akun awal.** Periksa status migrasi, jalankan hanya migrasi aditif yang tertunda dan pengisi izin fondasi. Gunakan `nusacore:setup`/aksi fondasi untuk akun Super System privat bila belum ada; buat Super Admin melalui alur yang tersedia. Jangan mengganti akun sah atau memasang akun demo publik. Kredensial tidak masuk REPORT/log/tangkapan layar.
4. **Terima perilaku server.** Jalankan pengujian PHP fondasi hanya pada DB uji tujuan, lalu pemeriksaan pemasangan/kondisi/kompatibilitas. Perbaiki penghalang konfigurasi/penerimaan yang masih dalam cakupan tujuan. Perubahan perilaku fondasi yang lebih luas dijelaskan sebelum memperluas rencana.
5. **Terima aplikasi nyata.** Jalankan SSR dari workspace tujuan pada 13716 memakai bundel final yang tersedia. Buktikan HTML awal, penyambungan React, login/logout, dasbor, dua peran pusat, pengaturan dan penolakan akses di browser. Email/verifikasi hanya melalui penangkap email lokal tujuan bila tersedia; jangan memakai SMTP produksi atau mengirim keluar.
6. **Tutup VS-001 dengan bukti.** Tulis REPORT, perbarui panduan lokal/status/serah terima/manifest, jalankan `check-report`, lalu commit lokal. VS-002 memerlukan PLAN/persetujuannya sendiri; tidak memulai domain pada tugas ini.

Berkas yang mungkin berubah: `.env` dan bukti runtime lokal yang diabaikan Git, `docs/foundation/NUSANET_LOCAL_SETUP.md`, bukti penerimaan baru, `tasks/plans/TASK-NN-001/REPORT.md`, status/serah terima/manifest. `phpunit.xml`/konfigurasi tujuan hanya bila ada penghalang nyata. Tidak mengubah migrasi fondasi yang sudah ada, lockfile, atau membuat namespace domain kosong.

## Pengujian dan Penerimaan <!-- Testing and Acceptance -->

- Sebelum implementasi, catat persetujuan eksplisit atas byte PLAN ini dan jalankan `python agent/scripts/check-plan tasks/plans/TASK-NN-001`.
- Koneksi efektif aplikasi/pengujian berbeda dan milik tujuan; 15 migrasi cocok dengan metadata/ledger; akun awal privat dan hak pusat sesuai kontrak. Muat ulang/login ulang membuktikan penyimpanan fondasi.
- Jalankan `php artisan test` pada DB uji khusus untuk memperoleh kondisi awal PHP tujuan, termasuk identitas, pengguna/izin, email, audit dan pengaturan. Ini penerimaan pertama yang belum pernah dijalankan di tujuan.
- Pertahankan bukti TypeScript/build/38 pengujian komponen yang masih cocok. Jalankan ulang hanya bila source, dependensi, versi runtime atau konfigurasi bundel terkait berubah. SSR runtime tetap diuji langsung dari hasil build akhir.
- Browser nyata: login/logout/dasbor, akses dua peran pusat, pengaturan/email latihan lokal bila siap, URL langsung tanpa izin, desktop/layar kecil, dan konsol/jaringan. Rahasia tidak boleh masuk props, old input, audit, log atau bukti.
- Pemasangan/doctor/kompatibilitas tidak mempunyai temuan kritis yang belum dijelaskan. Readiness boleh menyatakan autostart/cadangan luar mesin/layanan produksi belum diterima; batas lokal dilaporkan tanpa klaim siap produksi.
- Catat kegagalan pengujian aktual. Catatan historis satu fixture keamanan Vite tidak menjadi izin mengabaikan test, mengubahnya agar lulus, atau memperbarui paket. Jangan menandai penerimaan penuh PASS selama kegagalan wajib belum diselesaikan atau diputuskan eksplisit.
- REPORT memenuhi VS-001 dan `check-report`; manifest/bukti integritas diperbarui; commit lokal tanpa push baru.

## Risiko dan pemulihan perubahan <!-- Risks -->

| Risiko | Pengendalian |
|---|---|
| Migrasi/test mengenai DB sumber atau DB aplikasi | Periksa root, DB_URL, host/nama/role dan koneksi efektif sebelum mutasi; test hanya `nayanikanet_testing` |
| DB tujuan sudah berisi data | Jangan reset/drop/seed demo; lindungi data dan tinjau rencana peningkatan sebelum melanjutkan |
| Rahasia masuk bukti | Kredensial baru privat; whitelist bukti; jangan tampilkan `.env`, SMTP, token atau tautan aktivasi mentah |
| SSR lama/port bertabrakan | Periksa proses/jalur/port tujuan dan gunakan bundel final, lalu reload |
| Riwayat pengujian dianggap penerimaan baru | Pisahkan bukti impor yang masih sah dari bukti PHP/SSR/browser tujuan |
| Perubahan meluas ke sumber/domain | Semua pekerjaan di tujuan; tanpa tabel/modul bisnis atau perubahan sumber |

Pemulihan bersifat aditif: hentikan hanya proses yang dimulai untuk NusaNet, pulihkan konfigurasi/file tujuan yang berubah bila perlu, dan pertahankan data. Tidak menghapus role/DB atau membatalkan migrasi secara otomatis. Tidak ada perubahan skema bisnis pada tugas ini.

## Status persetujuan

Rencana siap ditinjau; APPROVAL tetap PENDING. Persetujuan visual mockup juga belum dicatat dan diperlukan sebelum kode domain VS-004, sesuai AGENTS.md. Tidak ada implementasi VS-001 pada sesi pemetaan ini.
