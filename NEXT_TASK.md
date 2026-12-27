# Tugas berikutnya - pemasangan nyata terbatas

## Tugas terbaru — Alur contoh untuk pelatihan awal

27 Desember 2026: [TASK-NN-DEMO-001](tasks/plans/TASK-NN-DEMO-001/REPORT.md) **COMPLETE / PASS**. PLAN disetujui melalui jawaban "setuju bro"; satu seeder/perintah alur lengkap dan [panduan pembina](docs/training/LIFECYCLE_EXAMPLE.md) selesai. **15/15 tes, 154 pemeriksaan lulus**, termasuk dua proses bersamaan dan pembacaan halaman aplikasi. Akun, keanggotaan, role/permission dan perangkat tetap utuh.

Langkah penggunaan berikutnya: siapkan salinan aplikasi/basis data pelatihan, buat/aktifkan operator LATIHAN-NUSANET beserta Owner melalui aplikasi, lalu jalankan `php artisan nusanet:seed-lifecycle --operator=LATIHAN-NUSANET --confirm-training`. Operator tersebut belum ada pada workspace; pengisian basis data bisnis aktif belum dilakukan. Jangan menjalankan seeder akun/izin lama atau operasi perangkat untuk memaksa contoh berhasil. Pemasangan nyata tetap memerlukan target/rencana konkret; tidak otomatis dimulai oleh tugas pelatihan. Push tambahan ini belum diotorisasi.

Aplikasi tetap 25/25 VS diterima; commit penerimaan a3165b7 sudah di origin/main. Tugas tambahan ini mendahului penentuan target pemasangan nyata. Bagian berikut merupakan riwayat sebelum permintaan pelatihan.

## Penerimaan aplikasi selesai - 27 Desember 2026

**25/25 VS aplikasi diterima. VS-024 COMPLETE/ACCEPTED_WITH_EXCEPTION; REPORT dan check-report PASS.** Pengguna menyatakan berwenang mewakili Owner/platform dan menjawab **"Saya berwenang dan menerima bersyarat"** atas hasil aplikasi b372f0d serta tambahan penerimaannya. Ini penerimaan manual melalui percakapan; tidak membuat tanda tangan atau riwayat popup akun lain.

Implementasi **b372f0d sudah di-push ke origin/main**. Regresi gabungan 526 kasus PHP/86 tes JavaScript, browser, pemulihan, kapasitas dan publikasi memiliki bukti sesuai cakupannya. Penanganan temuan dependensi **DEFERRED_BY_USER**; hasil audit tidak diubah menjadi bersih. Perubahan penerimaan ini hanya dokumentasi, bukan pengujian runtime baru.

Hasil aplikasi diserahkan untuk **pemasangan nyata terbatas**. Penggunaan rutin di lokasi masih NOT_VERIFIED: saat pemasangan perlu membuktikan layanan server, startup/reboot, cadangan terpisah dan satu pelanggan uji. Server aplikasi dapat berupa komputer lokal/VPS; gateway tambahan hanya untuk Secure Tunnel. Local Connector dan Direct API-SSL tidak memerlukan gateway Secure Tunnel. Endpoint publik perlu dibuktikan bila memakai Direct API-SSL. Router LIMITED dan Ubuntu lama LAB_ONLY tetap berlaku.

[Penerimaan Owner/platform](tasks/plans/TASK-NN-024/OWNER_PLATFORM_ACCEPTANCE.md), [tambahan yang disetujui](tasks/plans/TASK-NN-024/ACCEPTANCE_ADDENDUM.md), [persetujuan](tasks/plans/TASK-NN-024/APPROVAL.md), [REPORT](tasks/plans/TASK-NN-024/REPORT.md) dan [panduan penerapan](docs/operations/DEPLOYMENT.md).

Langkah berikutnya: tentukan target/jalur pemasangan lalu susun rencana penerapan konkret. Pertanyaan target sudah diajukan; jangan mengasumsikan izin mengubah perangkat atau menimpa data. Perubahan dokumentasi penerimaan disimpan lokal, push baru belum diotorisasi. Bagian berikut merupakan riwayat.

## Penerimaan terbaru - VS-023 selesai dengan pengecualian

26 Desember 2026: **VS-023 COMPLETE / ACCEPTED_WITH_EXCEPTION**, REPORT dan check-report PASS. Operasi manual satu pelanggan tersedia dari popup hingga hasil router, mencakup izin, audit, idempotensi, pembacaan ulang, penahanan pusat, data contoh dan panduan. Kemajuan diterima **24/25**.

