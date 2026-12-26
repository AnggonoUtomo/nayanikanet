# Penyerahan penerimaan VS-022 sebelum VS-023

Status: ACCEPTED_WITH_EXCEPTION_NEXT_VS023_PLAN
Task-ID: TASK-NN-022
VS: VS-022
Label: NUSANET-DOMAIN
Tanggal: 26 Desember 2026
Commit-Dasar: 4ada7e7e6f44cc5e79e97fe67144dc61c3caa6b3

## Keputusan penerimaan terkini

Pengguna kemudian menyatakan endpoint publik belum tersedia dan meminta pencatatan serta kesesuaian virtual/nyata. CHANGE_REQUEST APPROVED; uji publik DEFERRED_BY_USER/NOT_VERIFIED. Dua CHR lulus pengujian adapter produksi, perbaikan respons API nyata dan pembandingan konfigurasi. REPORT PASS/check-report lulus; VS-022 COMPLETE/ACCEPTED_WITH_EXCEPTION, kemajuan 23/25. Selanjutnya susun rencana VS-023 dan catat persetujuan sebelum implementasi. Target publik di bawah adalah kebutuhan saat pemasangan nanti, bukan penghambat pembukaan rencana VS-023 setelah pengecualian disetujui.

Bagian berikut dipertahankan sebagai catatan sebelum keputusan penerimaan tersebut.

## Arahan terbaru

Pengguna meminta "selesaikan dulu penerimaan VS-022 dan pekerjaan VS-023". Urutan kembali mengikuti dependensi semula: penerimaan VS-022, rencana/persetujuan dan implementasi VS-023, kemudian VS-024. Usulan mendahulukan VS-024 tidak diterapkan. Tidak ada persetujuan baru atas operasi perangkat, pembukaan port internet atau penundaan pengujian yang disimpulkan dari arahan ini.

## Pemeriksaan lingkungan saat melanjutkan

- Cabang main dan origin/main berada pada 4ada7e7; push kemajuan sebelumnya sudah selesai.
- `.env` lokal tidak menetapkan DIRECT_API_SSL_REGISTRY. Direktori privat tugas hanya menyediakan konfigurasi browser sintetis dan hasil build pembaca; tidak ditemukan registry endpoint publik nyata yang siap dipakai.
- Alamat LAN 192.168.88.1 serta peer SSTP/CHR lab sebelumnya bukan endpoint publik yang memenuhi PLAN VS-022.
- Tes aplikasi/browser/Go dan panduan yang tidak berubah dipakai kembali dari REPORT; tidak dijalankan ulang untuk mengisi kekosongan bukti perangkat.
- Pertanyaan rincian endpoint telah diajukan kembali. Tidak ada probe alamat publik sembarang atau perubahan router/firewall.

## Informasi yang masih diperlukan

| Informasi | Kegunaan |
|---|---|
| Host/IP publik dan port API-SSL lab milik pengguna | Menentukan tepat satu target yang sah; bukan alamat contoh atau alamat LAN. |
| Alamat IP keluar server pembaca yang diizinkan | Memeriksa kecocokan daftar sumber sempit pada layanan API-SSL. |
| Nama TLS, lokasi CA/sertifikat dan masa berlaku | Memeriksa identitas, kepercayaan dan waktu sertifikat tanpa melewati TLS. |
| Lokasi berkas kredensial privat akun baca | Autentikasi tanpa menyalin kata sandi ke percakapan, argumen proses atau bukti. |
| Identitas router dan jalur asal yang disetujui | Membandingkan router/data yang sama sebelum perpindahan dan pemulihan jalur. |

Jika layanan publik belum tersedia, catat keadaan itu apa adanya. Penyiapan layanan/perubahan NAT atau firewall memerlukan target dan daftar perubahan tersendiri; tidak dilakukan otomatis. Jangan mengganti alamat privat menjadi seolah-olah publik, melonggarkan pemeriksa alamat, memakai layanan pihak lain atau menandai uji sintetis sebagai penerimaan nyata.

## Urutan penerimaan setelah target tersedia

