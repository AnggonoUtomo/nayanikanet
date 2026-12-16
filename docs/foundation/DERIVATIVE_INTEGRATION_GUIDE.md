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
