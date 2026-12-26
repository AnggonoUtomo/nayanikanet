# Kompatibilitas RouterOS 6/7

## Penerimaan tambahan VS-022 - kesesuaian adapter, 26 Desember 2026

VS-022 **COMPLETE/ACCEPTED_WITH_EXCEPTION**; [laporan](../../tasks/plans/TASK-NN-022/REPORT.md) dan check-report lulus. Kode adapter produksi dan binary Linux terbaru diuji pada CHR 6.49.24 long-term serta 7.25.3 melalui jaringan privat lab. Pemeriksaan sumber tepat, penolakan sumber/nama TLS/CA salah dan data yang setara lulus; masing-masing satu akun/sesi. Lima proyeksi konfigurasi per router tetap sama.

Pengujian ini memperbaiki kolom nama sertifikat yang tidak dikembalikan CHR6 serta baris sambungan dinamis API RouterOS 7. TLS tetap diverifikasi sebelum pemeriksaan sumber; tidak menambah hak akun. [Matriks kesesuaian](DIRECT_API_SSL_COMPATIBILITY.md) memisahkan bukti adapter, fixture aplikasi dan syarat endpoint nyata.

Endpoint publik **DEFERRED_BY_USER/NOT_VERIFIED** karena belum tersedia. Ini bukan pembuktian jalur publik lengkap, model fisik/MIPS, operasi VS-023 atau produksi. Router tetap LIMITED, gateway Ubuntu LAB_ONLY. Setelah reboot, konfigurasi gateway lab dipulihkan manual; persistensi boot belum lulus. Catatan berikut adalah riwayat sebelumnya.

## Bukti terbaru - dua CHR dan sesi PPPoE hidup, 26 Desember 2026

[TASK-NN-LAB-004](../../tasks/plans/TASK-NN-LAB-004/REPORT.md) **PASS/VIRTUAL_LAB_VERIFIED**. Pengguna membuka kembali pengujian yang ditunda khusus pada dua CHR resmi VirtualBox. Ini menggantikan status ditunda/belum diverifikasi **untuk lab virtual berikut**, bukan bukti MIPS atau sesi pelanggan fisik.

| Sasaran virtual | Jalur dan versi pembaca | Hasil aktual |
|---|---|---|
| CHR/x86_64, 6.49.24 long-term | SSTP + API-SSL, native-read/1, build privat dengan System ID CHR | TLS/akun read,api COMPLETED; empat profil, satu akun dan satu sesi aktif; Laravel mengamati 1→0→1 setelah klien uji putus/sambung. |
| CHR VirtualBox/x86_64, 7.25.3 | SSTP + API-SSL, build privat yang sama | COMPLETED; empat profil, satu akun dan satu sesi aktif; sesi tetap aktif saat sesi operator lain diputus. |

Kedua tunnel hidup bersamaan melalui salinan gateway Ubuntu. API antarpeer ditolak dua arah pada target yang terbukti hidup; paket SYN teramati di gateway. Dua belas penolakan operator/profil/peer/CA/nama/sidik salah tanpa data. Lima proyeksi konfigurasi per CHR tetap sama pada batch pembacaan/probe. Tangkapan layar konsol asli ada pada laporan.

Status dukungan tetap **LIMITED**. Sesi PPPoE fisik tetap NOT_VERIFIED; pengaktifan/penonaktifan akun server serta pengakhiran sesi oleh aplikasi belum diuji, mengikuti VS-023. Local Connector publik 0.4.1 tidak diganti; hasil CHR memakai pembaca server privat. Ubuntu 12.04 tetap LAB_ONLY; belum ada uji beban, boot daemon salinan baru, MIPS, kabel/OLT/ONT atau penerimaan produksi. VS-022 belum disetujui. Bagian berikut adalah riwayat sebelum uji virtual ini.

## Integrasi aplikasi 26 Desember 2026

VS-021 COMPLETE pada cakupan aplikasi dan satu RouterOS 7.25.3 lab, ACCEPTED_WITH_EXCEPTION; [laporan](../../tasks/plans/TASK-NN-021/REPORT.md) PASS/check-report lulus. Kemajuan 22/25. Penyiapan, verifikasi, antrean database dan pembacaan tersedia. Router tetap LIMITED, gateway Ubuntu LAB_ONLY; ROS6 melalui tunnel dan isolasi dua router hidup DEFERRED_BY_USER/NOT_VERIFIED, sesi berisi data juga belum dibuktikan. SSTP belum final lintas versi. Paragraf sebelumnya di bawah dipertahankan sebagai riwayat.

