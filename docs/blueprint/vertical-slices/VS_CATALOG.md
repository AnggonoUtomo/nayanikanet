# Katalog Bagian Fitur

## Penerimaan aplikasi 27 Desember 2026

**25/25 VS aplikasi diterima. VS-024 COMPLETE/ACCEPTED_WITH_EXCEPTION; REPORT/check-report PASS.** Pengguna berwenang mewakili Owner/platform menjawab "Saya berwenang dan menerima bersyarat" atas hasil b372f0d dan tambahan penerimaan. Penanganan dependensi DEFERRED_BY_USER; audit tetap memiliki temuan.

Ini serah terima aplikasi/lab untuk pemasangan nyata terbatas, bukan hasil lulus penggunaan rutin di lokasi. Layanan server, startup/reboot, cadangan dan satu pelanggan uji diperiksa ketika dipasang. Gateway tambahan hanya untuk Secure Tunnel; endpoint publik untuk Direct API-SSL. Router LIMITED dan Ubuntu lama LAB_ONLY tetap berlaku. [Penerimaan dan batas](../../../tasks/plans/TASK-NN-024/OWNER_PLATFORM_ACCEPTANCE.md). Bagian berikut mencatat riwayat sebelum keputusan ini.

## Posisi terbaru 26 Desember 2026

**24/25 VS diterima.** VS-022 dan VS-023 COMPLETE/ACCEPTED_WITH_EXCEPTION; endpoint publik tetap NOT_VERIFIED. Dua CHR ROS6/ROS7 dan sesi virtual telah diuji. [REPORT VS-023](../../../tasks/plans/TASK-NN-023/REPORT.md) memisahkan bukti aplikasi/perangkat. VS-024 belum selesai; produksi TUNDA, router LIMITED dan gateway LAB_ONLY. Bagian berikut adalah riwayat.


## Penerimaan VS-022, 26 Desember 2026

VS-022 COMPLETE/ACCEPTED_WITH_EXCEPTION; [laporan](../../../tasks/plans/TASK-NN-022/REPORT.md) PASS/check-report lulus. Dua CHR lulus pemeriksaan kompatibilitas adapter produksi dan penolakan sumber/TLS salah tanpa perubahan konfigurasi router. Endpoint publik DEFERRED_BY_USER/NOT_VERIFIED karena belum tersedia, sesuai keputusan pengguna. Kemajuan diterima **23/25**; lanjut rencana dan persetujuan VS-023. VS-024 menunggu dependensi, router LIMITED dan Ubuntu LAB_ONLY. Bagian berikut merupakan riwayat sebelumnya.

## Integrasi aplikasi 26 Desember 2026

VS-021 COMPLETE pada cakupan aplikasi dan satu RouterOS 7.25.3 lab, ACCEPTED_WITH_EXCEPTION; [laporan](../../../tasks/plans/TASK-NN-021/REPORT.md) PASS/check-report lulus. Kemajuan 22/25. Penyiapan, verifikasi, antrean database dan pembacaan tersedia. Router tetap LIMITED, gateway Ubuntu LAB_ONLY; ROS6 melalui tunnel dan isolasi dua router hidup DEFERRED_BY_USER/NOT_VERIFIED, sesi berisi data juga belum dibuktikan. SSTP belum final lintas versi. Paragraf sebelumnya di bawah dipertahankan sebagai riwayat.

## Keputusan pengujian 24 Desember 2026

Pengguna menunda uji Secure Tunnel RouterOS 6 dan isolasi dua router hidup melalui [CHANGE_REQUEST VS-021](../../../tasks/plans/TASK-NN-021/CHANGE_REQUEST.md): DEFERRED_BY_USER, hasil perangkat NOT_VERIFIED. Fokus pada satu RouterOS 7.25.3 dan gateway Ubuntu; lanjutkan penyiapan/verifier pusat, jalur baca serta UI tanpa menunggu perangkat kedua. VS-021 tetap IN_PROGRESS, kemajuan 21/25 dan router LIMITED. Commit gateway 34ae0d5 sudah dipush; VS-022 belum dibuka.

## Riwayat pembaruan gateway 24 Desember 2026

24 Desember 2026: perbaikan gateway Ubuntu lulus. Accel-PPP 1.15.0 menggantikan SoftEther pada VM yang sama; rute publik `1.0.0.1/32` hilang dan pengelola PPP kini `10.203.21.1`. TLS 1.2/1.3 serta penolakan CA/nama salah, pembacaan RouterOS 7, 13 perbandingan router, satu boot Ubuntu dan isolasi tujuan lulus. Tidak ada image baru, perintah tulis/reboot MikroTik atau perubahan data aplikasi. [Laporan perbaikan](../../../tasks/plans/TASK-NN-021/GATEWAY_REVIEW_REPORT.md). VS-021 tetap IN_PROGRESS/21 dari 25; ROS6, dua peer hidup dan integrasi aplikasi belum selesai.

Bagian berikut adalah riwayat sebelum perbaikan gateway ini.

Pembaruan 24 Desember 2026: [TASK-NN-021](../../../tasks/plans/TASK-NN-021/REPORT.md) IN_PROGRESS, kemajuan tetap 21/25. Pembacaan RouterOS 7 melalui SSTP/API-SSL dan [profil khusus yang disetujui](../../../tasks/plans/TASK-NN-021/ROUTER_LAB_PROFILE_REPORT.md) lulus: satu sambung ulang tambahan tanpa pemicu manual, satu paket otomatis teramati serta 23 pemeriksaan. Cadangan terbaru diunduh/hash dicatat. Target ROS6, dua peer hidup, efek rute lawan semu dan integrasi/verifier/UI Laravel belum selesai. Dua profil PPP lama serta akun/sesi pelanggan tetap sama; tidak ada image baru, perubahan versi perangkat, push atau pembukaan VS-022. Dasar remote 3506ab4. Paragraf berikut adalah riwayat penutupan VS-020.

