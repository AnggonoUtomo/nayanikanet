# Laporan - Pembaruan RouterOS 6 router lab

Status: PASS
Task-ID: TASK-NN-LAB-002
VS: VS-019
Base-Commit: 7754bcd

## Perkembangan 22 Desember 2026

Versi/model kini juga dikonfirmasi langsung melalui API pada TASK-NN-LAB-001: RB951Ui-2HnD/mipsbe/6.49.24 long-term. TLS/login akun baca dan penemuan PPP melalui aplikasi nyata lulus. Akun baca serta connector baru sudah dibuat; jangan mengulang penyiapan. Pengguna sudah mengirim log pemasangan: pukul 18:35:03, system,info installed routeros-mipsbe-6.49.24. Catatan akhir terpenuhi dan tugas pembaruan PASS; rincian hasil/log Winbox tetap USER_REPORTED. Baris log hanya memuat jam, tanggal mengikuti konteks jam router yang telah dikirim sebelumnya.

## Hasil <!-- Result -->

Pengguna secara eksplisit meminta pembaruan ke RouterOS 6.49.24. Status PLAN disesuaikan sebelum pembekuan; APPROVAL APPROVED mengikat hash dan check-plan lulus. Tidak perlu meminta ulang izin pembaruan. Model RB951Ui-2HnD/arsitektur mipsbe/versi awal 6.42.3 berasal dari hasil Winbox yang dikirim pengguna pada tugas lab sebelumnya.

Alat agen belum mengendalikan Winbox atau mempunyai akses administrasi router. Pengguna mengirim inventaris /system package print without-paging: bundel routeros-mipsbe beserta sepuluh paket komponen versi 6.42.3; ipv6 nonaktif. Pilihan paket adalah routeros-mipsbe-6.49.24.npk. Inventaris USER_REPORTED. Panduan dan folder cadangan privat tersedia. Sesudah pengguna menyatakan selesai, ekspor .rsc ditemukan lokal berukuran 10.115 byte dan checksum dicatat tanpa menampilkan isi. Pada pemeriksaan pertama cadangan biner belum ditemukan. Setelah pengguna melengkapi unduhan, .backup ditemukan lokal berukuran 49.443 byte bersama .rsc 10.115 byte; keduanya tidak kosong dan checksum dicatat tanpa mencetak isi. Pemeriksaan keberadaan/ukuran cadangan sebagai prasyarat unggah lulus; dekripsi, kata sandi dan pemulihan belum diuji. Pengguna kemudian mengirim hasil sesudah pemasangan/reboot: uptime 1m18s, RouterOS 6.49.24 long-term, semua sebelas paket 6.49.24 dan ipv6 tetap nonaktif. Jam 22 Desember 2026 pukul 18:36:29 WIB, model/arsitektur, layanan API-SSL/sertifikat dan pembatasan sumber sesuai. Versi/paket berasal dari hasil Winbox pengguna (USER_REPORTED_UPGRADE_SUCCEEDED), bukan API baca agen. Log pemasangan kemudian diterima dari pengguna: 18:35:03 system,info installed routeros-mipsbe-6.49.24. Tidak ada baris galat pada hasil penyaring yang dikirim; ini bukan pemeriksaan seluruh log.

Bundel resmi diunduh melalui HTTPS ke folder privat lokal, respons HTTP 200, ukuran 12.400.710 byte. SHA-256 lokal: 7b212bc29aad332f8a48216871dd3c80e65c143f669694ef5062284a88af06ea. Validasi sertifikat HTTPS memakai pengaturan bawaan tanpa pengecualian. Perbandingan checksum resmi dan validasi tanda tangan paket sebelum pemasangan belum dibuktikan; checksum lokal bukan bukti keaslian tersendiri. Pemasangan sasaran dibuktikan hasil versi/paket yang dikirim pengguna; agen tidak mengendalikan unggah/reboot Winbox.

## Pengujian <!-- Testing -->

