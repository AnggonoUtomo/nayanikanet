# Tugas berikutnya - persetujuan rencana VS-020

Pengguna menunda pengujian sesi PPPoE dan meminta pekerjaan dilanjutkan. [VS-019](tasks/plans/TASK-NN-019/REPORT.md) COMPLETE/ACCEPTED_WITH_EXCEPTION melalui [CHANGE_REQUEST](tasks/plans/TASK-NN-019/CHANGE_REQUEST.md); check-report lulus. Sesi tetap DEFERRED_BY_USER, baris akun/sesi nyata berisi data tetap NOT_VERIFIED. Selesai 20/25; jangan mengubah bukti atau mengulang lab yang ditunda.

[Rencana TASK-NN-020](tasks/plans/TASK-NN-020/PLAN.md) DRAFT dan APPROVAL PENDING, siap ditinjau: halaman Akun PPPoE, pencocokan langganan, konflik, persetujuan, pengelolaan kolom disabled serta pelepasan melalui popup. Pemetaan hanya disimpan pada aplikasi; tidak ada perintah perubahan RouterOS atau penghentian/pemulihan layanan. Rencana sudah memetakan RouterOperations/SubscriptionData dan persyaratan CT-033/ADR-019/WS-T14.

Persetujuan implementasi VS-020 sudah diminta melalui permintaan teks karena AGENTS mewajibkan PLAN satu VS lalu APPROVAL eksplisit. Tunggu jawaban; belum ada persetujuan terhadap rencana baru ini. Setelah disetujui, bekukan rencana, perbarui hash APPROVAL, jalankan check-plan, lalu kerjakan satu fitur lengkap sesuai urutan/pengujian terarah pada PLAN. Jangan menjalankan migrasi atau menulis kode domain sebelumnya. Belum ada perubahan runtime/data/router pada penutupan pengecualian ini. Tidak ada otorisasi push baru; 80acf84 masih lokal.

## Riwayat sebelum pengecualian pengguna

# Tugas berikutnya - lengkapi data uji PPPoE untuk penerimaan VS-019

[TASK-NN-LAB-003](tasks/plans/TASK-NN-LAB-003/REPORT.md) PASS untuk upgrade dan baca nyata RouterOS 7.25.3 pada RB951Ui-2HnD yang sama. Bukti v6 6.49.24 tetap. TLS/login read,api, inspect/discover, hasil/audit dan props peran lulus. Proyeksi PPP sebelum/sesudah serta 13 tabel bisnis sama. Dua profil, nol akun/sesi; router LIMITED, profil ACTIVE. Jangan mengulang upgrade, backup, koreksi jam atau tes yang masih sah.

Penerimaan VS-019 tetap IN_PROGRESS/NOT_VERIFIED karena belum ada bukti membaca baris akun dan sesi PPPoE nyata. Berikutnya siapkan rencana terbatas untuk data PPPoE lab dan klien uji apabila pengguna menghendakinya; persetujuan upgrade v7 bukan izin menambah akun/sesi, memutus sesi atau menulis konfigurasi PPP. Jangan membuatnya otomatis atau membuka VS-020 sebelum penerimaan lengkap/check-report lulus. Selesai tetap 19/25.

[Laporan](tasks/plans/TASK-NN-LAB-003/REPORT.md), [hasil aplikasi v7](tasks/plans/TASK-NN-LAB-003/evidence/cloud-read-v7.json), [matriks](docs/network/ROUTEROS_COMPATIBILITY.md). State privat dan identitas tercatat pada SESSION_HANDOFF. Tidak ada daemon heartbeat, sehingga sinyal bisa usang setelah pengujian; itu bukan bukti router mati. Vault DPAPI tetap milik akun Windows interaktif. Tidak ada perubahan sumber aplikasi/connector; hasil ditutup dengan commit lokal tanpa push baru.

## Riwayat sebelum panduan v7

# Tugas berikutnya - melengkapi penerimaan perangkat VS-019