Pembaruan 23 Desember 2026: VS-020 COMPLETE, [laporan](../../../tasks/plans/TASK-NN-020/REPORT.md) PASS. Selesai 21/25. VS-019 tetap COMPLETE/ACCEPTED_WITH_EXCEPTION melalui [perubahan yang disetujui](../../../tasks/plans/TASK-NN-019/CHANGE_REQUEST.md); pengujian sesi nyata ditunda dan baris akun/sesi fisik berisi data belum diverifikasi. VS-021 belum dibuka. Pemetaan VS-020 hanya mengubah aplikasi, tanpa penulisan router.

Sepuluh fase produk pada cetak biru utama dipecah menjadi 24 bagian fitur atomik untuk Codex. Tambahan VS-025 untuk API Android pelanggan disetujui melalui TASK-NN-API-001; katalog kini berisi 25 bagian. VS-025 mandiri dari lab VS-019 yang ditunda pengguna dan tidak mengubah dependensi VS-020–024.

| VS | Judul | Fase | Dependensi |
|---|---|---|---|
| [VS-001](specifications/VS-001.md) | Sinkronisasi NusaCore dan verifikasi kondisi awal | Fase 0 | - |
| [VS-002](specifications/VS-002.md) | Pembuatan basis proyek turunan NusaNet dan panduan integrasi | Fase 0 | VS-001 |
| [VS-003](specifications/VS-003.md) | Persetujuan rancangan tampilan dan navigasi seluruh aplikasi | Fase 0 | VS-002 |
| [VS-004](specifications/VS-004.md) | Skema, pengaturan, dan konteks operator | Fase 1 | VS-002, VS-003 |
| [VS-005](specifications/VS-005.md) | Isolasi tenant dan pengujian penolakan akses tanpa izin | Fase 1 | VS-004 |
| [VS-006](specifications/VS-006.md) | Pendaftaran awal melalui platform dan aktivasi Owner | Fase 2 | VS-004, VS-005 |
| [VS-007](specifications/VS-007.md) | Keanggotaan tenant dan peran tetap | Fase 2 | VS-006 |
| [VS-008](specifications/VS-008.md) | Penyesuaian akses dukungan yang terkontrol | Fase 2 | VS-006, VS-007 |
| [VS-009](specifications/VS-009.md) | Tambah, baca, ubah, hapus pelanggan dan impor CSV | Fase 3 | VS-005, VS-007 |
| [VS-010](specifications/VS-010.md) | Lokasi layanan dan paket internet | Fase 3 | VS-009 |
| [VS-011](specifications/VS-011.md) | Siklus hidup layanan berlangganan | Fase 3 | VS-010 |
| [VS-012](specifications/VS-012.md) | Pengaturan penagihan dan tagihan bulanan | Fase 4 | VS-011 |
| [VS-013](specifications/VS-013.md) | Pembayaran manual dan kuitansi | Fase 4 | VS-012 |
| [VS-014](specifications/VS-014.md) | Laporan penagihan dan tampilan kelayakan pemulihan layanan | Fase 4 | VS-013 |
| [VS-015](specifications/VS-015.md) | Siklus hidup profil koneksi jaringan | Fase 5 | VS-007, VS-014 |
| [VS-016](specifications/VS-016.md) | Pemasangan Local Connector dan identitas instalasi | Fase 5 | VS-015 |
| [VS-017](specifications/VS-017.md) | Sinyal berkala, versi, dan kondisi connector | Fase 5 | VS-016 |
| [VS-018](specifications/VS-018.md) | Peminjaman tugas connector, pencegahan efek ganda, dan batas data rahasia | Fase 5 | VS-017 |
| [VS-019](specifications/VS-019.md) | Pendaftaran router dan penemuan data tanpa perubahan melalui connector | Fase 6 | VS-018 |
| [VS-020](specifications/VS-020.md) | Pencocokan PPPoE dan kepemilikan yang dikelola | Fase 6 | VS-019, VS-011 |
| [VS-021](specifications/VS-021.md) | Jalur koneksi alternatif Secure Tunnel | Fase 7 | VS-019, VS-020 |
| [VS-022](specifications/VS-022.md) | Alternatif Direct API-SSL dan perpindahan mode | Fase 7 | VS-019, VS-021 |
| [VS-023](specifications/VS-023.md) | Penghentian dan pemulihan layanan manual di seluruh jalur koneksi | Fase 8 | VS-020, VS-021, VS-022 |
| [VS-024](specifications/VS-024.md) | Laporan, pemulihan cadangan, penguatan keamanan, dan uji coba | Fase 9 | VS-001, VS-002, VS-003, VS-004, VS-005, VS-006, VS-007, VS-008, VS-009, VS-010, VS-011, VS-012, VS-013, VS-014, VS-015, VS-016, VS-017, VS-018, VS-019, VS-020, VS-021, VS-022, VS-023 |
| [VS-025](specifications/VS-025.md) | REST API Android pelanggan akhir | Tambahan disetujui | VS-009, VS-010, VS-011, VS-012, VS-013, VS-014 |
