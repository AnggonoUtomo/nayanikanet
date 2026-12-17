# Tugas berikutnya — VS-011, siklus hidup layanan berlangganan

VS-010 selesai; lihat [laporan](tasks/plans/TASK-NN-010/REPORT.md) dan [panduan lokasi/paket](docs/user-guides/SERVICE_CATALOG.md). Pengguna telah mengotorisasi perapian dokumentasi kemudian VS-011 melalui instruksi "ok bro, lakukan apa perlu dilakukan untuk kondisi tersebut. lalu lanjut ke pekerjaan yang tertunda". Tutup TASK-NN-DOC-001 sebelum implementasi VS-011; tidak perlu meminta ulang keputusan yang sama.

Hasil sampai commit VS-010 223a08e sudah di-push dan lokal/remote terverifikasi sama. Akun dan penunjuk proses tetap privat di storage/app/private/through-vs008; jangan mencetak nilainya. Hasil baru disimpan lokal sampai ada otorisasi push.

VS-011 mengikuti DOM-003, CT-018, ADR-008/010, BR-035/036 dan WS-T06: beberapa layanan per pelanggan, status PENDING/ACTIVE/SUSPENDED/TERMINATED, tanggal awal penagihan dan relasi pelanggan/lokasi/paket pada operator yang sama. Tidak ada penulisan router tersirat. Gunakan kunci operator yang sama dan salinan harga dari paket aktif dalam transaksi. Paket nonaktif mempertahankan layanan lama tetapi tidak dapat dipilih untuk layanan baru; riwayat layanan menghalangi hapus lokasi. Pengaitan paket pada impor pelanggan memerlukan alur sesuai CT-015/018; jangan mengabaikan paket diam-diam.

Keadaan aplikasi skema 21, modul 13, izin 52; akun delapan/peran global dua. Super System tetap satu peran dengan seluruh izin. Cadangan sebelum VS-010 belum diuji pemulihan.

Gunakan kembali bukti yang tidak terdampak. Sumber nusacore tidak boleh diedit; jangan reset, menghapus data fisik, menambah dependensi atau push tanpa otorisasi terkait.