1. Periksa kepemilikan target, sumber yang diizinkan, referensi akses privat dan rencana pembacaan. Pastikan pengujian aplikasi menggunakan data operator lab yang terisolasi dan tidak menimpa profil pengguna aktif.
2. Jalankan pembaca yang sudah dibangun dengan kebijakan target yang dipatok. Verifikasi CA/nama/waktu TLS, hak baca, pembatas sumber API-SSL, versi/model/sidik dan hasil ROUTER_INSPECT/PPP_DISCOVER. Hanya pembacaan; jangan menambah hak akun atau mengubah router saat validasi gagal.
3. Buktikan jalur aplikasi: penyiapan terenkripsi, verifikasi dan aktivasi, pendaftaran/baca target, kemudian perpindahan dari jalur asal yang sah ke jalur publik untuk router yang sama. Baca ulang dan bandingkan identitas/data. Uji pemulihan ke jalur asal melalui permintaan dan bukti baru. Ini pemulihan perpindahan koneksi, bukan pemulihan database.
4. Catat bukti disamarkan, masa pengamatan dan batas kesimpulan. Hasil yang meragukan tetap UNKNOWN/NOT_VERIFIED; jangan menutup tugas berdasarkan keberhasilan sambungan TCP saja.
5. Setelah seluruh penerimaan benar-benar dipenuhi, perbarui REPORT dan status terkait, jalankan check-report, lalu buat commit penutupan. Push berikutnya memerlukan otorisasi.

## Pemetaan awal untuk pekerjaan VS-023 berikutnya

Pemeriksaan sumber berikut merupakan persiapan dependensi, bukan pembukaan atau implementasi VS-023. Rencana konkret baru disusun setelah penerimaan VS-022 lulus sesuai alur proyek.

| Dasar yang tersedia | Kebutuhan VS-023 yang belum ada |
|---|---|
| NetworkAccount MANAGED dan managed_fields berisi disabled | Tugas keputusan penghentian/pemulihan yang andal, revisi keputusan terbaru dan riwayat sebelum/sesudah. |
| RouterJobProtocol dan pembaca tiga transport | Pelaksana penulisan yang terpisah dengan daftar operasi sempit; pembaca dan akun read,api lama tetap tanpa hak tulis. |
| Sidik perangkat, target router/nama pengguna, pengamatan segar | Pembacaan sebelum penulisan, pencarian `.id` terbaru berdasarkan target tepat dan penolakan nama ganda/akun berubah. |
| BillingEligibility dan pembayaran terkonfirmasi | Evaluasi ulang penahanan bisnis/keputusan saat pembayaran berubah; pembayaran tidak dibatalkan dan tidak memulihkan layanan otomatis. |
| Kebijakan tenant serta antarmuka akun/router | Popup tindakan per pelanggan, halaman tugas jaringan, kontrol tanpa hak tersembunyi dan Owner hanya baca sesuai rancangan. |
| Dua CHR virtual dengan sesi PPPoE aktual pada LAB-004 | Rencana target uji penulisan tersendiri: akun lab MANAGED, hak minimum yang tepat, nonaktifkan/akhiri sesi/baca ulang dan aktifkan kembali; bukan izin mengubah router fisik. |

Rencana VS-023 harus mencakup CT-034/035/036, revisi/lease lama dan pekerja ganda, batas waktu setelah penulisan, pembacaan ulang sebelum percobaan baru, penghentian darurat serta perbedaan keadaan manual. Tiga transport harus setara dalam batas keselamatan. Hasil pemulihan berarti akun secret aktif; pelanggan belum tentu terhubung. Tidak ada operasi massal, perintah bebas, pembuatan/penghapusan akun atau perubahan kata sandi PPP.

## Batas hasil sesi ini

VS-022 tetap IN_PROGRESS/NOT_VERIFIED untuk endpoint publik, VS-023 NOT_STARTED, VS-024 belum diimplementasikan dan kemajuan tetap 22/25. Tidak ada migrasi, penulisan router, perubahan VM/gateway atau pengujian perangkat baru pada tahap penyerahan ini.
