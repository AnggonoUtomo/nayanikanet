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

`.env` lokal dibuat dari `.env.example` dengan APP_KEY baru dan tidak dilacak Git. Kata sandi basis data belum diisi. Tidak ada basis data atau akun NusaCore yang disalin. Host lokal di atas masih mengikuti konfigurasi virtual host/hosts Laragon; belum diuji melalui browser.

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

## Pekerjaan berikutnya

TASK-NN-001 masih memerlukan rencana final dan persetujuan untuk penyiapan basis data serta penerimaan penuh. Siapkan basis data dan role khusus NusaNet dengan hak terbatas sebelum menjalankan migrasi/pengisi data awal. Gunakan basis data pengujian terpisah; jangan arahkan PHPUnit ke basis data aplikasi atau NusaCore. Konfigurasi PHPUnit memaksa nama `nayanikanet_testing` dan mengosongkan DB_URL; penjaga nama basis data pada AuditLogTest tetap aktif.

Penyalinan ini tidak membuat basis data, menjalankan migrasi/pengisi data, membuat akun admin/demo, menghubungi router, atau menjalankan layanan SSR. Penyesuaian merek lengkap, rancangan seluruh aplikasi, dan fitur tenant/billing mengikuti VS berikutnya. Referensi penyiapan fondasi ada pada [PROJECT_INTEGRATION.md](../../docsNusacore/implementation/PROJECT_INTEGRATION.md); instruksi proyek pada AGENTS.md dan cetak biru NusaNet tetap lebih tinggi.
