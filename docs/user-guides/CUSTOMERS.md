# Pelanggan dan impor CSV

Keadaan akses terkini: Super System mempunyai seluruh izin dan dapat bekerja langsung setelah memilih operator aktif, tanpa menjadi anggota tambahan. Super Admin tidak otomatis memperoleh hak tenant. Dalam impersonasi, hak mengikuti target dan batas sesi dukungan. Lihat [panduan siklus kerja lengkap](USER_GUIDE.md) untuk alur lintas modul dan PDF peran.

Masuk sebagai Owner atau Admin, pilih operator, lalu buka **Pelanggan**. Daftar, pencarian dan penyaring hanya memuat pelanggan operator aktif. Kasir dan Admin Jaringan belum mempunyai akses pengelolaan pelanggan pada tahap ini. Pada sesi dukungan, pengguna pusat hanya boleh membaca sesuai peran target; tombol perubahan dan impor tidak ditampilkan.

Pilih **Tambah pelanggan** untuk membuka dialog popup di tengah layar dan mengisi nomor, nama, telepon, catatan dan status. Nomor diubah menjadi huruf besar dan harus unik pada operator tersebut. Nomor yang sudah dihapus tetap dicadangkan. Telepon memuat 7–15 angka; tanda tambah awal, spasi, kurung dan tanda hubung boleh digunakan. Jangan memasukkan kredensial perangkat ke catatan.

Buka nomor atau nama untuk melihat rincian. **Ubah pelanggan** membuka dialog popup untuk mengedit data dan menyimpan perubahan, sedangkan **Arsipkan** mempertahankan pelanggan di daftar dengan status Diarsipkan. Arsip tidak memutus router dan ditolak bila masih ada layanan yang belum diakhiri. **Hapus pelanggan** memerlukan konfirmasi dan hanya menyembunyikan data dari daftar, tanpa penghapusan fisik. Pelanggan yang mempunyai riwayat layanan, lokasi atau tagihan tidak dapat dihapus. Jika muncul pesan data berubah, muat ulang rincian sebelum mengulang perubahan.

Lokasi pemasangan dan katalog paket tersedia; lihat [panduan lokasi dan paket](SERVICE_CATALOG.md). Layanan dapat dibuat melalui [popup langganan](SUBSCRIPTIONS.md); tagihan dan pengelolaan jaringan mengikuti tahap berikutnya.

## Mengimpor pelanggan

1. Pilih **Impor CSV**, lalu **Unduh format contoh**. CSV adalah berkas teks bertabel yang dipisahkan koma. Gunakan UTF-8, maksimal 1 MiB dan 1.000 baris data.
2. Pertahankan judul kolom berikut beserta urutannya. `number` adalah nomor pelanggan, `name` nama, `phone` telepon, `notes` catatan, `status` status, dan `package_code` kode paket. Status memakai `ACTIVE` untuk Aktif atau `ARCHIVED` untuk Diarsipkan. **Kosongkan package_code** karena pengaitan paket memerlukan alur langganan. Nilai paket terisi akan ditolak, bukan diabaikan.
3. Pilih berkas dan **Pratinjau berkas**. Periksa hasil setiap baris. Pratinjau belum membuat pelanggan; konfirmasinya berlaku 15 menit dan hanya berada di memori halaman. Memuat ulang halaman menghapus pratinjau.
4. Pilih **Simpan … pelanggan yang sah**. Hanya baris valid yang dibuat. Hasil menampilkan nomor baris, nomor pelanggan dan pesan berhasil/gagal. Tidak ada pembuatan layanan atau pemetaan router.

```csv
number,name,phone,notes,status,package_code
PLG-001,Nama Contoh,081234567890,Contoh lokal,ACTIVE,
```

**Periksa ulang hasil penyimpanan** aman digunakan setelah koneksi terganggu. Mengunggah ulang berkas yang sama pada operator yang sama juga menampilkan hasil penyimpanan sebelumnya; pelanggan tidak dibuat dua kali. Untuk memperbaiki kegagalan, buat berkas baru berisi baris yang gagal saja. Pelanggan yang sudah dibuat tidak perlu disertakan kembali.

Perubahan dan penyimpanan impor dicatat di audit dengan operator serta pelaku. Berkas CSV mentah, token konfirmasi, telepon dan isi catatan bebas tidak dimasukkan ke audit pelanggan.
