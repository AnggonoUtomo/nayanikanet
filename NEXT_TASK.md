# Tugas berikutnya — VS-014, laporan penagihan dan kelayakan pemulihan

VS-013 selesai; lihat [laporan](tasks/plans/TASK-NN-013/REPORT.md) dan [panduan pembayaran](docs/user-guides/PAYMENTS.md). VS-014 belum dimulai dan menunggu instruksi baru. Buat PLAN satu bagian fitur untuk persetujuan sebelum implementasi, mengikuti spesifikasi VS-014, CT-023/037, DOM-004 dan ADR-008/010.

Hasil sampai VS-011 sudah di-push pada 8539115. VS-012 pada ac87010 dan hasil VS-013 disimpan sebagai commit lokal tanpa otorisasi push baru. Akun/cadangan/proses tetap privat di storage/app/private/through-vs008; jangan mencetak nilainya.

Cakupan berikutnya: laporan sisa tagihan/tunggakan, dasbor, ekspor sesuai penyaring dan indikator kelayakan pemulihan saja. Tunggakan dihitung dari sisa/tanggal/zona waktu, bukan status jaringan. Gunakan pembayaran CONFIRMED; VOIDED tidak mengurangi sisa. Indikator kelayakan bukan perintah pemulihan. Uji tenant, data usang, batas peran dan kontrol tanpa izin; jangan menambah tindakan router otomatis atau laporan keuangan di luar cakupan.

Keadaan aplikasi: skema 24, modul 14, izin 66, delapan akun/dua peran global. Super System satu peran dengan seluruh izin. Empat tagihan: satu DRAFT, satu VOID, dua PARTIAL. Empat pembayaran: tiga CONFIRMED/satu VOIDED. Tagihan utama Februari Rp150.000 memiliki pembayaran terkonfirmasi Rp100.000 dan sisa Rp50.000; operator pembanding sisa Rp125.000. Pelanggan enam/lokasi lima/paket lima/langganan lima tetap, sesi dukungan aktif nol. Cadangan sebelum migrasi VS-013 tersedia privat, belum diuji pemulihan.

Pelindung DB mempertahankan fakta invoice/item/pembayaran dan menolak hapus. Pembayaran tidak memulihkan layanan. Kuitansi batal tidak diterbitkan lagi; bukti tetap privat. Unggah/unduh bukti lulus HTTP multipart; pemilih berkas browser menolak jalur alat sehingga belum terverifikasi melalui browser. Ekspor PDF aktual juga belum diuji; fungsi cetak memakai browser dan unduh HTML tersedia. Jangan menjalankan ulang apply-013.php karena prasyarat skema 23 sudah berubah.

Gunakan kembali bukti yang tidak terdampak. Sumber nusacore tidak boleh diedit; jangan reset, menghapus data fisik, menambah dependensi atau push tanpa otorisasi terkait.
