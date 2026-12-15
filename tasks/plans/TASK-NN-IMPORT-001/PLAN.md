# PLAN — Penyalinan NusaCore ke workspace NusaNet

Status: APPROVED
Task-ID: TASK-NN-IMPORT-001
VS: VS-001
Base-Commit: e6f17db50766794a714897c7e54581bae5cd088b
Label: NUSACORE-DELTA

## Tujuan dan Cakupan <!-- Goal and Scope -->

Laksanakan perintah eksplisit pengguna untuk menyalin NusaCore dari `C:\laragon\www\nusacore` dan menyesuaikannya hanya di workspace ini. Ini pekerjaan persiapan VS-001, bukan persetujuan seluruh VS-001 atau VS-002. Folder sumber wajib tetap utuh. Repository tujuan tetap private.

## Dependensi dan Kondisi Repositori <!-- Dependencies -->

- Sumber: `AnggonoUtomo/nusacore`, commit `5a0f6f20de673be60403d39ae0a3000bebe52329`, cabang `main`, kondisi Git bersih.
- Tujuan: `AnggonoUtomo/nayanikanet`, cabang `main`, commit awal di atas, kondisi Git bersih sebelum penyalinan.
- Sumber memiliki 1.520 file terlacak, termasuk 58 file pengujian. Metadata skema sudah versi 15.
- Pertahankan cetak biru, dokumen pengendali, Git, dan nama file tujuan. Acuan: AGENTS, panduan fondasi, VS-001, CT-001/002/003/007/008 dan ADR-001/002/007/020/022.

## Rencana Perubahan <!-- Planned Changes -->

1. Salin hanya file terlacak sumber. Jangan salin `.git`, `.env`, dependensi, basis data, media pengguna, sesi, cache, atau cadangan sumber.
2. Pertahankan README dan aturan Git tujuan; gabungkan aturan pengecualian yang dibutuhkan. Simpan dokumentasi NusaCore sebagai referensi di `docsNusacore`.
3. Buat konfigurasi contoh dan lokal NusaNet dengan APP_KEY baru, identitas aplikasi, nama basis data, cookie, serta port SSR tersendiri. Jangan menghubungkan aplikasi ke basis data NusaCore.
4. Sesuaikan konfigurasi pengujian dan penjaga nama basis data ke `nayanikanet_testing`; pertahankan versi serta file pengunci dependensi. Pasang dependensi dari file pengunci hanya di tujuan bila lingkungan memungkinkan.
5. Catat asal sumber, perubahan tujuan, bukti penyalinan, dan pekerjaan yang masih diperlukan. Tidak ada tabel tenant, fitur domain, operasi router, perubahan basis data, akun awal, atau layanan sumber.

## Pengujian dan Penerimaan <!-- Testing and Acceptance -->

- Pemeriksa PLAN lulus sebelum penyalinan.
- Hash semua file terlacak sumber dan kondisi Git sumber sama sebelum/sesudah; tidak ada file tujuan lama tertimpa tanpa penyesuaian yang tercatat.
- Hash salinan sesuai sumber, dengan pengecualian penyesuaian tujuan yang dicatat; file pengunci tetap identik; tidak ada rahasia sumber tersalin.
- Periksa konfigurasi, pemasangan terkunci, typecheck, build klien/SSR, serta pengujian unit tanpa basis data sesuai ketersediaan lingkungan.
- Pengujian fitur PostgreSQL, migrasi, akun, penerimaan browser dan layanan aplikasi penuh tetap pekerjaan VS-001 berikutnya. Jangan menyatakan seluruh VS-001 selesai.
- REPORT dan pemeriksanya lulus; status dan serah terima menjelaskan batas hasil. Tidak ada push baru dalam cakupan penyalinan ini.

## Risiko <!-- Risks -->

Benturan dokumentasi dicegah dengan mempertahankan tiga file root tujuan. Akses basis data dan SSR sumber dicegah dengan konfigurasi terpisah; tidak ada perintah aplikasi dijalankan di sumber. APP_KEY baru hanya berada di `.env` yang diabaikan Git. Jika pemasangan atau pengujian gagal, catat hasil aktual tanpa mengklaim kesiapan aplikasi penuh.
