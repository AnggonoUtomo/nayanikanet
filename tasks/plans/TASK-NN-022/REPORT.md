# Laporan akhir - Direct API-SSL dan perpindahan mode

Status: PASS
Task-ID: TASK-NN-022
VS: VS-022
Label: NUSANET-DOMAIN
Tanggal: 26 Desember 2026
Penerimaan: ACCEPTED_WITH_EXCEPTION

## Hasil aplikasi <!-- Result -->

Aplikasi menyediakan penyiapan Direct API-SSL terenkripsi melalui popup pusat, target/program tepercaya, pembacaan DNS/IP publik yang dipatok, TLS wajib dan pemeriksaan sumber layanan API-SSL. Verifikasi berjalan melalui antrean database tanpa rahasia pada payload pekerjaan. Pendaftaran dan pembacaan memakai transport langsung tanpa connector palsu.

Owner/Admin Jaringan dapat mengajukan perpindahan satu router. Tugas tujuan dibaca terpisah dan dibandingkan dengan sumber segar. Pusat meninjau identitas/data sebelum mengganti binding. ID/pemetaan router serta riwayat pekerjaan/pengamatan tetap. Keputusan lebih baru membatalkan permintaan lama. Pemulihan mengajukan jalur sebelumnya kembali dengan bukti dan persetujuan baru; profil lama tidak dinonaktifkan otomatis.

Pada penerimaan tambahan ditemukan dua perbedaan respons RouterOS nyata yang tidak tercakup fixture awal: CHR6 dengan akun baca tidak mengirim nama sertifikat layanan; CHR7 mengirim definisi layanan beserta baris sambungan API dinamis. Adapter diperbaiki: bukti sertifikat tetap berasal dari TLS yang diverifikasi sebelum membaca layanan; nilai sertifikat kosong/none yang dikirim eksplisit tetap ditolak. Hanya baris dynamic=true/yes yang diabaikan sebagai sambungan; wajib tepat satu definisi statis, sumber sesuai, port benar dan layanan aktif. Penanda tidak dikenal atau definisi statis ganda ditolak.

Tidak ada penulisan PPP pelanggan atau perubahan pembayaran. Perubahan source terbatas pada adapter dan pengujiannya; tidak ada perubahan Laravel/UI/skema tambahan pada penerimaan ini.

## Pengujian dan perbandingan virtual <!-- Testing -->

- Bukti aplikasi yang masih berlaku dipakai kembali: **44/44 tes domain, 414 assertion**, tujuh skenario aktivasi profil, lima skenario panduan dengan pengulangan hanya yang terdampak, **18 pemeriksaan browser**, TypeScript/build klien/SSR serta publikasi panduan. Kode PHP/UI tidak berubah pada perbaikan adapter ini; tidak mengulang suite tersebut tanpa alasan.
- Tes regresi dua ketidakcocokan dibuat dan terbukti gagal sebelum perbaikan. Setelah perbaikan, paket routeros/routerreader dan go vet lulus. Regresi paket Local Connector juga lulus; pengetatan tambahan sertifikat kosong dan pemilahan baris dinamis diperiksa pada paket adapter/pembaca yang terdampak.
- **Dua CHR nyata VirtualBox** diuji dengan kode adapter produksi: **6.49.24 long-term** dan **7.25.3**, client native-read/1. Pembacaan sebelum/dengan pemeriksaan sumber menghasilkan identitas, profil dan akun yang sama serta masing-masing satu sesi aktif. Sumber tidak cocok, nama TLS salah dan CA tidak sah ditolak tanpa pengamatan. Akun tetap read,api, tanpa write/policy/sensitive.
- Binary pembaca produksi Linux hasil build terakhir juga dijalankan pada kedua CHR melalui transport privat lab: COMPLETED, sidik cocok, masing-masing satu akun/satu sesi. Hash binary **c996ea36158924947a8a07ef8b15cf5a3369dc15a7a3d9795bc023a2a7e771bb**. Hasil ini bukan jalur Direct API-SSL publik lengkap.
- Lima proyeksi konfigurasi per router dibandingkan sebelum/sesudah batch akhir: akun tanpa sandi, profil, API-SSL, firewall dan rute statis; **seluruhnya tetap sama**. Bukan hash seluruh disk dan bukan uji penulisan VS-023.
- VM lab sebelumnya mati. Ketika dinyalakan, gateway kembali menjalankan konfigurasi lama. Daemon dan aturan sempit LAB-004 dipulihkan pada salinan saja; hash aturan kembali sesuai bukti semula dan forwarding tetap nol. Persistensi boot otomatis **belum terbukti**; Ubuntu tetap LAB_ONLY.
- Hasil Windows/Linux dibangun terpisah secara privat. Paket unduhan Local Connector 0.4.1 dan binary historis LAB-004 tidak ditimpa. Build Windows bukan pengujian layanan Windows baru.
- Panduan 34 bab/15 gambar dan tujuh PDF terdahulu (276 halaman) tetap berlaku untuk alur UI yang tidak berubah. Tambahan [matriks kesesuaian](../../../docs/network/DIRECT_API_SSL_COMPATIBILITY.md) mencatat bukti dan syarat pemasangan nyata; PDF tidak dibuat ulang untuk mengubah catatan status penerimaan.

