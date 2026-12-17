# Lingkungan lokal NusaNet Cloud

## Pemisahan dari NusaCore

Jalankan semua perintah dari `C:\laragon\www\nayanikabillingnet`. Folder `C:\laragon\www\nusacore` adalah sumber yang hanya dibaca. Jangan menjalankan pemasangan, migrasi, pengujian, atau perubahan konfigurasi di sana.

| Pengaturan | Tujuan NusaNet |
|---|---|
| APP_NAME | NusaNet Cloud |
| APP_URL | `http://nayanikabillingnet.test` |
| Basis data aplikasi | `nayanikanet` |
| Role basis data | `nayanikanet` |
| Basis data pengujian | `nayanikanet_testing` |
| Cookie sesi | `nayanikanet_session` |
| Awalan cache | `nayanikanet_cache_` |
| Awalan Redis | `nayanikanet_database_` |
| SSR | `127.0.0.1:13716` |
| Vite pengembangan | `5176`, berhenti bila port terpakai |

`.env` lokal dibuat dari `.env.example` dengan APP_KEY baru dan tidak dilacak Git. TASK-NN-001 telah membuat role/dua DB tujuan dari keadaan belum ada, mengisi kredensial baru secara privat, menerapkan 15 migrasi, dan menerima aplikasi melalui browser. Tidak ada basis data atau akun NusaCore yang disalin. Role aplikasi tidak memiliki hak superuser, membuat DB/role, atau replikasi.

## Dependensi dan build

Gunakan PHP 8.4 yang memenuhi file pengunci serta Node/npm yang sesuai. Jalankan pemasangan hanya di workspace tujuan:

```powershell
composer install --no-scripts --no-plugins --no-interaction
npm ci --ignore-scripts --no-audit --fund=false
php artisan package:discover
npm run typecheck
npm run build
```

Perintah tersebut mempertahankan versi yang dikunci. Jangan menjalankan `composer update` atau `npm update` untuk menyiapkan salinan ini. Dependensi, cache, bundel, dan `.env` tetap lokal serta diabaikan Git.

## Mengakses aplikasi dan akun awal

Buka `http://nayanikabillingnet.test/login` saat Laragon berjalan. Dua akun awal aktif tersedia: Super System dan Super Admin. Email/kata sandi acak berada pada berkas privat `storage/app/private/task-nn-001/AKUN_LOKAL.txt`; jangan masukkan isinya ke Git, laporan, log, atau tangkapan layar. Folder privat dibatasi dengan ACL Windows untuk pengguna saat ini dan SYSTEM. Berkas privat tidak ikut clone; pemasangan baru memakai mekanisme setup fondasi dan akun baru.

Pengaturan email memakai Mailpit lokal di `127.0.0.1:1025`, kotak masuk lokal pada `http://127.0.0.1:8025`. Pengaturan pengirim dan aktivasi tersimpan di aplikasi tujuan. Tidak ada email yang diteruskan ke internet. Akun latihan verifikasi sudah dinonaktifkan; kedua akun awal tetap aktif. Jangan menyalin pesan atau tautan aktivasi ke dokumentasi.

## Proses SSR lokal

SSR sudah dijalankan dari hasil build akhir pada port 13716. Ini proses lokal sesi, belum autostart OS. Periksa lebih dahulu:

```powershell
php artisan inertia:check-ssr
```

Jika belum berjalan dan port tujuan tidak dipakai proses lain, jalankan dari root tujuan pada terminal khusus:

```powershell
node bootstrap/ssr/app.js
```

Jangan menjalankan dua proses pada port yang sama. Setelah perubahan yang memerlukan build, jalankan `npm run build`, mulai ulang hanya proses SSR milik tujuan, lalu uji hasil akhirnya. Jangan menghentikan proses NusaCore atau aplikasi lain. PID proses terbaru dicatat lokal di `storage/app/private/task-nn-004/ssr.pid`; penunjuk VS-001/002 diperbarui juga. Periksa jalur proses sebelum menghentikannya karena PID dapat dipakai ulang oleh OS.

## Pengujian dan status penerimaan