TASK-NN-LAB-001 PASS: akun baca, TLS/login, diagnostik/aktivasi dan pembacaan perangkat/PPP melalui aplikasi nyata lulus pada RB951Ui-2HnD/6.49.24. Dua profil tersedia, akun/sesi PPPoE nol. Tiga tugas selesai satu percobaan; router LIMITED. Perbaikan waktu selesai tugas lulus tiga tes/26 pemeriksaan serta satu pembacaan perangkat tambahan. Tiga belas tabel bisnis tetap; sumber/paket connector tidak berubah. [Laporan lab](tasks/plans/TASK-NN-LAB-001/REPORT.md).

TASK-NN-LAB-002 juga PASS. Pengguna mengirim log pemasangan pukul 18.35.03 yang cocok dengan routeros-mipsbe-6.49.24; bukti sudah dicatat. Jangan mengulang pembaruan/reboot atau meminta ulang log/izin.

1. Gunakan bukti perangkat yang sudah lulus; tidak ada pekerjaan penyiapan akun, sertifikat atau pembaruan yang tersisa.
2. Lengkapi sasaran RouterOS 7 lab yang diotorisasi dan data PPP nyata berisi akun/sesi. Belum ada izin membuat akun PPP uji atau memindahkan router ini ke v7. Gunakan [matriks](docs/network/ROUTEROS_COMPATIBILITY.md); jangan mengarang bukti.
3. Setelah seluruh penerimaan VS-019 lulus, jalankan check-report sebelum membuka VS-020. Saat ini VS-019 tetap IN_PROGRESS/NOT_VERIFIED dan selesai 19/25.

Profil/connector/router lab baru dipertahankan untuk pengguna pada operator DEMO-NUSANET. Tidak ada layanan heartbeat otomatis, sehingga sinyal akan usang setelah program berhenti. Kredensial tetap lokal di vault DPAPI akun Windows interaktif; gunakan state privat yang dicatat dalam SESSION_HANDOFF. Jangan mengulang impor akun/reset/sertifikat, memakai identitas REVOKED atau skrip lama skema 29. Aplikasi skema 30. Perubahan lokal tanpa push; izin push baru belum ada.


## Riwayat arahan sebelumnya

# Tugas berikutnya - persetujuan prasyarat API-SSL lab

Pengguna melaporkan Certificate layanan api-ssl bernilai none dan Available From 0.0.0.0/0. Port 8729 terjangkau, tetapi connector tetap memerlukan sertifikat server yang dapat diverifikasi. [TASK-NN-LAB-001](tasks/plans/TASK-NN-LAB-001/PLAN.md) adalah rencana konkret penambahan CA/sertifikat server khusus lab, pengaitan api-ssl dan akun baca read,api. APPROVAL masih PENDING karena perubahan router belum disetujui; jangan melaksanakannya atau menganggap jawaban none sebagai persetujuan. Winbox sudah dibuka pengguna; alat saat ini tidak menyediakan kendali Winbox langsung. Nilai Available From sudah diketahui; waktu dan nama sertifikat/akun yang sudah ada masih perlu diperiksa sebelum perubahan. Jangan menganggap 0.0.0.0/0 sebagai bukti router terbuka ke Internet karena firewall tetap menentukan akses jaringan.

Tidak ada perubahan konfigurasi, login atau perintah baca router pada tahap ini. Kode connector 0.4.1 sudah selesai pada commit lokal 7754bcd, belum dipush. VS-019 tetap IN_PROGRESS/NOT_VERIFIED; VS-020 belum dibuka. Tidak perlu mengulang tes perangkat lunak yang masih sah.

## Riwayat arahan sebelumnya

# Tugas berikutnya - prasyarat pengujian router dengan connector 0.4.1

Pengguna sudah menyetujui implementasi [TASK-NN-CONN-001](tasks/plans/TASK-NN-CONN-001/PLAN.md). Login lama connector 0.4.1, tes Go/go vet, paket Windows/Linux dan resolver unduhan/checksum sudah lulus. Integrasi router 10 kasus/77 pemeriksaan lulus setelah perbaikan pola sidik lama; REPORT perubahan perangkat lunak PASS dan hasil disimpan sebagai commit lokal. Tidak ada otorisasi push. Gunakan bukti yang masih sah; jangan ulang Go/build/PHP tanpa perubahan terkait, kegagalan atau perubahan lingkungan yang relevan.

