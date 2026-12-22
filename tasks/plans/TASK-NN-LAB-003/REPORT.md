# Laporan - Peningkatan router lab ke RouterOS 7

Status: PASS
Task-ID: TASK-NN-LAB-003
VS: VS-019
Base-Commit: aeb54dd
Label: NUSANET-DOMAIN

## Hasil <!-- Result -->

22 Desember 2026: peningkatan satu RB951Ui-2HnD/mipsbe dari RouterOS 6.49.24 ke 7.25.3 berhasil. Pengguna mengunggah dua paket dan menjalankan reboot melalui Winbox; agen tidak mengendalikan Winbox atau menerima hak administrasi. Paket routeros dan wireless tepat 7.25.3 dikonfirmasi hasil Winbox. Sesudah koreksi jam, versi/model/arsitektur juga dibaca langsung melalui API. Akun integrasi tetap tepat read,api, CA/sertifikat dan pembatasan sumber dipertahankan; tidak ada reset atau RouterBOOT.

Cadangan baru keadaan v6 tersedia lokal sebelum unggah: .backup 49.170 byte serta ekspor hide-sensitive .rsc 11.128 byte. Keduanya tidak kosong dan checksum tercatat; kata sandi/enkripsi serta pemulihan tidak diuji secara independen. Routeros 11.405.905 byte dan wireless 1.384.593 byte diunduh dari HTTPS resmi; ukuran dan SHA-256 cocok metadata resmi model. Tidak mengklaim validasi tanda tangan NPK terpisah. Cadangan/paket/kredensial tetap privat dengan akses akun Windows pengguna/sandbox/SYSTEM.

Setelah pemasangan, pengguna melaporkan RAM sisa 78,4 MiB/128 MiB, penyimpanan sisa 108,3 MiB/128 MiB, bad-blocks nol serta layanan/sertifikat sesuai. Jam sempat terbaca 6 Desember 2026; penyebab belum dipastikan. Pengguna mengoreksi melalui System > Clock dan mengirim 22 Desember 2026 pukul 22.56.06 WIB, Asia/Jakarta. Waktu log pemasangan sebelum koreksi tetap dicatat sebagai waktu yang keliru, bukan tanggal pemasangan sebenarnya. Tidak ada reboot tambahan atau pengaturan NTP/cloud baru; ketahanan waktu sesudah reboot berikutnya belum diuji.

Satu log error/critical berisi login admin Winbox ditolak. MAC sumber cocok dengan Ethernet komputer ini berdasarkan pemeriksaan lokal baca saja; alamat disamarkan pada bukti publik. Ini bukan pesan kegagalan pemasangan. Penyebab penolakan/kata sandi tidak diverifikasi dan tidak dicoba ulang oleh agen.

## Pengujian <!-- Testing -->

- PLAN/APPROVAL dibekukan dan check-plan lulus sebelum persiapan. Pengguna secara eksplisit meminta perangkat yang sama dinaikkan ke v7 dan dipandu melalui Winbox.
- Pembanding sebelum peningkatan: 6.49.24/TLS/login read,api lulus, dua profil/nol akun/sesi. Bukti v6 tidak ditimpa.
- Sesudah koreksi jam, salinan fungsi baca produksi tanpa perubahan lulus pada 7.25.3: minimum TLS 1.2, CA/nama/masa berlaku terverifikasi, login, identitas/kemampuan dan PPP. Ini dipisahkan dari pengujian program rilis aktual melalui aplikasi.
- Rilis Windows connector 0.4.1/native-read/1 menggunakan identitas/CA/vault DPAPI lama. ROUTER_INSPECT 01maf7mvyajs9z7shsdn0q6avx dan PPP_DISCOVER 01maf7n146pd6xt4xyz4btm6vr SUCCEEDED/COMPLETED, masing-masing satu percobaan. Tugas terakhir dikonfirmasi 22.59.22 WIB, selesai 22.59.23 WIB. Hasil dan audit tersimpan.
- Proyeksi profil/akun dan sidik perangkat v7 sebelum/sesudah pembacaan sama. Proyeksi profil/akun serta sidik v6-v7 juga sama pada data yang tersedia. Perbandingan bukan seluruh konfigurasi yang dikonversi.
- Dua profil ditemukan, akun PPPoE nol dan sesi aktif nol. Tiga belas tabel bisnis sebelum/sesudah alur v7 tetap identik berdasarkan jumlah/hash baris.
- Query halaman asli untuk Admin Jaringan menerima dua profil/izin permintaan; Owner menerima hasil perangkat tanpa daftar PPP/tindakan permintaan. Tidak ada sesi browser baru atau klaim bukti browser historis sebagai pengujian baru.
- Perintah perubahan RouterOS oleh agen/connector nol. Pemasangan dan koreksi jam oleh pengguna dicatat terpisah dari uji baca. Tidak ada pemetaan MANAGED, perubahan tagihan/pembayaran, akun PPP uji atau daemon heartbeat.
- Sumber aplikasi/connector serta paket rilis tidak diubah. Bukti tes Go/PHP/build/UI sebelumnya tetap dipakai; tidak mengulang suite yang tidak terdampak. Pemeriksa rencana/laporan, tautan dokumen, hash persetujuan dan pemindaian rahasia dilakukan pada penutupan.

