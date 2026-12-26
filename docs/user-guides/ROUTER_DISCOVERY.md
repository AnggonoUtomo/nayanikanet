# Router dan penemuan PPP hanya baca

Pembaruan VS-023: paket terkini 0.5.0 menambah tugas tulis per pelanggan melalui akses terpisah. Bagian diagnostik/penemuan pada panduan ini tetap hanya membaca. Lihat [penyiapan operasi pelanggan](../network/NETWORK_JOBS_SETUP.md) dan [batas kesesuaian produksi](../network/PRODUCTION_COMPATIBILITY.md). Hasil lama yang disebutkan tetap bukti historis.


Menu **Router** tersedia bagi Owner untuk membaca dan Admin Jaringan untuk mendaftarkan serta meminta pembacaan. Admin/Kasir tidak memperoleh menu. Dukungan mengikuti akun target dan hanya membaca. Semua perubahan diperiksa kembali oleh server.

## Menyiapkan jalur

1. Unduh connector 0.5.0 dari Pemasangan Connector. Gunakan identitas baru; jangan memakai identitas uji yang telah dicabut.
2. Pasangkan pada profil Local Connector yang sudah disetujui pusat. Jalankan `run` atau `jobs` dan minta diagnostik melalui Tugas Jaringan.
3. Pusat melakukan verifikasi setelah diagnostik selesai dan sinyal mutakhir. Diagnostik harus sesuai versi/revisi instalasi dan profil. Pusat mengaktifkan profil secara terpisah saat bukti masih berlaku. Ini memverifikasi jalur program, bukan kesehatan router.
4. Siapkan akun integrasi RouterOS dengan izin baca/API yang cukup. API-SSL harus menggunakan sertifikat tepercaya; tidak ada pilihan melewati pemeriksaan TLS. Jangan menambah izin tulis untuk mengatasi kegagalan pembacaan.

Kredensial disimpan melalui `secret-put --reference router-utama --state-dir DIREKTORI_PRIVAT`, dengan JSON dari stdin (masukan standar proses). Lihat [panduan tugas](CONNECTOR_JOBS.md) untuk masukan privat tanpa kata sandi pada argumen/riwayat perintah. Kolom lokal adalah `host`, `port`, `username`, `password`, serta `ca` dan `server_name` opsional. `ca` menunjuk berkas CA lokal; `server_name` harus cocok dengan sertifikat. Gunakan port API-SSL yang dikonfigurasi perangkat; alamat/akun/kata sandi/CA tidak dikirim ke cloud.

Hentikan program sebelum mengganti penyimpanan lokal; gunakan akun OS pemilik identitas/DPAPI. Jalankan kembali sesudahnya. [Batas keamanan](../connector/CONNECTOR_SECURITY.md) tetap berlaku.

## Mendaftarkan dan membaca

Klik **Daftarkan router**. Isi nama, connector pada profil aktif, dan referensi yang sama dengan penyimpanan lokal. Satu connector dapat memiliki beberapa referensi/router. Referensi yang sudah terdaftar pada connector tersebut ditolak. Pendaftaran menghasilkan **Belum diuji**, bukan dukungan perangkat terkonfirmasi.

Klik **Periksa kemampuan**, isi alasan, lalu kirim. Program membaca identitas, versi tepat, model/arsitektur, lama menyala, identitas unik, izin akun integrasi serta kemampuan PPP. Klik **Muat ulang kondisi** untuk membaca hasil terbaru. Pembacaan berhasil tetap **Terbatas** selama matriks versi/model/jalur nyata belum lulus. Nomor seri hanya dipakai lokal untuk membentuk sidik identitas; nomor seri mentah tidak dikirim.

Klik **Temukan data PPP** untuk meminta profil, akun `pppoe`/`any`, serta sesi aktif PPPoE. Buka rincian dan pilih kelompok data; sepuluh baris ditampilkan per halaman. Owner tidak memperoleh daftar nama akun/sesi pada props halaman. Tidak ada pencocokan langganan, adopsi MANAGED, perubahan kata sandi atau pengakhiran sesi.

Hasil dibatasi maksimal 250 baris per kelompok, 4.096 bita per kata protokol, 1 MiB respons pembacaan, 12.000 bita hasil aman dan 25 detik pelaksanaan. Jika batas terlampaui, tampilkan kegagalan; jangan menganggap hasil parsial sebagai daftar lengkap. Penelusuran bertahap untuk instalasi besar belum tersedia.

## Memahami hasil

- **Belum diuji:** belum ada hasil yang sah.
- **Terbatas:** pembacaan berhasil atau identitas unik belum cukup; bukan sertifikasi semua versi RouterOS.
- **Tidak terjangkau:** baca rincian kode. Penyebab dapat berupa referensi lokal tidak tersedia, TLS, autentikasi, izin atau jaringan. Ini tidak menyatakan pelanggan OFFLINE.
- **Belum didukung:** versi/autentikasi belum didukung. Connector 0.5.0 mendukung login modern serta login lama RouterOS 6 melalui API-SSL tervalidasi. Tantangan login rusak atau versi di luar RouterOS 6/7 tetap ditolak. Ini tidak berarti seluruh perangkat telah lulus pengujian nyata.
- **Konflik identitas:** sidik sudah digunakan router/operator lain atau berbeda dari sidik sebelumnya. Sistem tidak memindahkan kepemilikan otomatis dan tidak mengadopsi hasil.
- **Perlu pemeriksaan:** tugas mungkin telah dilaksanakan tetapi hasil belum diketahui. Program tidak mengulang tugas terkonfirmasi secara otomatis.

Permintaan baru menggantikan tugas lama router yang sama. Hasil lama tidak mengalahkan revisi baru. Pengamatan lama, instalasi dicabut, dan permintaan terbaru tanpa hasil ditandai perlu diperbarui. Kondisi sesi hanya pengamatan pada waktu tertentu, bukan kondisi pelanggan saat ini.

## Keadaan penerimaan VS-019

Windows 0.4.0, aplikasi HTTPS, diagnostik, aktivasi jalur, pendaftaran lewat popup dan kegagalan aman tanpa kredensial telah diperiksa. Tes protokol sintetis meniru respons ROS6/7; **bukan perangkat RouterOS nyata**. Linux baru dibangun. Matriks perangkat ROS6/7 tetap **NOT_VERIFIED**, sehingga VS-019 belum selesai penuh. Identitas/profil uji aplikasi telah dicabut/dinonaktifkan dan tidak boleh dipakai kembali. Lihat [matriks](../network/ROUTEROS_COMPATIBILITY.md).

## RouterOS 6.42.3

Gunakan connector minimal 0.5.0 untuk login lama. Router tidak perlu diperbarui hanya untuk menyesuaikan cara login connector ini, tetapi layanan API-SSL tetap harus memiliki sertifikat yang dipercaya komputer connector. Port 8729 yang terjangkau saja belum membuktikan TLS atau login berhasil. Cek nilai Certificate pada Winbox > IP > Services > api-ssl dan sediakan akun integrasi baca/API melalui penyimpanan privat lokal. Jangan mengirim kata sandi lewat chat atau menyimpannya pada dokumen.

Dukungan login lama dan penolakan respons tidak sah telah diuji sintetis. Pembacaan perangkat RB951Ui-2HnD/6.42.3 yang dilaporkan pengguna tetap NOT_VERIFIED sampai TLS dan pembacaan nyata berhasil. Ini tidak menambahkan pencocokan MANAGED atau operasi tulis.
