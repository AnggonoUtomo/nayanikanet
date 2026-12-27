# Panduan pengguna NusaNet Cloud

Edisi: 27 Desember 2026. Versi: 1.5.

> Naskah ini dibuat dari resources/content/user-guide.json. Ubah sumber tersebut lalu jalankan node scripts/docs/build-user-guide.mjs agar halaman, naskah dan PDF tetap sama.

Siklus kerja dari awal sampai akhir, langkah per peran, screenshot dan pemeriksaan hasil.

## Daftar isi

1. [Mulai di sini dan cara membaca](#mulai)
2. [Alur usaha dari awal sampai akhir](#alur-umum)
3. [Pembagian hak dan tanggung jawab](#matriks-peran)
4. [Aktivasi, masuk dan memilih operator](#masuk)
5. [Membuat dan mengelola operator](#pusat)
6. [Menyiapkan profil dan aturan operator](#pengaturan)
7. [Mengundang dan mengelola staf](#anggota)
8. [Membuat paket internet](#paket)
9. [Mendaftarkan dan mengubah pelanggan](#pelanggan)
10. [Mengimpor pelanggan dari CSV](#impor)
11. [Menambahkan lokasi pemasangan](#lokasi)
12. [Membuat, mengaktifkan dan mengakhiri langganan](#langganan)
13. [Simulasi dan pembuatan tagihan bulanan](#tagihan)
14. [Menerbitkan, membaca dan membatalkan tagihan](#penerbitan)
15. [Mencatat pembayaran sebagian atau lunas](#pembayaran)
16. [Kuitansi dan koreksi pembayaran](#kuitansi)
17. [Memeriksa dasbor, piutang dan laporan](#laporan)
18. [Profil koneksi dan persetujuan pusat](#koneksi)
19. [Menyiapkan akses Direct API-SSL](#direct-api-ssl)
20. [Memindahkan dan memulihkan jalur satu router](#perpindahan-koneksi)
21. [Memasang, memantau dan mencabut connector](#connector)
22. [Meminta dan membaca diagnostik connector](#diagnostik)
23. [Mendaftarkan dan membaca router: batas uji](#router)
24. [Mencocokkan akun PPPoE dengan langganan](#pemetaan)
25. [Memberi akses API kepada pelanggan](#android)
26. [Menangguhkan, mengakhiri dan mengarsipkan](#penutupan)
27. [Keamanan, bantuan dan pemeliharaan](#pemeliharaan)
28. [Jalur kerja Super System](#peran-super-system)
29. [Jalur kerja Super Admin](#peran-super-admin)
30. [Jalur kerja Owner](#peran-owner)
31. [Jalur kerja Admin](#peran-admin)
32. [Jalur kerja Kasir](#peran-kasir)
33. [Jalur kerja Admin Jaringan](#peran-admin-jaringan)
34. [Kendala umum dan istilah penting](#kendala)
35. [Menghentikan, memulihkan dan memeriksa satu pelanggan](#operasi-pelanggan)
36. [Memindahkan hasil lab ke pemasangan nyata](#kesesuaian-produksi)
37. [Membaca ringkasan operasi](#ringkasan-operasi)
38. [Mengunduh pelanggan, tagihan dan pembayaran](#ekspor-operasional)
39. [Setelah memulihkan cadangan](#pemulihan-aman)
40. [Mencatat keputusan uji coba yang sebenarnya](#penerimaan-uji-coba)

<a id="mulai"></a>

## 1. Mulai di sini dan cara membaca

Panduan ini menjelaskan pekerjaan dari penyiapan usaha sampai penutupan layanan. Baca alur umum dahulu, kemudian ikuti jalur peran Anda. Contoh memakai data demo, bukan transaksi yang harus dibuat ulang.

**Pelaksana:** Seluruh staf. Pelanggan akhir memakai identitas API terpisah; bukan akun staf.

**Sebelum mulai:** Akun staf aktif dan sudah memverifikasi email. Peran dan izin telah diberikan oleh penanggung jawab.

**Letak menu:** Akun > Panduan pengguna. Tombol ? pada halaman membuka bantuan singkat.

1. **Pilih bacaan.** Pilih Panduan lengkap atau nama peran. Pilihan bacaan hanya menyaring penjelasan; tidak mengganti akun, operator atau hak akses. Ketik kata pada Cari panduan untuk mencari isi bab.

2. **Buka bab yang diperlukan.** Gunakan daftar isi. Tautan Baca alur lengkap pada panel ? menuju bab yang berkaitan dengan halaman saat ini. Unduh PDF lengkap atau PDF sesuai peran untuk dibaca tanpa koneksi.

3. **Kenali gambar dan status.** Setiap screenshot bernomor memuat kondisi contoh dan peran pengambil gambar. Data contoh tidak membuktikan router nyata sudah bekerja. Label belum tersedia berarti fitur belum dapat dipakai, bukan tombol yang tersembunyi.

4. **Simpan catatan pekerjaan.** Catat nomor pelanggan, langganan, tagihan atau kuitansi saat meminta bantuan. Jangan mengirim kata sandi, token, kunci privat, bukti transfer lengkap atau konfigurasi router ke ruang percakapan umum.

**Hasil yang diharapkan:** Anda menemukan langkah dan pemeriksaan hasil untuk pekerjaan yang sesuai tanggung jawab.

**Periksa hasil:** Nama operator dan akun pada aplikasi benar; Anda membaca edisi 21 Desember 2026.

**Jika ada kendala:** Jika menu tidak muncul, periksa Akses saya dan operator aktif. Jangan memakai URL tebakan atau akun bersama untuk melewati pembatasan.

> Menu dan tombol tanpa izin tidak ditampilkan. Informasi yang boleh dibaca masih dapat muncul sebagai teks. Kontrol dapat nonaktif selama proses atau ketika isian belum valid.

> Screenshot diambil melalui halaman baca atau pembukaan popup tanpa menyimpan transaksi. Tidak ada tindakan perangkat pada penyusunan panduan.

![Halaman panduan lengkap dengan daftar isi dan pilihan peran.](../../public/guides/manual/01-panduan.png)

Gambar 1. Halaman panduan lengkap dengan daftar isi dan pilihan peran. Akun: Super System. Data contoh; bukan bukti perangkat nyata.

<a id="alur-umum"></a>

## 2. Alur usaha dari awal sampai akhir

Urutan ini menjadi pegangan bersama agar administrasi, keuangan dan jaringan tidak tercampur. Satu pelanggan dapat mempunyai beberapa lokasi dan beberapa layanan.

**Pelaksana:** Pusat, Owner, Admin, Kasir dan Admin Jaringan sesuai pembagian tugas.

**Sebelum mulai:** Operator telah disetujui dan penanggung jawab setiap tahap diketahui.

**Letak menu:** Operator, Pengaturan operator, Pelanggan, Paket, Langganan, Tagihan, Pembayaran, Laporan penagihan dan menu jaringan.

1. **Siapkan akses dan usaha.** Pusat membuat operator beserta Owner. Owner mengaktifkan akun, memeriksa profil dan aturan penagihan, lalu memberi akses staf. Admin Jaringan menyiapkan koneksi secara terpisah.

2. **Daftarkan layanan.** Owner/Admin membuat paket, pelanggan dan lokasi. Buat langganan berstatus Tertunda, periksa salinan harga dan bulan mulai, kemudian aktifkan ketika keputusan usaha sudah benar.

3. **Tagih dan terima uang.** Simulasikan tagihan bulanan, simpan draf, periksa lalu terbitkan. Owner/Kasir mencatat penerimaan yang benar-benar diterima. Pembayaran dapat beberapa kali sampai sisa nol. Serahkan kuitansi untuk pembayaran terkonfirmasi.

4. **Pantau dan koreksi.** Periksa laporan serta piutang. Koreksi pembayaran melalui pembatalan beralasan oleh Owner; jangan mengedit riwayat. Ubah status langganan berdasarkan keputusan usaha. Pembayaran tidak memulihkan router otomatis.

5. **Akhiri dengan jejak lengkap.** Akhiri langganan, selesaikan kewajiban yang masih sah, arsipkan pelanggan bila semua layanan selesai, dan pertahankan tagihan/kuitansi. Penutupan operator oleh pusat tidak menghapus riwayat.

**Hasil yang diharapkan:** Satu rangkaian dapat ditelusuri: operator > pelanggan > lokasi > langganan > tagihan > pembayaran > kuitansi > laporan.

**Periksa hasil:** Status langganan, status pembayaran dan kondisi router diperiksa masing-masing; ketiganya tidak dianggap sama.

**Jika ada kendala:** Jika proses terputus, muat ulang rincian dan cari hasil terakhir sebelum mengulang. Jangan membuat transaksi pengganti hanya karena pesan berhasil belum terlihat.

> Contoh lintas bab: paket Rp150.000 per bulan, periode 1 Januari 2027, pembayaran Rp100.000 lalu Rp50.000. Angka dan tanggal hanya ilustrasi.

<a id="matriks-peran"></a>

## 3. Pembagian hak dan tanggung jawab

Tabel menjelaskan peran bawaan. Izin aktual diperiksa server; penyesuaian izin dapat mengubah menu yang terlihat. Super System tetap satu peran dengan seluruh izin, bukan gabungan beberapa peran yang ditempelkan.

**Pelaksana:** Penanggung jawab akses dan seluruh pemakai.

**Sebelum mulai:** Akun terverifikasi dan operator aktif untuk pekerjaan tenant.

**Letak menu:** Akun > Akses saya; Pengguna; Peran; Pengguna Operator.

| Peran | Pekerjaan utama | Batas yang perlu diingat |
| --- | --- | --- |
| Super System | Seluruh menu sistem, pusat dan operator yang dipilih. | Tetap tunduk validasi, jejak audit dan batas fitur yang sudah tersedia. |
| Super Admin | Operator pusat dan persetujuan/penyiapan koneksi sesuai izin. | Tidak otomatis menerima akses tenant atau pengaturan sistem penuh. |
| Owner | Usaha, anggota, pelanggan, layanan, tagihan, pembayaran, laporan. | Jaringan: profil dan connector; tugas baca/ekspor dan router baca. Tidak meminta penemuan PPP sebagai Owner. |
| Admin | Pelanggan, lokasi, paket, langganan, draf/penerbitan/pembatalan tagihan. | Pembayaran dan metode pembayaran hanya baca; anggota terbatas Kasir/Admin Jaringan. |
| Kasir | Baca tagihan, membuat draf tagihan, mencatat pembayaran, kuitansi dan laporan. | Tidak menerbitkan tagihan, membatalkan pembayaran atau mengelola pelanggan/jaringan. |
| Admin Jaringan | Profil koneksi, connector, diagnostik, pendaftaran dan pembacaan router. | Langganan hanya baca tanpa nominal; tidak menerima menu keuangan atau pengelolaan pelanggan. |

1. **Periksa identitas aktif.** Baca nama akun dan operator sebelum bertindak. Pengguna staf bersifat global; keanggotaan operator menentukan tempat dan peran kerjanya.

2. **Beri hak secukupnya.** Owner mengelola seluruh peran operator. Admin hanya mengelola Kasir dan Admin Jaringan. Jangan memakai Super System untuk pekerjaan kasir harian.

3. **Bedakan bacaan dan tindakan.** Membaca PDF suatu peran tidak memberi hak peran tersebut. Saat impersonasi, akun mengikuti hak pengguna yang sedang diwakili; akhiri impersonasi untuk kembali ke kewenangan asli.

**Hasil yang diharapkan:** Setiap pekerjaan mempunyai pelaksana dan pemberi persetujuan yang jelas.

**Periksa hasil:** Periksa Akses saya setelah perubahan; muat ulang halaman bila menu belum mengikuti kondisi terbaru.

**Jika ada kendala:** Jika hak yang tampil tidak sesuai, hubungi Owner atau pengelola pusat. Jangan menaikkan peran sendiri.

<a id="masuk"></a>

## 4. Aktivasi, masuk dan memilih operator

Akun staf harus aktif dan emailnya terverifikasi. Akun pelanggan Android tidak dapat dipakai untuk masuk ke ruang kerja staf.

**Pelaksana:** Staf dan pengundang akun.

**Sebelum mulai:** Alamat email yang benar dan undangan aktivasi atau akun yang sudah sah.

**Letak menu:** Halaman masuk; email aktivasi; Pilih operator; Profil saya.

1. **Aktifkan akun.** Buka email aktivasi, periksa pengirim dan ikuti tautannya. Tautan aktivasi berlaku 60 menit. Bila kedaluwarsa, minta pengiriman ulang melalui alur aktivasi yang tersedia; jangan membuat akun kedua.

2. **Masuk secara pribadi.** Gunakan email dan kata sandi sendiri. Bila lupa kata sandi, gunakan pemulihan pada halaman masuk. Jangan mengirim kata sandi lewat tangkapan layar atau membagikan sesi.

3. **Pilih operator yang benar.** Staf memilih operator dari keanggotaan aktifnya. Super System dapat memilih operator aktif tanpa menjadi anggota. Bila membuka halaman operator tanpa konteks, pilih operator lalu kembali ke halaman tujuan.

4. **Periksa ruang kerja.** Cocokkan operator pada judul/penunjuk konteks, nama akun dan Akses saya. Gunakan Ctrl+K untuk mencari menu yang diizinkan, ? untuk bantuan, dan Esc untuk menutup dialog.

5. **Akhiri sesi.** Keluar setelah selesai, terutama pada komputer bersama. Ganti operator melalui pemilih yang tersedia sebelum mengerjakan data usaha lain.

**Hasil yang diharapkan:** Ruang kerja menampilkan menu sesuai akun dan operator aktif.

**Periksa hasil:** Tidak ada penanda impersonasi yang tidak Anda maksudkan. Operator tujuan sesuai dokumen kerja.

**Jika ada kendala:** Tidak ada pilihan operator: minta Owner memeriksa keanggotaan dan status operator. Operator ditangguhkan/ditutup tidak dapat dipakai untuk kegiatan biasa. Permintaan simpan tanpa konteks ditolak; pilih konteks dari antarmuka lalu ulangi setelah memeriksa hasil.

![Pemilihan operator aktif sebelum mengakses pekerjaan tenant.](../../public/guides/manual/02-operator.png)

Gambar 2. Pemilihan operator aktif sebelum mengakses pekerjaan tenant. Akun: Super System. Data contoh; bukan bukti perangkat nyata.

<a id="pusat"></a>

## 5. Membuat dan mengelola operator

Operator adalah usaha RT/RW Net pengguna aplikasi. Owner adalah staf penanggung jawab usaha tersebut, bukan peran pusat.

**Pelaksana:** Super Admin sesuai izin; Super System memiliki seluruh izin.

**Sebelum mulai:** Data usaha, kode operator unik, nama/email Owner dan jalur penyerahan akses privat.

**Letak menu:** Platform > Operator.

1. **Buat operator.** Pilih tambah operator, isi kode, nama dan zona waktu. Isi identitas Owner dan kata sandi awal yang kuat sesuai validasi. Periksa email sebelum menyimpan karena aktivasi dikirim ke alamat itu.

2. **Pantau aktivasi.** Catat operator dan Owner yang dibuat. Kondisi awal dapat Draf atau Menunggu aktivasi; tunggu Owner memverifikasi email. Pengiriman ulang aktivasi tidak berarti membuat operator/Owner baru.

3. **Aktifkan sesuai kesiapan.** Buka rincian dan baca status serta syarat yang ditampilkan. Owner harus aktif dan terverifikasi sebelum operasi yang mensyaratkannya. Gunakan alasan yang jelas pada perubahan status.

4. **Kelola penangguhan.** Penangguhan membatasi akses operasional operator. Ini tidak menghentikan router, tidak membatalkan pembayaran dan tidak menghapus tagihan.

5. **Tutup secara terkendali.** Penutupan bersifat akhir dan mempertahankan riwayat. Selesaikan penghalang yang ditampilkan; data operasional dapat membuat penutupan ditolak. Jangan menghapus data untuk memaksa lolos.

**Hasil yang diharapkan:** Operator memiliki Owner sah dan status yang dapat ditelusuri melalui audit.

**Periksa hasil:** Periksa kode, zona waktu, status Owner dan status operator pada rincian; pastikan tidak ada entri ganda.

**Jika ada kendala:** Email sudah digunakan atau perubahan ditolak: baca kesalahan dan periksa pengguna yang sudah ada. Jangan mengganti identitas orang lain untuk melanjutkan.

<a id="pengaturan"></a>

## 6. Menyiapkan profil dan aturan operator

Pengaturan operator hanya berlaku pada usaha yang dipilih. Pengaturan Global mengatur aplikasi secara menyeluruh dan merupakan kewenangan sistem.

**Pelaksana:** Owner dan Admin untuk profil/penagihan; metode pembayaran diubah Owner. Super System dapat mengelola semuanya.

**Sebelum mulai:** Operator aktif, profil usaha dan keputusan tanggal penagihan sudah disepakati.

**Letak menu:** Operator > Pengaturan operator.

1. **Lengkapi profil.** Periksa nama usaha, alamat dan zona waktu. Gunakan informasi yang ingin muncul pada dokumen pelanggan. Jangan memasukkan kata sandi router atau token ke catatan usaha.

2. **Atur jadwal bulanan.** Tentukan hari terbit dan jatuh tempo antara 1-28; jatuh tempo tidak boleh sebelum hari terbit. Masa tenggang 0-31 hari adalah data kebijakan, bukan pemicu pemutusan otomatis.

3. **Periksa penomoran.** Atur awalan nomor tagihan dan kuitansi, maksimal 20 karakter huruf besar/angka/garis bawah/tanda hubung. Awalan awal INV dan KWT. Riwayat dokumen yang sudah dibuat tidak ditulis ulang.

4. **Pilih metode penerimaan.** Owner mengaktifkan Tunai dan/atau Transfer manual; setidaknya satu metode harus aktif. Admin membaca daftar ini. Ini pencatatan penerimaan manual, bukan gerbang pembayaran.

5. **Simpan dan periksa ulang.** Muat ulang pengaturan setelah simpan. Mode koneksi bawaan hanya metadata pilihan; belum memasang program atau membuka koneksi perangkat.

**Hasil yang diharapkan:** Profil, jadwal dan metode penerimaan tersedia untuk transaksi berikutnya.

**Periksa hasil:** Buat keputusan tanggal sebelum menghasilkan tagihan; rincian tagihan menyimpan salinan aturan saat dibuat.

**Jika ada kendala:** Jika perubahan bersamaan ditolak, muat ulang lalu bandingkan versi terbaru; jangan menimpa hasil staf lain.

<a id="anggota"></a>

## 7. Mengundang dan mengelola staf

Satu identitas staf dapat bekerja pada beberapa operator. Perubahan keanggotaan tidak sama dengan mengganti akun global.

**Pelaksana:** Owner: semua peran operator. Admin: Kasir dan Admin Jaringan. Super System: seluruh izin.

**Sebelum mulai:** Operator aktif, email staf benar dan peran disetujui penanggung jawab.

**Letak menu:** Operator > Pengguna Operator.

1. **Undang orang yang benar.** Cari email terlebih dahulu. Untuk staf baru, ikuti popup pembuatan/undangan dan minta aktivasi email. Untuk akun global yang sudah aktif/terverifikasi, tambahkan keanggotaan tanpa mengubah identitas atau kata sandinya.

2. **Tentukan peran.** Pilih Owner, Admin, Kasir atau Admin Jaringan sesuai batas pelaksana. Admin tidak dapat membuat Owner/Admin atau menaikkan haknya sendiri. Akun pusat yang dicadangkan tidak dijadikan anggota operator.

3. **Periksa hasil.** Pastikan anggota tercatat satu kali pada operator yang benar, status aktif dan peran sesuai. Minta staf keluar/masuk atau memuat ulang bila hak berubah.

4. **Akhiri akses dengan benar.** Tangguhkan atau nonaktifkan keanggotaan yang tidak diperlukan. Dampaknya terbatas pada operator ini. Sistem menjaga agar Owner aktif terakhir tidak hilang; siapkan pengganti lebih dahulu.

**Hasil yang diharapkan:** Staf dapat masuk pada operator yang dituju dengan hak yang diperlukan.

**Periksa hasil:** Uji melalui akun staf sendiri atau impersonasi yang sah; menu tanpa izin tersembunyi.

**Jika ada kendala:** Jika email sama tetapi orang berbeda, hentikan dan minta koreksi identitas melalui pengelola akun global. Jangan memakai akun orang lama untuk staf baru.

<a id="paket"></a>

## 8. Membuat paket internet

Paket adalah katalog nama, kecepatan dan biaya bulanan. Label kecepatan di sini tidak memprogram profil RouterOS.

**Pelaksana:** Owner/Admin; Super System pada operator terpilih.

**Sebelum mulai:** Harga bulanan rupiah bulat dan kode paket yang disepakati.

**Letak menu:** Operator > Paket internet.

1. **Tambah paket.** Buka tambah paket. Isi kode unik huruf besar, nama yang mudah dikenali, label kecepatan dan biaya bulanan. Contoh: RUMAH20, Rumah 20 Mbps, 20 Mbps, Rp150.000.

2. **Periksa angka.** Masukkan rupiah bulat; komponen menampilkan pemisah ribuan. Rentang biaya 0-999.999.999.999 rupiah. Jangan memakai pecahan. Biaya nol diizinkan dan harus memang sesuai keputusan usaha.

3. **Simpan lalu gunakan.** Pastikan paket aktif dan dapat dipilih saat membuat langganan baru. Langganan menyimpan salinan nama, label dan harga paket.

4. **Ubah atau nonaktifkan.** Perubahan harga paket tidak mengubah salinan harga langganan lama. Nonaktifkan paket agar tidak ditawarkan pada pemilihan baru; riwayat layanan tetap ada.

**Hasil yang diharapkan:** Paket aktif siap dipilih tanpa mengubah perangkat atau harga langganan lama.

**Periksa hasil:** Bandingkan harga pada rincian langganan setelah memilih paket; jangan hanya melihat harga katalog terbaru.

**Jika ada kendala:** Kode sudah dipakai: cari paket lama atau gunakan kode baru yang disepakati. Jangan menonaktifkan/membuat ulang untuk mengubah riwayat.

![Katalog paket contoh dengan harga bulanan dalam rupiah.](../../public/guides/manual/03-paket.png)

Gambar 3. Katalog paket contoh dengan harga bulanan dalam rupiah. Akun: Owner. Data contoh; bukan bukti perangkat nyata.

<a id="pelanggan"></a>

## 9. Mendaftarkan dan mengubah pelanggan

Pelanggan menyimpan identitas administrasi. Alamat pemasangan dicatat sebagai lokasi terpisah; layanan dicatat sebagai langganan.

**Pelaksana:** Owner/Admin; Super System pada operator terpilih.

**Sebelum mulai:** Nomor pelanggan unik, nama dan nomor telepon yang benar.

**Letak menu:** Operator > Pelanggan.

1. **Cari sebelum menambah.** Cari nomor, nama atau telepon untuk menghindari data rangkap. Nomor pelanggan yang pernah dipakai tetap dicadangkan meskipun datanya dihapus secara lunak.

2. **Isi popup pelanggan.** Pilih tambah pelanggan. Isi nomor unik huruf besar, nama, telepon dan catatan seperlunya. Telepon 7-15 digit; tanda +, spasi, kurung dan tanda hubung dapat digunakan sesuai validasi. Jangan menyimpan rahasia.

3. **Simpan dan periksa.** Pastikan pelanggan tampil dengan identitas yang benar dan status Aktif. Tambah/edit pelanggan menggunakan popup, bukan sheet. Pembuatan pelanggan belum membuat lokasi, langganan atau tagihan.

4. **Ubah secara terkendali.** Buka ubah dari baris/rincian, periksa perubahan, lalu simpan. Bila data sudah diubah staf lain, muat ulang sebelum memperbarui. Perubahan identitas tidak menulis ulang salinan dokumen keuangan lama.

**Hasil yang diharapkan:** Pelanggan siap diberi lokasi dan layanan.

**Periksa hasil:** Buka rincian pelanggan, cocokkan nomor/nama/telepon dan operator. Pastikan belum ada pelanggan duplikat.

**Jika ada kendala:** Status Arsip membuat pelanggan tidak memenuhi syarat layanan aktif baru. Untuk mengarsipkan pelanggan yang masih mempunyai layanan berjalan, akhiri layanan lebih dahulu sesuai bab penutupan.

![Formulir tambah pelanggan dalam popup pada akun Owner contoh.](../../public/guides/manual/04-pelanggan.png)

Gambar 4. Popup tambah pelanggan; periksa nomor, nama, telepon dan status sebelum menyimpan. Akun: Owner. Data contoh; bukan bukti perangkat nyata.

<a id="impor"></a>

## 10. Mengimpor pelanggan dari CSV

Impor hanya membuat pelanggan. Paket, lokasi dan layanan tidak dibuat otomatis.

**Pelaksana:** Owner/Admin dengan izin impor; Super System.

**Sebelum mulai:** Berkas CSV UTF-8, dipisahkan koma, maksimal 1 MiB dan 1.000 baris data.

**Letak menu:** Pelanggan > Impor pelanggan.

1. **Siapkan berkas.** Gunakan kolom number,name,phone,notes,status,package_code. Status ACTIVE atau ARCHIVED. Biarkan package_code kosong karena impor ini belum membuat layanan. Hindari formula spreadsheet dan rahasia pada isian.

2. **Periksa pratinjau.** Unggah lalu baca baris valid, gagal dan alasan. Pratinjau belum menyimpan pelanggan dan berlaku 15 menit; pemuatan ulang dapat menghilangkannya.

3. **Simpan baris valid.** Setelah memeriksa operator dan jumlah, simpan hasil yang valid. Simpan ringkasan hasil sebagai pegangan. Mengunggah ulang berkas identik tidak dimaksudkan membuat pelanggan ganda.

4. **Perbaiki yang gagal saja.** Unduh/baca kesalahan, buat berkas perbaikan hanya untuk baris gagal, lalu ulangi pratinjau. Jangan mencampur ulang baris yang sudah berhasil dengan nomor baru.

**Hasil yang diharapkan:** Pelanggan valid tersimpan satu kali; kesalahan dapat diperbaiki tanpa menggandakan hasil baik.

**Periksa hasil:** Cocokkan jumlah berhasil dan nomor pelanggan pada daftar. Lanjutkan pembuatan lokasi secara terpisah.

**Jika ada kendala:** Pratinjau kedaluwarsa atau sesi putus: unggah ulang dan periksa hasil lama dahulu. Jangan menganggap unggahan berarti data sudah tersimpan.

<a id="lokasi"></a>

## 11. Menambahkan lokasi pemasangan

Lokasi membedakan beberapa alamat layanan milik pelanggan yang sama.

**Pelaksana:** Owner/Admin; Super System.

**Sebelum mulai:** Pelanggan aktif dan alamat pemasangan yang sudah dikonfirmasi.

**Letak menu:** Pelanggan > rincian pelanggan > Lokasi.

1. **Buka pelanggan yang tepat.** Cocokkan nomor pelanggan sebelum menambah lokasi. Satu pelanggan dapat mempunyai beberapa lokasi.

2. **Isi popup lokasi.** Isi nama/label, alamat dan catatan yang memang diperlukan. Jangan menulis kata sandi Wi-Fi/PPPoE/router pada catatan umum.

3. **Periksa hasil.** Simpan lalu pastikan lokasi berada di pelanggan dan operator yang benar. Lokasi tidak dapat dipindahkan ke pelanggan lain lewat pengubahan biasa.

4. **Jaga riwayat.** Ubah alamat untuk kebutuhan administrasi berikutnya. Lokasi dengan riwayat langganan tidak dihapus begitu saja; data dokumen sebelumnya tetap dipertahankan.

**Hasil yang diharapkan:** Lokasi aktif tersedia saat membuat langganan pelanggan tersebut.

**Periksa hasil:** Label dan alamat sesuai pemasangan, tanpa duplikat yang membingungkan.

**Jika ada kendala:** Salah pelanggan: jangan melanjutkan pembuatan layanan. Perbaiki data yang belum bersejarah melalui tindakan yang diizinkan atau minta penanggung jawab meninjau.

<a id="langganan"></a>

## 12. Membuat, mengaktifkan dan mengakhiri langganan

Langganan mengikat pelanggan, lokasi, paket, harga salinan dan bulan mulai. Admin Jaringan hanya membaca informasi yang diizinkan; nominal dan catatan keuangan disembunyikan.

**Pelaksana:** Owner/Admin mengubah; Admin Jaringan membaca; Super System mengelola pada operator terpilih.

**Sebelum mulai:** Pelanggan dan lokasi aktif, paket aktif, bulan pertama dan harga telah diperiksa.

**Letak menu:** Pelanggan > rincian > Langganan pelanggan; Operator > Langganan.

1. **Buat dalam popup.** Pilih tambah langganan dari pelanggan, pilih lokasi dan paket, lalu bulan mulai penagihan. Baca salinan nama, kecepatan dan harga sebelum simpan. Status awal Tertunda (PENDING).

2. **Periksa sebelum aktif.** Saat Tertunda, data awal lokasi/paket/bulan masih dapat diperbaiki; pelanggan induk tidak dipindahkan. Memilih paket yang sama mempertahankan harga salinan, memilih paket berbeda mengambil salinan harga paket baru.

3. **Ubah status dengan alasan.** Gunakan tindakan status yang diizinkan dan alasan 5-500 karakter. Tertunda dapat menjadi Aktif atau Diakhiri. Aktif dapat Ditangguhkan atau Diakhiri. Ditangguhkan dapat Aktif kembali atau Diakhiri. Diakhiri bersifat akhir.

4. **Pisahkan keputusan usaha dari perangkat.** Aktif berarti memenuhi syarat bisnis untuk penagihan bila syarat lain lengkap. Perubahan status tidak mengubah router, tidak menghasilkan/membatalkan tagihan dan tidak mencatat pembayaran.

5. **Periksa setelah gangguan.** Muat ulang rincian sebelum mengulang simpan. Permintaan ulang pada popup yang sama memakai pengaman duplikasi; bila popup sudah ditutup, cari hasil yang ada sebelum membuat baru.

**Hasil yang diharapkan:** Status dan bulan mulai tercatat dengan jejak alasan, tanpa perubahan perangkat.

**Periksa hasil:** Paket/harga pada langganan adalah salinan yang benar. Setelah aktif, data awal tidak diedit seperti draf. Diakhiri tidak dapat dipulihkan.

**Jika ada kendala:** Langganan tidak masuk simulasi: periksa status Aktif, pelanggan Aktif dan bulan mulai tidak sesudah periode tagihan. Jangan membuat langganan pengganti hanya untuk memaksa tagihan muncul.

> Tidak ada prorata: satu siklus adalah satu bulan tetap. Menangguhkan sekarang tidak merekonstruksi keadaan pada bulan lalu.

![Daftar langganan beserta status dan harga salinan.](../../public/guides/manual/05-langganan.png)

Gambar 5. Daftar langganan beserta status dan harga salinan. Akun: Owner. Data contoh; bukan bukti perangkat nyata.

<a id="tagihan"></a>

## 13. Simulasi dan pembuatan tagihan bulanan

Tagihan dibentuk melalui proses bulanan yang dijalankan staf. Belum ada penjadwal otomatis pembuatan tagihan.

**Pelaksana:** Owner/Admin membuat draf atau menerbitkan; Kasir membuat draf saja; Super System seluruh izin.

**Sebelum mulai:** Aturan operator benar, pelanggan/langganan aktif dan bulan mulai sesuai.

**Letak menu:** Operator > Tagihan > Buat tagihan bulanan.

1. **Pilih periode.** Pilih bulan tagihan. Contoh Januari 2027 berarti periode 1 Januari 2027. Pilih Draf untuk pemeriksaan awal; pilihan penerbitan hanya muncul bagi pemegang izin.

2. **Simulasikan dahulu.** Jalankan simulasi lalu periksa jumlah yang memenuhi syarat, sudah ada dan total nominal. Simulasi belum menyimpan tagihan atau mengambil nomor. Langganan Tertunda/Ditangguhkan/Diakhiri dan pelanggan Arsip dilewati.

3. **Periksa salinan dan tanggal.** Harga berasal dari langganan, bukan harga katalog terbaru. Tagihan menyimpan salinan pelanggan, lokasi, paket, harga dan tanggal. Nilai bulanan utuh; tidak ada prorata atau pajak tambahan otomatis.

4. **Simpan satu kali.** Simpan sesuai mode yang dipilih dan tunggu ringkasan hasil. Sistem menjaga satu tagihan per operator/langganan/periode, termasuk saat proses bersamaan atau percobaan ulang.

5. **Cocokkan hasil.** Cari periode dan nomor tagihan. Baca jumlah baru/dilewati. Tagihan yang sudah dibatalkan tetap mengikat kombinasi periode tersebut; generator tidak membuat pengganti otomatis.

**Hasil yang diharapkan:** Draf atau tagihan terbit tersimpan tanpa duplikasi.

**Periksa hasil:** Cocokkan total simulasi dan hasil. Untuk periode lampau, kelayakan dihitung dari status data sekarang, bukan rekonstruksi historis status layanan.

**Jika ada kendala:** Jika koneksi terputus setelah simpan, cari hasil berdasarkan periode/langganan sebelum menjalankan lagi. Jangan mengubah nomor/bulan untuk menghindari pengaman duplikasi.

![Tagihan bulanan contoh dengan periode, status dan sisa.](../../public/guides/manual/06-tagihan.png)

Gambar 6. Tagihan bulanan contoh dengan periode, status dan sisa. Akun: Owner. Data contoh; bukan bukti perangkat nyata.

<a id="penerbitan"></a>

## 14. Menerbitkan, membaca dan membatalkan tagihan

Draf belum merupakan piutang terbit. Status dan sisa harus dibaca sebelum menerima uang atau melakukan koreksi.

**Pelaksana:** Owner/Admin menerbitkan dan membatalkan; Kasir membaca; Super System seluruh izin.

**Sebelum mulai:** Draf sudah ditinjau atau tagihan terbit yang sah dipilih.

**Letak menu:** Tagihan > rincian tagihan.

1. **Tinjau rincian.** Cocokkan pelanggan/lokasi, periode, nominal dan jatuh tempo. Informasi pada tagihan adalah salinan saat pembentukan, sehingga perubahan profil/paket berikutnya tidak mengganti sejarah.

2. **Terbitkan draf.** Pemegang izin memilih penerbitan dan mengisi alasan 5-500 karakter. Tagihan bernilai positif menjadi Belum dibayar; nilai nol langsung Lunas tanpa pembayaran palsu.

3. **Baca status dengan benar.** Draf: belum terbit. Belum dibayar: masih seluruh kewajiban. Sebagian: ada penerimaan sah dan sisa. Lunas: sisa nol. Dibatalkan: tidak lagi dihitung sebagai piutang aktif.

4. **Batalkan hanya bila memenuhi syarat.** Pembatalan tagihan memerlukan alasan dan hanya untuk Draf/Belum dibayar tanpa pembayaran terkonfirmasi. Tagihan Sebagian/Lunas tidak dibatalkan melalui jalan pintas ini.

5. **Periksa keterlambatan.** Tagihan positif tersisa dianggap lewat jatuh tempo setelah tanggal jatuh tempo dalam zona operator. Masa tenggang tidak menggeser label keterlambatan dan tidak memutus layanan otomatis.

**Hasil yang diharapkan:** Tagihan berada pada status yang tepat dan dapat ditelusuri alasannya.

**Periksa hasil:** Kasir hanya menerima pembayaran tagihan terbit dengan sisa positif, bukan draf atau tagihan batal.

**Jika ada kendala:** Tindakan batal tidak muncul atau ditolak: periksa izin dan penerimaan yang sudah tercatat. Minta Owner meninjau koreksi pembayaran terlebih dahulu bila memang salah; jangan menghapus sejarah.

<a id="pembayaran"></a>

## 15. Mencatat pembayaran sebagian atau lunas

Catat hanya uang yang sudah diterima dan diverifikasi. Satu pembayaran ditujukan ke satu tagihan; pembayaran sebagian diizinkan dan kelebihan dilarang.

**Pelaksana:** Owner/Kasir mencatat; Admin hanya membaca; Super System seluruh izin.

**Sebelum mulai:** Tagihan terbit belum lunas, metode penerimaan aktif dan bukti penerimaan telah dicek.

**Letak menu:** Tagihan > Catat pembayaran; daftar Pembayaran membantu mencari riwayat.

1. **Pilih tagihan yang benar.** Cocokkan nomor tagihan, pelanggan, periode dan sisa terbaru. Jangan memakai nama saja bila pelanggan mempunyai beberapa langganan.

2. **Isi popup pembayaran.** Masukkan rupiah bulat positif paling banyak sebesar sisa. Gunakan Isi sebesar sisa tagihan jika memang diterima lunas. Pilih Tunai/Transfer manual, tanggal tidak melebihi hari ini pada zona operator, dan referensi bila ada.

3. **Lampirkan bukti bila perlu.** Bukti opsional JPEG, PNG, WebP atau PDF maksimal 2 MiB. Periksa berkas benar dan tidak memuat rahasia yang tidak diperlukan. Bukti disimpan privat dan tidak diedit setelah konfirmasi.

4. **Periksa lalu konfirmasi.** Bandingkan dengan uang/bukti yang diterima. Referensi maksimal 120 karakter dan tidak boleh dipakai ulang tanpa membedakan huruf besar/kecil, termasuk riwayat yang dibatalkan. Simpan dan tunggu nomor pembayaran.

5. **Baca hasil.** Pembayaran terkonfirmasi mengurangi sisa tagihan. Contoh Rp150.000 dibayar Rp100.000 menyisakan Rp50.000; pembayaran berikutnya Rp50.000 menjadikannya Lunas. Terbitkan kuitansi untuk masing-masing penerimaan.

**Hasil yang diharapkan:** Penerimaan, pelaksana dan sisa tercatat; tidak ada perubahan otomatis pada langganan atau router.

**Periksa hasil:** Buka rincian pembayaran dan tagihan setelah simpan. Pastikan tidak lebih bayar dan tanggal/metode benar.

**Jika ada kendala:** Koneksi terputus: muat ulang daftar dan cari nomor/referensi sebelum ulang. Pengaman popup sama menghindari penerimaan ganda; perbedaan isi dengan kunci lama ditolak. Proses bersamaan dapat membuat sisa berubah, maka baca ulang.

> Pembayaran terkonfirmasi tidak dibatalkan karena router gagal. Pembayaran juga tidak otomatis memulihkan layanan.

![Riwayat pembayaran contoh untuk ditelusuri sebelum mencatat ulang.](../../public/guides/manual/07-pembayaran.png)

Gambar 7. Riwayat pembayaran contoh untuk ditelusuri sebelum mencatat ulang. Akun: Owner. Data contoh; bukan bukti perangkat nyata.

<a id="kuitansi"></a>

## 16. Kuitansi dan koreksi pembayaran

Kuitansi membuktikan satu penerimaan terkonfirmasi. Koreksi pembayaran dilakukan dengan pembatalan beralasan, bukan mengganti nilai lama.

**Pelaksana:** Owner/Kasir mengakses kuitansi sesuai izin; Admin membaca. Pembatalan pembayaran hanya Owner/Super System.

**Sebelum mulai:** Pembayaran terkonfirmasi telah ditemukan dan ditinjau.

**Letak menu:** Pembayaran > rincian > Kuitansi / bukti; tindakan pembatalan bila berwenang.

1. **Serahkan kuitansi.** Buka kuitansi pembayaran terkonfirmasi. Cocokkan nomor, penerima, tanggal, metode dan jumlah. Gunakan Cetak lalu Simpan sebagai PDF dari peramban, atau unduh HTML untuk salinan dokumen.

2. **Pahami angka historis.** Sisa saat pembayaran dicatat adalah keadaan saat penerimaan itu dibuat. Angka tersebut dapat berbeda dengan sisa tagihan sekarang setelah penerimaan lain atau pembatalan.

3. **Unduh bukti secara sah.** Akses bukti dari tindakan privat pada pembayaran. Jangan membuat URL publik atau menyebarkan berkas pelanggan ke orang yang tidak berhak.

4. **Koreksi bersama Owner.** Bila pembayaran benar-benar salah, Owner membuka pembatalan dan mengisi alasan 5-500 karakter. Nominal/metode/tanggal lama tidak ditimpa. Sisa tagihan dihitung ulang; contoh membatalkan Rp50.000 dari tagihan lunas Rp150.000 membuat sisa Rp50.000 lagi.

5. **Tandai salinan lama.** Pembayaran batal tetap tersimpan dengan bukti/audit, tetapi tidak memberi kuitansi baru. Salinan PDF/HTML yang sudah dibawa keluar tidak dapat ditarik otomatis; konfirmasikan status terkini bila dipakai kembali.

**Hasil yang diharapkan:** Pelanggan menerima bukti yang benar dan koreksi mempertahankan jejak.

**Periksa hasil:** Pastikan status pembayaran Terkonfirmasi, bukan Dibatalkan. Kasir tidak menerima tombol pembatalan pembayaran.

**Jika ada kendala:** Kuitansi tidak tersedia: periksa status dan hak. Jangan mengonfirmasi ulang pembayaran batal memakai permintaan lama; riwayat permintaan lama tetap mengarah ke hasil batal.

![Rincian penerimaan contoh dan akses kuitansi yang sah.](../../public/guides/manual/08-kuitansi.png)

Gambar 8. Kuitansi pembayaran contoh dengan nominal dan sisa pada saat penerimaan. Akun: Owner. Data contoh; bukan bukti perangkat nyata.

<a id="laporan"></a>

## 17. Memeriksa dasbor, piutang dan laporan

Laporan membantu menindaklanjuti kewajiban, bukan mengganti pencocokan uang di kas/bank. Admin Jaringan memperoleh ringkasan kelayakan tanpa nominal pada dasbor jaringan.

**Pelaksana:** Owner/Admin/Kasir dan Super System sesuai izin laporan.

**Sebelum mulai:** Tagihan/pembayaran sudah ditinjau; operator dan periode benar.

**Letak menu:** Dasbor operator; Laporan penagihan.

1. **Pilih cakupan.** Atur periode, status dan pencarian. Ringkasan menghitung seluruh baris yang lolos penyaring, bukan hanya halaman tabel yang terlihat.

2. **Baca angka dengan definisinya.** Piutang memakai tagihan terbit yang relevan; Draf/Dibatalkan dikecualikan. Penerimaan hanya memakai pembayaran terkonfirmasi. Tren enam periode dikelompokkan menurut periode tagihan, bukan laporan arus kas tanggal uang masuk.

3. **Baca umur piutang.** Tanggal acuan membagi belum jatuh tempo, 1-7, 8-30 dan lebih dari 30 hari. Ini pengelompokan umur, bukan rekonstruksi saldo historis pada tanggal lampau. Masa tenggang tidak mengubah definisi lewat jatuh tempo.

4. **Muat ulang sebelum bertindak.** Perhatikan waktu pengamatan; hasil lebih dari lima menit perlu dimuat ulang. Penanda ketidaksesuaian saldo perlu ditinjau, bukan dikoreksi otomatis.

5. **Ekspor seperlunya.** Pilih kolom dan penyaring sebelum ekspor CSV, maksimal 10.000 baris. Tautan unduh bertanda akses berlaku 10 menit dan diperiksa kembali. Ekspor tidak memuat bukti transfer atau catatan rahasia.

**Hasil yang diharapkan:** Daftar tindak lanjut mempunyai periode, sisa dan waktu pemeriksaan yang jelas.

**Periksa hasil:** Cocokkan beberapa nomor tagihan dengan rincian; jangan menyamakan ringkasan per halaman dan total tersaring.

**Jika ada kendala:** Tautan ekspor kedaluwarsa: buat permintaan ekspor baru sesuai hak. Perbedaan angka: periksa penyaring, status batal dan pengelompokan periode sebelum menyimpulkan data hilang.

> Kelayakan layanan mempertimbangkan seluruh tagihan terbit layanan, lintas periode. Tidak punya tagihan bukan berarti sudah membayar; sisa nol pun tetap memerlukan keputusan pemulihan manual.

![Laporan penagihan contoh dengan penyaring dan ringkasan.](../../public/guides/manual/09-laporan.png)

Gambar 9. Laporan penagihan contoh dengan penyaring dan ringkasan. Akun: Owner. Data contoh; bukan bukti perangkat nyata.

<a id="koneksi"></a>

## 18. Profil koneksi dan persetujuan pusat

Profil koneksi mencatat cara operator terhubung. Persetujuan profil tidak sama dengan koneksi aktif atau router sehat.

**Pelaksana:** Owner/Admin Jaringan mengajukan; pusat meninjau/menyiapkan/mengaktifkan sesuai izin. Admin membaca.

**Sebelum mulai:** Topologi, mode koneksi dan penanggung jawab diketahui. Kredensial Local Connector tetap lokal; akses Secure Tunnel/Direct API-SSL hanya diisi pusat melalui popup khusus.

**Letak menu:** Operator > Koneksi jaringan; Platform > Koneksi jaringan.

1. **Pilih mode dan isi metadata.** Local Connector adalah program lokal dengan koneksi keluar HTTPS. Secure Tunnel mencatat identitas peer, bukan kunci privat. Direct API-SSL memerlukan host/port publik, daftar sumber yang diizinkan dan verifikasi TLS.

2. **Ajukan dan tinjau.** Simpan draf, lengkapi lalu ajukan. Pusat meninjau dan menyetujui penyiapan atau menolak dengan alasan. Perbaiki penolakan lalu ajukan ulang; perubahan revisi membuat bukti lama tidak otomatis sah.

3. **Siapkan sesuai mode.** Untuk Local Connector, siapkan program lokal. Untuk Secure Tunnel, pengelola server menetapkan gateway, peer, target dan sertifikat; pusat membuka Siapkan akses tunnel dan memasukkan akun baca khusus. Kata sandi disimpan terenkripsi dan tidak ditampilkan kembali. Setelah itu tinjau daftar periksa. Jangan menaruh rahasia pada metadata atau alasan. Untuk Direct API-SSL, pengelola menetapkan pembaca, IP publik yang dipatok, nama/CA TLS dan daftar sumber; pusat memakai Siapkan akses langsung.

4. **Verifikasi bukti terbaru.** Local Connector memakai diagnostik bertanda identitas dan sinyal segar. Secure Tunnel membaca sesi gateway, pembatas jaringan, sertifikat API-SSL dan identitas router. Bukti terikat operator/profil/peer/revisi dan berlaku lima menit untuk aktivasi. Daftar periksa saja tidak cukup; kegagalan tetap belum diketahui. Tekan Verifikasi tanpa perubahan; proses masuk antrean. Setelah selesai, tekan Perbarui hasil. Jika belum berjalan setelah dua menit, minta pengelola memeriksa pekerja antrean sebelum mencoba lagi. Direct API-SSL memeriksa DNS/IP tujuan, TLS, sidik perangkat, izin read,api dan daftar sumber layanan API-SSL yang benar-benar dibaca. Target atau pembatas sumber yang tidak terbukti tetap Belum diketahui.

5. **Aktifkan secara terpisah.** Pusat mengaktifkan hanya setelah syarat lolos. Menonaktifkan profil membatasi jalur aplikasi; tidak menulis router, memutus pelanggan atau membatalkan pembayaran.

**Hasil yang diharapkan:** Profil mempunyai status, revisi dan bukti kesiapan yang dapat diperiksa.

**Periksa hasil:** Periksa mode, revisi, waktu sinyal, hasil verifikasi dan aktivasi; jangan mengandalkan label persetujuan saja.

**Jika ada kendala:** Pilihan gateway/target belum tersedia: hubungi pengelola server. Penyiapan ulang membatalkan bukti lama; lakukan verifikasi baru. VS-022 diterima dengan pengecualian endpoint publik; jalur publik nyata belum terverifikasi. LAB-004 telah memverifikasi dua CHR virtual beserta PPPoE, tetapi sesi pelanggan fisik dan produksi belum terbukti.

> Akses penyiapan hanya untuk pusat yang berizin; Owner/Admin Jaringan mengajukan dan membaca hasil. Tombol tanpa izin disembunyikan.

> Gateway Ubuntu lama adalah lab. Gunakan infrastruktur yang diterima untuk produksi; panduan ini bukan persetujuan produksi.

![Profil koneksi contoh; tidak ada klaim koneksi perangkat aktif.](../../public/guides/manual/10-koneksi.png)

Gambar 10. Profil koneksi contoh; tidak ada klaim koneksi perangkat aktif. Akun: Super System. Data contoh; bukan bukti perangkat nyata.

<a id="direct-api-ssl"></a>

## 19. Menyiapkan akses Direct API-SSL

Server membaca MikroTik langsung melalui API-SSL publik yang ditetapkan. Aplikasi tersedia, sedangkan penerimaan endpoint publik nyata masih belum selesai.

**Pelaksana:** Owner/Admin Jaringan mengajukan profil; pengelola server menetapkan target; pusat menyiapkan akses dan mengaktifkan.

**Sebelum mulai:** Endpoint lab yang sah, daftar sumber keluar server, nama/CA TLS dan akun read,api tersedia. Jangan menaruh kata sandi pada metadata atau alasan.

**Letak menu:** Platform > Koneksi jaringan > rincian profil > Akses Direct API-SSL.

1. **Tetapkan target pada server.** Owner/Admin Jaringan membuat profil dan mengajukannya. Setelah pusat menyetujui, pengelola server mengikat ID operator/profil, host, IP publik yang disetujui, port, sertifikat, sidik perangkat dan sumber akses melalui registry privat. Browser tidak dapat menambah target sendiri.

2. **Simpan akun baca melalui popup.** Pusat menekan Siapkan akses langsung, memilih target, lalu memasukkan akun baca khusus dan kata sandi. Penyimpanan terenkripsi membatalkan bukti sebelumnya. Kata sandi tidak ditampilkan kembali.

3. **Periksa tanpa perubahan.** Catat penyiapan, tinjau daftar periksa lalu tekan Verifikasi tanpa perubahan. Pekerja antrean membaca tujuan di luar transaksi. Setelah selesai, tekan Perbarui hasil. DNS berubah/campuran, sertifikat salah, hak berlebih atau sumber yang tidak dapat dibuktikan membuat hasil tetap belum diketahui.

4. **Aktifkan setelah bukti lulus.** Pusat hanya dapat mengaktifkan bukti yang sesuai revisi dan belum melewati lima menit. Daftarkan atau ajukan perpindahan router melalui jalur tersebut. Jangan membuka API ke semua sumber atau mematikan TLS agar verifikasi terlihat berhasil.

**Hasil yang diharapkan:** Akses tersimpan aman, dengan hasil verifikasi yang jujur dan aktivasi terpisah.

**Periksa hasil:** Periksa target yang tepat, waktu bukti, daftar sumber dan tombol aktivasi; contoh sintetis tidak boleh dianggap perangkat nyata.

**Jika ada kendala:** Tidak ada pilihan target: minta pengelola memeriksa registry/ID. Hasil belum diketahui: periksa DNS, CA/nama/waktu, izin akun dan sumber API-SSL. Ubah penyiapan lalu verifikasi ulang; jangan mengulang tanpa memahami hasil.

> Acuan rinci: docs/network/DIRECT_API_SSL_SETUP.md. Tidak ada perubahan router/firewall otomatis. Endpoint publik nyata VS-022 tetap NOT_VERIFIED sampai diuji dengan target yang disetujui.

![Popup penyiapan akses langsung dengan target sintetis yang tidak dapat dihubungi.](../../public/guides/manual/14-direct-api-ssl.png)

Gambar 14. Popup penyiapan akses langsung dengan target sintetis yang tidak dapat dihubungi. Akun: Super System. Data contoh; bukan bukti perangkat nyata.

<a id="perpindahan-koneksi"></a>

## 20. Memindahkan dan memulihkan jalur satu router

Perpindahan memakai pembacaan tujuan dan persetujuan pusat. Jalur aktif dipertahankan sampai identitas dan data setara.

**Pelaksana:** Owner/Admin Jaringan mengajukan atau membatalkan; pusat meninjau dan menerapkan sesuai izin.

**Sebelum mulai:** Profil tujuan ACTIVE pada operator yang sama; pembacaan data PPP sumber berhasil dan belum melewati lima menit. Jangan mendaftarkan router duplikat.

**Letak menu:** Operator > Router > Pindahkan koneksi; kemudian rincian profil tujuan > Perpindahan koneksi.

1. **Perbarui sumber.** Admin Jaringan menjalankan Temukan data PPP pada jalur kini. Catat identitas router dan pastikan hasil segar, tanpa tugas lain yang masih aktif.

2. **Ajukan tujuan melalui popup.** Owner/Admin Jaringan menekan Pindahkan koneksi, memilih jalur aktif dan menulis alasan. Untuk Local Connector, isi referensi kredensial lokal pada connector tujuan. Aplikasi membuat tugas baru; jalur aktif dan riwayat lama tidak ditimpa.

3. **Tinjau kesetaraan.** Buka rincian profil tujuan dan tekan Perbarui hasil. Hasil setara; menunggu pusat berarti identitas, versi/model dan data PPP cocok. Pusat memeriksa nama profil, sidik perangkat, jumlah profil/akun/sesi, waktu dan alasan sebelum menekan Tinjau dan terapkan.

4. **Terapkan keputusan.** Pusat memberi alasan dan menekan Setujui dan terapkan. Sistem memeriksa ulang revisi dan masa bukti. Perpindahan selesai mengganti ikatan koneksi satu router sambil mempertahankan ID, pemetaan pelanggan serta pekerjaan/pengamatan lama. Tidak ada penulisan akun/sesi atau perubahan pembayaran.

5. **Pulihkan dengan bukti baru.** Profil lama tetap disimpan dan tidak dinonaktifkan otomatis. Untuk kembali, pastikan profil lama masih aktif, perbarui sumber lalu ajukan perpindahan baru ke profil lama. Pemulihan gagal mempertahankan jalur kini; tidak ada pengalihan otomatis.

**Hasil yang diharapkan:** Satu identitas router menggunakan jalur yang sudah dibuktikan setara; pilihan pemulihan dan riwayat tetap ada.

**Periksa hasil:** Periksa status Perpindahan selesai dan jalur router. Tunggu hasil atau batalkan permintaan kedaluwarsa; jangan menganggap antrean sebagai keberhasilan.

**Jika ada kendala:** Identitas/data berbeda: periksa target; jangan memilih pelanggan/router pengganti. Bukti kedaluwarsa: batalkan dan perbarui sumber. Pembacaan normal yang lebih baru membatalkan permintaan lama. Tugas lama tidak boleh mengganti keputusan terbaru.

> Pengujian aplikasi/screenshot memakai data sintetis. Perpindahan melalui endpoint publik nyata masih belum diverifikasi. Pembayaran tidak otomatis memulihkan koneksi atau memindahkan jalur.

![Popup pengajuan perpindahan satu router dari Owner pada database testing.](../../public/guides/manual/15-connection-switch.png)

Gambar 15. Popup pengajuan perpindahan satu router dari Owner pada database testing. Akun: Owner. Data contoh; bukan bukti perangkat nyata.

<a id="connector"></a>

## 21. Memasang, memantau dan mencabut connector

Local Connector menyimpan identitas perangkat dan kredensial router di komputer operator. Versi publikasi saat panduan disusun 0.4.0, protokol 1.

**Pelaksana:** Owner/Admin Jaringan melakukan pemasangan tenant; pusat mengelola token/pencabutan sesuai izin.

**Sebelum mulai:** Profil disetujui, komputer khusus Windows/Linux amd64, HTTPS tepercaya, DNS dan jam akurat. Ikuti petunjuk paket unduhan untuk sistem operasi.

**Letak menu:** Connector lokal; pada pusat Connector seluruh operator.

1. **Unduh paket resmi.** Unduh program dari aplikasi dan cocokkan checksum paket. Gunakan direktori privat dan akun layanan khusus. Paket Linux sudah dibangun tetapi belum dinyatakan lulus penggunaan lapangan; belum ada pembaruan otomatis atau tanda tangan penerbit OS.

2. **Inisialisasi dan pasangkan.** Jalankan init dengan alamat HTTPS cloud serta identitas operator/profil dari aplikasi. Minta token pemasangan lalu jalankan pair dan masukkan token melalui masukan standar yang diminta program, bukan argumen atau URL. Token sekali pakai berlaku 10 menit; penerbitan baru membatalkan token lama yang belum dipakai.

3. **Periksa identitas dan sinyal.** Jalankan identity dan cocokkan sidik identitas. Ini tidak membuktikan sinyal atau router sehat. heartbeat mengirim satu sinyal; run menjalankan siklus sekitar 30-33 detik; jobs menjalankan satu siklus tugas. Jalankan satu proses per identitas.

4. **Pantau keadaan.** ONLINE berarti sinyal sah paling lama 90 detik; STALE 90-300 detik; OFFLINE lebih dari 300 detik atau belum ada sinyal. Versi tidak cocok membatasi operasi. READY/DEGRADED menjelaskan kondisi program lokal, bukan kepastian kondisi pelanggan.

5. **Tangani putus atau penggantian.** Proses mengulang gangguan sementara secara bertahap, maksimal sekitar 60 detik ditambah variasi kecil. Penolakan permanen seperti pencabutan/versi/profil memerlukan pemeriksaan, bukan loop paksa. Untuk pengganti, cabut instalasi lama dan gunakan direktori identitas baru; jangan menimpa identitas lama.

**Hasil yang diharapkan:** Identitas connector cocok dan status sinyal dapat dipantau tanpa mengirim rahasia router ke cloud.

**Periksa hasil:** Program memakai akun OS pemilik penyimpanan privat. Windows memakai perlindungan DPAPI; Linux memakai berkas terenkripsi dan izin berkas yang ketat.

**Jika ada kendala:** Tidak ONLINE: periksa proses, DNS, TLS, jam dan pencabutan. Jangan melewati pemeriksaan sertifikat. Pencabutan tidak mengubah router atau transaksi keuangan. Jangan memotret popup token.

<a id="diagnostik"></a>

## 22. Meminta dan membaca diagnostik connector

Diagnostik memeriksa program lokal melalui daftar operasi yang diizinkan. Ini bukan eksekusi perintah bebas dan bukan pengendalian layanan pelanggan.

**Pelaksana:** Admin Jaringan membuat/membatalkan tugas; Owner membaca/mengekspor. Pusat mengikuti izin diagnostik.

**Sebelum mulai:** Connector seri 0.3.x/0.4.x yang sah, profil disetujui dan revisi yang sesuai.

**Letak menu:** Tugas Jaringan; rincian instalasi dari area pusat bila diizinkan.

1. **Baca kondisi sebelum meminta.** Buka tugas terakhir dan waktu sinyal. Jangan membuat permintaan baru karena hasil lama belum tampil tanpa memeriksa status.

2. **Minta diagnostik bila berhak.** Pilih instalasi/profil dan isi alasan. Tugas mempunyai batas waktu sekitar 10 menit; peminjaman kerja paling lama 60 detik. Permintaan baru dapat menggantikan tugas lama yang belum selesai.

3. **Ikuti status sampai jelas.** Menunggu/menunggu koneksi berarti belum ada hasil pasti. Berjalan menunjukkan proses telah dimulai. Perlu pemeriksaan berarti hasil belum pasti setelah kemungkinan pelaksanaan. Selesai/Gagal/Dibatalkan/Digantikan memiliki makna berbeda.

4. **Batalkan sesuai syarat.** Batalkan hanya melalui tindakan yang tersedia dengan alasan dan data terbaru. Tugas yang mungkin sudah berjalan tidak diulang membabi buta. Keputusan baru tidak boleh dikalahkan hasil tugas lama.

5. **Unduh hasil aman.** JSON hasil hanya berisi identitas teknis aman, kode, versi, platform, kondisi penyimpanan dan waktu. Tidak memuat alamat, nama pengguna, kata sandi, catatan bebas atau balasan mentah router.

**Hasil yang diharapkan:** Ada bukti diagnostik yang terikat identitas/revisi dan waktu, atau status ketidakpastian yang jujur.

**Periksa hasil:** Cocokkan instalasi, revisi profil, tugas terbaru dan waktu kedaluwarsa.

**Jika ada kendala:** Perlu pemeriksaan/putus setelah konfirmasi: jangan menganggap gagal pasti lalu mengulang. Baca hasil terbaru dan minta penanggung jawab meninjau.

![Daftar tugas connector contoh dan waktu/status pengamatan.](../../public/guides/manual/11-diagnostik.png)

Gambar 11. Daftar tugas connector contoh dan waktu/status pengamatan. Akun: Admin Jaringan. Data contoh; bukan bukti perangkat nyata.

<a id="router"></a>

## 23. Mendaftarkan dan membaca router: batas uji

Pembacaan nyata RouterOS 6.49.24 dan 7.25.3 sudah diperiksa pada router lab. VS-019 diterima dengan pengecualian: pengujian akun/sesi nyata berisi data ditunda pengguna. Seluruh penemuan tetap hanya membaca; contoh panduan bukan bukti perangkat produksi.

**Pelaksana:** Admin Jaringan mendaftarkan/memeriksa/menemukan PPP; Owner hanya membaca ringkasan. Super System mempunyai izin yang tersedia.

**Sebelum mulai:** Profil aktif: Local Connector 0.4.x dengan sinyal sah, atau Secure Tunnel dengan peer dan akses pusat terverifikasi. API-SSL wajib dipercaya. Router lab tetap Terbatas.

**Letak menu:** Router; rincian router; tugas pembacaan.

1. **Siapkan akses sesuai jalur.** Pada Local Connector, administrator menyimpan kredensial lokal melalui secret-put; cloud hanya menerima referensi. Pada Secure Tunnel, pusat mengisi akun baca pada popup penyiapan terenkripsi; operator tidak mengisi alamat bebas atau memasang connector palsu.

2. **Daftarkan metadata.** Admin Jaringan membuka popup pendaftaran, memilih jalur aktif, memberi nama dan referensi router. Local Connector memakai referensi secret-put. Tunnel mengikuti satu peer yang ditetapkan pusat; satu peer hanya untuk satu router. Pendaftaran belum berarti pembacaan berhasil.

3. **Pahami pemeriksaan baca.** Pemeriksaan hanya membaca identitas, versi tepat, model, waktu hidup, sidik perangkat dan kemampuan PPP. Penemuan dapat membaca profil, akun PPP lokal dan sesi aktif PPPoE; kata sandi tidak dibaca.

4. **Baca hasil secara terbatas.** Baca hasil beserta waktu pengamatan. Putus koneksi tetap Tidak terjangkau/Belum diketahui. Hasil usang atau tugas yang digantikan tidak boleh menimpa keputusan terbaru. Muat ulang halaman setelah antrean selesai; tidak perlu menekan kirim berulang.

5. **Pahami batas penerimaan.** Router lab tetap Terbatas. Pengujian perangkat dengan akun/sesi PPPoE nyata berisi data belum diverifikasi. Penemuan tidak otomatis memberi kepemilikan; buka Akun PPPoE untuk mencocokkan, menyetujui dan menetapkan pemetaan pada aplikasi.

**Hasil yang diharapkan:** Metadata dan pembacaan terbatas dapat ditinjau, dengan status pengujian yang terbuka.

**Periksa hasil:** Periksa waktu pengamatan, versi tepat, identitas dan catatan keterbatasan. Owner tidak memperoleh daftar akun/sesi PPP yang hanya diizinkan bagi petugas jaringan.

**Jika ada kendala:** Batas pembacaan, koneksi atau validasi gagal: hasil tidak dianggap daftar lengkap. Jangan menonaktifkan TLS, menjalankan perintah bebas atau menguji tulis pada router produksi.

> Penghentian/pemulihan manual per pelanggan tersedia melalui Operasi Pelanggan dan akses tulis terpisah. Status langganan atau pembayaran tidak menggantikan keputusan jaringan; penerimaan produksi VS-024 belum selesai.

![Daftar router contoh dengan batas hasil yang belum diuji.](../../public/guides/manual/12-router.png)

Gambar 12. Daftar router contoh dengan batas hasil yang belum diuji. Akun: Admin Jaringan. Data contoh; bukan bukti perangkat nyata.

<a id="pemetaan"></a>

## 24. Mencocokkan akun PPPoE dengan langganan

Pemetaan menghubungkan satu akun pada satu router dengan satu langganan. Semua keputusan pada tahap ini tersimpan di aplikasi, tanpa mengubah akun atau sesi router.

**Pelaksana:** Admin Jaringan mencocokkan dan menetapkan pengelolaan; Owner menyetujui. Keduanya dapat melepas. Super System memiliki seluruh izin dengan operator yang benar.

**Sebelum mulai:** Operator dan pelanggan aktif, langganan belum diakhiri, profil koneksi aktif, jalur Local Connector atau Secure Tunnel yang sah, serta hasil penemuan PPPoE terbaru kurang dari lima menit.

**Letak menu:** Operator > Akun PPPoE. Gunakan Router untuk meminta pembacaan baru.

1. **Periksa akun yang ditemukan.** Admin Jaringan membaca nama pengguna persis, router, profil dan waktu pengamatan. Nama sama pada router berbeda merupakan target berbeda. Data penemuan kosong tetap kosong. Pengamatan usang, target hilang atau nama ganda tidak boleh diadopsi.

2. **Cocokkan melalui popup.** Pilih Cocokkan langganan. Periksa nomor pelanggan, nama, lokasi, paket dan nomor LAY, lalu isi alasan 5 sampai 500 karakter. Simpan. Kondisi menjadi Dicocokkan; belum memberi hak menulis router.

3. **Minta persetujuan Owner.** Owner membuka Akun PPPoE, memeriksa target yang sudah dicocokkan, memilih Setujui pemetaan dan mengisi alasan. Owner tidak memperoleh seluruh daftar penemuan akun/sesi mentah. Hanya kolom disabled, yaitu kondisi aktif/nonaktif akun, yang disetujui; profil dan kata sandi tidak diadopsi.

4. **Tetapkan Dikelola.** Admin Jaringan memuat ulang, memilih Tetapkan dikelola lalu mengisi alasan. Aplikasi memeriksa ulang target, bukti, langganan dan revisi. Perubahan ID sementara RouterOS (.id) saja tidak mengganti identitas; perubahan profil/kondisi/nama atau langganan memerlukan pencocokan dan persetujuan baru.

5. **Tangani konflik dan lepas bila perlu.** Jangan memilih akun pengganti ketika target hilang. Perbarui pembacaan melalui Router, periksa penyebab, lalu lepas pemetaan lama dan cocokkan kembali jika identitas berubah. Lepas pemetaan tetap tersedia ketika hasil usang atau router tidak terjangkau. Pelepasan tidak menghapus atau mengubah akun router.

6. **Periksa riwayat.** Buka Rincian. Periksa kondisi, kolom diadopsi, waktu persetujuan, alasan dan urutan revisi. Pemetaan yang dilepas tetap tersimpan. Jangan mengulang simpan ketika koneksi terputus sebelum memuat ulang hasil.

**Hasil yang diharapkan:** Satu langganan mempunyai paling banyak satu pemetaan aktif dan satu target router/nama pengguna mempunyai paling banyak satu pemilik aktif.

**Periksa hasil:** Owner memperoleh tindakan persetujuan/pelepasan; Admin Jaringan memperoleh pencocokan/pengelolaan/pelepasan sesuai kondisi. Admin dan Kasir tidak memperoleh halaman atau menu. Selama impersonasi, tindakan perubahan disembunyikan dan ditolak server.

**Jika ada kendala:** Tombol tidak ada: periksa peran dan kondisi target. Konflik, bukti lama atau revisi berubah: muat ulang, periksa Router dan cocokkan ulang bila diperlukan. Jangan membuat akun PPPoE palsu pada router nyata untuk melewati keadaan kosong.

> MANAGED berarti kepemilikan aplikasi sudah disetujui; belum menjalankan penghentian/pemulihan layanan. RELEASED berarti kepemilikan aplikasi dilepas, bukan akun router dihapus.

> Data contoh berstatus Dilepas diberi penanda contoh dan tidak dapat diaktifkan. Screenshot memakai fixture, yaitu data sintetis khusus pengujian perangkat lunak.

![Pemetaan pelanggan dan akun PPPoE dengan kondisi Dikelola pada database testing.](../../public/guides/manual/pemetaan-pppoe.png)

Gambar 13. Akun PPPoE sintetis berstatus Dikelola setelah pencocokan dan persetujuan, dilihat Owner. Akun: Owner. Data contoh; bukan bukti perangkat nyata.

<a id="android"></a>

## 25. Memberi akses API kepada pelanggan

REST API adalah jalur pertukaran data untuk aplikasi Android pelanggan. Kode Android dan portal web pelanggan belum dibuat. API yang tersedia hanya autentikasi dan pembacaan data pelanggan sendiri.

**Pelaksana:** Owner/Admin mengelola akses; pelanggan memakai identitas customer_accounts terpisah dari staf.

**Sebelum mulai:** Pelanggan aktif dan identitas penerima akses sudah diverifikasi secara manual.

**Letak menu:** Pelanggan > rincian > Akses aplikasi pelanggan > popup pengelolaan.

1. **Siapkan akses.** Buka panel akses pelanggan yang benar. Pilih pengaktifan/pengaturan yang tersedia. Buat kata sandi minimal 12 karakter dengan huruf besar, huruf kecil dan angka. Jangan memakai kata sandi PPPoE/router atau kata sandi staf.

2. **Serahkan informasi privat.** Berikan kode operator, nomor pelanggan dan kata sandi melalui jalur privat yang telah diverifikasi. Tidak ada pengiriman OTP/SMS/email otomatis atau pendaftaran publik pada cakupan ini.

3. **Jelaskan batas pelanggan.** Pelanggan hanya dapat membaca profil, langganan, tagihan dan pembayaran miliknya sesuai API. Tidak dapat mengubah keuangan, melakukan pembayaran melalui API atau mengoperasikan router.

4. **Pulihkan atau cabut akses.** Reset kata sandi jika benar-benar diminta pemilik; seluruh token lama dicabut. Menonaktifkan akses juga mencabut seluruh token. Periksa status panel setelah simpan.

**Hasil yang diharapkan:** Akses pelanggan dapat disiapkan untuk integrasi Android tanpa memberikan hak staf.

**Periksa hasil:** Tidak ada akun / Nonaktif / Aktif menunjukkan keadaan akses. Jumlah token valid bukan jumlah perangkat yang sedang daring.

**Jika ada kendala:** Login pelanggan ditolak pada halaman staf adalah benar. Bila akses API gagal, periksa operator, nomor pelanggan, status aktif dan kata sandi melalui jalur dukungan privat; jangan menyalin token ke panduan/screenshot.

<a id="penutupan"></a>

## 26. Menangguhkan, mengakhiri dan mengarsipkan

Penutupan administrasi harus mempertahankan kewajiban dan riwayat. Status pelanggan/layanan tidak boleh digunakan untuk menyembunyikan piutang.

**Pelaksana:** Owner/Admin mengelola layanan/pelanggan; pusat mengelola status operator; jaringan meninjau perangkat pada tahap yang tersedia.

**Sebelum mulai:** Permintaan pelanggan sah dan seluruh langganan/tagihan/penerimaan sudah diperiksa.

**Letak menu:** Langganan; rincian pelanggan; Tagihan; Pembayaran; Operator pusat.

1. **Tinjau kewajiban dan layanan.** Daftar seluruh layanan pelanggan, status dan tagihan terbitnya. Sepakati keputusan usaha dan alasan. Pembayaran tidak otomatis mengaktifkan kembali layanan yang ditangguhkan.

2. **Ubah status layanan.** Tangguhkan bila sementara atau akhiri bila final, melalui alur status dan alasan yang benar. Berakhir tidak dapat dipulihkan. Perubahan ini tidak membatalkan tagihan lama atau menulis router.

3. **Selesaikan catatan keuangan.** Terima pelunasan kewajiban yang sah. Bila ada kesalahan, lakukan koreksi melalui tindakan yang diizinkan dan alasan, bukan menghapus transaksi.

4. **Arsipkan pelanggan.** Setelah semua layanan berakhir, arsipkan pelanggan jika memang tidak dipakai lagi. Penghapusan lunak hanya tersedia bila tidak memiliki sejarah yang menghalangi, termasuk lokasi/layanan. Nomor lama tetap dicadangkan.

5. **Tutup akses dan usaha bila perlu.** Nonaktifkan akses API pelanggan yang tidak diperlukan. Owner meninjau anggota staf. Pusat dapat menangguhkan/menutup operator sesuai syarat; riwayat tetap ada dan penutupan dapat ditolak karena data operasional.

**Hasil yang diharapkan:** Status usaha, akses dan keuangan selaras tanpa menghapus jejak atau mengklaim pemutusan perangkat.

**Periksa hasil:** Tidak ada layanan berjalan sebelum arsip. Tagihan/pembayaran/kuitansi tetap dapat ditelusuri sesuai hak.

**Jika ada kendala:** Tindakan arsip/tutup ditolak: baca penghalang dan tinjau bersama Owner/pusat. Jangan menghapus basis data atau menonaktifkan pengaman.

<a id="pemeliharaan"></a>

## 27. Keamanan, bantuan dan pemeliharaan

Pemeliharaan menjaga akses serta riwayat. Operasi sistem seperti pemulihan cadangan memerlukan pengelola yang berwenang dan keputusan terpisah.

**Pelaksana:** Semua staf menjaga akunnya; Super System mengelola pengaturan global, kesehatan sistem, audit dan cadangan sesuai fasilitas sistem.

**Sebelum mulai:** Penanggung jawab dan jalur bantuan telah diketahui.

**Letak menu:** Profil saya; Akses saya; Notifikasi; untuk pengelola: Pengaturan, Audit, Log masuk, Kesehatan sistem dan Cadangan.

1. **Jaga akun dan privasi.** Gunakan akun pribadi, kata sandi kuat, email benar dan keluar dari komputer bersama. Periksa aktivitas masuk yang tidak dikenal. Jangan membagikan dokumen pelanggan di saluran publik.

2. **Periksa daftar rutin.** Owner memeriksa staf aktif, penerimaan, piutang dan status layanan. Admin memeriksa kelengkapan pelanggan/draf. Kasir mencocokkan penerimaan dengan kas/bank. Admin Jaringan membaca sinyal dan tugas tanpa menganggapnya kondisi pelanggan.

3. **Minta bantuan dengan bukti aman.** Sertakan nomor dokumen, operator, waktu kejadian, tindakan dan pesan kesalahan yang sudah dibersihkan. Screenshot tidak boleh memuat kata sandi, token, kunci privat atau bukti transfer yang tidak diperlukan.

4. **Gunakan audit dan cadangan secara sah.** Pengelola sistem meninjau audit/log serta kesehatan layanan. Cadangan diambil/disimpan pada tempat aman. Jangan memulihkan cadangan, mengubah konfigurasi global atau menghapus data hanya untuk mencoba panduan.

5. **Bedakan dukungan dan transaksi.** Impersonasi adalah mewakili akun lain untuk bantuan sesuai izin dan jejak audit. Baca penanda akun yang sedang diwakili, batasi pada kebutuhan, lalu akhiri. Hak target tetap berlaku, termasuk penyembunyian menu.

**Hasil yang diharapkan:** Masalah dapat dilaporkan tanpa membuka rahasia atau merusak data.

**Periksa hasil:** Setiap penerimaan memiliki bukti; setiap koreksi mempunyai alasan; perubahan akses mempunyai penanggung jawab.

**Jika ada kendala:** Jika hasil simpan tidak pasti, baca ulang dokumen sebelum mengulang. Jika status perangkat tidak diketahui, tulis Belum diketahui dan lanjutkan pemeriksaan oleh petugas jaringan.

<a id="peran-super-system"></a>

## 28. Jalur kerja Super System

Pengelola teknis tertinggi memakai satu peran Super System dengan seluruh izin sistem.

**Pelaksana:** Super System

**Sebelum mulai:** Akun aktif, operator yang benar bila bekerja di tenant, dan bab umum sudah dipahami.

**Letak menu:** Menu yang muncul mengikuti izin aktual akun.

1. **Awal hari.** Masuk sebagai akun developer yang sah. Periksa kesehatan sistem, audit penting dan status operator. Jangan bekerja dalam impersonasi tanpa menyadari penanda target.

2. **Siapkan pusat.** Periksa konfigurasi global, email, akun pusat dan pembagian izin melalui menu sistem. Buat/tinjau operator serta Owner sesuai bab pusat.

3. **Masuk konteks usaha.** Pilih operator aktif sebelum membuka pelanggan/tagihan/jaringan. Tidak perlu membuat keanggotaan Owner/Admin untuk akun ini. Periksa operator setiap berganti tugas.

4. **Bantu sampai selesai.** Gunakan bab usaha/keuangan/jaringan sesuai masalah. Akses penuh tidak melewati batas nilai pembayaran, status final, revisi data, keselamatan jaringan atau fitur yang belum dibuat.

5. **Tutup pekerjaan.** Periksa audit hasil, akhiri impersonasi bila ada, simpan bukti aman dan keluar. Jangan memakai akses ini sebagai akun kasir bersama.

**Hasil yang diharapkan:** Pekerjaan peran selesai dengan hasil yang dapat diperiksa dan diserahkan ke peran berikutnya.

**Periksa hasil:** Gunakan bab teknis terkait pada daftar isi untuk rincian syarat, validasi dan penanganan kendala.

**Jika ada kendala:** Hak tidak sesuai: periksa Akses saya dan minta penanggung jawab meninjau. Memilih bacaan peran lain tidak mengubah hak akun.

<a id="peran-super-admin"></a>

## 29. Jalur kerja Super Admin

Pengelola pusat mendampingi kesiapan operator dan koneksi, mengikuti izin yang diberikan.

**Pelaksana:** Super Admin

**Sebelum mulai:** Akun aktif, operator yang benar bila bekerja di tenant, dan bab umum sudah dipahami.

**Letak menu:** Menu yang muncul mengikuti izin aktual akun.

1. **Siapkan operator.** Periksa kode/nama/zona waktu dan Owner. Buat operator bila berhak, pantau email aktivasi dan status; jangan membuat Owner rangkap saat aktivasi tertunda.

2. **Tinjau koneksi.** Baca pengajuan, mode dan revisi. Setujui/tolak dengan alasan yang dapat diperbaiki. Persetujuan bukan aktivasi.

3. **Periksa pemasangan.** Kelola token/instalasi sesuai izin, baca sinyal dan diagnostik segar. Jangan menyalin token ke laporan atau menganggap ONLINE berarti router siap.

4. **Verifikasi dan tindak lanjut.** Aktifkan profil hanya bila bukti server sah dan seluruh syarat lolos. Tandai jalur Tunnel/Direct dan uji perangkat yang belum tersedia.

5. **Selesaikan dukungan.** Gunakan impersonasi hanya bila memiliki izin dan diperlukan, dengan hak target. Akhiri bantuan dan catat nomor operator/tugas. Tidak otomatis dapat mengelola data tenant langsung.

**Hasil yang diharapkan:** Pekerjaan peran selesai dengan hasil yang dapat diperiksa dan diserahkan ke peran berikutnya.

**Periksa hasil:** Gunakan bab teknis terkait pada daftar isi untuk rincian syarat, validasi dan penanganan kendala.

**Jika ada kendala:** Hak tidak sesuai: periksa Akses saya dan minta penanggung jawab meninjau. Memilih bacaan peran lain tidak mengubah hak akun.

<a id="peran-owner"></a>

## 30. Jalur kerja Owner

Pemilik usaha memegang keputusan operasional, keuangan dan pembagian tugas staf.

**Pelaksana:** Owner

**Sebelum mulai:** Akun aktif, operator yang benar bila bekerja di tenant, dan bab umum sudah dipahami.

**Letak menu:** Menu yang muncul mengikuti izin aktual akun.

1. **Siapkan usaha.** Aktifkan akun, pilih operator, lengkapi profil, jadwal, awalan nomor dan metode pembayaran. Undang Admin, Kasir dan Admin Jaringan sesuai kebutuhan.

2. **Siapkan penjualan.** Buat paket, pelanggan, lokasi dan langganan. Periksa harga/bulan mulai sebelum mengaktifkan. Delegasikan administrasi ke Admin.

3. **Jalankan siklus bulanan.** Periksa simulasi dan draf, terbitkan tagihan yang benar. Kasir menerima uang; Owner dapat mencatat dan membatalkan pembayaran beralasan bila memang salah.

4. **Tinjau hasil harian.** Cocokkan kuitansi/penerimaan, baca laporan dan piutang. Periksa penangguhan/pemulihan administratif secara terpisah dari pembayaran dan router.

5. **Kelola jaringan dan akhir layanan.** Ajukan profil dan pasang connector bersama petugas jaringan. Owner membaca tugas/router sesuai hak, tidak meminta penemuan PPP. Akhiri layanan/arsipkan bila sah dan pertahankan riwayat.

6. **Setujui pemetaan jaringan.** Buka Akun PPPoE untuk memeriksa akun yang sudah dicocokkan Admin Jaringan. Setujui target/kolom disabled melalui popup. Pelepasan tetap menyimpan riwayat dan tidak mengubah router.

**Hasil yang diharapkan:** Pekerjaan peran selesai dengan hasil yang dapat diperiksa dan diserahkan ke peran berikutnya.

**Periksa hasil:** Gunakan bab teknis terkait pada daftar isi untuk rincian syarat, validasi dan penanganan kendala.

**Jika ada kendala:** Hak tidak sesuai: periksa Akses saya dan minta penanggung jawab meninjau. Memilih bacaan peran lain tidak mengubah hak akun.

<a id="peran-admin"></a>

## 31. Jalur kerja Admin

Admin menjaga kelengkapan pelanggan, layanan dan tagihan; penerimaan uang menjadi tugas Owner/Kasir.

**Pelaksana:** Admin

**Sebelum mulai:** Akun aktif, operator yang benar bila bekerja di tenant, dan bab umum sudah dipahami.

**Letak menu:** Menu yang muncul mengikuti izin aktual akun.

1. **Awal pekerjaan.** Masuk, pilih operator dan baca perubahan/notifikasi. Tinjau profil/aturan penagihan; metode pembayaran hanya baca.

2. **Kelola data pelanggan.** Cari sebelum tambah. Gunakan popup untuk pelanggan, lokasi dan langganan; impor melalui pratinjau jika diperlukan. Periksa paket aktif dan harga salinan.

3. **Proses tagihan.** Simulasikan periode, buat draf lalu terbitkan setelah benar. Batalkan tagihan hanya bila memenuhi syarat dan dengan alasan; jangan memaksakan pada yang telah menerima pembayaran.

4. **Dukung staf dan pelanggan.** Kelola anggota Kasir/Admin Jaringan saja. Siapkan/reset/nonaktifkan akses API pelanggan melalui popup dengan verifikasi identitas.

5. **Tutup pekerjaan.** Baca pembayaran/kuitansi dan laporan untuk tindak lanjut. Serahkan koreksi pembayaran ke Owner. Jaringan hanya baca sesuai menu yang tersedia; tidak memasangkan connector sebagai Admin.

**Hasil yang diharapkan:** Pekerjaan peran selesai dengan hasil yang dapat diperiksa dan diserahkan ke peran berikutnya.

**Periksa hasil:** Gunakan bab teknis terkait pada daftar isi untuk rincian syarat, validasi dan penanganan kendala.

**Jika ada kendala:** Hak tidak sesuai: periksa Akses saya dan minta penanggung jawab meninjau. Memilih bacaan peran lain tidak mengubah hak akun.

<a id="peran-kasir"></a>

## 32. Jalur kerja Kasir

Kasir menerima uang, mencatat penerimaan yang benar dan memberikan kuitansi.

**Pelaksana:** Kasir

**Sebelum mulai:** Akun aktif, operator yang benar bila bekerja di tenant, dan bab umum sudah dipahami.

**Letak menu:** Menu yang muncul mengikuti izin aktual akun.

1. **Periksa awal.** Pilih operator dan cari tagihan yang sudah terbit. Cocokkan nomor pelanggan, periode dan sisa. Menu pelanggan/paket/langganan bukan pengelolaan Kasir.

2. **Bila perlu siapkan draf.** Kasir dapat menjalankan simulasi dan membuat draf tagihan bulanan. Minta Owner/Admin memeriksa serta menerbitkan sebelum menerima pembayaran.

3. **Verifikasi uang.** Periksa kas masuk atau mutasi transfer sesuai kebijakan. Pilih tagihan tepat, isi jumlah paling banyak sebesar sisa, metode, tanggal dan referensi.

4. **Simpan dan serahkan kuitansi.** Konfirmasi satu kali, baca nomor pembayaran dan sisa baru, lalu cetak/simpan kuitansi. Pembayaran sebagian masing-masing memiliki kuitansi sendiri.

5. **Rekonsiliasi dan koreksi.** Cocokkan laporan penerimaan dengan kas/bank. Jika salah, minta Owner membatalkan dengan alasan; Kasir tidak mempunyai tombol batal pembayaran. Jangan membuat penerimaan negatif atau memakai tagihan lain sebagai penyeimbang.

**Hasil yang diharapkan:** Pekerjaan peran selesai dengan hasil yang dapat diperiksa dan diserahkan ke peran berikutnya.

**Periksa hasil:** Gunakan bab teknis terkait pada daftar isi untuk rincian syarat, validasi dan penanganan kendala.

**Jika ada kendala:** Hak tidak sesuai: periksa Akses saya dan minta penanggung jawab meninjau. Memilih bacaan peran lain tidak mengubah hak akun.

<a id="peran-admin-jaringan"></a>

## 33. Jalur kerja Admin Jaringan

Petugas jaringan menyiapkan jalur koneksi dan membaca perangkat sesuai tahap yang tersedia, tanpa mengakses nominal penagihan.

**Pelaksana:** Admin Jaringan

**Sebelum mulai:** Akun aktif, operator yang benar bila bekerja di tenant, dan bab umum sudah dipahami.

**Letak menu:** Menu yang muncul mengikuti izin aktual akun.

1. **Periksa operator dan status.** Baca dasbor serta langganan tanpa harga. Kondisi administratif tidak sama dengan kondisi PPP pada router.

2. **Siapkan koneksi.** Buat/ajukan profil metadata yang benar. Tunggu persetujuan pusat sebelum memasangkan connector. Simpan rahasia router di perangkat lokal, bukan cloud.

3. **Jaga program lokal.** Periksa versi, identitas, proses tunggal, jam/TLS dan sinyal. Minta diagnostik dengan alasan, lalu baca hasil terbaru. Cabut instalasi lama bila mengganti perangkat.

4. **Hormati batas pengujian.** Baca hasil router sesuai waktu pengamatan. Penerimaan lab memiliki pengecualian pengujian akun/sesi nyata berisi data. Cocokkan akun PPPoE dengan langganan melalui popup, minta persetujuan Owner, lalu tetapkan Dikelola.

5. **Laporkan hasil yang pasti.** Sertakan versi/model/waktu/kode hasil yang aman. Tidak terjangkau berarti belum diketahui. Periksa hasil tugas aktif sebelum melepas pemetaan. Penghentian/pemulihan manual dilakukan melalui Operasi Pelanggan.

**Hasil yang diharapkan:** Pekerjaan peran selesai dengan hasil yang dapat diperiksa dan diserahkan ke peran berikutnya.

**Periksa hasil:** Gunakan bab teknis terkait pada daftar isi untuk rincian syarat, validasi dan penanganan kendala.

**Jika ada kendala:** Hak tidak sesuai: periksa Akses saya dan minta penanggung jawab meninjau. Memilih bacaan peran lain tidak mengubah hak akun.

<a id="kendala"></a>

## 34. Kendala umum dan istilah penting

Gunakan pemeriksaan sederhana ini sebelum meminta bantuan. Jangan menyelesaikan masalah dengan menghapus data, membagi akun atau mematikan pengaman.

**Pelaksana:** Seluruh staf.

**Sebelum mulai:** Nomor dokumen, operator dan waktu kejadian diketahui.

**Letak menu:** Bantuan ?; Panduan pengguna; Akses saya; halaman rincian terkait.

| Istilah | Arti sederhana |
| --- | --- |
| Operator / tenant | Usaha pengguna aplikasi; datanya dibatasi dari usaha lain. |
| Konteks operator | Usaha yang sedang dipilih saat staf bekerja. |
| Izin / permission | Hak khusus untuk membaca atau melakukan tindakan. |
| Popup / dialog | Kotak isian di tengah layar; tambah/edit pelanggan menggunakan bentuk ini. |
| Sheet | Panel bantuan dari sisi layar; bukan formulir tambah pelanggan. |
| Salinan / snapshot | Data yang disimpan saat peristiwa dibuat agar riwayat tidak berubah mengikuti katalog. |
| Audit | Jejak siapa melakukan apa dan kapan. |
| Token | Rahasia akses yang harus diperlakukan seperti kata sandi. |
| Connector | Program lokal penghubung cloud dengan lingkungan operator. |
| TLS / API-SSL | Koneksi terenkripsi dengan pemeriksaan sertifikat. |
| PPPoE / PPP | Layanan autentikasi koneksi pelanggan pada RouterOS yang dibaca pada cakupan ini. |
| VS | Bagian fitur yang diselesaikan dari sisi server sampai antarmuka dan penerimaannya. |
| MANAGED | Pemetaan perangkat yang telah disetujui secara sah dan belum dilepas; riwayat tugas tetap dipertahankan. |

1. **Menu/tombol hilang.** Periksa peran, izin, operator aktif dan penanda impersonasi. Tidak semua peran mengerjakan semua tahap. Tombol dapat tidak muncul karena tidak berhak; tindakan juga dapat tidak tersedia karena status datanya memang tidak memenuhi syarat.

2. **Data tampak berbeda.** Cek operator, penyaring, periode dan halaman tabel. Muat ulang. Harga langganan dan identitas dokumen adalah salinan, sehingga bisa berbeda dari katalog/profil terbaru.

3. **Simpan ditolak atau hasil tidak pasti.** Baca pesan validasi, sisa tagihan atau revisi terbaru. Cari hasil terdahulu terlebih dahulu. Jangan mengulang pembayaran/penulisan perangkat tanpa mengetahui hasil sebelumnya.

4. **Lunas tetapi layanan belum pulih.** Lunas adalah kondisi tagihan. Periksa status langganan dan tugas jaringan secara terpisah. Admin Jaringan meminta pemulihan manual melalui Operasi Pelanggan setelah kelayakan serta target diperiksa; jangan menjanjikan pemulihan otomatis.

5. **Koneksi/hasil perangkat terlambat.** Periksa sinyal, versi dan waktu pengamatan. UNKNOWN berarti belum diketahui; PENDING_CONNECTION berarti menunggu koneksi. Data contoh dan status ONLINE connector bukan bukti perangkat sehat.

**Hasil yang diharapkan:** Laporan kendala berisi fakta aman yang dapat ditindaklanjuti.

**Periksa hasil:** Sebutkan apa yang diharapkan, apa yang terjadi, nomor terkait dan waktu; bersihkan rahasia pada screenshot.

**Jika ada kendala:** Jika masih buntu, berhenti pada tindakan yang tidak pasti dan hubungi penanggung jawab. Riwayat keuangan harus tetap utuh.

<a id="operasi-pelanggan"></a>

## 35. Menghentikan, memulihkan dan memeriksa satu pelanggan

Operasi jaringan merupakan keputusan manual pada satu pemetaan terkelola. Pembayaran dan status bisnis tidak otomatis mengubah router.

**Pelaksana:** Admin Jaringan meminta operasi; Owner membaca riwayat. Super System memilih operator yang benar.

**Sebelum mulai:** Pelanggan aktif, pemetaan MANAGED, profil aktif, akun API tulis terpisah dan connector 0.5.x bila memakai jalur lokal.

**Letak menu:** Operator > Operasi Pelanggan; tersedia pula tautan dari pelanggan, langganan, tagihan dan akun PPPoE.

1. **Periksa target.** Pilih layanan. Periksa nama/nomor pelanggan, lokasi, router dan nama akun PPPoE persis. Nama sama pada router berbeda adalah target berbeda.

2. **Hentikan satu layanan.** Pilih Hentikan layanan, isi alasan dan centang konfirmasi pada popup. Program membaca akun/profil/identitas, menonaktifkan akun tepat lalu mengakhiri sesi PPPoE yang cocok. Tunggu pembacaan hasil.

3. **Pulihkan secara manual.** Pilih Pulihkan layanan jika penagihan mengizinkan, isi alasan dan konfirmasi. Sisa tagihan atau data tidak konsisten menahan pemulihan. Jika belum ada tagihan, alasan harus menjelaskan otorisasi manual. Akun aktif tidak berarti modem sudah tersambung.

4. **Periksa hasil tidak pasti.** Menunggu koneksi atau Perlu pembacaan ulang belum berarti berhasil. Pilih Periksa hasil untuk keputusan baca baru. Jangan mengulang penulisan atau mengubah status database. Jika keadaan berbeda, tinjau dahulu sebelum keputusan manual berikutnya.

5. **Baca jejak dan pembatalan.** Rincian hasil memuat kondisi sebelum/sesudah, alasan, waktu dan tahap. Tugas yang belum pernah mendapat izin pelaksanaan dapat dibatalkan; pembatalan tidak membalik perubahan fisik. Tugas aktif menahan pelepasan pemetaan/perpindahan koneksi.

**Hasil yang diharapkan:** Hasil Terverifikasi hanya muncul setelah akun/sesi membuktikan keadaan yang diminta. Riwayat dan pembayaran tetap tersimpan.

**Periksa hasil:** Pastikan router dan pelanggan lain tetap normal. Hasil baru tidak menggantikan keputusan yang lebih baru. Periksa waktu pengamatan.

**Jika ada kendala:** Jika koneksi putus, sambungkan jalur dan periksa hasil dahulu. Tombol tanpa hak memang disembunyikan. Penahanan pusat dapat menolak penghentian baru; hubungi pusat dengan referensi tugas, tanpa kata sandi.

![Popup konfirmasi pelanggan, router, akun PPPoE, alasan dan pemeriksaan target.](../../public/guides/manual/16-network-jobs.png)

Gambar 16. Popup penghentian satu pelanggan pada database testing dengan data sintetis; bukan bukti perangkat. Akun: Admin Jaringan. Data contoh; bukan bukti perangkat nyata.

<a id="kesesuaian-produksi"></a>

## 36. Memindahkan hasil lab ke pemasangan nyata

Uji virtual memakai RouterOS dan adapter aplikasi yang sama. Hasilnya terbatas pada versi, target dan keadaan yang benar-benar diuji; tidak menjamin semua pemasangan bebas kendala.

**Pelaksana:** Pengelola server, pusat, Owner dan teknisi yang diberi otorisasi.

**Sebelum mulai:** Versi/commit yang diterima, mesin tujuan, cadangan, petugas dan satu target uji yang jelas.

**Letak menu:** Panduan instalasi; docs/network/PRODUCTION_COMPATIBILITY.md dan NETWORK_JOBS_SETUP.md.

1. **Samakan program dan aturan.** Gunakan commit, berkas lock, migrasi, manifest checksum dan paket Windows/Linux amd64 yang sesuai. Jangan menyalin akun, database, alamat atau sertifikat lab ke produksi.

2. **Periksa jalur sebenarnya.** Buktikan TLS, jam, nama/IP sertifikat, sumber API, DNS, izin dan identitas pada server tujuan. Endpoint publik belum tersedia saat uji ini; jalur privat CHR tidak membuktikan koneksi publik.

3. **Uji satu pelanggan nyata dengan izin.** Periksa VLAN/kabel/OLT/ONT, mode modem dan profil PPPoE. Setelah target disetujui, uji penghentian/pemulihan satu akun serta sambungan ulang modem dan pastikan pelanggan lain tidak terganggu.

4. **Tutup penerimaan operasional.** Selesaikan pemulihan cadangan, layanan boot/reboot, beban, pemantauan, insiden dan keputusan VS-024 sebelum produksi. Ubuntu lab lama tetap hanya untuk lab.

**Hasil yang diharapkan:** Tersedia catatan mana yang lulus, belum diuji dan perlu disesuaikan pada lokasi nyata.

**Periksa hasil:** Dua CHR 6.49.24/7.25.3 lulus alur penulisan dan sesi virtual. MikroTik/modem pelanggan fisik serta endpoint publik belum dibuktikan oleh hasil ini.

**Jika ada kendala:** Jangan melewati TLS atau memperluas firewall agar tes terlihat lulus. Hentikan penerapan jika target, versi, sertifikat atau hasil berbeda; catat dan selesaikan sebelum perluasan.

<a id="ringkasan-operasi"></a>

## 37. Membaca ringkasan operasi

Ringkasan membantu menentukan pekerjaan berikutnya. Waktu halaman dibaca berbeda dari waktu terakhir perangkat diamati.

**Pelaksana:** Staf operator sesuai haknya; pengelola platform membaca cakupan pusat.

**Sebelum mulai:** Akun aktif, operator dipilih untuk halaman operator dan hak membaca data terkait.

**Letak menu:** Operator > Ringkasan operasi; pusat > Kesiapan operasi.

1. **Periksa cakupan dan waktu.** Pastikan operator benar. Setelah lima menit, muat ulang angka ringkasan sebelum mengambil keputusan.

2. **Baca keuangan sesuai hak.** Jumlah pelanggan, tagihan terbit, sisa tagihan dan pembayaran terkonfirmasi berasal dari domain masing-masing. Admin Jaringan tidak melihat angka keuangan.

3. **Pisahkan setiap kondisi.** Connector baru memberi kabar bukan berarti router sehat. Perhatikan waktu pengamatan router. Belum diketahui berarti belum ada bukti yang cukup; bukan berarti pelanggan pasti terputus.

4. **Tindak lanjuti melalui menu terkait.** Gunakan halaman pelanggan, tagihan atau jaringan sesuai kewenangan. Memuat ringkasan tidak menjalankan perintah router.

**Hasil yang diharapkan:** Prioritas diketahui tanpa mengubah transaksi atau perangkat.

**Periksa hasil:** Rupiah dan tanggal terbaca. Data usang atau tidak diketahui diberi keterangan.

**Jika ada kendala:** Jika akses tidak sesuai, periksa peran dan operator. Jangan menyimpulkan router sehat hanya dari connector.

![Ringkasan operasi pada data sintetis.](../../public/guides/manual/17-operasi.png)

Gambar 17. Ringkasan operasi dengan waktu data dan batas kesiapan. Akun: Owner. Data contoh; bukan bukti perangkat nyata.

<a id="ekspor-operasional"></a>

## 38. Mengunduh pelanggan, tagihan dan pembayaran

Ekspor adalah salinan data yang boleh dibaca dalam cakupan operator saat ini. Simpan hasilnya di tempat yang aman.

**Pelaksana:** Owner, Admin atau Super System pada konteks operator yang sah.

**Sebelum mulai:** Pilih operator dan buka daftar yang hendak diunduh.

**Letak menu:** Pelanggan / Tagihan / Pembayaran > Ekspor.

1. **Tentukan isi.** Atur pencarian, penyaring dan kolom yang terlihat. Ekspor mengikuti hasil yang diizinkan, bukan seluruh database.

2. **Minta ekspor.** Pilih format yang tersedia. Hasil kecil disiapkan langsung; hasil besar dikerjakan oleh pekerja antrean table-exports.

3. **Tunggu dan unduh.** Tunggu status siap, lalu unduh. Maksimal 10.000 baris dan tautan berlaku satu jam. Jika kedaluwarsa, buat permintaan baru.

4. **Periksa hasil.** Cocokkan operator dan penyaring. Nominal memakai rupiah utuh, tanggal memakai format manusiawi. Isi yang menyerupai rumus spreadsheet diamankan.

**Hasil yang diharapkan:** Berkas privat hanya memuat kolom dan baris yang diizinkan.

**Periksa hasil:** Kasir tidak melihat tombol ekspor ini. Pergantian operator atau pencabutan hak membuat akses lama ditolak.

**Jika ada kendala:** Jika proses lama menunggu, minta pengelola memeriksa pekerja table-exports. Jangan mengirim tautan atau berkas ke pihak yang tidak berhak.

<a id="pemulihan-aman"></a>

## 39. Setelah memulihkan cadangan

Pemulihan data tidak menghidupkan kembali kepercayaan jaringan dari cadangan lama. Penanda generasi disimpan di luar arsip untuk menahan pekerjaan lama.

**Pelaksana:** Super System dan pengelola server yang memahami prosedur pemulihan.

**Sebelum mulai:** Cadangan terenkripsi, kunci yang benar, versi kode dan skema cocok, lokasi uji terpisah serta izin pemulihan yang jelas.

**Letak menu:** Pengaturan Global > Cadangan. Prosedur teknis: docs/operations/PILOT_READINESS.md.

1. **Latih dahulu di lingkungan terpisah.** Jangan menimpa database aktif untuk latihan. Simpan kunci dan penanda pemulihan di lokasi privat di luar isi cadangan; jangan membagikannya.

2. **Tunggu hasil pemulihan.** Aplikasi mengunci perubahan, membuat cadangan pengaman dan memulihkan data serta media. Bila gagal, pemulihan pengaman dicoba; kondisi tidak pasti mempertahankan pemeliharaan.

3. **Masuk ulang dan cocokkan transaksi.** Sesi, token API dan token pemulihan kata sandi lama dicabut. Periksa pelanggan, tagihan, pembayaran dan media. Pembayaran terkonfirmasi tetap menjadi fakta keuangan.

4. **Verifikasi jaringan dari awal.** Pasangkan ulang connector, periksa profil tunnel atau Direct API-SSL, identitas target dan kemampuan router. Tugas lama dihentikan; bukti baru diperlukan sebelum tindakan jaringan berikutnya.

**Hasil yang diharapkan:** Data kembali dan jaringan menunggu verifikasi baru.

**Periksa hasil:** Penanda pemulihan siap, jumlah/nominal cocok, token lama ditolak dan riwayat tetap tersedia.

**Jika ada kendala:** Jika pengaman hilang, rusak atau tidak cocok, hentikan operasi. Jangan menghapus penanda, mengedit generasi atau memaksa aplikasi hidup. Libatkan pengelola server.

<a id="penerimaan-uji-coba"></a>

## 40. Mencatat keputusan uji coba yang sebenarnya

Persetujuan rencana pengembangan berbeda dari penerimaan produksi. Setiap keputusan dicatat atas akun pihak yang benar-benar meninjau bukti.

**Pelaksana:** Owner operator dan pengelola platform yang berwenang, menggunakan akun terpisah tanpa impersonasi.

**Sebelum mulai:** Commit versi lengkap, bukti G01 sampai G15, operator yang benar dan hasil pengujian yang masih berlaku.

**Letak menu:** Ringkasan operasi / Kesiapan operasi > Catat keputusan uji coba.

1. **Periksa bukti.** Isi 15 pemeriksaan dengan hasil sebenarnya serta rujukan bukti yang dapat diperiksa. Belum diuji tetap Belum diverifikasi. Jangan menempelkan kata sandi, token atau data privat.

2. **Catat Tunda atau Bersyarat.** Tulis alasan dan kekurangan. Pengelola platform memilih operator bila keputusan untuk satu operator. Popup meminta konfirmasi sebelum menyimpan.

3. **Minta pihak pasangan meninjau.** Owner meninjau operatornya. Pengelola platform meninjau commit dan bukti yang sama. Akun developer tidak menggantikan tanda tangan Owner.

4. **Gunakan Lanjut hanya jika syarat terpenuhi.** Lanjut memerlukan semua hasil lulus, bukti cocok dan catatan pihak pasangan yang berwenang dalam 24 jam pada generasi pemulihan yang sama. Keputusan terbaru tetap harus dibaca bersama batas lingkungan nyata.

**Hasil yang diharapkan:** Riwayat keputusan tersimpan dan dapat diaudit tanpa persetujuan yang direkayasa.

**Periksa hasil:** Nama pelaku, operator, commit, alasan dan waktu sesuai. Produksi proyek ini tetap TUNDA sampai penerimaan nyata tersedia.

**Jika ada kendala:** Jika Lanjut ditolak, cocokkan bukti, operator, commit, waktu dan akun pasangan. Jangan mengubah hasil menjadi lulus untuk melewati pemeriksaan.

![Popup penerimaan uji coba menggunakan data sintetis; belum disimpan.](../../public/guides/manual/18-penerimaan.png)

Gambar 18. Popup pencatatan keputusan dan pemeriksaan G01 sampai G15. Akun: Owner. Data contoh; bukan bukti perangkat nyata.
