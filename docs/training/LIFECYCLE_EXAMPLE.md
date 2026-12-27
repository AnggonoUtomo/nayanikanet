# Contoh satu alur pelanggan untuk pelatihan awal

Edisi: 27 Desember 2026. Tugas: TASK-NN-DEMO-001.

Panduan ini membantu pembina menjelaskan penggunaan aplikasi dengan **satu cerita pelanggan fiktif**. Pengisi data, atau *seeder*, menjalankan seluruh cerita dalam satu perintah. Setelah selesai, buka halaman aplikasi untuk melihat hasil, pembayaran, kuitansi dan riwayatnya.

Pengisian tidak berhenti pada setiap tahap. Status terakhir pelanggan adalah **Diarsipkan** dan langganannya **Diakhiri**; ini hasil yang benar. Cerita tahap demi tahap ada pada tabel di bawah. Contoh ini tidak memasang internet atau menjalankan perintah ke MikroTik.

## 1. Siapkan tempat latihan

Gunakan salinan aplikasi dan **basis data khusus pelatihan**, terpisah dari layanan pelanggan. Salinan dapat berada pada komputer lokal atau server, dengan lingkungan aplikasi `local`. Jangan mengubah lingkungan aplikasi produksi menjadi `local` untuk memaksa seeder berjalan. Lingkungan `testing` disediakan untuk pengujian otomatis pengembang.

Jika baru memasang aplikasi, ikuti [panduan instalasi](../installation/README.md) sampai aplikasi, basis data dan akun platform dapat dipakai. Instalasi standar dan pengaturan peran tetap mengikuti panduan tersebut. Seeder pelatihan ini tidak membuat akun, tidak mengatur ulang kata sandi, dan tidak menambah atau menyinkronkan role/permission.

Siapkan operator latihan melalui aplikasi:

1. Masuk menggunakan akun platform yang sudah berhak mengelola operator.
2. Buka **Operator**, lalu buat operator dengan kode tepat **`LATIHAN-NUSANET`**. Nama yang disarankan: **Operator Pelatihan**. Gunakan zona waktu lokasi, misalnya **Asia/Jakarta**.
3. Ikuti alur Owner dan aktivasi akun yang sudah tersedia sampai operator dan keanggotaan Owner berstatus **Aktif**. Owner harus dapat masuk dan memenuhi verifikasi yang diwajibkan aplikasi. Gunakan alamat email pelatihan yang dikuasai pembina; jangan membagikan kata sandi kepada peserta atau menaruhnya di dokumen.
4. Masuk sebagai Owner, pilih operator latihan, dan periksa **Pengaturan Operator**. Pertahankan pengaturan penagihan yang ingin diperagakan; metode **Tunai** harus tersedia. Seeder membaca pengaturan tersebut dan tidak menggantinya.
5. Biarkan operator ini kosong: belum ada pelanggan, paket, langganan, transaksi, impor, akun pelanggan Android, koneksi, router, connector atau tugas jaringan. Akun, keanggotaan dan pengaturan awal yang dibuat melalui aplikasi boleh tetap ada.

Penyiapan operator dan Owner di atas dilakukan melalui alur aplikasi biasa oleh penanggung jawab. **Seeder sendiri mempertahankan seluruh akun, keanggotaan, role, permission dan aturan akses.** Jangan menjalankan seeder akun/izin lama untuk memenuhi prasyarat contoh ini.

## 2. Jalankan satu perintah

Buka Terminal pada folder salinan aplikasi pelatihan. Pada Windows/Laragon, terminal harus memakai PHP yang sesuai dengan instalasi aplikasi.

```powershell
php artisan nusanet:seed-lifecycle --operator=LATIHAN-NUSANET --confirm-training
```

`--operator` menentukan operator tujuan. Perintah hanya menerima kode `LATIHAN-NUSANET`. `--confirm-training` adalah penegasan bahwa penanggung jawab sudah memeriksa target khusus pelatihan. Ini bukan perintah untuk dijadwalkan pada layanan produksi.

Jangan menggantinya dengan `migrate:fresh`, reset basis data, `db:seed` umum, atau `--env=local` pada instalasi produksi. Seeder ini tidak dipanggil otomatis saat pemasangan/migrasi. Pemanggilan kelas seeder tanpa penegasan juga ditolak.

Jika berhasil, terminal menampilkan **“Satu alur pelatihan selesai dan tersimpan.”**, periode, nomor tagihan dan dua nomor kuitansi. Periode mengikuti bulan saat contoh pertama dibuat menurut zona waktu operator. Contohnya **Desember 2026** jika dijalankan pada Desember 2026. Tanggal pembayaran mengikuti tanggal pengisian; tanggal audit mencatat waktu tindakan benar-benar dijalankan, bukan riwayat pelanggan berbulan-bulan yang dibuat-buat.