Lanjutkan pengujian baca perangkat VS-019 hanya bila TLS dan akses privat siap. Nilai Certificate pada Winbox IP > Services > api-ssl belum diberikan; CA tepercaya dan akun baca harus melalui berkas privat lokal. Model/versi RB951Ui-2HnD/6.42.3 dari pengguna belum dibaca API. Tidak perlu memperbarui RouterOS untuk implementasi login lama ini. Jangan mengubah konfigurasi router, memakai instalasi yang dicabut atau skrip lama dengan guard skema 29 pada aplikasi skema 30. Uji baca lab sudah diotorisasi, bukan penulisan/perubahan versi router.

Selesai tetap 19/25; VS-019 IN_PROGRESS/NOT_VERIFIED; VS-020-024 belum dibuka.

## Riwayat arahan sebelumnya

# Tugas berikutnya - melanjutkan pemeriksaan awal lab VS-019

Pengguna telah mengonfirmasi router lab RB951Ui-2HnD untuk uji baca pada 22 Desember 2026. TCP API-SSL 8729 terjangkau, tetapi TLS belum lulus dan belum menerima sertifikat server. Pengguna melaporkan RouterOS 6.42.3 (stable), belum dibaca langsung melalui API. Connector hanya mendukung login mulai 6.43, sehingga perlu keputusan penanganan versi sebelum uji login. Tunggu pula nilai Certificate pada Winbox IP > Services > api-ssl dan akses akun baca/CA tepercaya melalui berkas privat. Sasaran/alamat aktual sudah dikonfirmasi dalam percakapan. Jangan menebak kredensial atau mengulangi permintaan otorisasi baca yang sudah diberikan.

Lanjutkan TLS tervalidasi, pembacaan identitas/kemampuan/PPP melalui connector dan bukti sebelum/sesudah bila prasyarat sudah lengkap. Perubahan konfigurasi/sertifikat/versi router tidak diotorisasi oleh instruksi pengujian ini. Jangan menggunakan instalasi lama yang dicabut atau skrip lama dengan guard skema 29 pada aplikasi skema 30. Hasil awal dan batas ada pada [keputusan](tasks/plans/TASK-NN-019/DECISIONS.md) serta [bukti](tasks/plans/TASK-NN-019/evidence/lab-preflight-20261222.json).

Jumlah selesai tetap 19/25. VS-019 IN_PROGRESS/NOT_VERIFIED; VS-020-024 belum dibuka. Panduan terakhir sudah dipush pada 0930876. Perubahan pemeriksaan awal masih lokal dan belum commit/push.

## Riwayat arahan sebelumnya

# Tugas berikutnya - setelah panduan pengguna lengkap

[TASK-NN-DOC-002](tasks/plans/TASK-NN-DOC-002/REPORT.md) PASS. Pengguna dapat membuka Akun > Panduan pengguna atau bantuan ? menuju bab terkait; PDF lengkap dan keenam peran dapat diunduh. Panduan memuat 31 bab/12 screenshot, semua 248 halaman PDF terperiksa. Hasil dibuat commit lokal, tanpa push baru. Empat perbaikan UI sebelumnya sudah dipush sampai 21105e2. Tunggu arahan pengguna berikutnya; jangan mulai tugas domain baru otomatis.

Jumlah selesai tetap 19/25. VS-019 IN_PROGRESS/NOT_VERIFIED, lab perangkat ditunda pengguna; VS-020-024 belum dibuka dan mockup/aplikasi Android ditunda. Tidak ada perubahan data bisnis atau operasi perangkat. Untuk memperbarui panduan, ubah sumber JSON lalu gunakan generator/renderer dan pemeriksaan terarah pada docs/user-guides/README.md. Jangan menyunting naskah/PDF hasil secara terpisah.

## Riwayat arahan sebelumnya

# Tugas berikutnya - setelah akses penuh Super System

