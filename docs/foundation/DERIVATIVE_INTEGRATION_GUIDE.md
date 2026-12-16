# Panduan Integrasi Proyek Turunan NusaCore

Panduan ini menerapkan keputusan bahwa fondasi NusaCore sudah cukup; fitur tambahan menjadi bagian aplikasi turunan.

[Pemetaan aktual NusaNet](NUSACORE_REQUIREMENT_MAPPING.md) mencocokkan seluruh 80 kebutuhan dengan kode yang tersedia, lima modul bisnis yang belum dibuat, penyesuaian fondasi, dan urutan menuju alur pendaftaran operator serta penagihan manual yang bisa digunakan. Dokumen itu tidak menggantikan persetujuan PLAN atau persetujuan visual.

## Pembuatan Proyek Turunan/Penyiapan Awal

1. Tentukan repositori, tag, dan commit NusaCore yang disetujui.
2. Buat repositori dan riwayat cabang NusaNet yang baru sesuai kebijakan proyek.
3. Jangan menyalin `.env`, APP_KEY, basis data, media, cache, sesi, atau cadangan.
4. Jalankan penyiapan, migrasi, pengisi data, pengujian, build, SSR, serta perintah pemeriksaan kondisi dan kesiapan.
5. Catat bukti kondisi awal sebelum perubahan NUSACORE-DELTA.

## Batasan

Pertahankan namespace fondasi di `app/Core` dan `app/Modules/System`. Tambahkan modul bisnis di `app/Modules/NusaNet/<Module>`.

Perubahan fondasi hanya diizinkan bila bersifat umum dan diperlukan aplikasi turunan. Tandai dengan `NUSACORE-DELTA`, dokumentasikan kompatibilitasnya, dan jangan diam-diam memasukkan perilaku khusus domain kembali ke NusaCore.

## Penggunaan Kembali

Gunakan kembali autentikasi, pengguna, kontrol akses berbasis peran platform, Pengaturan Global, audit, catatan login, penyamaran pengguna, daftar modul, pemeriksaan kondisi, media, notifikasi, tabel, komponen UI, aktivasi email, serta pencadangan/pemulihan.

## Penyesuaian

- Tambahkan `operators`, keanggotaan, konteks operator, dan peran tenant di domain NusaNet.
- Pertahankan Pengaturan Global untuk seluruh platform; buat Pengaturan Operator secara terpisah.
- Sesuaikan dukungan/penyamaran pengguna agar wajib menentukan operator tujuan serta mencatat pelaku asli dan efektif dalam audit.
- Tambahkan operator_id pada data tenant serta pengujian penolakan akses tanpa izin.
- Perluas pemeriksaan kondisi dengan connector, jalur koneksi, dan router tanpa mengubah makna sumber kebenaran inti.

## Pembaruan dari NusaCore

Dokumentasikan commit dasar dan tujuan, periksa perubahan fondasi, jalankan pengujian kompatibilitas dan kondisi awal, selesaikan migrasi secara eksplisit, dan jangan menimpa modul turunan atau data rahasia. Gunakan tugas khusus yang sudah disetujui.

## Identitas NusaNet dan identitas fondasi

Nama produk pada antarmuka adalah **NusaNet Cloud**. `APP_NAME` menjadi sumber props `appName`, yaitu data bersama dari server ke halaman Inertia. Pemformat judul klien/SSR menggunakan props yang sama; halaman kesalahan juga menerima nama dari konfigurasi server meskipun rutenya tidak terdaftar. `VITE_APP_NAME` pada contoh lingkungan mengikuti `APP_NAME`.

Pertahankan lambang N, komponen bersama, 11 aksen, preferensi, palet perintah, Sonner dan panduan. Penyesuaian merek tidak mengubah nama kelas, namespace fondasi, perintah `nusacore:*`, rute, kode izin, kunci penyimpanan, akun demo teknis atau atribusi NusaCore dalam dokumentasi asal.

