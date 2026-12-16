# Riwayat Perubahan

## Penerimaan fondasi lokal — 16 Desember 2026 — NUSACORE-DELTA

- Menyelesaikan TASK-NN-001 / VS-001: DB aplikasi/pengujian terpisah, role terbatas, migrasi fondasi, akun admin privat, email/aktivasi lokal, SSR dan aplikasi browser.
- Memperbaiki daftar Ziggy untuk halaman verifikasi/Profil, menyelaraskan pengujian dengan nama aplikasi turunan/20 API/15 migrasi, serta menambah regresi dan tombol tutup navigasi seluler 44 px.
- Pengujian PHP akhir 283/283 lulus, build klien/SSR dan pemeriksaan UI terkait lulus; sumber NusaCore tetap utuh. Peringatan operasi produksi tetap didokumentasikan. Tidak ada push atau kode domain.

## Pemetaan kebutuhan dan persiapan alur bisnis — 16 Desember 2026

- Mencocokkan BR-001–BR-080 dengan kode NusaCore aktual, mengidentifikasi lima modul bisnis serta penyesuaian, dan memperjelas hasil 24 bagian fitur.
- Melengkapi PLAN penerimaan fondasi TASK-NN-001 untuk ditinjau; persetujuan dan implementasi tetap menunggu. Target alur pertama adalah pendaftaran operator/aktivasi Owner, lalu penagihan manual lengkap pada VS-013.

## Pratinjau statis seluruh aplikasi — 16 Desember 2026 — NUSANET-DOMAIN

- Menyediakan 29 ruang kerja dengan data contoh, enam peran, 11 aksen/terang/gelap, palet perintah, dan panduan NusaCore pada alamat lokal `/mockups/nusanet/`.
- Membuat simulasi pelanggan, penagihan/pembayaran/kuitansi, koneksi/PPPoE/tugas manual, dan pengelolaan pusat tanpa memakai basis data atau router.
- Memeriksa desktop/seluler/tablet, tema, keyboard/formulir, serta pemisahan pembayaran dari hasil jaringan. Menambahkan peta halaman, tangkapan layar, laporan, dan bukti pemeriksaan.
- Persetujuan visual masih menunggu pengguna; penerimaan fondasi dan kode domain belum diselesaikan. Tidak ada push baru.

## Penyalinan NusaCore — 15 Desember 2026 — NUSACORE-DELTA

- Menyalin kode aktual NusaCore commit `5a0f6f2` beserta pengujian dan dokumentasi fondasi ke workspace tujuan; sumber terverifikasi utuh.
- Memisahkan konfigurasi aplikasi, APP_KEY, nama basis data/pengujian, cookie, prefix, dan port SSR/Vite dari NusaCore.
- Mempertahankan Git/cetak biru tujuan dan file pengunci sumber; memasang dependensi terkunci serta memverifikasi TypeScript, build klien/SSR, bootstrap rute, dan 38 pengujian komponen.
- Memperbarui asal sumber, panduan lokal, bukti integritas dan status. Basis data, akun awal, pengujian fitur PostgreSQL, penerimaan browser serta runtime SSR masih pekerjaan penerimaan penuh VS-001.
- Mengonfirmasi repository tujuan private; tidak ada perubahan visibility atau push baru.

## Persiapan Git — 15 Desember 2026

- Menyiapkan commit awal paket dokumentasi dan push ke `origin/main` atas instruksi pengguna.
- Menambahkan `.gitignore` untuk rahasia, data lokal, dependensi, dan hasil build.
- Menambahkan `.gitattributes` untuk akhir baris LF agar checksum tetap konsisten setelah clone.
- Mencatat batas aman penggabungan source NusaCore tanpa menimpa dokumen pengendali proyek.

## Penerjemahan seluruh subfolder — 15 Desember 2026

- Melanjutkan penerjemahan seluruh dokumen di subfolder ke Bahasa Indonesia sederhana tanpa mengganti nama file.
- Menerjemahkan uraian CSV, keterangan OpenAPI, komentar SQL, dan label diagram dengan mempertahankan struktur teknisnya.
- Menyelaraskan salinan cetak biru utama, mempertahankan kompatibilitas format PLAN/REPORT, dan memperbarui manifest checksum.
- Memperbarui status Git pada catatan sesi; tugas implementasi tetap belum disetujui.

## Penerjemahan dokumentasi root — 15 Desember 2026

- Menerjemahkan dan menyederhanakan delapan dokumen Markdown di folder root ke Bahasa Indonesia tanpa mengganti nama file.
- Menetapkan aturan keras dalam `AGENTS.md`: semua dokumen baru dan pembaruan dokumen wajib memakai Bahasa Indonesia sederhana, jelas, dan mudah dipahami.
- Mempertahankan keputusan produk, identifier teknis, perintah, dan status persetujuan tugas.
- Memperbarui checksum SHA-256 dokumen root yang berubah pada `MANIFEST.sha256`.

## v1.2 — 15 Desember 2026

- Mempertahankan seluruh keputusan MVP cetak biru ringkas v1.1.
- Mengubah kondisi awal ringkas menjadi paket kerja Codex dengan banyak file.
- Local Connector tetap MVP dan jalur uji coba pertama.
- Mengganti 86 ADR lama dengan 22 ADR aktif.
- Mengganti 96 kontrak lama dengan 40 kontrak aktif yang dikelompokkan per domain.
- Mengganti 76 bagian fitur lama dengan 24 bagian fitur yang masing-masing dapat diselesaikan secara utuh.
- Mengganti 90 ruang kerja lama dengan 29 ruang kerja aktif.
- Tidak membawa rancangan tampilan lama yang sudah bertentangan; rancangan tampilan baru menjadi VS-003.
- Menambahkan laporan migrasi dan matriks penanganan seluruh 540 file v1.0.

## Nilai hash sumber

- Cetak biru lama: `c282eb5b1957eb4164cbc801df38fcb52124f304b06ad996a6821206a6841bcb`
- Versi ringkas v1.1: `0e9b72210fa4ff544d67896b9042df3124469397a3aa72e59efc613d780a18fe`
- NusaCore: `ed7e8482f7f3e7704351896212bbdf02755d0935d0e4b458de6088e75288029c`