check-plan lulus setelah persetujuan dicatat. Berkas paket dan folder backups/packages diabaikan Git. Unduhan dan SHA-256 lokal tercatat; checksum paket diperiksa kembali sebelum unggah dan tetap cocok. Cadangan biner .backup dan ekspor .rsc ada/tidak kosong, checksum tercatat. Paket diperiksa kembali pada kesiapan unggah dan cocok catatan unduhan. Pemulihan dan perlindungan kata sandi tidak diuji secara independen; jangan menyatakan cadangan sudah terbukti dapat dipulihkan. Tes perangkat lunak lama tidak diulang karena sumber connector tidak berubah. Setelah perubahan versi dikonfirmasi, satu pengujian TLS nyata diulang dengan probe/CA dan batas minimum yang sama. Hasil PASS: TLS 1.2, TLS_ECDHE_RSA_WITH_AES_128_GCM_SHA256, rantai CA/nama server/masa berlaku terverifikasi dan sidik server tepat sama dengan Winbox. Tidak ada login atau perintah API. Hasil baru disimpan terpisah dari kegagalan pada 6.42.3.

## Penerimaan <!-- Acceptance -->

Persetujuan pembaruan APPROVED. Inventaris awal serta versi/paket sesudah pemasangan USER_REPORTED_UPGRADE_SUCCEEDED; TLS sesudah pembaruan PASS. Cadangan LOCAL_BACKUP_FILES_PRESENT (.backup 49.443 byte dan .rsc 10.115 byte); prasyarat keberadaan lokal lulus, pemulihan belum diuji. Versi/paket/reboot USER_REPORTED; TLS terverifikasi langsung PASS. Catatan log pemasangan kini diterima dan cocok dengan versi/paket sasaran serta pembacaan API nyata pada TASK-NN-LAB-001. Tugas pembaruan PASS; tidak ada pengujian pemulihan cadangan atau klaim penerimaan semua versi RouterOS. VS-019 tetap IN_PROGRESS/NOT_VERIFIED, selesai 19/25; VS-020 belum dibuka.

## Bukti <!-- Evidence -->

[Rencana](PLAN.md), [persetujuan](APPROVAL.md) dan [panduan pembaruan](UPDATE_GUIDE.md), [inventaris](evidence/package-inventory-user-confirmation.json) dan [unduhan paket](evidence/package-download.json) serta [pemeriksaan cadangan awal](evidence/backup-local-check.json) serta [cadangan lokal lengkap](evidence/backup-ready-local-check.json), [hasil setelah pemasangan](evidence/post-upgrade-user-confirmation.json), serta [TLS setelah pembaruan](evidence/tls-after-upgrade-20261222.json), serta [log pemasangan pengguna](evidence/installation-log-user-confirmation.json). [Bukti awal router](../TASK-NN-LAB-001/evidence/resource-and-log-user-confirmation.json) serta [TLS sebelum pembaruan](../TASK-NN-LAB-001/evidence/tls-preflight-20261222.json) tetap berlaku sebagai pembanding, bukan bukti pembaruan berhasil.

## Serah terima <!-- Handoff -->

Pembaruan/paket sasaran dikonfirmasi pengguna dan TLS nyata lulus. Jangan mengulang unduhan, cadangan, reboot atau TLS tanpa alasan baru. Log pemasangan sudah diterima dan dicatat; laporan pembaruan ditutup PASS setelah pemeriksaan dokumen. TASK-NN-LAB-001 juga PASS: akun router sudah diimpor dan kredensial lokal pada vault DPAPI telah dipakai membaca perangkat nyata. Berikutnya lengkapi penerimaan VS-019 yang belum terbukti, bukan mengulang penyiapan. Tidak membuka VS-020 atau mengklaim penerimaan lengkap VS-019. Sumber connector tetap pada dasar 7754bcd; perbaikan waktu aplikasi dicatat pada TASK-NN-019. Hasil disimpan lokal, tanpa push.