## Penerimaan dan pengecualian <!-- Acceptance -->

Pengguna menyatakan endpoint publik belum tersedia dan meminta pencatatan serta pengujian virtual yang sesuai pemasangan nyata. [CHANGE_REQUEST](CHANGE_REQUEST.md) mencatat keputusan eksplisit tersebut. **Uji endpoint publik DEFERRED_BY_USER; hasilnya tetap NOT_VERIFIED.** Jangan menyamakan alamat privat lab, pengujian adapter atau fixture perpindahan dengan bukti endpoint publik.

VS-022 diterima **COMPLETE/ACCEPTED_WITH_EXCEPTION** pada aplikasi dan kesesuaian virtual yang benar-benar diuji. Kesamaan kode/API/TLS dibuktikan dalam batas tersebut, bukan jaminan seluruh versi/model/jaringan produksi. Sebelum mode langsung digunakan di produksi, wajib uji DNS/IP publik, sumber keluar server, NAT/firewall, sertifikat/waktu, worker serta perpindahan dan pemulihan melalui endpoint sesungguhnya. Router tetap LIMITED dan Ubuntu lama LAB_ONLY; tidak ada klaim siap produksi.

Pemulihan perpindahan binding pada alur aplikasi lintas Local Connector, Direct API-SSL dan Secure Tunnel memakai bukti sintetis yang dinormalisasi. Pemulihan seluruh database tetap **belum diuji** dan menjadi VS-024. Tidak ada pelonggaran batas alamat publik atau TLS agar lab diterima.

## Bukti, panduan dan migrasi <!-- Evidence -->

- [Bukti virtual akhir](evidence/virtual-compatibility.json), [diagnosis awal](evidence/virtual-compatibility-diagnosis.json), [diagnosis baris dinamis](evidence/virtual-adapter-diagnostic.json), [pemulihan layanan lab](evidence/virtual-gateway-resumed.json) dan [ringkasan penerimaan](evidence/acceptance-final.json).
- [Tes domain](evidence/phpunit.json), [browser](evidence/browser-acceptance.json), screenshot serta [pemeriksaan perubahan](REVIEW.md). verification.json adalah catatan fase aplikasi sebelum penerimaan tambahan; acceptance-final.json adalah hasil akhir terkini.
- [Panduan penyiapan](../../../docs/network/DIRECT_API_SSL_SETUP.md), [kesesuaian virtual/nyata](../../../docs/network/DIRECT_API_SSL_COMPATIBILITY.md) dan [panduan pengguna](../../../docs/user-guides/USER_GUIDE.md).
- Migrasi 35-37 sebelumnya dipasang setelah cadangan terenkripsi dan pemeriksaan 44 tabel lama tetap sama; hash cadangan 9bf5ca33c789800efdf8c7109ecaad134c779b0b6bb125ab7fcd113841adeab1. Migrasi 38 didahului cadangan dan pemeriksaan 46 tabel lama; hash bb35c24386a001783b2a7897035d2816971129a74d819a5b5b990bb0a7b107e4. Ini bukan bukti restore.
- Kredensial, CA/kunci privat, registry, binary, arsip dan log mentah tetap privat. Konfigurasi kredensial sementara uji pada gateway dihapus setelah pembacaan. Tidak ada dependensi baru atau perubahan database/perangkat fisik pada penerimaan tambahan.

## Serah terima <!-- Handoff -->

Registry produksi bawaan tetap kosong dan tidak ada profil publik produksi yang diaktifkan. Ketiga VM salinan LAB-004 dibiarkan hidup; konfigurasi gateway lab dipulihkan manual dan belum persisten setelah reboot. Jangan menganggap gateway tersebut siap dipakai untuk produksi.

Setelah check-report lulus, siapkan rencana konkret VS-023 sesuai CT-034/035/036, catat persetujuan lalu implementasikan. Penulisan akun PPP memerlukan cakupan target lab/akses yang jelas; pengecualian endpoint publik tidak memberi hak tulis. Kemajuan diterima menjadi **23/25**. Buat commit penutupan lokal; push hasil baru belum diotorisasi.