[TASK-NN-UI-006](tasks/plans/TASK-NN-UI-006/REPORT.md) PASS. Pengguna mengonfirmasi Super System/developer untuk akses penuh, bukan Super Admin. Seluruh menu tersedia; tenant meminta operator aktif yang dipilih tanpa membership tambahan, dengan audit. Akun lain memakai Policy efektif untuk menyembunyikan kontrol terlarang. Keputusan terbaru mengganti batas developer pada UI-005; jangan mengembalikannya. Tes terarah/browser/build lulus, data bisnis tetap. Hasil dibuat commit lokal, belum ada otorisasi push; origin/main 028bfe3. Periksa Git untuk hash terbaru. Selesai 19/25, Android/lab VS-019 ditunda dan VS-020–024 belum dibuka. Tunggu instruksi pengguna berikutnya.

## Riwayat setelah perbaikan menu developer

[TASK-NN-UI-005](tasks/plans/TASK-NN-UI-005/REPORT.md) PASS: izin tenant hanya dikirim dengan konteks operator yang sah, dan navigasi memakai izin efektif yang sama dengan komponen tindakan. Developer tidak lagi melihat menu Operator/Langganan di luar konteks; peran dan izin tersimpan tetap. Tes otorisasi/dukungan dan penerimaan browser lulus. Hasil dibuat commit lokal, tanpa otorisasi push baru; origin/main tetap 028bfe3. Periksa Git untuk commit terbaru. Jumlah selesai tetap 19/25; Android/lab VS-019 tetap ditunda dan VS-020–024 tidak dibuka. Tunggu instruksi pengguna berikutnya.

## Riwayat setelah perbaikan format

[TASK-NN-UI-004](tasks/plans/TASK-NN-UI-004/REPORT.md) PASS: rupiah/tanggal/periode/jam dan isian nominal kini mudah dibaca; kontrak data dan izin tetap. [TASK-NN-UI-003](tasks/plans/TASK-NN-UI-003/REPORT.md) sebelumnya juga selesai. Keduanya dibuat commit lokal, belum ada otorisasi push baru; origin/main terakhir 028bfe3. Periksa Git/REPORT sebelum melanjutkan dan gunakan kembali bukti yang tidak terdampak.

Jumlah selesai tetap 19/25. Mockup Android tetap ditunda pengguna. VS-019 tetap IN_PROGRESS/NOT_VERIFIED dengan lab ditunda; tidak membuka VS-020-024 otomatis. Panduan komponen/format ada pada [sistem desain](docs/ui-ux/DESIGN_SYSTEM.md). Tunggu instruksi berikutnya.

## Penerimaan VS-019 yang ditunda

Pengguna menunda lab RouterOS dan menyetujui VS-025 mandiri melalui [permintaan perubahan](tasks/plans/TASK-NN-API-001/CHANGE_REQUEST.md). VS-019 tetap IN_PROGRESS/NOT_VERIFIED; jangan menanyakan kembali lab sebelum pengguna melanjutkannya. VS-020-024 tidak otomatis dibuka. [REPORT VS-019](tasks/plans/TASK-NN-019/REPORT.md) mempertahankan gerbang penerimaan perangkat nyata.

Saat pengguna melanjutkan lab, gunakan [panduan router](docs/user-guides/ROUTER_DISCOVERY.md), [protokol baca](docs/connector/ROUTER_READ_PROTOCOL.md), [matriks](docs/network/ROUTEROS_COMPATIBILITY.md), CT-030/031/032 dan ADR-015/016. Perlu target RouterOS 6/7 terotorisasi serta CA tepercaya; kredensial hanya pada connector lokal, tanpa perubahan perangkat/produksi. Identitas alternatif tanpa nomor seri belum tersedia dan tidak boleh ditebak.

Keadaan akhir terkini: skema 30/modul 18/izin 98; akun staf delapan/peran global dua, Super System satu peran/semua izin, empat kompatibilitas lulus. Data bisnis lama tetap, sisa Rp50.000/Rp125.000. Delapan profil tanpa ACTIVE/lima connector REVOKED, dua router/satu tugas baca gagal/satu pengamatan lama tanpa data perangkat. Tidak ada operasi router. Bukti API lengkap pada REPORT; cadangan pra-migrasi tersedia tetapi pemulihan belum diuji.
