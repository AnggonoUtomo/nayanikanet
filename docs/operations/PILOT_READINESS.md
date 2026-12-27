# Panduan laporan, pemulihan, dan keputusan uji coba

Edisi 27 Desember 2026. Fitur VS-024 dipakai untuk memeriksa keadaan sistem dan mencatat keputusan berdasarkan bukti. Hasil laboratorium tidak menjadi persetujuan otomatis untuk jaringan pelanggan nyata.

## 1. Membaca ringkasan operasi

1. Masuk dengan akun Anda sendiri. Staf operator memilih operator aktif terlebih dahulu.
2. Buka **Ringkasan operasi**. Super System dan Super Admin yang berizin memakai **Kesiapan operasi** untuk cakupan platform.
3. Periksa jumlah pelanggan serta tagihan dan pembayaran yang boleh dibaca oleh peran Anda. Angka keuangan merupakan ringkasan seluruh periode, memakai rupiah bulat. Untuk penyaring periode gunakan Laporan penagihan.
4. Periksa waktu pengamatan dan batas berlakunya. Jika sudah lewat, halaman menampilkan **Data usang**; tekan **Muat ulang**.
5. Bedakan sinyal connector, profil koneksi, hasil router, dan status tugas. Connector yang baru mengirim sinyal tidak membuktikan pelanggan tersambung. Status menunggu atau hasil belum pasti bukan keberhasilan.
6. Perhatikan **Pengaman pemulihan**. Jika penanda hilang atau tidak cocok, operasi jaringan ditahan sampai petugas memeriksanya.

Peran yang tidak boleh melihat keuangan tidak menerima angka keuangan pada data halaman. Tombol tanpa hak akses disembunyikan; server tetap memeriksa izin pada setiap tindakan.

## 2. Mengunduh data operator

Owner dan Admin yang berwenang dapat mengekspor **Pelanggan**, **Tagihan**, dan **Pembayaran**. Kasir dan Admin Jaringan tidak otomatis mendapat izin ekspor domain ini. Ekspor saat impersonasi tidak tersedia.

1. Buka daftar data yang diperlukan, lalu pilih pencarian, penyaring dan kolom.
2. Pilih **Ekspor** dan format CSV, kemudian kirim permintaan.
3. Hasil kecil dapat langsung selesai; hasil lebih besar diproses pekerja antrean `table-exports`. Tetap gunakan operator yang sama saat membuka hasil.
4. Unduh saat hasil sudah siap. Akses privat berlaku paling lama satu jam sejak permintaan dibuat.
5. Jika akses dicabut, operator dinonaktifkan, pilihan kolom tidak sah, atau unduhan sudah kedaluwarsa, unduhan ditolak. Buat permintaan baru dengan hak yang sesuai.

Batas satu ekspor adalah 10.000 baris. Persempit penyaring bila melebihi batas. File berisi data domain milik operator tersebut; bukan cadangan platform. Nominal dan tanggal ditampilkan agar mudah dibaca. Nilai yang berpotensi menjadi rumus spreadsheet diberi awalan pelindung. Jangan menghapus awalan tersebut jika akan membuka data yang berasal dari pihak lain.

## 3. Menyiapkan server dan pekerja

Petugas memasang kode dan berkas lock dari commit yang diterima, menjalankan migrasi tambahan setelah cadangan, menyinkronkan izin, serta membuat bundel klien/SSR. Jangan menjalankan `composer update` atau `npm update` sebagai langkah pemasangan.

- `nusacore.json` tetap mencatat versi fondasi. `nusanet.json` memuat jumlah dan sidik isi migrasi aplikasi turunan. Jangan mengubah angka atau sidik hanya untuk menutupi kode/skema yang berbeda.
- Pemeriksaan kondisi membedakan pekerja `table-exports` dari pekerja `default` yang menjalankan tugas jaringan server. Antrean kosong tidak membuktikan pekerja hidup.
- Pola pekerja yang menangani keduanya adalah `php artisan queue:work database --queue=default,table-exports`. Sesuaikan pengelola layanan dengan panduan penerapan; pekerja harus memakai kode, konfigurasi, kunci dan penyimpanan privat instalasi yang sama.
- Aktifkan penjadwal sesuai panduan penerapan. Periksa sinyal penjadwal, pekerja, HTTPS, database, ruang penyimpanan dan layanan SSR bila digunakan. Bundel SSR yang berhasil dibuat belum membuktikan layanan SSR hidup.
- PostgreSQL lab lama memakai autentikasi lokal tersendiri. Jangan menyalin aturan `trust` lab ke server produksi. Gunakan autentikasi dan pembatasan akses sesuai kebijakan server tujuan.
- Ubuntu gateway lama tetap **LAB_ONLY**. Konfigurasi dua peer belum terbukti kembali otomatis setelah reboot. Penggantian/penguatan gateway produksi dilakukan melalui pekerjaan dan penerimaan lingkungan tersendiri.

