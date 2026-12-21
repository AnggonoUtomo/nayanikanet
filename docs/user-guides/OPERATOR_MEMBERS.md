# Pengguna Operator dan peran tetap

Keadaan akses terkini: Super System mempunyai seluruh izin dan dapat bekerja langsung setelah memilih operator aktif, tanpa menjadi anggota tambahan. Super Admin tidak otomatis memperoleh hak tenant. Dalam impersonasi, hak mengikuti target dan batas sesi dukungan. Lihat [panduan siklus kerja lengkap](USER_GUIDE.md) untuk alur lintas modul dan PDF peran.

Buka Beranda Operator → Pengguna Operator. Daftar hanya memuat anggota operator aktif yang sedang dipilih. Tampilan tabel tersimpan bersifat pribadi dan terikat operator.

| Peran | Akses yang sudah tersedia |
|---|---|
| Owner | Semua pengaturan operator; tambah/kelola empat peran |
| Admin | Profil/penagihan/koneksi bawaan, baca metode pembayaran; kelola Kasir dan Admin Jaringan |
| Kasir | Baca/simulasi/draf tagihan, pembayaran, kuitansi dan laporan; tidak menerbitkan tagihan atau membatalkan pembayaran |
| Admin Jaringan | Langganan tanpa nominal, profil koneksi, connector, diagnostik dan router baca sesuai batas tahap VS-019 |

Pilih **Tambah pengguna** untuk akun baru yang wajib mengaktifkan email. Kata sandi awal harus kuat dan dibagikan secara pribadi. Untuk pengguna global yang sudah aktif dan terverifikasi, pilih **Gunakan akun aktif terverifikasi** dan isi email tepat; identitas, kata sandi serta peran global pengguna tidak berubah. Akun pusat tidak dapat ditetapkan sebagai anggota. Pengguna dapat menjadi anggota beberapa operator, dengan satu keanggotaan unik per operator.

Pilih **Kelola** untuk mengganti peran/status. Admin tidak dapat mengubah Owner/Admin atau dirinya sendiri. Owner aktif terakhir tidak dapat diubah/dinonaktifkan; penghapusan/penonaktifan/perubahan email atau penugasan peran platform melalui pengelolaan akun global juga melindungi Owner terakhir. Tetapkan Owner pengganti yang aktif lebih dahulu. Penangguhan keanggotaan hanya membatasi operator ini, bukan akun pada operator lain. Tidak tersedia peran khusus atau penghapusan data anggota.

Kirim ulang aktivasi tersedia untuk akun yang belum terverifikasi. Aktivasi tidak menghidupkan kembali keanggotaan yang sengaja ditangguhkan. Kesalahan versi berarti data telah berubah: muat ulang sebelum menyimpan, jangan menimpa diam-diam.

Pengisi contoh lokal OperatorStaffSeeder membuat akun staf/Owner pembanding dari berkas privat through-vs008/accounts.json. Aktivasi tetap melalui tautan email. Jangan memakai kata sandi/akun contoh di produksi.
