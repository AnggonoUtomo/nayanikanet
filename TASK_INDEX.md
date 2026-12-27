# Indeks Tugas

## Tugas terbaru — Alur contoh untuk pelatihan awal

| Tugas | Bagian terkait | Status | Hasil yang direncanakan |
|---|---|---|---|
| [TASK-NN-DEMO-001](tasks/plans/TASK-NN-DEMO-001/REPORT.md) | Tambahan pelatihan VS-024 | COMPLETE / PASS | Satu seeder/perintah perjalanan pelanggan dan panduan pembina; 15/15 tes, 154 pemeriksaan lulus; akun, keanggotaan, role/permission dan perangkat tetap utuh. |

27 Desember 2026: PLAN disetujui melalui jawaban "setuju bro"; implementasi dan penerimaan teknis selesai. Operator LATIHAN-NUSANET belum tersedia pada workspace; seeder diuji pada basis data testing, bukan diisikan ke data bisnis aktif. Siapkan target pelatihan sesuai panduan sebelum penggunaan. Penerimaan aplikasi tetap 25/25 VS; commit dokumentasi penerimaan a3165b7 sudah di origin/main. Push tugas tambahan belum diotorisasi. Catatan berbeda di bawah merupakan riwayat.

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

## Perkembangan terbaru - perbaikan gateway TASK-NN-021 lulus

24 Desember 2026: perbaikan gateway Ubuntu lulus. Accel-PPP 1.15.0 menggantikan SoftEther pada VM yang sama; rute publik `1.0.0.1/32` hilang dan pengelola PPP kini `10.203.21.1`. TLS 1.2/1.3 serta penolakan CA/nama salah, pembacaan RouterOS 7, 13 perbandingan router, satu boot Ubuntu dan isolasi tujuan lulus. Tidak ada image baru, perintah tulis/reboot MikroTik atau perubahan data aplikasi. [Laporan gateway](tasks/plans/TASK-NN-021/GATEWAY_REVIEW_REPORT.md).

Keputusan terbaru 24 Desember: pengguna menunda uji Secure Tunnel RouterOS 6 dan isolasi dua router hidup melalui [CHANGE_REQUEST](tasks/plans/TASK-NN-021/CHANGE_REQUEST.md): **DEFERRED_BY_USER**, hasil perangkat **NOT_VERIFIED**. Fokus pada satu RouterOS 7.25.3 dan gateway Ubuntu yang tersedia, tanpa menunggu perangkat kedua. Commit perbaikan gateway **34ae0d5 sudah dipush** ke origin/main dan HEAD remote telah diperiksa. VS-021 tetap **IN_PROGRESS**, kemajuan **21/25**, router LIMITED; penyiapan/verifier pusat serta integrasi Laravel/UI masih perlu diselesaikan. Hasil lab tidak menetapkan protokol final atau menutup VS.

Bagian berikut adalah riwayat sebelum perbaikan gateway ini.

Catatan Git 24 Desember 2026: commit dan push kemajuan TASK-NN-021 diminta pengguna. VS-021 tetap IN_PROGRESS, 21/25; laporan profil PASS hanya untuk bagian lab yang diperiksa. Catatan belum dipush di bawah adalah riwayat sebelum permintaan ini.

## Perkembangan terbaru - profil SSTP TASK-NN-021 selesai diuji

24 Desember 2026: pengguna secara eksplisit mengizinkan satu profil khusus SSTP. Profil `nn-vs021-lab` sudah dibuat dan diikat hanya ke klien SSTP lab. Setelah satu putus/sambung tambahan, pembaca Linux Ubuntu berhasil membaca identitas/data PPP melalui SSTP/API-SSL **tanpa pemicu manual**. Teramati satu paket awal otomatis dari tindakan on-up. [Laporan profil](tasks/plans/TASK-NN-021/ROUTER_LAB_PROFILE_REPORT.md) PASS dengan 23 pemeriksaan; cadangan terenkripsi/ekspor terbaru sudah diunduh dan dicatat hash-nya.

Dua profil PPP lama, akun/sesi PPPoE, izin read,api, sumber/sertifikat API, firewall, DNS, alamat/rute statis serta rute default tetap sama. Total putus/sambung yang sengaja diuji kini dua: satu manual sebelumnya dan satu menggunakan profil khusus. Penolakan izin sebelumnya sudah diselesaikan melalui persetujuan eksplisit terbaru, bukan diakali.