Pengujian akhir aplikasi/pemetaan **27/27, 292 pemeriksaan**; Go/vet, Linux native, 12 pemeriksaan browser, TypeScript/build klien/SSR dan rendering 371 halaman PDF lulus. Dua CHR 6.49.24/7.25.3 berhasil dihentikan/dipulihkan; akun/sesi router lain tetap normal dan proyeksi konfigurasi kembali sama. Akun tulis lab terpisah dirotasi melalui SFTP dan dibaca ulang tanpa perubahan PPP.

Endpoint publik tetap **DEFERRED_BY_USER/NOT_VERIFIED**; perangkat/modem pelanggan fisik belum diuji pada alur tulis. Router LIMITED dan gateway Ubuntu LAB_ONLY. Reboot gateway masih memerlukan pemulihan konfigurasi manual. **Produksi TUNDA** sampai VS-024, pemulihan cadangan, beban, layanan operasional dan lingkungan tujuan diterima.

[Laporan VS-023](tasks/plans/TASK-NN-023/REPORT.md), [matriks virtual-produksi](docs/network/PRODUCTION_COMPATIBILITY.md), [penyiapan fitur](docs/network/NETWORK_JOBS_SETUP.md) dan [panduan instalasi PDF](output/pdf/panduan-instalasi-lengkap-nusanet.pdf). Migrasi 39 dipasang setelah cadangan terenkripsi; 46 tabel lama tetap sama. Tiga salinan VM lab dibiarkan hidup; jangan mengulang penyiapan/uji tulis yang lulus hanya untuk membaca bukti.

Langkah berikutnya: perbarui rencana VS-024 dan catat persetujuan rincian sebelum implementasi. Draf lama belum diterapkan. Hasil pekerjaan disimpan lokal; **push belum diotorisasi**. Bagian berikut merupakan riwayat, bukan status aktif.

## Status terkini - VS-022 diterima dengan pengecualian, lanjut rencana VS-023

26 Desember 2026: **VS-022 COMPLETE/ACCEPTED_WITH_EXCEPTION**, [REPORT](tasks/plans/TASK-NN-022/REPORT.md) PASS/check-report lulus. Pengguna menyatakan endpoint publik belum tersedia dan meminta pencatatan serta pengujian virtual yang sesuai pemasangan nyata. [CHANGE_REQUEST](tasks/plans/TASK-NN-022/CHANGE_REQUEST.md) disetujui; endpoint publik tetap **DEFERRED_BY_USER/NOT_VERIFIED**.

Dua CHR RouterOS 6.49.24/7.25.3 lulus pemeriksaan adapter produksi, sumber/TLS dan data setara. Pembaca Linux terbaru COMPLETED pada kedua router, masing-masing satu akun/sesi; lima proyeksi konfigurasi tiap router tetap sama. Dua ketidakcocokan respons API nyata diperbaiki dengan tes regresi. [Matriks kesesuaian](docs/network/DIRECT_API_SSL_COMPATIBILITY.md) mencatat batas virtual/nyata. Gateway salinan dipulihkan manual setelah reboot; persistensi boot belum terverifikasi. Router tetap LIMITED, Ubuntu LAB_ONLY dan produksi belum siap.

Kemajuan diterima **23/25**. Langkah berikutnya adalah rencana konkret/persetujuan VS-023, lalu implementasi penghentian/pemulihan per pelanggan. Belum ada penulisan PPP atau perubahan perangkat fisik. VS-024 tetap menunggu. Bukti PHP/browser/build yang tidak berubah dipakai kembali; pemeriksaan Go/adapter serta build privat diperbarui. Commit penutupan lokal setelah pemeriksaan, push berikutnya belum diotorisasi.

Bagian berikut adalah riwayat sebelum penerimaan ini.

## Prioritas terbaru - tuntaskan VS-022 lalu VS-023

26 Desember 2026: pengguna meminta penerimaan VS-022 dan pekerjaan VS-023 diselesaikan terlebih dahulu. Usulan mendahulukan VS-024 tidak dijalankan. Commit/push kemajuan sebelumnya sudah selesai pada **4ada7e7**.

