# Laporan penagihan dan kelayakan layanan

Owner, Admin dan Kasir membuka **Laporan penagihan**. Pilih periode tagihan, keadaan, pencarian dan kolom tabel. Ringkasan menghitung seluruh hasil penyaring, termasuk halaman lain. Draf dan tagihan dibatalkan tidak masuk angka. Pembayaran hanya menghitung yang terkonfirmasi; pembayaran batal tetap menjadi riwayat.

**Tanggal acuan** hanya menghitung umur tunggakan. Saldo dan pembayaran mengikuti keadaan saat halaman dimuat, sehingga pilihan tanggal lampau bukan laporan saldo historis. Lewat tempo berarti masih ada sisa dan tanggal acuan sudah melewati jatuh tempo. Kelompok umur: belum lewat, 1–7 hari, 8–30 hari dan lebih dari 30 hari. Masa tenggang tidak menghapus penanda lewat tempo.

Waktu **Diamati** menunjukkan saat data dibaca. Setelah lima menit muncul penanda data mungkin berubah. Pilih **Muat ulang**, terutama sesudah pembayaran atau pembatalan. Jika saldo sumber tidak sesuai jumlah pembayaran, laporan menandainya untuk pemeriksaan; jangan menganggap angka itu sudah diperbaiki otomatis.

Pilih **Ekspor CSV** untuk mengunduh seluruh hasil penyaring dan kolom terlihat, maksimal 10.000 baris. CSV adalah berkas tabel yang bisa dibuka dengan aplikasi spreadsheet. Tanggal acuan ikut menentukan umur. Ekspor dilindungi akses operator dan audit; jika data berubah atau masa berlaku sepuluh menit habis, muat ulang laporan. Ekspor tidak menyertakan bukti privat atau referensi bebas pembayaran. Dukungan pusat hanya membaca laporan dan tidak mengekspor.

**Beranda Operator** menyajikan jumlah pelanggan/langganan aktif dan, untuk peran keuangan, ringkasan serta tren enam periode tagihan dari data nyata. Pembayaran dikelompokkan berdasarkan periode tagihannya, mencakup semua tanggal pembayaran; ini bukan laporan arus kas berdasarkan tanggal penerimaan. Periode kosong menghasilkan nol yang sebenarnya. Ringkasan jaringan belum tersedia sampai pengamatan router terverifikasi.

Bagian **Kelayakan penagihan layanan** menampilkan lima layanan terbaru. Indikator memeriksa seluruh tagihan terbit layanan lintas periode, terlepas dari penyaring dasbor. Belum ada tagihan tidak disamakan dengan lunas. Sisa nol berarti **layak ditinjau secara penagihan**; status layanan dan target router tetap harus diperiksa sebelum tindakan manual. Saldo tidak konsisten memerlukan pemeriksaan operator. Layanan Diakhiri tidak boleh diaktifkan kembali hanya karena saldo nol.

Admin Jaringan memperoleh indikator tanpa nominal dan tanpa akses laporan keuangan. **Pembayaran tidak memulihkan jaringan.** Keadaan router tetap belum diketahui sampai pembacaan terverifikasi; kegagalan router tidak membatalkan pembayaran. Fitur tahap ini tidak mengirim perintah jaringan.

Gunakan tombol **?** untuk panduan halaman yang mengikuti izin akun. Contoh lokal berasal dari tagihan/pembayaran dua operator yang sudah tersedia. Panduan terkait: [tagihan](INVOICES.md) dan [pembayaran](PAYMENTS.md).