`nusacore.json.product = NusaCore` adalah identitas kompatibilitas fondasi, bukan label antarmuka. `ApplicationVersion` dan pemeriksaan cadangan membacanya. Nilai itu serta versi fondasi/cetak birunya tetap dipertahankan. Pada VS-002 jumlah migrasi dan metadata skema tetap **15**, modul runtime tetap **11**. Jangan mengganti metadata hanya agar tampak bermerek NusaNet.

## Namespace dan penemuan modul

Namespace adalah ruang nama kelas. PSR-4 memetakan ruang nama itu ke folder. Pemetaan `App\\` → `app/` pada `composer.json` sudah mencakup `App\Modules\NusaNet\<Module>`. Tidak diperlukan namespace induk baru atau provider kosong. `ModuleCatalog` membaca tepat dua tingkat folder: `app/Modules/*/*/module.php`.

Lokasi modul pertama mengikuti [konvensi modul](MODULE_CONVENTION.md). Modul bisnis hanya dibuat ketika VS pemiliknya disetujui; jangan memasukkan contoh dokumentasi menjadi modul runtime. Buat folder yang benar-benar dipakai saja. Halaman React berada pada `resources/js/Pages/NusaNet/<Module>/...`, dan nama pada `Inertia::render()` mengikuti jalur relatif terhadap `Pages`, tanpa ekstensi `.tsx`.

Folder `database/seeders` berhuruf kecil tidak otomatis cocok dengan namespace `Database\Seeders` pada Linux. Saat seeder nyata ditambahkan, daftarkan pemetaan PSR-4 eksplisit untuk namespace seeder modul tersebut ke foldernya, seperti modul System. Lakukan hal serupa untuk factory bila digunakan. Sesudah perubahan autoload yang telah ditinjau, jalankan `composer dump-autoload --no-scripts --no-plugins`; ini tidak memperbarui dependensi. VS-002 tidak menambah pemetaan ke folder yang belum ada.

## Urutan integrasi satu modul nyata

1. **Baca kontrak VS.** Tentukan pemilik data, nama rute, izin, aktor dan cakupan operator. Controller mengotorisasi lalu memanggil Action/Query; jangan menulis langsung ke tabel milik modul lain.
2. **Siapkan kelas dan rute.** Provider modul mendaftarkan Policy melalui `Gate::policy()` dan memuat rute melalui `loadRoutesFrom()`. Gunakan controller dengan namespace modul, bukan closure yang kehilangan identitas modul. Web memakai sesi/middleware fondasi; API hanya ditambahkan bila kontrak menyetujuinya. Registrasi namespace tidak memberikan hak akses.
3. **Simpan manifest paling akhir.** `module.php` harus mengisi `key`, `name`, `namespace`, `version`, `enabled`, `providers`, `dependencies`, `routes`, `permissions`, `navigation`, `features`, `capabilities`, dan `health`. Rujukan provider/rute/dependensi harus sudah tersedia. `FoundationServiceProvider` mendaftarkan provider dari katalog; jangan mendaftarkannya dua kali pada `bootstrap/providers.php`. Field `routes` memvalidasi lokasi berkas, sedangkan provider tetap memuat rutenya.
4. **Hubungkan hak akses secara aditif.** Daftarkan kode izin pada manifest/Policy, sinkronkan izin database melalui aksi fondasi, lalu berikan hanya hak yang disetujui kepada peran melalui seeder modul. Sinkronisasi tidak otomatis memberi izin baru kepada Super Admin. Jangan memakai `syncPermissions()` untuk menimpa seluruh penugasan atau membuat bypass Super Admin global. Tetap periksa objek/query, akun aktif, modul aktif dan cakupan operator di server.
5. **Hubungkan UI dan layanan bersama.** Gunakan tabel/komponen/palet/panduan/audit yang tersedia. Tindakan dan menu mengikuti izin, tetapi pembatasan UI tidak menggantikan Policy. Pengaturan Operator tetap terpisah dari Pengaturan Global.
6. **Terima alur nyata.** Buktikan penyimpanan setelah muat ulang, penolakan akses langsung, isolasi operator ketika tersedia, audit, data contoh aman diulang dan panduan. Simpan bukti terarah, REPORT, status dan commit sesuai alur proyek.