Pemeriksaan konfigurasi lokal belum menemukan registry endpoint API-SSL publik nyata; konfigurasi yang tersedia hanya untuk browser sintetis. Rincian host/IP, port, sumber server dan referensi CA/kredensial privat telah ditanyakan. **Penerimaan VS-022 tetap IN_PROGRESS/NOT_VERIFIED sampai target yang sah tersedia dan diuji.** Tidak ada pelonggaran TLS/batas alamat, pembukaan port atau pengubahan lab menjadi bukti publik.

[Panduan kelanjutan penerimaan](tasks/plans/TASK-NN-022/ACCEPTANCE_HANDOFF.md) mencatat kebutuhan target, urutan pengujian dan pemetaan awal pekerjaan VS-023. Setelah check-report VS-022 lulus, susun rencana konkret VS-023 dan catat persetujuannya sebelum implementasi sesuai AGENTS. Bukti lulus yang tidak berubah digunakan kembali; tidak ada migrasi atau operasi perangkat baru. Kemajuan tetap **22/25**, VS-023 NOT_STARTED, VS-024 belum diimplementasikan dan keputusan produksi TUNDA.

Bagian berikut adalah riwayat sebelum arahan terbaru ini.

## Kemajuan terbaru - aplikasi VS-022 tersedia, endpoint publik belum terverifikasi

26 Desember 2026: [TASK-NN-022](tasks/plans/TASK-NN-022/REPORT.md) **IN_PROGRESS**. Persetujuan sudah APPROVED/check-plan lulus. Penyiapan Direct API-SSL terenkripsi, pembacaan publik yang dibatasi, perpindahan/pemulihan satu router, popup, izin, audit dan riwayat tersedia. Tes domain 44/44 (414 assertion), pembaca Go/vet, 18 pemeriksaan browser serta TypeScript/build lulus. Tujuh PDF diperbarui menjadi 34 bab/15 gambar pada panduan lengkap; seluruh 276 halaman dirender.

Migrasi aditif 35-38 dipasang setelah cadangan terenkripsi; perbandingan tabel lama tetap sama. Registry bawaan masih kosong dan tidak ada profil produksi yang diaktifkan otomatis. MikroTik/VM/gateway tidak diubah. **Endpoint API-SSL publik beserta sumber server belum dikonfirmasi; hasil nyata NOT_VERIFIED.** check-report belum boleh lulus. VS-023 belum diimplementasikan dan menunggu penerimaan VS-022 serta rencana konkret sesuai AGENTS; kemajuan selesai tetap **22/25**. Pengguna mengotorisasi commit/push kemajuan aplikasi pada 26 Desember 2026; penyimpanan kemajuan ini bukan penutupan VS-022. Permintaan berikutnya adalah menyiapkan VS-024, dengan dependensi yang belum lulus tetap dicatat. [Panduan baru](docs/network/DIRECT_API_SSL_SETUP.md) dan [TODO](tasks/plans/TASK-NN-022/TODO.md).

Bagian berikut adalah riwayat sebelum kemajuan ini.

## Dokumentasi terbaru - satu dan beberapa gateway

26 Desember 2026: [TASK-NN-DOC-005](tasks/plans/TASK-NN-DOC-005/REPORT.md) selesai. Panduan menjelaskan perbedaan jumlah server gateway, peer SSTP dan sesi PPPoE, registry JSON beberapa server, kapasitas tiap layanan, pilihan popup serta pemindahan manual. Angka dua pada lab adalah batas sesi satu gateway, bukan jumlah server aplikasi. Tiga entri registry diperiksa melalui kode aktual secara luring; bukan uji tiga server hidup.

[Panduan gateway](docs/network/GATEWAY_MANAGEMENT.md) menyediakan tiga contoh JSON. [Buku instalasi/PDF](docs/installation/README.md) diperbarui menjadi 80 halaman/73 bab, termasuk gateway pada halaman 64-70. Status lama dalam panduan diselaraskan dengan VS-021 dan LAB-004. Tidak ada perubahan aplikasi domain, database produksi, VM atau router. Kemajuan tetap 22/25; VS-022 DRAFT/PENDING, router LIMITED dan Ubuntu LAB_ONLY. Commit lokal setelah pemeriksaan; push belum diotorisasi.

Bagian di bawah adalah riwayat sebelum revisi panduan ini.

## Penyelesaian terbaru - dua router virtual dan sesi PPPoE