VS-021 **IN_PROGRESS**, kemajuan **21/25**. Target ROS6 terpisah, dua peer hidup, efek rute lawan semu SoftEther `1.0.0.1/32` dan integrasi/verifier/UI Laravel masih terbuka. Router tetap LIMITED; tidak ada klaim siap produksi, perubahan bisnis, image baru atau push. Bagian berikut adalah riwayat sebelumnya.

## Perkembangan terbaru - TASK-NN-DOC-003 selesai

23 Desember 2026: [rencana](tasks/plans/TASK-NN-DOC-003/PLAN.md) dan [persetujuan langsung pengguna](tasks/plans/TASK-NN-DOC-003/APPROVAL.md) menghasilkan [laporan PASS](tasks/plans/TASK-NN-DOC-003/REPORT.md). [PDF konfigurasi jaringan 24 halaman](output/pdf/panduan-konfigurasi-mikrotik-olt-pelanggan.pdf) mencakup DHCP ISP, MikroTik, OLT, PPPoE/ONT berbagai merek, Wi-Fi dan pemeriksaan. Tipe OLT/VLAN nyata belum dikonfirmasi; contoh ditandai. Seluruh halaman dibuka, dirender dan ditinjau. Tugas dokumentasi ini tidak menambah VS atau fitur OLT/ONT aplikasi.

Push sebelum panduan sudah berhasil sampai 3a100b4; panduan baru disimpan pada commit lokal tanpa push baru. Kemajuan tetap 21/25 dan VS-021 belum dibuka. Bagian berikut adalah riwayat sebelum pekerjaan dokumentasi ini.

## Perkembangan terbaru - VS-020 selesai

23 Desember 2026: [TASK-NN-020](tasks/plans/TASK-NN-020/REPORT.md) PASS dan VS-020 COMPLETE. Persetujuan pengguna sudah tercatat; halaman **Akun PPPoE** menyediakan pencocokan, persetujuan Owner, penetapan Dikelola dan pelepasan melalui popup. Identitas router/nama pengguna persis, revisi, pengamatan segar, kendala unik, audit serta penyembunyian menu/tindakan diterapkan. Semua perubahan hanya pada aplikasi, tanpa penulisan router.

Skema 31 dipasang setelah cadangan privat; 13 tabel bisnis lama sama. Satu contoh berlabel Dilepas ditambahkan secara idempoten, bukan hasil router nyata. Alur browser Chrome DevTools pada database testing lulus sampai revisi 4/pelepasan, desktop dan 320 piksel; Admin/Kasir tanpa tautan dan URL langsung 403. Tes terarah, tipe/build klien/SSR serta panduan 32 bab/13 gambar/tujuh PDF lulus. Waktu pengamatan baru menyertakan zona waktu; nama akun tidak dipangkas spasinya.

Selesai **21/25**. VS-019 tetap COMPLETE/ACCEPTED_WITH_EXCEPTION, sesi DEFERRED_BY_USER dan akun/sesi fisik berisi data NOT_VERIFIED. Router nyata tetap LIMITED. VS-021 belum dibuka dan memerlukan rencana/persetujuan sendiri. Perubahan disimpan dalam commit lokal; belum ada otorisasi push baru. Bagian berikut adalah riwayat sebelum penyelesaian ini.

## Perkembangan terbaru - VS-019 diterima dengan pengecualian

22 Desember 2026: pengguna menunda pengujian sesi PPPoE dan meminta kelanjutan pekerjaan. [CHANGE_REQUEST](tasks/plans/TASK-NN-019/CHANGE_REQUEST.md) APPROVED; VS-019 COMPLETE dengan ACCEPTED_WITH_EXCEPTION, REPORT/check-report PASS. Bukti baca nyata 6.49.24/7.25.3 tetap; sesi DEFERRED_BY_USER dan baris akun/sesi nyata berisi data NOT_VERIFIED. Tidak ada tes baru, perubahan router/data bisnis atau promosi LIMITED menjadi SUPPORTED. Selesai 20/25 dengan pengecualian pengujian terbuka.

[Rencana VS-020](tasks/plans/TASK-NN-020/PLAN.md) DRAFT dan [persetujuan](tasks/plans/TASK-NN-020/APPROVAL.md) PENDING. Cakupan: pencocokan router+username ke langganan, persetujuan/kolom disabled, pengelolaan dan pelepasan melalui popup; semua perubahan hanya pada aplikasi. Belum ada migrasi atau kode domain VS-020. Menunggu persetujuan rencana konkret sesuai AGENTS. Commit LAB-003 80acf84 masih lokal; belum ada otorisasi push baru. Bagian di bawah adalah riwayat sebelum keputusan ini.

