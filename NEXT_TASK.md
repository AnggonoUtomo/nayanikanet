# Tugas berikutnya — VS-012, pengaturan penagihan dan tagihan bulanan

VS-011 selesai; lihat [laporan](tasks/plans/TASK-NN-011/REPORT.md) dan [panduan langganan](docs/user-guides/SUBSCRIPTIONS.md). Perapian status dokumen TASK-NN-DOC-001 juga selesai. VS-012 belum dimulai dan menunggu instruksi baru; jangan menganggap penutupan VS-011 sebagai persetujuan tahap berikutnya.

Hasil sampai commit VS-010 223a08e sudah di-push. Perapian dokumen pada 3c98ed3 dan hasil VS-011 disimpan sebagai commit lokal; belum ada otorisasi push baru. Akun dan penunjuk proses tetap privat di storage/app/private/through-vs008; jangan mencetak nilainya.

VS-012 mengikuti spesifikasinya, DOM-004, kontrak penagihan dan ADR-008/009/010. Buat PLAN satu bagian fitur untuk persetujuan sebelum implementasi. Pengaturan operator berbeda dari pengaturan global. Gunakan siklus bulanan tetap, harga tersalin integer rupiah serta awal penagihan tanggal pertama bulan. Percobaan ulang dan proses bersamaan tidak boleh menggandakan tagihan. Pembayaran/kuitansi tetap VS-013 dan perubahan status bisnis tidak mengubah router.

Keadaan aplikasi skema 22, modul 13, izin 57; delapan akun/dua peran global. Super System tetap satu peran dengan seluruh izin. Lima layanan contoh/uji: dua Aktif, dua Tertunda dan satu Diakhiri. Operator pembanding mempunyai dua layanan. Cadangan sebelum migrasi VS-011 tersedia secara privat dan belum diuji pemulihan.

Gunakan kembali bukti yang tidak terdampak. Sumber nusacore tidak boleh diedit; jangan reset, menghapus data fisik, menambah dependensi atau push tanpa otorisasi terkait.