26 Desember 2026: [TASK-NN-LAB-004](tasks/plans/TASK-NN-LAB-004/REPORT.md) **PASS/VIRTUAL_LAB_VERIFIED**. Dua CHR resmi 6.49.24 dan 7.25.3 beserta gateway salinan Ubuntu sudah diuji bersamaan. API-SSL terverifikasi, satu akun/sesi PPPoE per router, isolasi API dua arah, 12 penolakan akses/TLS/identitas dan pembacaan Laravel lulus. Sesi teramati 1 -> 0 -> 1; sesi operator lain tetap aktif. Seluruh transaksi penerimaan testing dibatalkan. Screenshot konsol asli dan panduan lab tersedia pada laporan.

Status ditunda sebelumnya telah diselesaikan **pada jalur virtual**; sesi pelanggan fisik tetap NOT_VERIFIED. MikroTik fisik, VM asal dan database produksi tidak diubah. Router tetap LIMITED, Ubuntu LAB_ONLY. Produk tetap **22/25**; **VS-022 DRAFT/PENDING**, VS-023 dan VS-024 belum selesai. Tidak ada klaim siap produksi penuh atau otorisasi push baru. Perubahan disimpan dalam commit lokal setelah pemeriksaan laporan.

Ketiga VM baru `NN-LAB004-ROS6`, `NN-LAB004-ROS7`, `NN-LAB004-GATEWAY` dibiarkan hidup untuk ditinjau; [panduan lab](tasks/plans/TASK-NN-LAB-004/README.md) memuat port dan batas pemeliharaan. Daemon gateway salinan belum diuji boot, sertifikat uji 14 hari. Jangan menyalakan ulang penyiapan awal atau menjalankan askpass secara langsung.

Bagian di bawah merupakan riwayat sebelum pengujian virtual ini.

## Penyelesaian terbaru - integrasi Secure Tunnel

26 Desember 2026: [TASK-NN-021](tasks/plans/TASK-NN-021/REPORT.md) PASS/check-report lulus. VS-021 COMPLETE pada cakupan aplikasi dan satu lab RouterOS 7.25.3, **ACCEPTED_WITH_EXCEPTION**; kemajuan **22/25**. Penyiapan terenkripsi melalui popup, verifikasi gateway/TLS nyata, antrean database, pendaftaran tanpa connector palsu serta pembacaan/pemetaan tersedia. Tes terarah, browser desktop/320 piksel, build dan tujuh PDF diperiksa. Migrasi aditif 32-34 didahului cadangan; data lama tetap sama.

Uji tunnel RouterOS 6 dan isolasi dua router hidup tetap **DEFERRED_BY_USER/NOT_VERIFIED**; sesi PPPoE nyata berisi data tetap ditunda terpisah. Router **LIMITED**, Ubuntu 12.04 **LAB_ONLY**, SSTP belum menjadi protokol final lintas versi. Bukti jaringan 25 Desember dipakai kembali secara eksplisit; tidak ada klaim uji perangkat baru 26 Desember atau kesiapan produksi penuh.

[Panduan penyiapan aplikasi](docs/network/SECURE_TUNNEL_SETUP.md) menjelaskan registry privat dan pekerja `queue:work database --tries=1 --timeout=85`. Registry bawaan kosong; penerimaan nyata memakai transaksi testing yang dibatalkan, bukan mengaktifkan profil produksi pengguna. [Rencana VS-022](tasks/plans/TASK-NN-022/PLAN.md) DRAFT dan [persetujuan](tasks/plans/TASK-NN-022/APPROVAL.md) PENDING; implementasi belum dimulai; VS-023 operasi manual dan VS-024 penerimaan produksi belum selesai. Hasil disimpan lokal; belum ada otorisasi push baru.

Bagian di bawah adalah riwayat sebelum penyelesaian ini. Angka 21/25 dan keterangan integrasi belum tersedia tidak lagi menjadi status terkini.

## Dokumentasi terbaru - panduan instalasi lengkap

24 Desember 2026: [TASK-NN-DOC-004](tasks/plans/TASK-NN-DOC-004/REPORT.md) menyediakan panduan instalasi 74 halaman/67 bab dalam Bahasa Indonesia sederhana, berupa HTML dan PDF, dengan 7 tangkapan layar data contoh, 7 diagram serta 12 ilustrasi isian. Cakupan server lokal/VPS, Laravel, connector, MikroTik, OLT dan modem pelanggan; tanda selesai, masalah dan serah terima disertakan. Penyusunan tidak menerapkan perintah pada server/VM/router atau mengubah aplikasi/database. VS-021 tetap IN_PROGRESS, kemajuan 21/25, router LIMITED; uji tunnel ROS6/dua router tetap DEFERRED_BY_USER.

