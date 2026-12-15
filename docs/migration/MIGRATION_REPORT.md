# Laporan Migrasi — v1.0 ke v1.2

## Masukan

- Cetak biru lama dengan banyak file: `c282eb5b1957eb4164cbc801df38fcb52124f304b06ad996a6821206a6841bcb` — 540 file.
- Keputusan akhir ringkas v1.1: `0e9b72210fa4ff544d67896b9042df3124469397a3aa72e59efc613d780a18fe`.
- Salinan kode sumber NusaCore: `ed7e8482f7f3e7704351896212bbdf02755d0935d0e4b458de6088e75288029c`.

## Alasan Perbedaan Jumlah File

v1.0 adalah spesifikasi repositori yang luas dengan file terpisah untuk masing-masing dari 86 ADR, 96 kontrak, 76 VS, 90 ruang kerja, dan 90 rancangan tampilan HTML. v1.1 sengaja diringkas menjadi dokumen keputusan dengan 20 bagian. Jumlah file lebih sedikit menunjukkan perbedaan penyajian, bukan berkurangnya keputusan akhir.

## Metode Migrasi

- Keputusan produk v1.1 menjadi acuan utama.
- Aturan kerja Codex dan pola folder v1.0 digunakan kembali bila masih berguna.
- Cakupan yang tidak berlaku dihentikan, bukan dipertahankan diam-diam.
- Keputusan aktif diuraikan kembali menjadi ADR, kontrak, BR, ketertelusuran, VS, ruang kerja, pengujian, dan dokumen penerimaan.
- Setiap file lama memiliki baris status penanganan dalam `LEGACY_FILE_DISPOSITION.csv`.

## Perbaikan Utama

- RouterOS 5 dikeluarkan; matriks versi RouterOS 6/7 yang tepat diwajibkan.
- Local Connector beralih dari konsep lama/sekunder menjadi jalur uji coba pertama MVP.
- Go adalah kandidat; bahasa implementasi belum ditetapkan sebelumnya.
- Pendekatan yang mengutamakan WireGuard diganti dengan Secure Tunnel yang protokolnya ditentukan setelah pemeriksaan.
- Direct API memakai API-SSL dengan pembatasan sertifikat/sumber.
- Penagihan disederhanakan menjadi siklus bulanan tetap dan pembayaran manual untuk satu tagihan.
- Midtrans, portal, penagih lapangan, inventaris, layanan lapangan, buku besar/kredit/penutupan periode keuangan, dan penghentian layanan otomatis/massal berada di luar cakupan.
- Peran pusat Super System dan Super Admin diperbaiki; peran tenant ditetapkan tetap.
- Kode sumber aktual NusaCore diwarisi; sinkronisasi dan pengujian kondisi awal dilakukan sebelum pekerjaan domain.

Laporan ini tidak mengubah kode sumber aplikasi atau memberikan persetujuan implementasi.

## Daftar Hasil

Paket aktif v1.2 berisi **182 file termasuk manifest SHA-256**. Jumlah ini sengaja lebih kecil dari 540 karena cakupan usang dan rancangan tampilan duplikat tidak diaktifkan, sementara aturan kerja Codex tetap dipertahankan.