Perintah sinkronisasi izin hanya dijalankan pada DB tujuan yang sudah diperiksa dan dalam VS yang menyetujui penambahan izin:

```powershell
php artisan nusacore:permissions-sync --dry-run
php artisan nusacore:permissions-sync
```

Pengisi izin modul dihubungkan ke koordinator pemasangan `app/Core/database/seeders/DatabaseSeeder.php` saat diperlukan. Peningkatan instalasi lama menjalankan seeder modul yang ditinjau, bukan seluruh pengisi data demo. Jangan menyalin akun atau kredensial contoh dari sumber.

## Titik integrasi yang tidak otomatis

| Kebutuhan | Tempat integrasi dan batasnya |
|---|---|
| Provider dan rute | `app/Core/Modules/ModuleCatalog.php` dan `app/Core/Providers/FoundationServiceProvider.php`; dependensi dan modul aktif diperiksa, provider memuat rute. |
| Menu dan ikon | Manifest → `ModuleNavigation` → `ApplicationLayout`. Layout saat ini menampilkan grup Ruang kerja, Sistem, Akun. Grup/ikon baru perlu dukungan nyata; tidak muncul lengkap hanya dari manifest. |
| Palet dan panduan | `WorkspaceCommandsProvider.tsx` serta `WorkspaceGuides.ts`; perintah halaman/pintasan/panduan didaftarkan sesuai nama halaman dan izin. |
| Tabel dan ekspor | `app/Core/Tables/TableRegistry.php`; daftarkan tabel, kolom, penyaring/urut yang diizinkan serta kewenangan ekspor. |
| Izin dan Policy | `PermissionRegistry`, `SyncPermissionRegistry`, seeder modul dan Policy; manifest tidak menggantikan baris izin database atau pemberian hak peran. |
| Audit | `app/Modules/System/AuditLog/Application/Actions/RecordAudit.php`; aksi pemilik mencatat pelaku asli/efektif dan perubahan yang sudah disaring. Jangan mengirim request/model mentah. |
| Token API | `TokenCapabilities`; field `capabilities` pada manifest tidak otomatis mendaftarkan kemampuan Sanctum. Endpoint, kemampuan token, Policy dan pengujian memerlukan kontraknya sendiri; token lama tidak diperluas diam-diam. |
| Migrasi dan kompatibilitas | `MigrationPaths` menemukan migrasi modul. Setiap tambahan migrasi yang dirilis memperbarui total `ApplicationVersion::SCHEMA` dan `nusacore.json.schema_version` bersama pengujian/ledger DB yang sesuai. |

## Pengguna global dan batas tenant

`users`, identitas, dua peran pusat, Pengaturan Global dan audit fondasi tetap global. Tidak ada keanggotaan tenant otomatis dari pembuatan pengguna platform. Skema `operators`, `operator_memberships`, konteks operator dan izin tenant dikerjakan pada VS-004 dan sesudahnya, setelah persetujuan visual VS-003. Istilah pengguna platform di UI menjelaskan identitas global; cakupan pekerjaan operator belum tersedia pada VS-002.

## Pemeriksaan dan pembaruan berikutnya

Untuk pemasangan NusaNet yang sudah tersedia, gunakan [panduan lokal](NUSANET_LOCAL_SETUP.md) dan [asal sumber](NUSACORE_SYNC_BASELINE.md). Jangan mengulang penyalinan, setup akun atau migrasi yang sudah diterima. Periksa origin/cabang dan simpan perubahan sebelum integrasi pembaruan fondasi; ambil hanya revisi yang ditinjau. Jangan menimpa folder Core/System atau menggunakan reset paksa.

Ulangi pengujian sesuai perubahan dan risikonya. Perubahan TSX memerlukan pemeriksaan TypeScript, build klien/SSR, HTML awal dan browser. Bukti fitur yang tidak berubah tetap dipakai ulang. Penerimaan lokal tidak berarti layanan sudah autostart atau siap produksi; batas worker/penjadwal/cadangan/pemulihan tetap dilaporkan.