Panduan disimpan melalui commit lokal setelah pemeriksaan; belum ada otorisasi push baru. Bagian berikut mencatat kemajuan pengembangan sebelum pekerjaan dokumentasi ini.

## Langkah aktif - lanjutkan penyiapan dan verifier pusat

24 Desember 2026: perbaikan gateway Ubuntu lulus. Accel-PPP 1.15.0 menggantikan SoftEther pada VM yang sama; rute publik `1.0.0.1/32` hilang dan pengelola PPP kini `10.203.21.1`. TLS 1.2/1.3 serta penolakan CA/nama salah, pembacaan RouterOS 7, 13 perbandingan router, satu boot Ubuntu dan isolasi tujuan lulus. Tidak ada image baru, perintah tulis/reboot MikroTik atau perubahan data aplikasi. [Laporan gateway](tasks/plans/TASK-NN-021/GATEWAY_REVIEW_REPORT.md).

Lanjutkan butir 4 pada PLAN/TODO untuk penyiapan dan verifier pusat, kemudian jalur baca serta UI sesuai dependensi. Pengguna secara eksplisit menunda uji Secure Tunnel RouterOS 6 dan isolasi dua router hidup melalui [CHANGE_REQUEST](tasks/plans/TASK-NN-021/CHANGE_REQUEST.md). Keduanya DEFERRED_BY_USER, hasil perangkat NOT_VERIFIED; jangan menunggu perangkat tambahan atau mengulang permintaan perangkat kedua. Fokus pada satu RouterOS 7.25.3 dan gateway Ubuntu. Tidak perlu meminta ulang izin profil atau mengulang bukti lab yang masih berlaku.

VS-021 tetap **IN_PROGRESS**, kemajuan **21/25**, router LIMITED. Penyiapan/verifier pusat serta integrasi Laravel/UI masih terbuka. Hasil lab tidak menetapkan protokol final atau menutup VS. Commit perbaikan gateway **34ae0d5 sudah dipush** ke origin/main dan HEAD remote telah diperiksa. Catatan keputusan penundaan ikut disimpan sesuai instruksi commit/push; push implementasi berikutnya memerlukan instruksi baru.

Bagian berikut adalah riwayat sebelum perbaikan gateway ini.

Catatan Git 24 Desember 2026: pengguna mengizinkan commit dan push kemajuan saat ini sebelum pekerjaan berikutnya. Permintaan ini hanya menyimpan komponen dan bukti lab; VS-021 tetap IN_PROGRESS. Keterangan belum dipush di bawah adalah riwayat sebelumnya. Selesaikan verifikasi push sebelum melanjutkan pekerjaan lain.

## Langkah aktif - lanjutkan sisa penjajakan VS-021

24 Desember 2026: pengguna secara eksplisit mengizinkan satu profil khusus SSTP. Profil `nn-vs021-lab` sudah dibuat dan diikat hanya ke klien SSTP lab. Setelah satu putus/sambung tambahan, pembaca Linux Ubuntu berhasil membaca identitas/data PPP melalui SSTP/API-SSL **tanpa pemicu manual**. Teramati satu paket awal otomatis dari tindakan on-up. [Laporan profil](tasks/plans/TASK-NN-021/ROUTER_LAB_PROFILE_REPORT.md) PASS dengan 23 pemeriksaan; cadangan terenkripsi/ekspor terbaru sudah diunduh dan dicatat hash-nya.

Persetujuan profil tambahan sudah dipenuhi; tidak perlu diminta ulang atau mengulangi putus/sambung yang telah lulus. Selesaikan batas gateway/rute lawan semu, sediakan target ROS6 terpisah yang sah, lalu lanjutkan dependensi verifikasi/integrasi sesuai PLAN. Jangan membuka VS-022 atau memasang image/downgrade tanpa otorisasi baru.

Dua profil PPP lama, akun/sesi PPPoE, izin read,api, sumber/sertifikat API, firewall, DNS, alamat/rute statis serta rute default tetap sama. Total putus/sambung yang sengaja diuji kini dua: satu manual sebelumnya dan satu menggunakan profil khusus. Penolakan izin sebelumnya sudah diselesaikan melalui persetujuan eksplisit terbaru, bukan diakali.

