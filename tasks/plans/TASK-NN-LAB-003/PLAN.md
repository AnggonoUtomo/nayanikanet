# Rencana - Peningkatan router lab ke RouterOS 7

Status: APPROVED
Task-ID: TASK-NN-LAB-003
VS: VS-019
Base-Commit: aeb54dd
Label: NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Tingkatkan satu router lab RB951Ui-2HnD/mipsbe yang telah diuji pada RouterOS 6.49.24 ke RouterOS 7.25.3 stable, lalu baca ulang melalui connector yang sama. Pengguna meminta menggunakan perangkat yang sama dengan mengganti versi OS, mengetahui agen belum dapat mengendalikan unggah/reboot Winbox, dan memberikan instruksi eksplisit: "ok siap. pandu saya bro". Pengguna menjalankan langkah administrasi melalui Winbox; agen menyiapkan paket, memeriksa berkas serta menguji pembacaan. Tidak ada akses administrasi baru untuk agen.

## Dependensi <!-- Dependencies -->

- TASK-NN-LAB-001 dan TASK-NN-LAB-002 PASS; commit aeb54dd sudah dipush ke main. Bukti RouterOS 6 dipertahankan tanpa diubah menjadi bukti RouterOS 7.
- Model/arsitektur serta RAM/penyimpanan 128 MB sudah dibaca melalui API. Halaman resmi model pada 22 Desember 2026 menawarkan routeros-7.25.3-mipsbe.npk dan wireless-7.25.3-mipsbe.npk.
- Winbox tetap dapat diakses melalui Ethernet. Akun connector read,api tidak dipakai menulis router, mengeksekusi terminal bebas atau memperluas hak akses.
- Cadangan baru sesudah akun baca dibuat harus ada di komputer sebelum unggah/reboot. Cadangan TASK-NN-LAB-002 dibuat sebelum akun tersebut dan tidak menggantikan cadangan ini.
- Vault, CA dan state connector yang ada tetap dipakai dengan akun Windows interaktif pemilik DPAPI. Kata sandi cadangan dan router tidak diminta melalui chat.

## Perubahan terencana <!-- Planned Changes -->

1. Simpan cadangan biner baru berpassword melalui Files > Backup Winbox dengan nama nusanet-before-v7-20261222, tanpa memilih Don't Encrypt. Ekspor konfigurasi memakai sintaks RouterOS 6 /export hide-sensitive file=nusanet-before-v7-20261222. Unduh kedua berkas ke folder privat TASK-NN-LAB-003/backups. Periksa keberadaan/ukuran/checksum tanpa mencetak isi. Jangan menimpa berkas lama atau meminta ulang cadangan jika bukti yang sama sudah sah.
2. Unduh hanya paket routeros dan wireless 7.25.3 mipsbe dari HTTPS resmi MikroTik. Simpan ke folder privat packages; catat URL, ukuran, SHA-256 dan pembanding resmi bila tersedia. Jangan memakai paket ARM, SMIPS, MIPS-LE, wifi-qcom atau RouterBOOT. Hentikan bila target tidak tersedia/berbeda.
3. Sebelum unggah, periksa lagi keadaan perangkat dan file cadangan/paket. Gunakan pembacaan yang sah sebagai pembanding identitas, versi, profil/akun/sesi PPP, layanan/sertifikat, jam dan sumber akses. Pertahankan CA/akun baca serta koneksi Ethernet; jangan mengubah firewall/rute/PPP untuk memaksa upgrade.
4. Setelah cadangan serta paket lengkap, pandu pengguna mengunggah kedua NPK ke direktori utama Files. Pastikan transfer keduanya selesai, lalu pengguna menjalankan System > Reboot untuk pemasangan yang sudah diminta. RouterOS mengonversi konfigurasi v6 pada boot pertama v7. Tidak ada reset konfigurasi. Jangan mengulang reboot karena sambungan terputus selama pemasangan.
5. Sesudah router tersambung, baca resource/package/clock, log instalasi/galat, layanan API-SSL dan keberadaan sertifikat melalui Winbox. Pastikan routeros dan wireless tepat 7.25.3, model/arsitektur sama serta pengaturan integrasi tetap. Periksa perbedaan hasil konversi, termasuk IPv6 yang sebelumnya paketnya nonaktif; jangan mengklaim semua pengaturan otomatis identik. Jika hasil berbeda atau gagal, hentikan sebelum tindakan tambahan.
6. Setelah hasil perangkat benar, uji TLS minimum 1.2 dengan CA/nama/masa berlaku yang diverifikasi, login akun baca, pemeriksaan perangkat dan penemuan PPP melalui jalur aplikasi/connector yang sama. Perubahan versi membenarkan pengujian ini. Ambil pembanding sebelum/sesudah pembacaan v7, bukan menganggap konversi v6-v7 tidak mengubah format konfigurasi. Rahasia tetap lokal, tidak membuat pemetaan MANAGED atau operasi tulis PPP.
7. Catat versi tepat, hasil, keterbatasan dan bukti pada REPORT, matriks kompatibilitas serta status/serah terima. Satu perangkat diuji bergantian menggantikan kebutuhan praktis dua perangkat pada arahan lab sebelumnya sesuai permintaan pengguna; tidak membuktikan model atau versi lain. Akun/sesi kosong tetap bukan penerimaan baris PPP nyata berisi data. Jangan membuka VS-020 sebelum penerimaan VS-019 lengkap.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