Gunakan DB pengujian terpisah. PHPUnit memaksa `nayanikanet_testing` dan mengosongkan DB_URL; penjaga nama DB pada AuditLogTest tetap aktif. Periksa konfigurasi efektif sebelum migrasi/test; jangan menjalankan reset atau `migrate:fresh` pada DB aplikasi/sumber.

```powershell
php artisan test
```

[REPORT TASK-NN-001](../../tasks/plans/TASK-NN-001/REPORT.md) mencatat 283 pengujian PHP lulus dan penerimaan fondasi awal. [REPORT TASK-NN-002](../../tasks/plans/TASK-NN-002/REPORT.md) melengkapi identitas NusaNet dan panduan integrasi: 43 pengujian terarah, TypeScript/build klien/SSR, HTTP/SSR 12 halaman, serta 24 pemeriksaan browser. Pada tahap ini belum ada data operator/pelanggan/tagihan atau router. Pengguna dapat meninjau rancangan seluruh aplikasi pada [mockup](http://nayanikabillingnet.test/mockups/nusanet/); rancangan sudah disetujui melalui [REPORT VS-003](../../tasks/plans/TASK-NN-003/REPORT.md), sedangkan implementasi domain mengikuti rencana VS berikutnya.

Doctor/readiness tidak mempunyai temuan kritis. Worker, penjadwal, pemulihan/konfigurasi produksi, pengawas/autostart dan cadangan otomatis belum diterima. Penerimaan lokal tidak berarti siap produksi; penerimaan operasi/pemulihan akhir mengikuti pekerjaan berikutnya dalam cetak biru.

Referensi integrasi ada pada [PROJECT_INTEGRATION.md](../../docsNusacore/implementation/PROJECT_INTEGRATION.md). Instruksi AGENTS.md dan cetak biru NusaNet tetap lebih tinggi. Sumber `C:\laragon\www\nusacore` tidak diubah.

## Pembaruan VS-004

Skema aplikasi/pengujian kini 17 migrasi, 12 modul dan 32 izin terdaftar. Akun/peran lama tetap; data operator/pengaturan aplikasi kosong. Pengisi contoh tidak berjalan otomatis. Satu Super System tetap mempunyai semua izin; konteks/Policy tetap wajib dan tidak dibypass.

[Pengaturan Operator](../user-guides/OPERATOR_SETTINGS.md) memiliki empat kelompok, penyimpanan dan audit. Akses tenant aplikasi biasa masih ditolak karena keanggotaan nyata belum tersedia. Jangan mengubah provider akses atau menambah Owner global untuk mendemokan formulir. [REPORT VS-004](../../tasks/plans/TASK-NN-004/REPORT.md) membedakan bukti integrasi/pratinjau SSR data uji dari browser akun nyata.

## Operator lokal

Pendaftaran dan aktivasi Owner tersedia sejak VS-006. Akun contoh tersimpan hanya di `storage/app/private/through-vs008/accounts.json`. Gunakan tautan aktivasi dari Mailpit; data contoh tidak melewati verifikasi. Panduan ada pada `docs/user-guides/OPERATOR_ONBOARDING.md`.

## Hasil sampai VS-008

Buka `storage/app/private/through-vs008/AKUN_OPERATOR.txt` untuk akun Owner, Admin, Kasir, Admin Jaringan dan Owner pembanding yang sudah aktif/terverifikasi. File ini privat dan tidak ikut Git. Operator utama DEMO-NUSANET; Kasir juga memiliki keanggotaan operator pembanding untuk pemeriksaan isolasi.

Akun pusat tetap memakai berkas VS-001. Buka Impersonasi, pilih operator lalu target nyata dan perannya. Baca saja menjadi bawaan. Panduan tersedia di `docs/user-guides/SUPPORT_ACCESS.md` dan `tasks/plans/TASK-NN-008/REVIEW.md`. Sumber NusaCore tidak diedit.

PID SSR terbaru dicatat pada `storage/app/private/through-vs008/ssr.pid`; log ada di folder yang sama. Server memakai build klien/SSR final dan port 13716. Mailpit tetap lokal 1025/8025. Setelah restart OS, hidupkan kembali layanan lokal sesuai petunjuk; proses ini belum autostart.