VS-021 **IN_PROGRESS**, kemajuan **21/25**. Target ROS6 terpisah, dua peer hidup, efek rute lawan semu SoftEther `1.0.0.1/32` dan integrasi/verifier/UI Laravel masih terbuka. Router tetap LIMITED; tidak ada klaim siap produksi, perubahan bisnis, image baru atau push. Bagian berikut adalah riwayat sebelumnya.

## Riwayat langkah sebelum VM tersedia

VS-021 IN_PROGRESS; [PLAN](tasks/plans/TASK-NN-021/PLAN.md) telah [disetujui](tasks/plans/TASK-NN-021/APPROVAL.md), hash dibekukan dan check-plan lulus. Jangan meminta persetujuan ulang untuk cakupan aplikasi yang sama. Pengguna mengonfirmasi belum mempunyai server/VPS gateway.

Bagian independen adapter bersama/pembaca server selesai pada workspace, dengan [kontrak](docs/connector/SERVER_ROUTER_READ_PROTOCOL.md) serta [bukti tes/build/proses](tasks/plans/TASK-NN-021/REPORT.md). Lanjutkan butir 2 [TODO](tasks/plans/TASK-NN-021/TODO.md): tentukan gateway/server, host pembaca, alamat/sertifikat, target ROS6/7 dan izin penerapan spesifik. Jangan membeli/memasang infrastruktur, reset atau downgrade router. Setelah hasil penjajakan jelas, kerjakan penyiapan/verifier, integrasi pembacaan Laravel dan UI sesuai rencana. Penerimaan akhir memerlukan bukti tunnel nyata.

Kemajuan tetap 21/25; tidak membuka VS-022. Komponen belum dihubungkan ke aktivasi atau dirilis mengganti connector aktif. Remote tetap 3506ab4; perubahan VS-021 belum menjadi commit penutupan atau dipush. Gunakan kembali bukti komponen yang tidak berubah. Catatan berikut adalah riwayat sebelum persetujuan/implementasi ini.

Catatan terbaru 23 Desember 2026: push sampai 3a100b4 sudah berhasil. Permintaan panduan khusus jaringan telah selesai melalui [TASK-NN-DOC-003](tasks/plans/TASK-NN-DOC-003/REPORT.md); [PDF 24 halaman](output/pdf/panduan-konfigurasi-mikrotik-olt-pelanggan.pdf) beserta [sumber](docs/network/README.md) tersedia. Hasil panduan disimpan lokal; belum ada otorisasi push baru. Tidak ada perubahan perangkat/aplikasi atau pembukaan VS berikutnya. Nilai VLAN/IP contoh harus dipadankan dengan model OLT dan jaringan sebenarnya sebelum penerapan.

[VS-020](tasks/plans/TASK-NN-020/REPORT.md) COMPLETE/PASS. Halaman Akun PPPoE siap dipakai Owner/Admin Jaringan/Super System pada operator yang sah. Coba di `/tenant/network-accounts`; router lab yang tidak memiliki akun tetap kosong. Contoh berlabel Dilepas hanya memperlihatkan riwayat aplikasi.

Kemajuan 21/25. Bagian berikutnya adalah [VS-021 - Secure Tunnel](docs/blueprint/vertical-slices/specifications/VS-021.md), masih NOT_STARTED. Susun satu rencana konkret sesuai CT-025/031/032 dan ADR-017, kemudian minta persetujuan sebelum implementasi. Jangan menganggap penyelesaian VS-020 mengotorisasi penyiapan tunnel atau perubahan perangkat.

VS-019 diterima dengan pengecualian yang disetujui; pengujian sesi nyata tetap ditunda dan baris akun/sesi fisik berisi data belum diverifikasi. Router nyata tetap LIMITED. Jangan mengulang lab/upgrade, membuat akun PPPoE pada router nyata, menaikkan status dukungan, atau menghidupkan operasi penghentian/pemulihan untuk melewati batas ini.

Cadangan DB sebelum skema 31 tersedia privat pada `storage/app/private/network-accounts/TASK-NN-020`; pemulihan belum diuji. Seluruh 13 tabel bisnis lama sama. Tidak ada reset data atau perubahan folder nusacore. Tes lulus yang tidak terdampak dipakai kembali. Perubahan VS-020 telah dipush sampai 3a100b4 sebelum pembuatan panduan jaringan. Hasil panduan setelahnya memerlukan otorisasi baru untuk push.
