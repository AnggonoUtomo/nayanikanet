# Panduan pemeriksaan hasil sampai VS-008

Buka http://nayanikabillingnet.test/login dengan Laragon berjalan. Akun operator berada pada berkas privat `storage/app/private/through-vs008/AKUN_OPERATOR.txt`. Akun pusat tetap pada `storage/app/private/task-nn-001/AKUN_LOKAL.txt`. Jangan menyalin kata sandi ke laporan atau Git.

1. Masuk sebagai Owner operator utama. Periksa Beranda Operator, Pengaturan Operator dan Pengguna Operator. Empat peran sudah aktif. Coba ubah profil lalu muat ulang untuk memeriksa penyimpanan.
2. Masuk sebagai Admin pada jendela lain. Owner/Admin lain tidak memiliki tombol Kelola. Metode pembayaran tidak dapat diubah. Kasir/Admin Jaringan hanya mempunyai beranda pada tahap ini; fungsi bisnisnya menyusul VS terkait.
3. Masuk sebagai Super System. Akun tetap mempunyai satu peran Super System dengan seluruh izin terdaftar. Menu Operator mengelola pendaftaran/lifecycle; akses tenant menggunakan Impersonasi.
4. Buka Impersonasi, pilih Operator Contoh NusaNet lalu pengguna beserta perannya. Isi alasan/durasi dan mulai dengan Baca saja. Periksa banner dan tombol Berhenti dan kembali.
5. Untuk pemeriksaan tulis terbatas, gunakan target Owner/Admin. Profil usaha/penagihan dapat disimpan sesuai izin pusat; metode pembayaran, koneksi dan keanggotaan diblokir. Tinjau kedua pelaku pada audit.
6. Super System dapat menghentikan sesi lain dari riwayat. Jangan memakai akun contoh/kata sandi lokal pada produksi.

Kasir juga memiliki keanggotaan operator pembanding untuk membuktikan isolasi; pilih DEMO-NUSANET saat memeriksa operator utama. Sumber nusacore tidak diedit. Belum ada fitur pelanggan, tagihan, pembayaran atau router yang dapat dipakai; tahap ini menyelesaikan akses operator dan dukungan. Pengembangan berhenti pada VS-008 untuk pemeriksaan pengguna, tanpa push.
