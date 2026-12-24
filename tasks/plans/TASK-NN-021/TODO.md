# Daftar kerja - Secure Tunnel

Status: IN_PROGRESS
Task-ID: TASK-NN-021
VS: VS-021

PLAN telah disetujui; [APPROVAL](APPROVAL.md) dan check-plan cocok dengan hash yang dibekukan. Pengguna kemudian menyediakan VM dan meminta fokus Ubuntu. Gateway VM serta endpoint TLS/SSTP tersedia; penerimaan peer ROS6/7 dan alur aplikasi masih terbuka. Tugas dapat dipisah menjadi beberapa commit terarah tanpa membuka VS berikutnya.

| Urut | Pekerjaan | Syarat selesai dan pemeriksaan | Bergantung pada |
|---|---|---|---|
| 1 | Bekukan rencana dan catat persetujuan | APPROVAL eksplisit cocok hash PLAN; check-plan lulus. | Tinjauan pengguna |
| 2 | Penjajakan protokol/gateway | Lingkungan nyata tercatat; hasil ROS6/7, sertifikat, koneksi ulang dan isolasi tersimpan. Bila belum tersedia, catat kebutuhan tanpa klaim dukungan. | 1, lingkungan lab serta izin penerapan khusus |
| 3 | Pisahkan adapter baca dan buat pembaca server | Paket internal dipakai dua caller, hasil tetap, stdin aman, operasi hanya baca; tes Go terarah lulus. | 1; parameter hasil penjajakan sebelum pengaktifan |
| 4 | Tambah data penyiapan dan verifier | Kredensial terenkripsi; target/peer/revisi/sertifikat dan bukti gateway diperiksa; tes Laravel penyiapan/aktivasi lulus. | 1, keputusan 2 |
| 5 | Tambah gerbang dan jalur baca router tunnel | Migrasi aditif setelah cadangan, tanpa connector palsu; pembacaan/idempotensi/hasil usang/isolasi lulus. | 3, 4 |
| 6 | Lengkapi UI, akses, audit, contoh dan panduan | Alur pusat/operator/router bekerja, popup dan kontrol tersembunyi sesuai izin, tanpa rahasia; browser desktop/320 px serta build terkait lulus. | 4, 5 |
| 7 | Penerimaan lengkap dan penutupan | Bukti lab dan aplikasi dipisahkan, kriteria VS dipenuhi, REPORT/check-report lulus; status/serah terima dan commit lokal selesai. | 2-6 |

- [x] Persetujuan rencana tercatat; check-plan lulus.
- [x] Adapter bersama, pembaca stdin, kontrak dan build Windows/Linux; regresi terdampak lulus. Kredensial stdin tidak masuk hasil dan kredensial connector tetap lokal.
- [x] Gateway pada VM Ubuntu yang sudah ada, SSH berkunci, sertifikat dan endpoint SSTP; uji negatif nama/CA serta proses pembaca Linux nyata. Ini bukan penerimaan tunnel ROS6/7.
- [ ] Profil aktif hanya sesudah verifikasi nyata, pembacaan router tunnel sampai aplikasi bekerja.
- [ ] Bukti gateway/ROS6/ROS7, isolasi dan koneksi ulang tersedia.
- [ ] Laporan diterima tanpa mewarisi pengecualian pengujian lain secara diam-diam.

Saat sesi terputus, lanjutkan butir pertama yang belum selesai. Jangan mengulang bukti lulus yang masih berlaku; jangan menggantikan bukti jaringan dengan data contoh.

## Posisi pelaksanaan 24 Desember 2026

Butir 1 dan 3 selesai pada tingkat komponen. Butir 2 berjalan: gateway Ubuntu serta pembacaan RouterOS 7 melalui tunnel tersedia. [Profil khusus SSTP](ROUTER_LAB_PROFILE_REPORT.md) sudah disetujui, diterapkan dan lulus satu sambung ulang tambahan tanpa pemicu manual; 23 pemeriksaan serta satu paket on-up otomatis teramati. Target ROS6, dua peer hidup dan rute lawan semu SoftEther tetap terbuka. Butir 4-7 belum selesai. Dua profil PPP lama dan akun/sesi pelanggan tetap sama. Jangan meminta ulang persetujuan profil, mengulangi penerapan/pengujian lulus atau membuka VS berikutnya. Fokus Ubuntu; VM Windows tidak dilanjutkan.

## Perkembangan setelah perbaikan gateway

24 Desember 2026: perbaikan gateway Ubuntu lulus. Accel-PPP 1.15.0 menggantikan SoftEther pada VM yang sama; rute publik `1.0.0.1/32` hilang dan pengelola PPP kini `10.203.21.1`. TLS 1.2/1.3 serta penolakan CA/nama salah, pembacaan RouterOS 7, 13 perbandingan router, satu boot Ubuntu dan isolasi tujuan lulus. Tidak ada image baru, perintah tulis/reboot MikroTik atau perubahan data aplikasi. Lihat [laporan komponen](GATEWAY_REVIEW_REPORT.md).

- [x] Rute publik lawan semu diganti alamat PPP privat, startup baru dan satu boot Ubuntu lulus.
- [x] Pembaca Linux sesudah pergantian/boot dan isolasi tujuan lulus, sumber produk tidak berubah.
- [ ] Target RouterOS 6 terpisah dan dua peer hidup: pengguna mengonfirmasi belum ada perangkat kedua.
- [ ] Butir 4-7: penyiapan/verifier pusat, integrasi jalur baca, UI dan penerimaan akhir. Bagian aplikasi yang mandiri boleh dilanjutkan sesuai PLAN tanpa memalsukan hasil lab.
