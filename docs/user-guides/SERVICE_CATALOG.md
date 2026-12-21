# Lokasi pemasangan dan paket internet

Keadaan akses terkini: Super System mempunyai seluruh izin dan dapat bekerja langsung setelah memilih operator aktif, tanpa menjadi anggota tambahan. Super Admin tidak otomatis memperoleh hak tenant. Dalam impersonasi, hak mengikuti target dan batas sesi dukungan. Lihat [panduan siklus kerja lengkap](USER_GUIDE.md) untuk alur lintas modul dan PDF peran.

Owner dan Admin dapat mengelola lokasi dan paket pada operator aktif. Kasir dan Admin Jaringan belum mempunyai akses pengelolaan pada tahap ini. Dalam sesi dukungan, petugas pusat hanya membaca sesuai peran target; tindakan perubahan disembunyikan dan ditolak server.

## Lokasi pelanggan

Buka **Pelanggan**, pilih pelanggan, lalu periksa bagian **Lokasi pemasangan**. Satu pelanggan dapat mempunyai beberapa lokasi. Pilih **Tambah lokasi**, isi alamat dan catatan pada dialog popup, lalu **Simpan lokasi**. Gunakan **Ubah** untuk memperbaiki lokasi yang sudah ada. Alamat tidak dapat dipindahkan ke pelanggan lain.

Pelanggan harus aktif untuk menerima lokasi baru atau perubahan lokasi. **Hapus** memerlukan konfirmasi dan hanya menyembunyikan lokasi dari daftar. Lokasi yang mempunyai riwayat layanan tidak dapat dihapus. Pelanggan yang memiliki riwayat lokasi, termasuk lokasi terhapus, juga tidak dapat dihapus; gunakan arsip pelanggan bila sesuai. Jika data berubah sejak formulir dibuka, muat ulang sebelum mencoba lagi.

## Paket internet

Buka **Paket internet**, lalu **Tambah paket** atau tekan **N**. Isi kode unik per operator, nama, label kecepatan, harga bulanan, status dan deskripsi. Kode otomatis menjadi huruf besar. Harga memakai bilangan bulat rupiah antara 0 dan 999999999999. Isian menampilkan titik ribuan dan mengirim digit bulat; contoh **150000** ditampilkan sebagai **150.000**, berarti Rp150.000. Pecahan dan huruf ditolak.

Pilih **Ubah** pada baris paket untuk memperbarui data atau mengganti status Aktif/Nonaktif, lalu **Simpan paket**. Paket yang masih dipakai layanan dapat dinonaktifkan; layanan lama tetap tercatat tanpa perubahan status, harga tersalin atau konfigurasi jaringan. Paket nonaktif dipertahankan untuk riwayat dan tidak dapat dipilih untuk layanan baru. Paket tidak dihapus.

Perubahan harga tidak mengubah salinan harga yang telah disimpan sebelumnya. Layanan berlangganan memakai salinan harga tersebut; lihat [panduan langganan](SUBSCRIPTIONS.md) dan [tagihan bulanan](INVOICES.md). Label kecepatan hanya keterangan, tidak mengatur atau menjamin kecepatan router. Tabel menyediakan pencarian minimal tiga karakter, penyaring status, pengurutan, paginasi dan tampilan pribadi.

Impor CSV pelanggan masih mewajibkan **package_code kosong**, karena impor hanya membuat pelanggan; paket dipilih pada popup langganan setelah lokasi dicatat. Paket dicatat terpisah melalui katalog. Tidak ada lokasi, langganan atau pemetaan router yang dibuat otomatis oleh impor pelanggan.

Perubahan lokasi dan paket dicatat dalam audit. Alamat, catatan lokasi dan deskripsi bebas tidak disimpan dalam audit. Jangan memasukkan kredensial perangkat ke isian tersebut.