## Perkembangan terbaru - RouterOS 7 nyata lulus

22 Desember 2026: TASK-NN-LAB-003 PASS. RB951Ui-2HnD/mipsbe dinaikkan pengguna ke 7.25.3 beserta wireless versi sama; cadangan baru dan checksum resmi paket lulus. Jam yang sempat keliru dikoreksi pengguna ke 22 Desember 2026/22.56.06 WIB. TLS/login read,api serta ROUTER_INSPECT dan PPP_DISCOVER melalui rilis Windows 0.4.1/aplikasi nyata lulus, satu percobaan per tugas. Dua profil, nol akun/sesi PPPoE; proyeksi sebelum/sesudah dan 13 tabel bisnis sama. Query props Admin Jaringan/Owner lulus tanpa sesi browser baru. Profil ACTIVE/router LIMITED, tanpa daemon heartbeat; identitas REVOKED lama tetap.

Bukti tepat 6.49.24 dan 7.25.3 pada perangkat yang sama kini tersedia. VS-019 tetap IN_PROGRESS/NOT_VERIFIED: akun/sesi PPPoE nyata berisi data belum diuji, belum ada izin membuatnya. Selesai 19/25, VS-020 belum dibuka. Sumber aplikasi/connector tidak berubah; tes lama yang masih sah tidak diulang. [Laporan v7](tasks/plans/TASK-NN-LAB-003/REPORT.md) dan [matriks](docs/network/ROUTEROS_COMPATIBILITY.md). Penutupan ini disimpan lokal, tanpa push baru; aeb54dd sudah dipush sebelumnya.

## Perkembangan terbaru - panduan peningkatan lab ke RouterOS 7

22 Desember 2026: pengguna menginstruksikan panduan upgrade v7 pada RB951Ui-2HnD lab yang sama, dengan unggah/reboot tetap melalui Winbox pengguna. TASK-NN-LAB-003 IN_PROGRESS, PLAN/APPROVAL APPROVED dan check-plan lulus. Sasaran 7.25.3 stable/mipsbe; paket routeros 11.405.905 byte dan wireless 1.384.593 byte sudah lengkap, ukuran serta SHA-256 cocok metadata resmi model. Folder privat mengizinkan akun Windows pengguna/sandbox/SYSTEM. Cadangan baru sudah tersedia lokal (.backup 49.170 byte/.rsc 11.128 byte), tidak kosong dan checksum dicatat; pemulihan/enkripsi belum diuji. Paket tetap cocok checksum resmi. Pembacaan pembanding sebelum upgrade PASS: 6.49.24/TLS/login read,api, dua profil/nol akun/sesi. Pengguna mengirim hasil sesudah pemasangan: routeros/wireless 7.25.3, model/arsitektur dan layanan/sertifikat sesuai (USER_REPORTED_UPGRADE_SUCCEEDED). Jam router keliru 6 Desember 2026/19.11.44 WIB; log pemasangan mengikuti tanggal keliru. Satu login admin Winbox ditolak dari MAC yang cocok adapter Ethernet lokal, bukan galat pemasangan. Menunggu koreksi tanggal/jam melalui System > Clock dan hasil /system clock print sebelum TLS/login/PPP v7. Jangan mengulang unggah/reboot/reset; agen tidak mengunggah atau me-reboot. Tidak ada pembacaan API v7/perubahan aplikasi.

[Laporan](tasks/plans/TASK-NN-LAB-003/REPORT.md) dan [panduan](tasks/plans/TASK-NN-LAB-003/UPDATE_GUIDE.md). Bukti v6 tetap; satu perangkat diuji bergantian sesuai permintaan pengguna. VS-019 IN_PROGRESS/NOT_VERIFIED, selesai 19/25 dan VS-020 belum dibuka. Commit aeb54dd sudah dipush/sama origin/main; dokumen LAB-003 belum commit/push. Jangan mengulang unduhan yang sudah cocok, merotasi kredensial, mereset, memasang RouterBOOT atau memperluas izin read,api.

## Perkembangan terbaru - pembacaan RouterOS 6 nyata lulus

