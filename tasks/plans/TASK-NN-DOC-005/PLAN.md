# Rencana - Panduan satu dan beberapa gateway

Task-ID: TASK-NN-DOC-005
VS: VS-021
Status: APPROVED
Label: NUSANET-DOMAIN
Tanggal: 26 Desember 2026

## Tujuan dan cakupan <!-- Goal and Scope -->

Menjawab perbedaan jumlah server gateway, router/peer dan sesi PPPoE, lalu mengevaluasi serta memperbarui panduan sesuai kode aktual. Pengguna secara langsung meminta panduan atau revisi temuan pada dokumen. Sertakan contoh tiga gateway, lokasi konfigurasi, alur pemilihan pusat dan batas hasil lab; perbarui HTML/PDF instalasi yang sudah ada. Ini dokumentasi, bukan perubahan fitur atau penerapan jaringan.

## Dependensi <!-- Dependencies -->

TunnelRegistry, TunnelProvisioning, TunnelRuntime, pembaca Go, probe gateway, laporan VS-021 dan TASK-NN-LAB-004; sumber panduan instalasi serta alat build/render yang sudah terpasang. Dokumentasi resmi Accel-PPP untuk batas sesi. Nama berkas keluaran lama tetap dipakai.

## Perubahan dan urutan kerja <!-- Planned Changes -->

1. Petakan fakta kode dan temuan panduan: registry mendukung beberapa entri; tidak ada pengaturan jumlah gateway/UI tambah gateway; batas dua adalah sesi lab. Catat batas ukuran berkas dan peer secara terpisah dari kapasitas server.
2. Tulis panduan gateway terperinci, contoh JSON tiga gateway dan kebijakan peer tanpa rahasia; perbaiki petunjuk Secure Tunnel serta status lama pada panduan yang berkaitan.
3. Tambahkan bab gateway pada sumber panduan instalasi, gunakan gambar lama yang aman/diagram berlabel, lalu buat ulang HTML/PDF dengan jalur/nama lama.
4. Periksa contoh JSON, cocokkan tiga entri dengan pembaca registry aktual secara luring tanpa database/jaringan, periksa tautan dan naskah, tata letak serta render PDF. Jangan mengulang uji router/antrean/UI yang tidak berubah.
5. Simpan daftar temuan dan REPORT, jalankan check-report, perbarui status/serah terima dan commit lokal. Push tidak diotorisasi.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Pembaca memahami tempat menambah gateway dan mengatur batas sesi per server; contoh tiga entri lolos struktur dan pilihan hanya muncul bagi operator/profil/peer yang cocok. Dokumen menjelaskan satu profil memilih satu gateway, tanpa klaim failover/pembagian beban otomatis atau tiga gateway nyata sudah diuji. HTML/PDF selaras, tidak terpotong, gambar aman dan halaman benar. Hasil produksi tetap terbatas dan VS-022 tidak diimplementasikan.

## Risiko <!-- Risks -->

Jangan menyamakan max-sessions dengan jumlah gateway/pelanggan. Contoh memakai nilai latihan yang wajib diganti; tidak menjadi konfigurasi produksi siap pakai. Jangan mencetak konfigurasi privat, menyentuh VM/router, mengganti dependensi atau mengubah dokumen historis seolah pengujian lama telah diulang. PDF dipulihkan dari Git bila proses rakitan gagal; sumber tetap menjadi acuan.