## Penerimaan <!-- Acceptance -->

PASS untuk peningkatan versi dan pembacaan nyata 7.25.3 pada satu RB951Ui-2HnD/mipsbe. Router berstatus LIMITED, profil ACTIVE; tidak dinaikkan otomatis ke SUPPORTED. Pengujian bergantian pada perangkat yang sama sesuai permintaan pengguna membuktikan versi tepat 6.49.24 dan 7.25.3 pada model ini saja.

Akun/sesi PPPoE kosong belum membuktikan baris akun/sesi nyata berisi data. VS-019 tetap IN_PROGRESS/NOT_VERIFIED untuk penerimaan lengkap, selesai 19/25 dan VS-020 belum dibuka. Pembuatan akun/sesi uji atau penulisan router memerlukan cakupan/otorisasi tersendiri; tugas ini tidak menambahnya. Tidak ada klaim pemulihan cadangan, Linux/layanan OS, model/versi lain atau ketahanan jam setelah reboot baru.

## Bukti <!-- Evidence -->

[Rencana](PLAN.md), [persetujuan](APPROVAL.md), [panduan](UPDATE_GUIDE.md), [paket](evidence/package-preparation.json), [cadangan/kesiapan unggah](evidence/pre-upload-files.json), [pembanding v6](evidence/native-before-v7.json), [unggahan](evidence/upload-user-confirmation.json), [hasil pemasangan](evidence/post-upgrade-user-confirmation.json), [koreksi jam](evidence/clock-corrected-user-confirmation.json), [baca v7 awal](evidence/native-v7-before-cloud.json), [baca v7 akhir](evidence/native-v7-after-cloud.json), [hasil aplikasi/props/perbandingan](evidence/cloud-read-v7.json), [integritas sumber/rahasia](evidence/closing-integrity.json), [pemeriksaan penutupan](evidence/closing-checks.txt), [penerimaan v6](../TASK-NN-LAB-001/REPORT.md), dan [matriks](../../../docs/network/ROUTEROS_COMPATIBILITY.md).

Pengamatan mentah v6/v7 tetap pada folder privat LAB-001/connector-state/native-preflight dengan nama terpisah. Pembantu cloud-v7.php, finalize-v7.php, cloud-v7-state.json, snapshot bisnis dan props mentah berada pada folder privat LAB-003. Bukti publik tidak memuat alamat, serial/MAC, nama akun PPP, kata sandi atau kunci privat.

## Serah terima <!-- Handoff -->

Cadangan/paket/unggah/reboot/koreksi jam serta pengujian aplikasi v7 selesai; jangan meminta ulang atau menjalankannya kembali tanpa perubahan relevan. Identitas lab lama dipertahankan: profil 01maesxze5s6ec1f744xrhst7d, connector 01MAESY1TH6CYDW7CMYHY76C0R dan router 01maet03exaemq7zpvyh23g4tr pada DEMO-NUSANET. Lima identitas yang telah REVOKED tetap. Tidak ada layanan heartbeat otomatis; sinyal akan menjadi usang setelah program berhenti dan bukan bukti router mati.

Berikutnya lengkapi pengujian akun/sesi PPPoE nyata sesuai persetujuan khusus sebelum menutup VS-019. Jangan membuka VS-020 atau mengubah status SUPPORTED berdasarkan hasil kosong. Jalankan connector sebagai akun Windows interaktif pemilik DPAPI; jangan membuat ulang identitas/kredensial atau memakai skrip lama skema 29. Aplikasi skema 30. Perubahan dokumen disimpan pada commit lokal setelah pemeriksaan; tidak ada izin push baru.