22 Desember 2026: TASK-NN-LAB-001 PASS. Impor akun pengguna berhasil; login API-SSL terverifikasi dengan izin tepat read,api. Connector Windows 0.4.1 baru pada DEMO-NUSANET berhasil diagnostik/aktivasi dan tiga tugas SUCCEEDED/COMPLETED (inspect, discover dan discover sesudah perbaikan waktu), satu percobaan masing-masing. Router RB951Ui-2HnD/6.49.24 long-term memiliki dua profil, nol akun/sesi PPPoE. Proyeksi PPP sebelum/sesudah dan 13 tabel bisnis sama; perintah perubahan RouterOS nol. Query halaman Admin Jaringan/Owner diperiksa, tanpa sesi browser baru. Profil ACTIVE dan router LIMITED dipertahankan; tidak ada daemon heartbeat. Identitas REVOKED lama tetap.

Perbaikan finished_at dalam scope VS-019 menambah tipe tanggal agar tidak bergeser tujuh jam. Tes gagal sebelum perbaikan, lalu tiga tes/26 pemeriksaan lulus; satu tugas perangkat terbaru membuktikan waktu benar. Dua waktu historis salah tidak diubah. Sumber/paket Go tetap. TASK-NN-LAB-002 PASS: log pengguna pukul 18.35.03 mencatat installed routeros-mipsbe-6.49.24; bukti akhir sudah diterima. Pemeriksaan laporan dan tautan dokumen lulus. Perangkat tidak diuji ulang karena tidak ada perubahan terkait. VS-019 tetap IN_PROGRESS/NOT_VERIFIED: RouterOS 7 serta akun/sesi PPP nyata berisi data belum diuji. Selesai 19/25; VS-020 belum dibuka. Lihat [laporan lab](tasks/plans/TASK-NN-LAB-001/REPORT.md). Perubahan lokal, tanpa push.

## Perkembangan terbaru - RouterOS 6.49.24 dan TLS lulus

22 Desember 2026: pemasangan 6.49.24 long-term/seluruh paket dikonfirmasi hasil Winbox pengguna. Jam, layanan, pembatasan sumber dan sertifikat sesuai. Uji TLS nyata sesudah perubahan versi PASS: TLS 1.2/cipher bawaan, CA/nama/masa berlaku/sidik server terverifikasi; tanpa login/perintah API. Log pemasangan diminta untuk catatan akhir TASK-NN-LAB-002, REPORT masih IN_PROGRESS. TASK-NN-LAB-001 melanjutkan akun baca yang sudah disetujui: kredensial lokal siap dalam DPAPI dan skrip impor privat siap, tetapi akun router belum dibuat. Kendala ACL Windows sudah diperbaiki untuk akun interaktif pemilik Explorer/Winbox; akses baca skrip serta DPAPI pada akun tersebut diuji lulus, tanpa mengganti kata sandi. Jangan mengulang cadangan/reset/sertifikat atau meminta ulang izin. Kode 7754bcd tetap, tanpa push; VS-019 NOT_VERIFIED, selesai 19/25 dan VS-020 belum dibuka.

## Perkembangan terbaru - CA terverifikasi, TLS lab belum lulus

22 Desember 2026: [TASK-NN-LAB-001](tasks/plans/TASK-NN-LAB-001/REPORT.md) tetap IN_PROGRESS. Pengguna mengonfirmasi sertifikat API-SSL dan pembatasan sumber; berkas CA publik ditemukan lokal/1.139 byte, sidik serta sifat CA lulus. Pemeriksaan TLS nyata minimum 1.2 gagal dengan remote error: tls: handshake failure. Pengujian koneksi dihentikan tanpa login/perintah RouterOS atau penurunan keamanan. Log berpenyaring ssl/tls kosong; sumber daya mengonfirmasi RB951Ui-2HnD/6.42.3/mipsbe, RAM 128 MiB dan ruang sisa 111,3 MiB. Penyebab rinci TLS belum pasti. [Pembaruan TASK-NN-LAB-002](tasks/plans/TASK-NN-LAB-002/REPORT.md) ke 6.49.24 disetujui eksplisit, PLAN/APPROVAL APPROVED dan check-plan lulus. Inventaris bundel mipsbe diterima; paket resmi 12.400.710 byte sudah diunduh lokal/checksum dicatat. Cadangan .backup 49.443 byte dan .rsc 10.115 byte kini ditemukan lokal, tidak kosong/checksum tercatat (LOCAL_BACKUP_FILES_PRESENT); pemulihan belum diuji. Paket tetap cocok checksum. Prasyarat lokal unggah lulus; berikutnya pengguna unggah melalui Winbox dan reboot pemasangan yang sudah diotorisasi. Unggah/pemasangan belum dikonfirmasi. Panduan dan folder cadangan tersedia. Jangan meminta ulang izin atau mengulang reset/sertifikat. VS-019 NOT_VERIFIED, selesai 19/25; VS-020 belum dibuka. Kode 7754bcd tetap, dokumen lokal tanpa push.