Semua langkah menggunakan Owner aktif yang sudah tersedia pada operator tersebut. Jika terdapat beberapa Owner yang sah, sistem memakai keanggotaan aktif pertama berdasarkan ID yang tersimpan. Audit dan kolom penerima pembayaran menunjuk akun tersebut. Pengisian melalui terminal bukan sesi login/impersonasi dan bukan bukti bahwa petugas lain melakukan langkahnya sendiri.

## 3. Cerita yang disiapkan

Pembina dapat membuka dengan kalimat: **“Siti berlangganan internet 20 Mbps dengan biaya Rp150.000 per bulan. Ia membayar dua kali, sempat meminta jeda layanan, lalu akhirnya berhenti berlangganan.”**

| Langkah | Tindakan dalam contoh | Hasil dan pesan untuk peserta |
|---|---|---|
| 1 | Daftarkan **Siti Pelanggan Latihan**, nomor **LATIHAN-001**, dengan alamat **Jalan Pelatihan Fiktif Nomor 1** | Pelanggan dan lokasi tersimpan. Nama, alamat dan telepon adalah data fiktif. |
| 2 | Buat paket **LATIHAN-20**, 20 Mbps, **Rp150.000 per bulan**, lalu buat langganan | Langganan mulai **Tertunda**. Harga langganan menyimpan salinan harga paket saat dibuat. |
| 3 | Aktifkan langganan secara administratif | Status menjadi **Aktif**. Ini belum menjadi bukti koneksi PPPoE atau internet di modem pelanggan. |
| 4 | Buat tagihan bulanan **Draf**, periksa, lalu terbitkan | Tagihan menjadi **Belum lunas**, total dan sisa **Rp150.000**. Awalan nomor dan tanggal penagihan mengikuti Pengaturan Operator. |
| 5 | Terima pembayaran tunai **Rp100.000**, referensi **LATIHAN-CICILAN** | Tagihan menjadi **Sebagian**, sisa **Rp50.000**. Kuitansi pertama menyimpan sisa setelah pembayaran sebesar Rp50.000. |
| 6 | Pelanggan meminta jeda; petugas menangguhkan langganan secara administratif | Langganan menjadi **Ditangguhkan** melalui keputusan manual. Contoh tidak menerapkan penghentian otomatis akibat tagihan. |
| 7 | Terima pelunasan tunai **Rp50.000**, referensi **LATIHAN-PELUNASAN** | Tagihan **Lunas**, sisa **Rp0**, kuitansi kedua tersedia. Ketika pembayaran dicatat, langganan masih Ditangguhkan. **Pembayaran tidak otomatis memulihkan layanan.** |
| 8 | Petugas mengaktifkan kembali langganan secara administratif | Status kembali **Aktif** melalui tindakan manual tersendiri. Tidak ada operasi router. |
| 9 | Siti meminta berhenti; akhiri langganan, lalu arsipkan pelanggan | Langganan **Diakhiri**, pelanggan **Diarsipkan**. Riwayat dan kedua pembayaran tetap ada. Langganan yang diakhiri tidak dibuka ulang. |

Hasil akhirnya **tepat satu pelanggan, satu lokasi, satu paket, satu langganan, satu tagihan Rp150.000 dan dua pembayaran berjumlah Rp150.000**. Tidak ada kelebihan pembayaran, utang tersisa, pembatalan pembayaran atau penghapusan riwayat.

## 4. Urutan demonstrasi pada aplikasi

Masuk dengan akun yang sudah berhak, lalu **pilih Operator Pelatihan / LATIHAN-NUSANET**. Jika suatu menu tidak muncul, periksa peran yang dipakai; jangan menambah izin hanya untuk mengikuti demonstrasi. Tabel peran di bagian 5 menjelaskan pembagian sesi.