Dukungan ditentukan berdasarkan bukti untuk versi tertentu, bukan seluruh keluarga versi.

Catat pada setiap baris pengujian: model/arsitektur, versi RouterOS yang tepat, mode koneksi, versi klien API asli, autentikasi/TLS, pembacaan profil/secret/aktif, pengaktifan/penonaktifan akun uji, pengakhiran sesi dengan target tepat, pembacaan ulang, hasil, dan keterbatasan.

Status: UNTESTED, SUPPORTED, LIMITED, UNREACHABLE, UNSUPPORTED.

## Secure Tunnel - 24 Desember 2026

Fokus VS-021 memakai satu RB951Ui-2HnD/mipsbe RouterOS 7.25.3 dan gateway Ubuntu. [Laporan gateway](../../tasks/plans/TASK-NN-021/GATEWAY_REVIEW_REPORT.md) mencatat pembacaan SSTP/API-SSL, sambung ulang, verifikasi sertifikat, boot Ubuntu serta penolakan tujuan yang tidak diizinkan. Ini bukti komponen lab; integrasi Laravel/UI belum selesai dan status dukungan tetap LIMITED.

Melalui [CHANGE_REQUEST VS-021](../../tasks/plans/TASK-NN-021/CHANGE_REQUEST.md), pengguna menunda uji Secure Tunnel RouterOS 6 dan isolasi dua router hidup: DEFERRED_BY_USER, hasil perangkat NOT_VERIFIED. Pekerjaan aplikasi dilanjutkan tanpa menunggu perangkat kedua. Bukti Local Connector RouterOS 6 di bawah tidak membuktikan Secure Tunnel RouterOS 6. Penundaan tidak menetapkan kompatibilitas lintas versi atau menutup VS-021.

## Keputusan penerimaan VS-019 - 22 Desember 2026

Pengguna menunda pengujian sesi PPPoE dan menerima kelanjutan proyek melalui [CHANGE_REQUEST VS-019](../../tasks/plans/TASK-NN-019/CHANGE_REQUEST.md). VS-019 COMPLETE/ACCEPTED_WITH_EXCEPTION. Bukti baca 6.49.24/7.25.3 tetap lulus; sesi nyata DEFERRED_BY_USER dan baris akun/sesi berisi data tetap NOT_VERIFIED. Status dukungan kedua versi tetap LIMITED. Bagian berikut mempertahankan keadaan sebelum pengecualian; jangan menafsirkannya sebagai hasil pengujian yang baru dijalankan.

## Keadaan terbaru - 22 Desember 2026

**Pembacaan nyata RouterOS 6.49.24 dan 7.25.3 lulus pada satu perangkat yang sama, dengan akun/sesi kosong; penerimaan penuh VS-019 tetap NOT_VERIFIED.** Rilis Windows connector 0.4.1/native-read/1 memakai Local Connector dan API-SSL 8729 terverifikasi. Akun efektif hanya read,api; tidak ada perintah perubahan router.

| Sasaran | Sumber versi/model | Hasil |
|---|---|---|
| RB951Ui-2HnD/mipsbe, RouterOS 6.49.24 long-term | Dibaca langsung melalui API, sesuai hasil Winbox pengguna | LIMITED: TLS 1.2, CA/nama/masa berlaku/sidik benar; login, pemeriksaan perangkat dan penemuan PPP COMPLETED; dua profil, nol akun/sesi |
| Router yang sama sebelum pembaruan, 6.42.3 stable | Winbox pengguna; tidak berhasil dibaca API | TLS handshake gagal; tidak login/perintah API pada versi ini |
| RB951Ui-2HnD/mipsbe yang sama, RouterOS 7.25.3 | Winbox dan pembacaan API sesudah upgrade | LIMITED: TLS terverifikasi/login read,api/inspect/discover COMPLETED satu percobaan; dua profil, nol akun/sesi |

Alur aplikasi nyata mencakup identitas connector baru, diagnostik bertanda tangan, verifikasi/aktivasi profil, lease/ack/hasil dan audit. Proyeksi profil/akun serta sidik sebelum/sesudah sama; 13 tabel bisnis identik. Owner menerima hasil perangkat tanpa daftar PPP/tombol permintaan, Admin Jaringan menerima dua profil. Pemeriksaan Query ini bukan sesi browser baru. Lihat [laporan lab](../../tasks/plans/TASK-NN-LAB-001/REPORT.md) dan [bukti aplikasi](../../tasks/plans/TASK-NN-LAB-001/evidence/cloud-read-20261222.json).

