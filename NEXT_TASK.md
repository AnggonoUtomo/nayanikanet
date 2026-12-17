# Tugas berikutnya — VS-011, siklus hidup layanan berlangganan

VS-010 selesai; lihat [laporan](tasks/plans/TASK-NN-010/REPORT.md) dan [panduan lokasi/paket](docs/user-guides/SERVICE_CATALOG.md). Periksa menu Paket internet serta lokasi pada rincian pelanggan memakai Owner/Admin. Jangan membuka VS-011 otomatis sebelum instruksi berikutnya.

Hasil sampai c286702 sudah di-push; hasil VS-010 menjadi commit lokal, belum di-push. Akun dan penunjuk proses tetap privat di storage/app/private/through-vs008; jangan mencetak nilainya.

VS-011 mengikuti DOM-003, CT-018, ADR-008/010, BR-035/036 dan WS-T06: beberapa layanan per pelanggan, status PENDING/ACTIVE/SUSPENDED/TERMINATED, tanggal awal penagihan dan relasi pelanggan/lokasi/paket pada operator yang sama. Tidak ada penulisan router tersirat. Gunakan kunci operator yang sama dan salinan harga dari paket aktif dalam transaksi. Paket nonaktif mempertahankan layanan lama tetapi tidak dapat dipilih untuk layanan baru; riwayat layanan menghalangi hapus lokasi. Pengaitan paket pada impor pelanggan memerlukan alur sesuai CT-015/018; jangan mengabaikan paket diam-diam.

Keadaan aplikasi skema 21, modul 13, izin 52; akun delapan/peran global dua. Super System tetap satu peran dengan seluruh izin. Cadangan sebelum VS-010 belum diuji pemulihan.

Gunakan kembali bukti yang tidak terdampak. Sumber nusacore tidak boleh diedit; jangan reset, menghapus data fisik, menambah dependensi atau push tanpa otorisasi terkait.