1. **Paket internet**: cari `LATIHAN-20`. Tunjukkan kecepatan 20 Mbps dan harga **Rp150.000**.
2. **Pelanggan**: pilih filter status **Diarsipkan** atau **Semua status**, lalu cari `LATIHAN-001`. Buka rinciannya untuk melihat identitas, alamat dan langganan.
3. **Langganan**: pilih status **Diakhiri** atau **Semua status**, lalu cari nama pelanggan. Tunjukkan paket, awal penagihan pada tanggal 1 bulan contoh, harga tetap dan status akhir.
4. **Tagihan**: cari nama pelanggan atau nomor tagihan yang tercetak di terminal. Buka rincian. Tunjukkan total **Rp150.000**, status **Lunas**, sisa **Rp0**, serta dua pembayaran. Catatan nominal pada tagihan tetap dapat dibaca walaupun pelanggan sudah diarsipkan.
5. **Pembayaran**: buka pembayaran dengan referensi `LATIHAN-CICILAN`, lalu **Lihat kuitansi**. Ulangi untuk `LATIHAN-PELUNASAN`. Kuitansi pertama mencatat sisa setelah pembayaran Rp50.000; kuitansi kedua Rp0. Angka pada kuitansi pertama adalah keadaan saat pembayaran pertama, bukan sisa tagihan terbaru.
6. **Laporan penagihan**: pilih **Periode tagihan** yang tercetak di terminal dan **Keadaan: Lunas**. Cocokkan **Pembayaran terkonfirmasi Rp150.000** dengan dua pembayaran. Kolom **Tanggal acuan umur tunggakan** hanya mengatur perhitungan umur, bukan menyaring tanggal pembayaran atau mengembalikan saldo historis. Jangan menggabungkan angka latihan ini dengan laporan usaha nyata.
7. Untuk pembina platform yang berhak, buka **Audit Log** dan rentang waktu pengisian contoh. Tindakan bisnis memakai kejadian yang sudah tersedia, termasuk `subscription.status_changed` (perubahan status langganan), `invoice.created`, `invoice.published` dan `payment.confirmed`. Penanda `training.lifecycle.completed` berarti seluruh contoh telah tersimpan; ini bukan hasil pengujian router. Hak membaca audit mengikuti akun yang sudah ada.

Jika daftar kosong, periksa operator, filter status, pencarian, tampilan tabel tersimpan dan rentang tanggal. Contoh selesai memang tidak muncul jika daftar hanya menampilkan pelanggan Aktif atau langganan Aktif. Jangan mengaktifkan atau menghapus data agar tampil pada filter yang salah.

Gambar berikut berasal dari panduan aplikasi yang sudah ada, menggunakan data contoh terdahulu. Gunakan untuk mengenali halaman; **nama, nomor dan status pada gambar bukan hasil seeder LATIHAN-001 yang baru dijalankan**.

![Contoh halaman pelanggan dari panduan aplikasi](../../public/guides/manual/04-pelanggan.png)

![Contoh halaman tagihan dari panduan aplikasi](../../public/guides/manual/06-tagihan.png)

![Contoh kuitansi dari panduan aplikasi](../../public/guides/manual/08-kuitansi.png)

## 5. Pembagian penjelasan sesuai peran yang sudah ada

| Peran | Bagian yang dapat digunakan dalam pembinaan |
|---|---|
| Super System | Menyiapkan/memeriksa operator dan memilih konteks operator untuk melihat alur sesuai hak penuh yang sudah ada. Tidak mengubah konteks otomatis menjadi operator bisnis lain. |
| Super Admin | Menangani penyiapan operator pada sisi platform. Demonstrasi halaman operator menggunakan akun tenant yang sah atau batas dukungan yang sudah tersedia; tidak diberi hak tenant baru oleh seeder. |
| Owner | Menjelaskan keseluruhan administrasi pelanggan, paket, langganan, tagihan, dua pembayaran, kuitansi dan laporan. Seeder memakai Owner aktif yang sah sebagai pelaku tindakan contoh. |
| Admin | Menjelaskan pelanggan/lokasi, paket, langganan dan pembuatan/penerbitan tagihan; membaca pembayaran dan kuitansi sesuai hak yang ada. Konfirmasi pembayaran tetap menjadi tugas Owner/Kasir. |
| Kasir | Menjelaskan pembacaan tagihan, pembayaran sebagian/pelunasan, kuitansi dan laporan. Hak membuat tagihan mengikuti aturan yang ada; penerbitan/pembatalannya tetap dibatasi. Kasir tidak diberi akses halaman pengelolaan pelanggan/langganan oleh contoh ini. |
| Admin Jaringan | Menjelaskan pembacaan status langganan serta perbedaan administrasi dan keadaan PPPoE. Demonstrasi operasi henti/pulih pada router harus memakai target uji dan pemetaan yang sah, terpisah dari seeder. Tidak memerlukan akses ke tagihan/pembayaran. |

Satu akun tidak harus membuka semua halaman. Pisahkan sesi demonstrasi menurut peran. Penugasan akun peserta melalui **Pengguna Operator** mengikuti prosedur biasa oleh penanggung jawab; seeder tidak melakukannya. Jangan membagikan akun developer kepada seluruh peserta.

## 6. Bedakan status administrasi dan internet sebenarnya

Seeder hanya mencontohkan administrasi bisnis. Tidak membuat koneksi, pemasangan connector, router, akun PPPoE, sesi PPPoE, pemetaan yang dikelola atau tugas perangkat. Status Aktif/Ditangguhkan/Diakhiri pada cerita ini tidak menunjukkan hasil baca router.

