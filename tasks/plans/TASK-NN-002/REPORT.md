# REPORT — Identitas NusaNet dan integrasi proyek turunan

Status: PASS
Task-ID: TASK-NN-002
VS: VS-002
Label: NUSACORE-DELTA
Tanggal: 16 Desember 2026
Base-Commit: 76d2024dcbb3ce5df3fcebd8fc1a2759eb833b82

## Hasil <!-- Result -->

[Aplikasi nyata](http://nayanikabillingnet.test/login) kini memakai **NusaNet Cloud** pada judul tab klien/SSR, merek header/footer, halaman masuk/beranda/kesalahan, navigasi seluler dan label ruang kerja sistem. Keterangan produk menjadi pengelolaan internet RT/RW. Label peran disamakan menjadi **Peran dan izin**, termasuk menu, palet, panduan, pratinjau akses dan pilihan modul audit. Tidak ada janji fitur bisnis yang belum tersedia.

Nama aplikasi menggunakan konfigurasi `APP_NAME` melalui props `appName` yang sudah tersedia. Callback judul Inertia memakai halaman yang sama pada klien dan SSR. Halaman kesalahan diberi props nama aplikasi dari server karena rute yang tidak terdaftar tidak melewati pembagian props middleware Web. Regresi membuktikan `appName` hilang sebelum perbaikan lalu tersedia sesudahnya; otorisasi/status HTTP tidak dilonggarkan.

Lambang N, layout, komponen bersama, tema/11 aksen, Sonner, tabel dan panduan tetap digunakan. Keterangan pengguna di UI menjelaskan identitas platform yang global. Notifikasi pengisi data contoh mengikuti nama aplikasi dari konfigurasi; pengisi data tersebut tidak dijalankan pada DB aplikasi.

[Panduan integrasi](../../../docs/foundation/DERIVATIVE_INTEGRATION_GUIDE.md) dan [konvensi modul](../../../docs/foundation/MODULE_CONVENTION.md) kini menjelaskan namespace NusaNet, manifest/provider/rute, PSR-4 untuk seeder, izin/Policy, UI, tabel, audit, API dan kompatibilitas skema. PSR-4 `App\\` serta penemuan dua tingkat sudah mendukung namespace `App\Modules\NusaNet\<Module>`. Pengujian membuktikan definisi NusaNet diterima dan dependensinya berurutan tanpa menambahkan modul runtime kosong.

Metadata kompatibilitas tetap NusaCore, skema/ledger tetap 15, modul runtime tetap 11, izin tetap 29 dan dua peran pusat tetap terlindungi. Tidak ada perubahan dependensi/lockfile, migrasi, akun/peran, email, tenant atau jaringan. Seluruh 1.520 file terlacak, HEAD, keadaan Git dan `.env` sumber NusaCore tetap sama. Sumber tidak diedit.

## Pengujian <!-- Testing -->

| Pemeriksaan | Hasil |
|---|---|
| Persetujuan dan `check-plan` sebelum implementasi | Lulus; pengguna menyatakan "ok, lanjutkan task-nn-002"; hash PLAN `25be5748228a6d5c147b8ddaa9d236899069c7552597f0c7697ca0606b9684b5` tetap sama |
| Regresi halaman kesalahan sebelum perbaikan | Gagal sesuai masalah: `appName` tidak tersedia pada rute Web yang tidak terdaftar |
| Regresi PHP terkait setelah perbaikan | **43/43 lulus, 602 pemeriksaan**: katalog, kerangka aplikasi/data contoh, rute/API, Profil, kontrol akses dan audit |
| TypeScript akhir | `npm run typecheck` lulus setelah semua perubahan TSX |
| Build klien/SSR akhir | `npm run build` lulus; proses SSR tujuan dimulai ulang pada `127.0.0.1:13716` memakai bundel tersebut |
| Gaya PHP | `vendor/bin/pint --dirty --test` lulus pada berkas yang berubah |
| HTTP tanpa JavaScript | **12 halaman lulus** dengan judul/render server/data penyambungan React; logout dan pengalihan tamu lulus |
| Browser nyata | **24 pemeriksaan halaman lulus** pada 1440/320 px: sembilan halaman akun/sistem serta beranda, masuk dan 404; nama/judul benar, tidak ada luapan halaman |
| Interaksi browser | Delapan pemeriksaan lulus: pengenalan, menu seluler/fokus, palet/navigasi, panduan/fokus, persistensi tema, dua peran pusat, penolakan URL terlindungi dan keluar |
| Integrasi/kompatibilitas aktual | Empat pemeriksaan kompatibilitas lulus dengan Node 24.12.0; DB/role tujuan benar, metadata/ledger 15, modul 11, izin 29, dua peran pusat |
| Integritas sumber/dependensi | Sumber 1.520 file/HEAD/Git/`.env` tetap; enam berkas paket/versi tujuan tetap; tidak ada Wayfinder/Boost atau folder domain kosong |
| Log SSR akhir | Nol byte pada log kesalahan proses SSR tujuan |

Perintah PHP terarah yang digunakan:

```powershell
php artisan test --filter='ModuleCatalogTest|ApplicationShellTest|ApplicationShellDemoTest|ExampleTest|ProfileVerificationRoutesTest|AccessControlTest|AuditLogTest' --no-ansi
```

Bukti 283 pengujian PHP VS-001 dan pengujian komponen/11 aksen yang tidak terdampak dipertahankan, bukan diklaim sebagai eksekusi baru. Pemeriksaan TypeScript awal sudah lulus; diulang setelah batch TSX berikutnya berubah. Tidak menjalankan ulang build atau seluruh suite tanpa perubahan yang relevan.

## Penerimaan <!-- Acceptance -->

- [x] Aplikasi berjalan sebagai NusaNet; judul SSR sama dengan judul setelah penyambungan React dan navigasi melalui palet.
- [x] Pengguna global, akses, pengaturan, audit, rute/API dan daftar modul fondasi tetap berfungsi. Super System melihat dua peran pusat; Super Admin tidak melihat keduanya dan URL langsung ke peran terlindungi menghasilkan 404.
- [x] Namespace NusaNet didukung autoload/katalog; tidak ada provider/modul domain kosong. Panduan integrasi menjelaskan pekerjaan yang harus dilakukan saat VS domain nyata dimulai.
- [x] Tidak ada Wayfinder/Boost, dependensi baru, migrasi tenant atau perubahan sumber NusaCore.
- [x] UI/peran/audit/pengisi data contoh/panduan diuji sesuai dampaknya. Policy dan peristiwa audit diwarisi tanpa perilaku baru; tidak membuat Policy/seeder/audit baru yang tidak digunakan.

## Catatan dan batas hasil

- Chrome mencatat satu jenis `issue` bawaan pada dua elemen `select` pratinjau akses tanpa `id`/`name`. `AccessPreview.tsx` sama dengan commit dasar; tidak diperluas menjadi perbaikan formulir pada tugas merek. Halaman normal tidak menghasilkan error/warning JavaScript. Respons 404 yang sengaja diuji menghasilkan catatan jaringan 404 sesuai harapan; dasbor akhir memiliki konsol bersih dan dokumen HTTP 200.
- Pemeriksa HTTP awal salah mengharapkan judul "Profil", sedangkan nama halaman sebenarnya "Profil saya". Hanya pemeriksa yang diperbaiki dan halaman Profil diuji ulang; 11 halaman yang sudah lulus tidak diulang. Hasil awal dan hasil ulang disimpan terpisah.
- Pemeriksa integrasi awal memanggil `CheckCompatibility` tanpa argumen versi Node sehingga menandai dependensi Node kritis. Pemanggilan diperbaiki mengikuti kontrak aktual, menggunakan versi `node --version`; empat pemeriksaan kemudian sehat. Kode/dependensi produk tidak diubah untuk meluluskan pemeriksaan tersebut.
- Gambar panduan historis fondasi dan identifier teknis tetap dipertahankan. Bukti merek mencakup teks/judul halaman aktual yang diperiksa, bukan penulisan ulang gambar atau arsip NusaCore.
- SSR tetap proses sesi lokal, belum autostart. Batas worker, penjadwal, cadangan dan penerimaan produksi VS-001 tetap berlaku. Tidak ada klaim siap produksi atau fitur tenant/billing sudah selesai.

## Bukti <!-- Evidence -->

- [APPROVAL](APPROVAL.md) dan [PLAN yang ditinjau](PLAN.md).
- [Regresi 404 sebelum perbaikan](evidence/error-page-red.txt), [43 pengujian lulus](evidence/foundation-tests.txt).
- [TypeScript](evidence/typecheck.txt), [build klien/SSR](evidence/build.txt), [Pint](evidence/pint.txt).
- [HTTP/SSR akhir](evidence/http-ssr.json), [hasil awal pemeriksa HTTP](evidence/http-ssr-initial.json), [pengulangan hanya Profil](evidence/http-ssr-profile.json).
- [Browser dan batas konsol](evidence/browser.json), [halaman masuk desktop](evidence/login-desktop.png), [navigasi 320 px](evidence/mobile-navigation.png).
- [Integrasi runtime](evidence/runtime-integration.json), [pemanggilan pemeriksa awal](evidence/runtime-integration-initial.json), [integritas sumber/paket](evidence/integrity.json).
- [Pemeriksaan dokumen](evidence/document-checks.txt), [pemindaian berkas commit](evidence/secret-scan.json).

## Serah terima <!-- Handoff -->

Pengguna dapat membuka aplikasi lokal dengan akun privat dari VS-001. Berkas akun, cookie, `.env`, log mentah dan pemeriksa HTTP yang membaca kredensial tetap di penyimpanan privat yang diabaikan Git. PID/log SSR aktif ada di `storage/app/private/task-nn-002`; penunjuk PID lama VS-001 juga diperbarui agar tidak memakai PID kedaluwarsa.

Sesudah pemeriksaan laporan/dokumen/manifest/rahasia lulus, simpan commit lokal TASK-NN-002. Tidak ada push hasil tugas ini. Berikutnya **VS-003: tinjauan dan persetujuan visual seluruh aplikasi** memakai mockup yang tersedia. Jangan memulai domain VS-004 sebelum persetujuan visual dicatat. Gunakan ulang bukti yang tetap sesuai; jalankan ulang hanya pemeriksaan yang terdampak perubahan berikutnya.