Akun/sesi kosong tidak membuktikan pembacaan baris PPPoE berisi data nyata. RouterOS 7.25.3 kini diuji setelah upgrade pada perangkat yang sama sesuai instruksi pengguna; hasil tidak membuktikan seluruh keluarga versi atau model lain. Pengaktifan/penonaktifan akun dan pengakhiran sesi tidak diuji pada VS-019. Status aplikasi tetap LIMITED, tanpa promosi otomatis menjadi SUPPORTED. Dua waktu selesai awal salah zona dan dipertahankan sebagai riwayat; tipe tanggal diperbaiki dan satu penemuan PPP berikutnya selesai dengan waktu yang benar.

[Laporan v7](../../tasks/plans/TASK-NN-LAB-003/REPORT.md) dan [bukti aplikasi v7](../../tasks/plans/TASK-NN-LAB-003/evidence/cloud-read-v7.json) membuktikan proyeksi sebelum/sesudah baca v7 serta 13 tabel bisnis tetap. Sidik perangkat dan proyeksi profil/akun v6-v7 sama pada data tersedia, bukan seluruh konfigurasi konversi. Jam router yang sempat salah sesudah upgrade diperbaiki pengguna; log sebelumnya tetap berwaktu keliru. Tidak ada penulisan PPP atau sesi browser baru.

Tes sintetis login lama 6.42.3 dan modern 6.43/6.49.18/7.18.2 pada [laporan perangkat lunak](../../tasks/plans/TASK-NN-CONN-001/REPORT.md) tetap terpisah; tidak ada klaim login lama berhasil pada perangkat nyata.

## Riwayat VS-019 — 19 Desember 2026

**Matriks perangkat nyata: NOT_VERIFIED. VS-019 belum lulus penerimaan penuh.** Tidak ada router laboratorium/produksi yang dihubungi pada tahap ini. Jangan mengubah baris berikut menjadi SUPPORTED berdasarkan pengujian sintetis.

| Perangkat nyata | Versi tepat | Jalur | Klien | Hasil |
|---|---|---|---|---|
| Lab RouterOS 6 belum tersedia | Belum diketahui | Local Connector / API-SSL | native-read/1 | NOT_RUN |
| Lab RouterOS 7 belum tersedia | Belum diketahui | Local Connector / API-SSL | native-read/1 | NOT_RUN |

Pengujian perangkat lunak terpisah memakai server TLS sintetis yang mengirim label versi 6.49.18 (long-term) dan 7.18.2 (stable), identitas/model/nomor seri buatan, pembacaan profil/secret/aktif, kata sandi tambahan yang harus dibuang, autentikasi/TLS salah dan respons rusak. Ini membuktikan parser/batas protokol, bukan model/izin/layanan perangkat tersebut. Windows 0.4.0 juga terbukti berkomunikasi dengan Laravel HTTPS aktual, memverifikasi jalur dari diagnostik dan melaporkan LOCAL_SECRET_UNAVAILABLE tanpa panggilan router.

Pada rilis 0.4.0, klien hanya mendukung login modern sejak 6.43 melalui TLS terverifikasi; batas login ini digantikan rilis 0.4.1 sesuai keputusan pengguna. Perangkat tanpa nomor seri yang dapat dibaca tetap IDENTITY_UNAVAILABLE; identitas alternatif CHR belum diadopsi. Hasil baca berhasil tetap LIMITED pada implementasi ini, tanpa jalur otomatis ke SUPPORTED. Status dukungan penuh memerlukan pekerjaan lanjutan berdasarkan hasil lab yang nyata dan disetujui.

Untuk melanjutkan penerimaan, sediakan dua perangkat lab yang diotorisasi dengan versi/model tepat, akun baca/API dan sertifikat CA tepercaya. Masukkan rahasia hanya pada connector lokal. Catat sebelum/sesudah serta daftar operasi baca yang benar-benar terjadi; jangan menjalankan uji pengaktifan/penonaktifan akun atau pengakhiran sesi pada VS-019. Bukti penulisan tetap tahap VS-023.

RouterOS 5 berada di luar cakupan aktif. REST v7 bukan adapter utama. Local Connector diuji pertama; tunnel/koneksi langsung wajib memiliki kontrak yang setara sebelum rilis.