Untuk sesi jaringan, gunakan [panduan Local Connector dan operasi per pelanggan](../network/NETWORK_JOBS_SETUP.md), [panduan pemasangan MikroTik sampai modem](../network/README.md) dan [panduan instalasi lengkap](../installation/README.md). Admin Jaringan yang sah harus memeriksa target, pemetaan dan hasil baca ulang ketika menghentikan/memulihkan PPP. Pembayaran tetap tersimpan walaupun perangkat tidak terjangkau; pembayaran tidak otomatis memulihkan koneksi.

Pelatihan jaringan dilakukan pada target uji yang telah disetujui. Contoh administratif ini tidak mengubah batas penerimaan perangkat, tidak membuktikan pemasangan modem fisik dan tidak menjadi keputusan siap produksi bagi server mana pun.

## 7. Menjalankan ulang dan mencoba sendiri

Jalankan kembali perintah yang sama bila hanya ingin memastikan contoh sudah ada. Jika data masih cocok, terminal menampilkan **“Contoh sudah lengkap; tidak ada data baru yang ditambahkan.”** Nomor pelanggan, tagihan, kuitansi, periode, nomor urut dan audit tidak bertambah, termasuk bila perintah diulang pada bulan berikutnya.

Jika peserta telah mengubah nama/status/data atau menambahkan data bisnis/jaringan pada operator latihan, pengisian ulang ditolak. Itu melindungi pekerjaan yang sudah ada. Perintah tidak menghapus, menimpa, memperbaiki otomatis atau memutar ulang status pelanggan.

Untuk praktik manual dari formulir kosong, siapkan salinan pelatihan baru dan ikuti tabel cerita melalui tombol aplikasi dengan peran yang sesuai. Jangan menghapus tagihan/pembayaran dari instalasi bisnis untuk mengulang contoh. Penghapusan kode seeder juga tidak menghapus transaksi yang sudah tersimpan.

## 8. Jika muncul kendala

| Pesan atau kondisi | Yang perlu dilakukan |
|---|---|
| Perintah `nusanet:seed-lifecycle` belum dikenal | Pastikan kode terbaru sudah tersedia dan modul Laporan dan operasi aktif pada salinan pelatihan. Jalankan terminal dari folder aplikasi yang benar. |
| Diminta `--confirm-training` | Periksa salinan aplikasi dan basis data tujuan, baru gunakan perintah lengkap di bagian 2. |
| Hanya untuk lingkungan lokal/testing | Gunakan instalasi pelatihan terpisah. Jangan memaksa mode lokal pada aplikasi produksi. |
| Diminta operator aktif | Buat kode `LATIHAN-NUSANET`, selesaikan aktivasi Owner/operator melalui aplikasi. Kode operator lain memang ditolak. |
| Memerlukan Owner aktif dan terverifikasi | Periksa akun, email yang diwajibkan, status keanggotaan dan operator. Seeder tidak mengaktifkan akun atau menaikkan peran. |
| Owner/modul belum berhak | Periksa aktivasi modul dan aturan akses normal. Penolakan Policy, yaitu pemeriksaan kewenangan sisi server, tidak dilewati. |
| Metode Tunai belum tersedia | Owner menyiapkan metode pembayaran pada Pengaturan Operator latihan melalui aplikasi sebelum mencoba lagi. |
| Sudah berisi data atau contoh tidak lengkap | Jangan memakai operator bisnis atau memaksa pengosongan. Siapkan operator yang kosong pada salinan pelatihan baru. |
| Data contoh telah berubah | Pertahankan perubahan peserta. Gunakan salinan latihan baru bila ingin cerita awal yang persis sama. |
| Prasyarat basis data/proses belum terpenuhi | Periksa pemasangan dan migrasi standar pada salinan pelatihan. Jangan menjalankan reset atau mencantumkan kredensial saat meminta bantuan. |
| Data pelanggan tidak terlihat | Pilih operator latihan, filter Diarsipkan/Semua status, lalu cari LATIHAN-001. |
| Kuitansi pertama masih menunjukkan sisa Rp50.000 | Benar: kuitansi menyimpan keadaan setelah pembayaran pertama. Tagihan terbaru dan kuitansi kedua menunjukkan sisa Rp0. |

Pengisian menggunakan satu transaksi: jika gagal di tengah, perubahan cerita tersebut dibatalkan seluruhnya. Pembina dapat memperbaiki prasyarat lalu mencoba lagi. Data awal serta akun/hak akses tetap dipertahankan.

## Kalimat penutup untuk peserta

**“Urutannya: data pelanggan dan lokasi, paket, langganan, tagihan, pembayaran dan kuitansi. Jika perlu jeda atau berhenti, petugas mengambil tindakan manual sesuai haknya. Data administrasi dan hasil jaringan diperiksa terpisah. Riwayat pembayaran tetap tersimpan meskipun pelanggan sudah berhenti.”**
