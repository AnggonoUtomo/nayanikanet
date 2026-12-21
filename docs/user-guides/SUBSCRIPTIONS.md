# Layanan berlangganan

Keadaan akses terkini: Super System mempunyai seluruh izin dan dapat bekerja langsung setelah memilih operator aktif, tanpa menjadi anggota tambahan. Super Admin tidak otomatis memperoleh hak tenant. Dalam impersonasi, hak mengikuti target dan batas sesi dukungan. Lihat [panduan siklus kerja lengkap](USER_GUIDE.md) untuk alur lintas modul dan PDF peran.

Owner dan Admin membuat serta mengelola layanan. Admin Jaringan dapat membaca layanan/lokasi/paket dan status bisnis, tanpa nominal harga, catatan pelanggan atau tindakan perubahan. Kasir belum memperoleh akses langganan pada tahap ini. Dalam sesi dukungan, pengguna pusat hanya membaca sesuai peran target.

## Membuat layanan

1. Buka **Pelanggan**, pilih pelanggan aktif dan pastikan lokasi pemasangannya sudah dicatat. Siapkan paket aktif melalui **Paket internet**.
2. Pada bagian **Langganan pelanggan**, pilih **Tambah langganan**. Pilih lokasi pelanggan, paket dan bulan awal penagihan pada popup, lalu **Buat layanan tertunda**. Tombol Tambah langganan pada daftar langganan mengarahkan ke daftar pelanggan untuk memilih pelanggan terlebih dahulu.
3. Layanan baru berstatus **Tertunda**. Satu pelanggan dan satu lokasi dapat mempunyai beberapa layanan. Harga, kode, nama dan label kecepatan paket disalin oleh server; perubahan katalog berikutnya tidak mengubah salinan tersebut.

Awal penagihan memakai tanggal pertama bulan yang dipilih, dengan siklus bulanan tetap. [Tagihan bulanan](INVOICES.md) dan [pembayaran](PAYMENTS.md) sudah tersedia melalui alur terpisah; tidak ada prorata. Jangan memasukkan harga dari luar katalog. Bila koneksi terputus saat membuat layanan, simpan kembali pada popup yang sama agar kunci permintaan tetap sama; server tidak membuat layanan ganda. Jika halaman sudah ditutup, periksa daftar sebelum membuat layanan baru.

## Memperbaiki data dan mengubah status

Buka nomor layanan melalui menu **Langganan** atau rincian pelanggan. Selama Tertunda, **Perbaiki data awal** dapat mengganti lokasi, paket atau awal penagihan. Pelanggan pemilik layanan tidak dapat dipindahkan. Bila paket tidak diganti, harga tersalin tetap dipertahankan. Mengganti ke paket aktif lain mengambil salinan harga paket yang baru. Sesudah layanan aktif, data awal tidak dapat diedit pada tahap ini.

| Status sekarang | Tindakan yang tersedia |
|---|---|
| Tertunda (`PENDING`) | Aktifkan bisnis atau akhiri layanan |
| Aktif (`ACTIVE`) | Tangguhkan bisnis atau akhiri layanan |
| Ditangguhkan (`SUSPENDED`) | Pulihkan bisnis atau akhiri layanan |
| Diakhiri (`TERMINATED`) | Tidak dapat dibuka kembali; buat layanan baru bila diperlukan |

Setiap perubahan status memerlukan alasan 5–500 karakter. Periksa layanan dan status tujuan pada popup sebelum menyimpan. Jika muncul pesan data berubah, muat ulang rincian untuk memeriksa hasil terbaru. Jangan memasukkan kredensial ke alasan. Alasan terakhir hanya ditampilkan kepada peran yang boleh membaca rincian sensitif; isi bebasnya tidak disalin ke audit.

Paket yang kemudian nonaktif tetap dapat dipakai layanan lama, tetapi tidak ditawarkan untuk layanan baru. Pelanggan tidak dapat diarsipkan selama masih mempunyai layanan yang belum diakhiri. Lokasi dan pelanggan dengan riwayat layanan tidak dapat dihapus, termasuk setelah layanan diakhiri.

## Batas penagihan dan jaringan

**Status bisnis tidak mengubah router.** Aktif bukan bukti pelanggan sudah tersambung; Ditangguhkan bukan bukti akun PPPoE telah dinonaktifkan. Pemetaan router belum tersedia dan keadaan jaringan belum diamati pada tahap ini. Tidak ada penulisan router, pembayaran atau tagihan tersirat.

Impor CSV hanya membuat pelanggan; **package_code tetap dikosongkan**. Setelah impor, catat lokasi dan pilih paket melalui popup langganan. Ini mencegah terciptanya layanan atau pemetaan tanpa pilihan lokasi yang jelas.

Daftar langganan menyediakan pencarian minimal tiga karakter, penyaring status, pengurutan, paginasi dan tampilan pribadi. Kolom serta data harga hanya tersedia bagi peran yang diizinkan, termasuk ketika memulihkan tampilan tersimpan. Perubahan layanan dicatat dalam audit dengan operator, pelaku dan status sebelumnya/berikutnya.
