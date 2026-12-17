# Tugas berikutnya - VS-015, siklus hidup profil koneksi jaringan

VS-014 selesai; lihat [laporan](tasks/plans/TASK-NN-014/REPORT.md) dan [panduan](docs/user-guides/BILLING_REPORTS.md). VS-015 belum dimulai dan menunggu instruksi baru. Buat PLAN satu tahap untuk persetujuan sebelum implementasi, mengikuti spesifikasi VS-015, CT-024/025, DOM-005, ADR-011/012/017/018 serta WS-P04/T11.

VS-012/013 sudah di-push pada 6ca6e23 atas instruksi pengguna; lokal/remote main terverifikasi sama sebelum VS-014. Hasil VS-014 disimpan sebagai commit lokal tanpa push otomatis. Akun/cadangan/proses tetap privat di storage/app/private/through-vs008.

Cakupan berikutnya: model/status profil koneksi, pengajuan tenant, pemeriksaan platform, daftar periksa mode dan audit. Local Connector direkomendasikan; Secure Tunnel serta Direct API-SSL tetap terwakili. Profil tidak aktif tanpa verifikasi. Rincian implementasi jalur koneksi, pemasangan connector dan operasi router mengikuti tahap berikutnya; jangan menyamakan status profil dengan konektivitas terverifikasi.

Keadaan aplikasi: skema 24, modul 14, izin 69, delapan akun/dua peran global. Super System satu peran dengan seluruh izin. Empat tagihan/empat pembayaran/lima layanan tetap; sisa utama Rp50.000/pembanding Rp125.000. Sesi dukungan aktif nol, tabel router belum ada. Indikator kelayakan pada dasbor/rincian tagihan hanya berdasarkan semua kewajiban layanan; tidak memulihkan jaringan. Dasbor keuangan dapat diperiksa pada periode Februari 2027; periode Desember utama belum memiliki tagihan terbit.

Pertahankan transaksi/audit dan batas tenant; kontrol tanpa izin tidak dirender. Kredensial mode connector tetap lokal. Jangan menulis router produksi dalam pengujian. Sumber nusacore tidak boleh diedit. Gunakan bukti yang masih sah, tanpa reset/penghapusan data/dependensi baru/push tanpa otorisasi terkait. Ekspor umum berantre dan CT-038 tetap VS-024; laporan CSV langsung VS-014 sudah tersedia.

SSR memakai build penerimaan akhir; belum otomatis mulai setelah Windows menyala. Cadangan VS-013 belum diuji pemulihan. Jangan jalankan ulang apply-013.php; skema sudah 24.
