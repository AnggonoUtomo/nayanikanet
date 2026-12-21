# Pembayaran manual dan kuitansi

Keadaan akses terkini: Super System mempunyai seluruh izin dan dapat bekerja langsung setelah memilih operator aktif, tanpa menjadi anggota tambahan. Super Admin tidak otomatis memperoleh hak tenant. Dalam impersonasi, hak mengikuti target dan batas sesi dukungan. Lihat [panduan siklus kerja lengkap](USER_GUIDE.md) untuk alur lintas modul dan PDF peran.

Owner dan Kasir mencatat pembayaran. Owner membatalkan dengan alasan. Admin membaca pembayaran/kuitansi/bukti tanpa tindakan penulisan. Admin Jaringan tidak memperoleh nominal/menu pembayaran. Pengguna pusat membaca sesuai target dalam dukungan tanpa menulis pembayaran.

## Mencatat pembayaran

1. Buka **Tagihan**, pilih tagihan terbit yang belum lunas, lalu **Catat pembayaran**. Tombol pada daftar Pembayaran mengarahkan ke pemilihan tagihan tersebut.
2. Periksa pelanggan, nomor dan sisa. Isi rupiah bulat; pemisah ribuan ditampilkan otomatis dan data dikirim sebagai digit bulat. Pecahan/huruf ditolak. **Isi sebesar sisa tagihan** mengisi pelunasan.
3. Pilih metode yang diizinkan operator dan tanggal yang tidak melewati hari ini pada zona waktu operator. Referensi opsional maksimal 120 karakter tanpa data rahasia. Referensi dibandingkan tanpa membedakan huruf besar/kecil dan tidak dapat dipakai ulang, termasuk setelah pembatalan.
4. Bukti opsional JPEG/PNG/WebP/PDF maksimal 2 MiB disimpan privat dan tidak dapat diganti/hapus setelah konfirmasi.
5. Pilih **Konfirmasi pembayaran**, lalu periksa rincian dan kuitansi.

Satu pembayaran untuk satu tagihan. Pembayaran sebagian diizinkan; nominal positif tidak boleh melebihi sisa terbaru. Dua proses yang berebut sisa tidak boleh menghasilkan kelebihan pembayaran. Draf, tagihan batal dan lunas tidak menerima pembayaran baru.

Saat koneksi terputus, coba kembali pada popup yang sama agar kunci permintaan tetap. Kunci dan isi sama mengembalikan hasil sebelumnya; isi berbeda ditolak. Bila popup sudah ditutup, periksa riwayat terlebih dahulu. Permintaan lama yang pembayarannya sudah dibatalkan tetap mengembalikan riwayat batal, tidak mengonfirmasi ulang.

## Status dan pembatalan

Jumlah pembayaran Terkonfirmasi menentukan sisa: Sebagian jika masih ada sisa, Lunas jika nol. Pembayaran tidak mengubah harga/rincian tagihan. Nominal, metode, tanggal, nomor serta identitas penerima tersalin tidak dapat diedit.

Owner membuka nomor pembayaran, memilih **Batalkan pembayaran**, mengisi alasan 5–500 karakter dan mengonfirmasi. Sisa/status tagihan dihitung ulang. Nomor, fakta dan bukti tetap sebagai riwayat Dibatalkan. Versi lama ditolak; muat ulang untuk memeriksa keadaan terakhir. Alasan bebas tidak disalin ke audit umum. Tagihan dengan pembayaran terkonfirmasi tidak dapat dibatalkan.

## Kuitansi dan bukti

Pembayaran Terkonfirmasi menyediakan **Lihat kuitansi**. Nomor, nominal, tanggal, penerima dan identitas mengikuti salinan saat pembayaran dicatat. **Sisa saat pembayaran dicatat** bukan sisa terbaru setelah transaksi lain.

- **Cetak / Simpan PDF** memakai fasilitas cetak browser. Pilih Simpan sebagai PDF bila diperlukan.
- **Unduh HTML** mengunduh dokumen yang dapat dibuka dan dicetak tanpa koneksi aplikasi.
- **Unduh bukti privat** hanya untuk akun/operator berwenang, sebagai lampiran tanpa alamat publik.

Pembayaran Dibatalkan tidak menerbitkan kuitansi baru. Dokumen yang sudah dicetak/diunduh sebelumnya tidak dapat ditarik kembali; periksa status terbaru dalam aplikasi. Bukti pembayaran batal tetap dapat dibaca sebagai riwayat bagi akun berwenang.

## Batas fitur

Hanya tunai/transfer manual yang diizinkan Pengaturan Operator. Tidak ada gerbang pembayaran, rekonsiliasi bank otomatis, kelebihan pembayaran atau saldo kredit. Pembayaran/pembatalan tidak mengubah layanan/router. Kegagalan router tidak membatalkan pembayaran. [Laporan dan kelayakan](USER_GUIDE.md#laporan) sudah tersedia; pemulihan router manual belum tersedia.
