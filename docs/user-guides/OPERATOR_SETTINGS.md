# Panduan Pengaturan Operator

## Ketersediaan pada VS-004

Formulir dan penyimpanan pengaturan sudah tersedia, tetapi akses operator pada aplikasi biasa masih ditolak sampai keanggotaan nyata disambungkan pada tahap berikutnya. Ini berlaku juga bagi Super System dan Super Admin. Jangan memberi akun pusat peran Owner/Admin untuk melewati batas ini. Pendaftaran operator/Owner yang dapat digunakan dituju pada VS-006; impersonasi tenant lengkap pada VS-008.

Pengaturan Global tetap dapat digunakan untuk kebutuhan platform. Pengaturan Operator memakai tabel dan konteks tersendiri, bukan menambah data tenant ke Pengaturan Global. Tangkapan layar pengujian menggunakan data uji dan bukan sesi tenant nyata.

## Mengubah pengaturan setelah akses operator tersedia

1. Buka **Pengaturan Operator** dan periksa nama/kode operator pada judul.
2. Pilih kelompok **Profil usaha**, **Penagihan**, **Metode pembayaran**, atau **Koneksi bawaan**.
3. Ubah isian yang diperlukan, lalu pilih **Simpan pengaturan** atau tekan Ctrl+S. Perubahan dicatat dalam audit. Pindah kelompok/halaman saat ada perubahan meminta konfirmasi agar isian tidak terbuang tanpa sengaja.
4. Jika muncul pesan versi berubah, muat ulang dan periksa nilai terbaru sebelum menyimpan kembali. Jika koneksi terputus, isian di komponen tetap tersedia; jangan menganggap perubahan sudah tersimpan.

Owner dan Admin dapat mengubah profil, penagihan dan mode bawaan. Hanya Owner dapat mengubah metode pembayaran. Kasir dan Admin Jaringan tidak mempunyai akses ke halaman ini. Pembatasan diberlakukan di server, termasuk pada permintaan langsung.

## Aturan isian

- Nama dan alamat usaha wajib saat menyimpan profil. Nama dan zona waktu memiliki satu sumber pada data operator; tidak disalin menjadi pengaturan kedua.
- Tanggal terbit/jatuh tempo 1–28. Jatuh tempo sama atau sesudah tanggal terbit. Masa tenggang 0–31 hari.
- Awalan nomor tagihan/kuitansi memakai huruf besar, angka, garis bawah atau tanda hubung, maksimal 20 karakter. Nilai awal `INV` dan `KWT`.
- Metode manual yang tersedia: Tunai dan Transfer manual; pilih sedikitnya satu. Ini tidak menambahkan gerbang pembayaran.
- Mode bawaan: Local Connector, Secure Tunnel, atau Direct API-SSL. Pemilihan ini tidak membuat atau memindahkan koneksi aktif.
- Pratinjau penagihan hanya contoh tanggal dan awalan. Formulir tidak menerbitkan tagihan, mengubah transaksi lama, memutus layanan, atau memulihkan layanan.

Jangan masukkan kata sandi, token, alamat akses router, sertifikat, atau identitas connector ke pengaturan umum. Kunci yang tidak dikenal ditolak; isian yang ditolak tidak disalin ke sesi isian lama. Audit menampilkan keterangan perubahan dengan nilai pribadi disamarkan.

## Data contoh untuk pengembang

Pengisi contoh hanya dapat dijalankan pada lingkungan `local` atau `testing`, secara eksplisit:

```powershell
php artisan db:seed --class="App\Modules\NusaNet\OperatorManagement\Infrastructure\Seeders\OperatorDemoSeeder"
```

Perintah membuat operator `DEMO-NUSANET` berstatus DRAFT serta tiga nilai penagihan awal. Pengulangan tidak menggandakan atau menimpa data yang sudah disunting. Tidak membuat akun, keanggotaan atau operator aktif. Pengisi ini tidak dijalankan pada DB aplikasi saat penerimaan VS-004.