## Tugas aktif - prasyarat lab dan reset yang disetujui

[TASK-NN-LAB-001](tasks/plans/TASK-NN-LAB-001/REPORT.md) IN_PROGRESS pada VS-019. Pengguna menyetujui sertifikat/akun baca dan reset pabrik lebih dahulu. PLAN/APPROVAL mengikat persetujuan terbaru; panduan dan folder cadangan tersedia. Pengguna mengklarifikasi reset konfigurasi dilakukan sebelum pengujian awal, bukan reset baru (USER_REPORTED); keadaan bawaan serta cadangan belum diverifikasi. Jangan mengulang reset. Pemeriksaan jam dan layanan melalui Winbox diperlukan sebelum sertifikat disiapkan. VS-019 tetap NOT_VERIFIED dan selesai 19/25.

## Perubahan terbaru - login API RouterOS lama

[TASK-NN-CONN-001](tasks/plans/TASK-NN-CONN-001/REPORT.md), penyempurnaan VS-019 yang disetujui 22 Desember 2026: connector 0.4.1 mendukung login lama RouterOS 6; tes sintetis 6.42.3 dan login modern 6.43/6.49.18/7.18.2 lulus. Paket Windows/Linux dan unduhan/checksum aplikasi lulus. Integrasi router 10 kasus/77 pemeriksaan lulus; pola sidik lama yang menolak hasil sah dipulihkan. Tugas perubahan perangkat lunak PASS, commit lokal tanpa push. Perangkat nyata belum login/dibaca; TLS dan akses privat belum tersedia. Selesai tetap 19/25; VS-019 IN_PROGRESS/NOT_VERIFIED, tanpa membuka VS-020.

## Kemajuan terbaru - penerimaan perangkat VS-019

22 Desember 2026: pengguna melanjutkan pengujian baca pada router lab RB951Ui-2HnD. [Hasil awal](tasks/plans/TASK-NN-019/evidence/lab-preflight-20261222.json): TCP API-SSL terjangkau, TLS belum lulus, tanpa login atau perubahan perangkat/cloud. RouterOS 6.42.3 (stable) dilaporkan pengguna dan belum didukung login connector yang mulai 6.43. Menunggu keputusan penanganan versi, nilai Certificate dan akses baca/CA lokal; versi belum dibaca melalui API. VS-019 tetap IN_PROGRESS/NOT_VERIFIED; tidak membuka VS-020. Bagian fitur selesai tetap 19/25.

## Perubahan terbaru - panduan siklus kerja dan PDF

[TASK-NN-DOC-002](tasks/plans/TASK-NN-DOC-002/REPORT.md) selesai/PASS, penyempurnaan VS-003 sesuai permintaan langsung pengguna beserta screenshot. 31 bab, 12 gambar contoh, enam jalur peran, halaman penuh dan bantuan sheet, naskah tunggal, tujuh PDF/248 halaman terperiksa. Lima kasus PHP/77 pemeriksaan dan 11 JavaScript lulus; bukti lama shell 10/148 tetap sah, tipe/build/format/browser terarah lulus. Status VS tetap 19/25, lab VS-019 dan Android ditunda. Commit lokal saja; origin/main sudah 21105e2 sebelum tugas ini. Riwayat di bawah mempertahankan keadaan saat masing-masing tugas ditutup.

## Perubahan terbaru - akses penuh Super System

[TASK-NN-UI-006](tasks/plans/TASK-NN-UI-006/REPORT.md) selesai/PASS sebagai perubahan VS-008 yang disetujui pengguna. Super System/developer memiliki semua izin/menu dan dapat memilih operator tanpa membership; akun lain tetap tanpa tautan yang ditolak Policy. Bukti 41 kasus PHP unik, 32 komponen, tipe/build/Pint dan browser lulus, data bisnis tetap. Perubahan mengganti perilaku Super System pada UI-005; Super Admin tetap. Commit lokal tanpa push, selesai 19/25. Android/lab VS-019 tetap ditunda.

## Perbaikan terbaru - menu developer sesuai konteks

[TASK-NN-UI-005](tasks/plans/TASK-NN-UI-005/REPORT.md) selesai/PASS sebagai penerimaan lanjutan VS-008: konteks operator diverifikasi sebelum izin tenant dikirim; sidebar/palet/tindakan memakai izin efektif yang sama. Developer tanpa konteks tidak melihat menu Operator. Tes otorisasi/dukungan serta browser developer dan Owner lulus; seluruh izin Super System/data bisnis tetap. Commit lokal tanpa push baru. Jumlah selesai 19/25; Android/lab VS-019 tetap ditunda, VS-020–024 belum dibuka.