## 4. Membuat cadangan

Cadangan penuh memuat seluruh operator dan media privat. Hanya akun platform yang berwenang dapat mengaksesnya; pengguna operator memakai ekspor domain.

1. Super System membuka **Pengaturan Global → Cadangan**.
2. Periksa identitas aplikasi dan operasi yang sedang berjalan.
3. Minta pencadangan dan tunggu hasil **Selesai**. Proses dijalankan oleh penjadwal/pekerja pencadangan yang sudah dikonfigurasi.
4. Simpan salinan di lokasi terpisah dari server utama. Periksa integritas dan akses petugas yang ditunjuk.
5. Simpan pula berkas penting di luar arsip database/media: kunci aplikasi, penanda pemulihan instalasi, sertifikat CA, registry privat, konfigurasi layanan dan identitas/kredensial lokal connector. Berkas tersebut bersifat rahasia dan tidak boleh dimasukkan ke Git, ekspor operator atau tangkapan layar.

RPO 24 jam berarti usulan batas kehilangan data satu hari; RTO 60 menit berarti usulan waktu pemulihan satu jam. Angka ini belum menjadi kebijakan produksi sampai pemilik menyetujui jadwal, retensi, salinan luar server, petugas dan hasil latihannya. Durasi lab bukan janji waktu pemulihan server produksi.

## 5. Memulihkan cadangan dengan aman

Pemulihan penuh hanya untuk **Super System**, memerlukan autentikasi ulang dan konfirmasi. Pemulihan satu operator dari cadangan penuh bukan fitur aplikasi.

1. Latih pemulihan lebih dahulu pada database dan media terisolasi. Pastikan nama database, host/port, direktori, penanda kepemilikan dan kode yang dipakai benar.
2. Pilih arsip yang cocok dengan identitas aplikasi, kunci dan daftar migrasi. Arsip lama yang belum memuat daftar migrasi harus diperiksa memakai kode asal pada lingkungan terisolasi; jangan memaksa memulihkannya ke data aktif.
3. Petugas menentukan jadwal pemeliharaan dan memastikan salinan pengaman tersedia. Jangan memulai pemulihan ketika hasil tugas tulis belum diketahui.
4. Aplikasi memasang mode pemeliharaan, mengunci proses data, membuat cadangan pengaman, lalu menahan izin jaringan melalui penanda di luar arsip. Izin singkat yang sudah diterbitkan harus berakhir sebelum database diganti.
5. Database dan media dipulihkan. Pengaman domain diselesaikan sebelum aplikasi dibuka kembali. Sesi, token staf dan token pelanggan lama dicabut; pengguna perlu masuk ulang.
6. Profil koneksi memerlukan verifikasi ulang; router kembali belum diperiksa. Identitas connector dan token pemasangan yang lama dicabut. Tugas tulis lama tidak dilanjutkan dan pengamatan lama tetap disimpan sebagai riwayat.
7. Pasangkan kembali connector dengan identitas baru melalui alur resmi, atau verifikasi ulang jalur Secure Tunnel/Direct API-SSL. Cocokkan registry dan CA privat. Baca ulang identitas router, akun dan sesi, kemudian tinjau pemetaan melalui alur persetujuan. Jangan mengisi status terkelola langsung lewat database.
8. Pemulihan database tidak membalik perubahan pada MikroTik. Periksa keadaan router dengan pembacaan baru sebelum memberi keputusan manual berikutnya.

Jika proses gagal, aplikasi mencoba cadangan pengaman. Validasi jaringan tetap diulang setelah pemulihan pengaman. Jika proses mati atau pemulihan pengaman belum terbukti, pertahankan pemeliharaan dan serahkan catatan operasi privat kepada petugas. **Jangan menjalankan `artisan up`, menghapus penanda, mengubah generasi, atau memakai ulang izin lama untuk membuat tampilan tampak normal.**