- Rencana/persetujuan serta check-plan harus sah sebelum pelaksanaan.
- Cadangan biner dan ekspor baru tersedia lokal, tidak kosong, checksum dicatat; pemulihan belum diklaim diuji.
- Kedua paket sesuai versi/arsitektur dan berasal dari HTTPS resmi tanpa pengecualian TLS. Checksum lokal tidak disamakan dengan pembuktian tanda tangan paket.
- Versi/paket/model/jam serta layanan/sertifikat pascapemasangan dibuktikan hasil perangkat, bukan hanya nama NPK. Agen tidak mengklaim mengendalikan Winbox.
- TLS/login/pembacaan aplikasi nyata harus lulus untuk klaim baca v7. Bandingkan proyeksi PPP dan data bisnis; dokumentasikan batas kosong/ketidakpastian.
- Gunakan kembali tes Go/PHP/build/UI yang tidak berubah. Jika ada bug baru, uji dan perbaiki hanya bagian terdampak. Check-report menahan penutupan sebelum hasil nyata lengkap.

## Risiko dan pemulihan <!-- Risks -->

Peningkatan versi utama mengonversi konfigurasi dan memutus koneksi selama reboot. Paket wireless versi sama diperlukan agar konfigurasi Wi-Fi lama tetap tersedia. Kehilangan daya, paket salah atau kegagalan konversi dapat membuat perangkat sulit diakses; cadangan lokal dan Ethernet diperiksa dahulu. Jangan memutus daya, mereset, memperbarui RouterBOOT, melakukan Netinstall, menurunkan versi atau memulihkan cadangan otomatis bila gagal. Tindakan pemulihan dibahas berdasarkan hasil nyata dengan otorisasi tersendiri. Migrasi balik lalu naik lagi memiliki aturan konversi tersendiri; tidak dilakukan pada tugas ini.

Tidak ada pembuatan akun PPP uji, pengakhiran sesi, perubahan aplikasi/DB/dependensi, instalasi daemon, perangkat produksi atau otorisasi push baru. Langkah admin dijalankan pengguna; akun integrasi tetap baca saja.

## Acuan

- [Model dan paket resmi RB951Ui-2HnD](https://mikrotik.com/product/RB951Ui-2HnD).
- [Peningkatan ke v7](https://manual.mikrotik.com/docs/getting-started/upgrading-to-v7/): konversi, paket wireless bersama routeros, unggah manual dan reboot.
- [Cadangan MikroTik](https://manual.mikrotik.com/docs/getting-started/configuration-management/backup/): cadangan berpassword dan salinan di komputer. Sintaks ekspor pada tugas ini mengikuti RouterOS 6 yang sedang berjalan.
- [Penerimaan v6](../TASK-NN-LAB-001/REPORT.md), [pembaruan sebelumnya](../TASK-NN-LAB-002/REPORT.md) dan [matriks](../../../docs/network/ROUTEROS_COMPATIBILITY.md).