## Perbaikan tampilan terbaru - format nominal/tanggal

[TASK-NN-UI-004](tasks/plans/TASK-NN-UI-004/REPORT.md) selesai/PASS sebagai penerimaan lanjutan VS-003: format rupiah/tanggal/periode/jam, isian nominal, kuitansi Web/HTML dan tanggal sistem. Tes terarah serta browser lulus; data bisnis tetap. Hasil dan perbaikan tautan c679fc6 masih lokal, API 028bfe3 sudah dipush sebelumnya. Jumlah selesai tetap 19/25. Android/lab VS-019 ditunda, VS-020-024 tidak dibuka. Bagian selanjutnya adalah riwayat.

## Perbaikan tampilan terbaru - 21 Desember 2026

[TASK-NN-UI-003](tasks/plans/TASK-NN-UI-003/REPORT.md) selesai/PASS sebagai penerimaan lanjutan VS-008: komponen tautan bersama, 33 tautan domain dan tautan token dasbor mengikuti izin efektif. Pengujian komponen/TypeScript/build/browser lulus. Commit lokal tanpa push baru; API 028bfe3 sudah dipush sebelumnya. Jumlah selesai tetap 19/25. Android dan lab VS-019 tetap ditunda; VS-020-024 tidak dibuka. Posisi Git pada ringkasan lama di bawah adalah riwayat.

## Keadaan terbaru - 21 Desember 2026

[VS-025 / TASK-NN-API-001](tasks/plans/TASK-NN-API-001/REPORT.md) **COMPLETE/PASS**: sepuluh operasi API pelanggan, akun terpisah, popup akses Owner/Admin, pengujian terarah/HTTPS/browser dan dokumentasi selesai. APPROVAL/permintaan perubahan APPROVED, PLAN tetap beku. Jumlah selesai **19/25**. Commit lokal tanpa push baru; origin/main terakhir 0301edd.

VS-019 tetap IN_PROGRESS/NOT_VERIFIED dengan lab ROS6/7 ditunda pengguna. VS-020-024 belum dibuka. Ringkasan dan posisi Git tahap lama di bawah merupakan riwayat; kondisi terbaru mengikuti bagian ini dan REPORT terkait.

VS adalah bagian fitur yang diselesaikan dari awal sampai akhir. PLAN adalah rencana, APPROVAL adalah persetujuan, dan REPORT adalah laporan hasil.

Perapian status dokumen: [TASK-NN-DOC-001](tasks/plans/TASK-NN-DOC-001/REPORT.md), selesai pada commit lokal 3c98ed3. Arti DRAFT pada rencana beku, status contoh dan riwayat dijelaskan pada [panduan status](docs/development/DOCUMENT_STATUS.md). Kelanjutan VS-011 yang diotorisasi pengguna juga sudah selesai.

VS-018 selesai; jumlah bagian fitur selesai 18/24. Tugas diagnostik tersimpan, peminjaman/konfirmasi/hasil, jurnal/pencegahan pengulangan dan rahasia lokal tersedia. Dua tugas Windows dari UI selesai melalui HTTPS aktual. Linux baru build; layanan OS/mati listrik/router belum diuji. Origin/main a4689b4, VS-017 pada 21c2151 dan VS-018 tetap lokal tanpa push baru. Cadangan sebelum migrasi tersedia, riwayat penyimpangan VS-015 tetap. VS-019 menunggu instruksi pengguna.

Perbaikan tampilan VS-009: [TASK-NN-UI-002](tasks/plans/TASK-NN-UI-002/REPORT.md), dialog popup tambah/edit pelanggan, selesai dengan pemeriksaan desktop dan ponsel.

Perbaikan penerimaan VS-008: [TASK-NN-UI-001](tasks/plans/TASK-NN-UI-001/REPORT.md), penyembunyian komponen tanpa hak akses, selesai. Perbaikan tetap dipertahankan pada tahap berikutnya.

[Pemetaan kebutuhan terhadap kode aktual](docs/foundation/NUSACORE_REQUIREMENT_MAPPING.md) menjelaskan bagian yang diwarisi/disesuaikan/dibuat baru dan hasil konkret setiap tahap. Alur bisnis pertama dituju pada VS-006; penagihan manual lengkap pada VS-013. Urutan dan dependensi resmi tetap.

