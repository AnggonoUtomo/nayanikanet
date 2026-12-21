# Mengelola akses Android pelanggan

Owner dan Admin dapat mengelola akses aplikasi pelanggan pada **Pelanggan → rincian pelanggan → Akses aplikasi pelanggan**. Akses ini untuk membaca data pelanggan sendiri; tidak memberikan peran staf atau akses router.

## Mengaktifkan akses

1. Pastikan kode operator, nomor, nama, dan status pelanggan yang dipilih sudah benar. Hanya pelanggan aktif dapat diberi akses.
2. Klik **Aktifkan akses Android**. Formulir dibuka sebagai popup.
3. Isi kata sandi khusus aplikasi pelanggan dan konfirmasinya. Minimal 12 karakter, memakai huruf besar, huruf kecil, dan angka. Jangan memakai kata sandi PPPoE.
4. Simpan. Status menjadi **Akses aktif**. Kata sandi tidak ditampilkan kembali setelah disimpan.
5. Sampaikan kode operator, nomor pelanggan, dan kata sandi melalui saluran pribadi yang disepakati. Tidak ada pengiriman email/SMS otomatis.

Nomor pelanggan dapat sama pada operator berbeda; karena itu kode operator wajib saat login. Akun contoh dari pengisi data awal bersifat nonaktif dan tidak mempunyai kata sandi umum.

## Mengganti kata sandi atau menonaktifkan

Klik **Ganti kata sandi pelanggan** untuk menetapkan kata sandi baru. Semua perangkat lama dikeluarkan; pelanggan harus login kembali. Pelanggan juga dapat mengganti kata sandinya sendiri melalui API dengan menyertakan kata sandi lama.

Klik **Nonaktifkan akses Android**, periksa pelanggan dalam popup, lalu konfirmasikan. Seluruh token perangkat dicabut. Tindakan ini tidak mengubah langganan, tagihan, pembayaran, atau konfigurasi router.

Jika koneksi terputus saat menyimpan, muat ulang rincian terlebih dahulu untuk mengetahui hasil. Jika ada pesan data berubah, muat ulang dan periksa tindakan operator lain; jangan mengulang secara buta.

## Memahami informasi akses

- **Belum dibuat:** pelanggan belum mempunyai akun aplikasi.
- **Akses nonaktif:** akun ada tetapi tidak dapat dipakai login.
- **Akses aktif:** akun diizinkan; status operator dan pelanggan tetap diperiksa saat digunakan.
- **Perangkat dengan token berlaku:** jumlah token yang belum kedaluwarsa, bukan bukti perangkat sedang tersambung.
- Waktu perubahan kata sandi ditampilkan dalam WIB secara konsisten pada halaman.

Kasir dan Admin Jaringan tidak memperoleh kontrol pengelolaan akses. Akun dukungan hanya membaca informasi yang diizinkan; tombol perubahan disembunyikan dan server juga menolaknya. Kata sandi tidak boleh dimasukkan ke catatan pelanggan, dokumen, atau tangkapan layar.

Lihat [panduan API Android](../api/CUSTOMER_API.md) untuk kontrak dan integrasi. Tersedianya API belum berarti aplikasi Android sudah dibuat.
