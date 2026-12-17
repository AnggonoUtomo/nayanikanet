# Tugas berikutnya — VS-016, pemasangan Local Connector

VS-015 selesai; lihat [laporan](tasks/plans/TASK-NN-015/REPORT.md) dan [panduan](docs/user-guides/NETWORK_CONNECTIONS.md). VS-014 sudah di-push pada fbadafc; VS-015 disimpan sebagai commit lokal. Push hasil baru dan pembukaan VS-016 menunggu instruksi pengguna.

Tahap berikutnya membuat pemasangan Local Connector dan identitas instalasi sesuai spesifikasi VS-016, DOM-006 serta ADR/kontrak terkait. Buat PLAN satu tahap dan persetujuan sebelum implementasi. Sambungkan profil/identitas operator aktual; daftar periksa VS-015 bukan bukti koneksi. Pemeriksa bawaan UNKNOWN tetap berlaku sampai pelaksanaan jalur sah tersedia. Sinyal berkala VS-017, router VS-019 dan alternatif VS-021/022 mengikuti urutan.

**Catatan migrasi:** cadangan sebelum migrasi VS-015 terlewati. Perintah --env=testing memakai aplikasi karena .env.testing tidak tersedia. Cadangan privat dibuat sesudah migrasi aditif; pemulihan belum diuji, data lama terverifikasi tetap. Sebelum migrasi berikutnya, periksa current_database() dan buat cadangan yang benar-benar mendahului migrasi. PHPUnit memakai phpunit.xml; itu berbeda dari artisan --env=testing.

Keadaan aplikasi: skema 25/modul 15/izin 79, delapan akun/dua peran global. Super System satu peran dengan seluruh izin. Lima profil belum aktif/13 peristiwa/satu verifikasi UNKNOWN. Empat tagihan/empat pembayaran/lima layanan tetap; sisa utama Rp50.000/pembanding Rp125.000. Dukungan aktif nol, tabel router belum ada. Profil uji browser DISABLED; tiga contoh mode utama DRAFT.

Pertahankan transaksi/audit dan batas tenant; kontrol tanpa izin tidak dirender. Kredensial mode connector tetap lokal. Jangan menulis router produksi dalam pengujian. Sumber nusacore tidak boleh diedit. Gunakan bukti yang masih sah, tanpa reset/penghapusan data/dependensi baru/push tanpa otorisasi terkait. Ekspor umum berantre dan CT-038 tetap VS-024; laporan CSV langsung VS-014 sudah tersedia.

SSR memakai build penerimaan; belum otomatis mulai setelah Windows menyala. Akun/cadangan/PID/log/alat tetap privat through-vs008. Jangan ulangi apply-013.php atau alat migrasi lama pada skema sekarang. Cadangan VS-015 sesudah migrasi belum diuji pemulihan.