| Urutan | VS | Judul | Status | PLAN/APPROVAL/REPORT |
|---:|---|---|---|---|
| 1 | VS-001 | Sinkronisasi NusaCore dan verifikasi kondisi awal | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-001/PLAN.md); [persetujuan](tasks/plans/TASK-NN-001/APPROVAL.md); [laporan](tasks/plans/TASK-NN-001/REPORT.md) |
| 2 | VS-002 | Pembuatan basis proyek turunan NusaNet dan panduan integrasi | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-002/PLAN.md); [persetujuan](tasks/plans/TASK-NN-002/APPROVAL.md); [laporan](tasks/plans/TASK-NN-002/REPORT.md) |
| 3 | VS-003 | Persetujuan rancangan tampilan dan navigasi seluruh aplikasi | Selesai (`COMPLETE`), visual `APPROVED` | [Rencana](tasks/plans/TASK-NN-003/PLAN.md); [persetujuan](tasks/plans/TASK-NN-003/APPROVAL.md); [keputusan](tasks/plans/TASK-NN-003/DECISIONS.md); [laporan](tasks/plans/TASK-NN-003/REPORT.md) |
| 4 | VS-004 | Skema, pengaturan, dan konteks operator | Selesai (`COMPLETE`), dipakai melalui VS-006–008 | [Rencana](tasks/plans/TASK-NN-004/PLAN.md); [persetujuan](tasks/plans/TASK-NN-004/APPROVAL.md); [laporan](tasks/plans/TASK-NN-004/REPORT.md) |
| 5 | VS-005 | Isolasi tenant dan pengujian penolakan akses tanpa izin | Selesai (`COMPLETE`) | [Rencana](tasks/plans/TASK-NN-005/PLAN.md); [persetujuan](tasks/plans/TASK-NN-005/APPROVAL.md); [laporan](tasks/plans/TASK-NN-005/REPORT.md) |
| 6 | VS-006 | Pendaftaran awal melalui platform dan aktivasi Owner | Selesai (`COMPLETE`) | [Rencana](tasks/plans/TASK-NN-006/PLAN.md); [persetujuan](tasks/plans/TASK-NN-006/APPROVAL.md); [laporan](tasks/plans/TASK-NN-006/REPORT.md) |
| 7 | VS-007 | Keanggotaan tenant dan peran tetap | Selesai (`COMPLETE`) | [Rencana](tasks/plans/TASK-NN-007/PLAN.md); [persetujuan](tasks/plans/TASK-NN-007/APPROVAL.md); [laporan](tasks/plans/TASK-NN-007/REPORT.md) |
| 8 | VS-008 | Penyesuaian akses dukungan yang terkontrol | Selesai (`COMPLETE`); pemeriksaan pengguna | [Rencana](tasks/plans/TASK-NN-008/PLAN.md); [persetujuan](tasks/plans/TASK-NN-008/APPROVAL.md); [laporan](tasks/plans/TASK-NN-008/REPORT.md) |
| 9 | VS-009 | Tambah, baca, ubah, hapus pelanggan dan impor CSV | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-009/PLAN.md); [persetujuan](tasks/plans/TASK-NN-009/APPROVAL.md); [laporan](tasks/plans/TASK-NN-009/REPORT.md) |
| 10 | VS-010 | Lokasi layanan dan paket internet | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-010/PLAN.md); [persetujuan](tasks/plans/TASK-NN-010/APPROVAL.md); [penyesuaian](tasks/plans/TASK-NN-010/ADDENDUM.md); [laporan](tasks/plans/TASK-NN-010/REPORT.md) |
| 11 | VS-011 | Siklus hidup layanan berlangganan | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-011/PLAN.md); [persetujuan](tasks/plans/TASK-NN-011/APPROVAL.md); [laporan](tasks/plans/TASK-NN-011/REPORT.md) |
| 12 | VS-012 | Pengaturan penagihan dan tagihan bulanan | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-012/PLAN.md); [persetujuan](tasks/plans/TASK-NN-012/APPROVAL.md); [laporan](tasks/plans/TASK-NN-012/REPORT.md) |
| 13 | VS-013 | Pembayaran manual dan kuitansi | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-013/PLAN.md); [persetujuan](tasks/plans/TASK-NN-013/APPROVAL.md); [laporan](tasks/plans/TASK-NN-013/REPORT.md) |
| 14 | VS-014 | Laporan penagihan dan tampilan kelayakan pemulihan layanan | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-014/PLAN.md); [persetujuan](tasks/plans/TASK-NN-014/APPROVAL.md); [laporan](tasks/plans/TASK-NN-014/REPORT.md) |
| 15 | VS-015 | Siklus hidup profil koneksi jaringan | Selesai (`COMPLETE`), penerimaan lokal; penyimpangan cadangan dicatat | [Rencana](tasks/plans/TASK-NN-015/PLAN.md); [persetujuan](tasks/plans/TASK-NN-015/APPROVAL.md); [laporan](tasks/plans/TASK-NN-015/REPORT.md) |
| 16 | VS-016 | Pemasangan Local Connector dan identitas instalasi | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-016/PLAN.md); [persetujuan](tasks/plans/TASK-NN-016/APPROVAL.md); [laporan](tasks/plans/TASK-NN-016/REPORT.md) |
| 17 | VS-017 | Sinyal berkala, versi, dan kondisi connector | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-017/PLAN.md); [persetujuan](tasks/plans/TASK-NN-017/APPROVAL.md); [laporan](tasks/plans/TASK-NN-017/REPORT.md) |
| 18 | VS-018 | Peminjaman tugas connector, pencegahan efek ganda, dan batas data rahasia | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-018/PLAN.md); [persetujuan](tasks/plans/TASK-NN-018/APPROVAL.md); [laporan](tasks/plans/TASK-NN-018/REPORT.md) |
| 19 | VS-019 | Pendaftaran router dan penemuan data tanpa perubahan melalui connector | Selesai (`COMPLETE`), `ACCEPTED_WITH_EXCEPTION`; sesi ditunda pengguna | [PLAN](tasks/plans/TASK-NN-019/PLAN.md), [APPROVAL](tasks/plans/TASK-NN-019/APPROVAL.md), [REPORT](tasks/plans/TASK-NN-019/REPORT.md), [CHANGE_REQUEST](tasks/plans/TASK-NN-019/CHANGE_REQUEST.md) |
| 20 | VS-020 | Pencocokan PPPoE dan kepemilikan yang dikelola | Selesai (`COMPLETE`), penerimaan lokal | [PLAN](tasks/plans/TASK-NN-020/PLAN.md), [APPROVAL](tasks/plans/TASK-NN-020/APPROVAL.md), [REPORT](tasks/plans/TASK-NN-020/REPORT.md) |
| 21 | VS-021 | Jalur koneksi alternatif Secure Tunnel | Selesai (`COMPLETE`), `ACCEPTED_WITH_EXCEPTION`; ROS6/dua router ditunda | [PLAN](tasks/plans/TASK-NN-021/PLAN.md), [APPROVAL](tasks/plans/TASK-NN-021/APPROVAL.md), [REPORT](tasks/plans/TASK-NN-021/REPORT.md), [CHANGE_REQUEST](tasks/plans/TASK-NN-021/CHANGE_REQUEST.md) |
| 22 | VS-022 | Alternatif Direct API-SSL dan perpindahan mode | Selesai dengan pengecualian publik (`COMPLETE/ACCEPTED_WITH_EXCEPTION`) | [REPORT](tasks/plans/TASK-NN-022/REPORT.md), [keputusan](tasks/plans/TASK-NN-022/CHANGE_REQUEST.md) |
| 23 | VS-023 | Penghentian dan pemulihan layanan manual di seluruh jalur koneksi | Selesai dengan pengecualian publik (`COMPLETE/ACCEPTED_WITH_EXCEPTION`) | [REPORT](tasks/plans/TASK-NN-023/REPORT.md), [persetujuan](tasks/plans/TASK-NN-023/APPROVAL.md) |
| 24 | VS-024 | Laporan, pemulihan cadangan, penguatan keamanan, dan uji coba | Selesai, diterima bersyarat untuk pemasangan nyata (`COMPLETE/ACCEPTED_WITH_EXCEPTION`) | [PLAN](tasks/plans/TASK-NN-024/PLAN.md), [APPROVAL](tasks/plans/TASK-NN-024/APPROVAL.md), [REPORT](tasks/plans/TASK-NN-024/REPORT.md) |
| 25 | VS-025 | REST API Android pelanggan dan popup pengelolaan akses | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-API-001/PLAN.md); [persetujuan](tasks/plans/TASK-NN-API-001/APPROVAL.md); [perubahan](tasks/plans/TASK-NN-API-001/CHANGE_REQUEST.md); [laporan](tasks/plans/TASK-NN-API-001/REPORT.md) |
