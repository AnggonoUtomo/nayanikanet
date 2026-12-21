# Profil koneksi jaringan

Owner dan Admin Jaringan membuka **Koneksi jaringan** untuk membuat draf, memperbaiki draf/penolakan dan mengajukan pemeriksaan. Admin membaca; Kasir tidak memperoleh menu ini. Dukungan pusat membaca sesuai akun target dan tidak mengubah profil. Pemeriksaan serta keputusan pusat dilakukan Super Admin/Super System berizin melalui **Koneksi jaringan** pada kelompok Platform.

Pilih **Buat profil koneksi**, isi nama dan salah satu mode berikut, lalu **Simpan draf**. Formulir memakai popup. Mode tetap sejak profil dibuat; perubahan mode yang sudah digunakan mengikuti alur migrasi terpisah.

- **Local Connector**, direkomendasikan: perangkat lokal membuka koneksi keluar ke cloud. Kata sandi router tetap disimpan pada perangkat lokal.
- **Secure Tunnel**: isi kode identitas peer, yaitu identitas pihak tunnel, bukan private key. Rute dan kompatibilitas RouterOS 6/7 perlu ditinjau.
- **Direct API-SSL**: isi host IP publik/domain tanpa URL atau kata sandi, port dan daftar sumber NusaNet yang diizinkan. Maksimal 16 IP/CIDR publik; CIDR adalah cara menulis rentang alamat, misalnya satu alamat IPv4 dengan akhiran /32. Rentang dibatasi IPv4 /24–32 dan IPv6 /64–128; sumber terbuka atau jaringan lokal ditolak. Verifikasi sertifikat TLS wajib aktif.

Nama dan persyaratan bukan tempat menyimpan rahasia. Formulir menolak kolom kata sandi, token, private key dan perintah bebas. Pada tahap ini host hanya metadata persyaratan; menyimpannya tidak membuka koneksi atau melakukan pencarian DNS.

Buka rincian profil dan pilih **Ajukan pemeriksaan**, lalu isi alasan. Pengajuan menjadi **Menunggu pemeriksaan**. Pusat dapat menyetujui menjadi **Penyiapan**, atau menolak dengan alasan. Profil ditolak dapat diperbaiki menjadi draf dan diajukan kembali. Persetujuan tidak langsung mengaktifkan koneksi.

Pusat memilih **Catat penyiapan** dan meninjau semua persyaratan mode. Connector menjadi **Menunggu pemasangan**; mode lain **Menunggu verifikasi**. Centang pada daftar ini hanya mencatat peninjauan persyaratan, bukan keberhasilan pembacaan perangkat.

**Verifikasi tanpa perubahan** hanya boleh menghasilkan bukti dari pemeriksa server yang terikat operator/profil/konfigurasi. Bukti lulus berlaku lima menit dan aktivasi memeriksa ulang kesesuaiannya. Hasil gagal, salah identitas, usang atau belum diketahui tidak dapat mengaktifkan profil. Hasil pemeriksaan lama tidak boleh mengalahkan penonaktifan atau pemeriksaan baru.

**Keadaan terkini:** Local Connector sudah mempunyai pemasangan, sinyal dan diagnostik bertanda identitas sebagai bukti verifikasi sesuai revisi. Jalur Secure Tunnel/Direct API-SSL belum diterapkan (VS-021/022 belum dibuka). Pengujian perangkat nyata VS-019 masih ditunda; hasil contoh/pemeriksa pengujian bukan bukti router produksi. Tombol **Aktifkan profil** hanya muncul ketika ada bukti lulus yang benar-benar sah. Lihat [alur koneksi](USER_GUIDE.md#koneksi) dan [batas router](USER_GUIDE.md#router).

Pusat dapat **Nonaktifkan profil** dengan alasan. Tindakan ini mencabut kelayakan profil untuk digunakan; tidak mengubah router atau memutus pelanggan secara otomatis. Profil lain tidak dinonaktifkan secara massal. Satu router/satu profil aktif diatur saat modul router tersedia.

Riwayat tetap disimpan dan tidak dapat dihapus melalui aplikasi. Rincian memperlihatkan 30 peristiwa terbaru. Jika versi berubah atau sambungan terputus saat menyimpan, muat ulang dan periksa riwayat sebelum membuat permintaan baru. Pengulangan permintaan yang sama tidak membuat profil atau keputusan ganda.

Gunakan tombol **?** untuk panduan sesuai izin. Semua profil contoh masih belum aktif dan tidak memakai kredensial nyata.
