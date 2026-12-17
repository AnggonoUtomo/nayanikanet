# Tugas berikutnya — VS-013, pembayaran manual dan kuitansi

VS-012 selesai; lihat [laporan](tasks/plans/TASK-NN-012/REPORT.md) dan [panduan tagihan](docs/user-guides/INVOICES.md). VS-013 belum dimulai dan menunggu instruksi baru. Jangan menganggap penutupan VS-012 sebagai persetujuan tahap berikutnya.

Hasil sampai commit VS-011 8539115 sudah di-push dan lokal/remote terverifikasi sama sebelum implementasi VS-012. Hasil baru disimpan sebagai commit lokal, tanpa otorisasi push baru. Akun dan penunjuk proses tetap privat di storage/app/private/through-vs008; jangan mencetak nilainya.

VS-013 mengikuti spesifikasinya, CT-021/022, DOM-004 dan ADR-009/010. Buat PLAN satu bagian fitur untuk persetujuan sebelum implementasi. Pembayaran manual tunai/transfer terkait satu tagihan; pembayaran sebagian diizinkan, kelebihan pembayaran dan saldo kredit dilarang. Gunakan transaksi/kunci tagihan, nominal integer rupiah, pencegahan efek ganda, audit wajib dan nomor kuitansi tetap. Pembatalan/pembalikan harus menjaga sisa tagihan dan riwayat; jangan menghapus pembayaran terkonfirmasi. Pembayaran tidak memulihkan router dan tidak dibatalkan karena router gagal.

Keadaan aplikasi skema 23, modul 14, izin 61; delapan akun/dua peran global. Super System tetap satu peran dengan seluruh izin. Empat tagihan contoh/uji: dua Draf, satu Dibatalkan dan satu Belum dibayar. Operator pembanding mempunyai satu draf Desember; operator utama mempunyai draf Desember, pembatalan Januari dan tagihan Februari Rp150.000 yang dapat dipakai untuk pemeriksaan pembayaran berikutnya. Lima langganan lama tetap. Cadangan sebelum migrasi VS-012 tersedia secara privat, belum diuji pemulihan.

Gunakan modul Billing dan kunci operator bersama. Pelindung DB mempertahankan salinan invoice/item serta menolak hapus; perubahan status/outstanding/revision diperbolehkan agar VS-013 dapat menyambung. Generator tetap melewati kewajiban yang sudah ada, termasuk VOID. Jangan jalankan ulang skrip apply-012.php: skema sudah 23.

Gunakan kembali bukti yang tidak terdampak. Sumber nusacore tidak boleh diedit; jangan reset, menghapus data fisik, menambah dependensi atau push tanpa otorisasi terkait.