## 6. Menandatangani keputusan uji coba

1. Owner membuka Ringkasan operasi pada operatornya. Petugas platform membuka Kesiapan operasi dan memilih operator uji coba yang sama.
2. Pilih **Catat keputusan uji coba**. Isi commit lengkap yang diperiksa, 40 karakter.
3. Isi G01–G15 sesuai hasil. Gunakan **Belum diverifikasi**, **Bersyarat** atau **Gagal** bila memang demikian. Hasil **Lulus** harus memiliki rujukan bukti yang dapat ditelusuri; jangan menulis kredensial.
4. Pilih **Tunda** jika syarat belum cukup. **Bersyarat** mencatat hasil awal dan kekurangan, termasuk ketika menunggu pemeriksaan pihak pasangan.
5. **Lanjut uji coba** memerlukan seluruh G01–G15 lulus dan catatan pihak pasangan platform/Owner pada operator, commit, bukti dan generasi pemulihan yang sama. Catatan pasangan maksimal berumur 24 jam, berasal dari akun berbeda yang haknya masih sah, dan bukan keputusan Tunda.
6. Akun Anda sendiri menjadi penandatangan. Super System tidak otomatis menggantikan persetujuan Owner. Selama impersonasi, penandatanganan tidak diizinkan.
7. Catatan tersimpan sebagai riwayat dan diaudit. Keputusan baru tidak menghapus keputusan lama. Lanjut uji coba terbatas tidak otomatis menyatakan seluruh jaringan siap produksi.

## 7. Batas hasil pengujian saat ini

Arahan terbaru 27 Desember 2026: penanganan temuan dependensi ditunda pengguna (DEFERRED_BY_USER); hasil audit tetap dipertahankan. Peninjauan bukti teknis Owner/platform selesai dan dapat ditinjau pada [paket penerimaan](../../tasks/plans/TASK-NN-024/OWNER_PLATFORM_ACCEPTANCE.md). Pengguna berwenang mewakili Owner/platform sudah menerima hasilnya secara bersyarat melalui percakapan. VS-024 COMPLETE/ACCEPTED_WITH_EXCEPTION; hasil lokasi tetap belum diverifikasi. Pemeriksaan layanan pada server tujuan dilakukan saat pemasangan nyata. Gateway Secure Tunnel hanya diperlukan jika memilih jalur tersebut; Local Connector tidak memerlukannya. Rincian [pembagian server/gateway](DEPLOYMENT.md).

Uji virtual sebelumnya membuktikan alur PPPoE dan isolasi dua CHR RouterOS 6.49.24/7.25.3. VS-024 menambahkan pengujian pemulihan dan beban sintetis. Endpoint publik, jalur tulis sampai modem pelanggan fisik, gateway produksi yang pulih otomatis setelah reboot, serta lingkungan server tujuan tetap harus diterima menurut bukti sebenarnya. Router tetap LIMITED.

Audit 27 Desember 2026: npm tidak menemukan peringatan, sedangkan Composer melaporkan peringatan pada 11 paket yang terkunci. Ini laporan registry, bukan bukti semua jalur tersebut dapat dieksploitasi. Keterjangkauan, versi perbaikan dan pengujian pembaruannya harus ditangani sebelum penerimaan keamanan. Alat Composer juga memberi peringatan pembaruan keamanan. Jangan melakukan pembaruan paket tanpa rencana dan persetujuan. Rincian: [audit dependensi](../../tasks/plans/TASK-NN-024/evidence/dependency-audit.json).

Pelaksana uji ulang tersedia pada `agent/scripts/vs024-recovery.php` dan `agent/scripts/vs024-capacity.php`. Pelaksana pertama membuat database baru berawalan `nusanet_vs024_`; tidak menyediakan pilihan menimpa database aktif. Pelaksana kedua hanya memakai database uji yang tercantum pada bukti dan cocok dengan penanda tugas. Menjalankannya kembali menghasilkan data uji tambahan, bukan penerimaan produksi.

Acuan: [rencana VS-024](../../tasks/plans/TASK-NN-024/PLAN.md), [syarat penerimaan](../blueprint/acceptance/ACCEPTANCE_GATES.md), [panduan pencadangan](BACKUP_RESTORE.md), [panduan penerapan](DEPLOYMENT.md), dan [matriks virtual–produksi](../network/PRODUCTION_COMPATIBILITY.md).
