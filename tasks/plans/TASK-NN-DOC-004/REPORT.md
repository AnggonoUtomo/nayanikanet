# Laporan - Panduan instalasi seluruh sistem

Status: PASS
Task-ID: TASK-NN-DOC-004
VS: VS-021
Tanggal: 24 Desember 2026
Base-Commit: edda442
Label: NUSANET-DOMAIN

## Hasil <!-- Result -->

Panduan instalasi lengkap tersedia dalam [PDF 74 halaman](../../../output/pdf/panduan-instalasi-lengkap-nusanet.pdf) dan [HTML mandiri](../../../docs/installation/INSTALLATION_GUIDE.html). Naskah memiliki 67 bab, 7 tangkapan layar aplikasi, 7 diagram alur serta 12 ilustrasi isian. Gambar tertanam pada HTML; membukanya tidak memerlukan layanan web atau internet. Tautan acuan daring tetap memerlukan internet.

[Petunjuk pembukaan dan pemeliharaan](../../../docs/installation/README.md) menjelaskan pilihan bacaan serta pembuatan ulang. Satu sumber naskah berada pada [installation-guide.mjs](../../../resources/content/installation-guide.mjs); HTML/PDF tidak diedit secara terpisah. Panduan pengguna per peran serta PDF jaringan lama dipertahankan.

Cakupan mencakup istilah dan topologi; Windows/Laragon; Linux/VPS Debian 13 dan penyesuaian Ubuntu; PHP 8.4, PostgreSQL, Node yang memenuhi syarat; akses repo privat; Laravel/HTTPS; pembuatan admin pertama sesuai Action; runtime/autostart; SMTP dan cadangan; operator/peran; paket serta pemasangan connector 0.4.1 Windows/Linux; diagnostik/aktivasi; pendaftaran/pembacaan router; MikroTik DHCP ISP, VLAN, PPPoE, NAT/firewall, sertifikat API-SSL dan akun baca; OLT/ONT berbagai merek, router/bridge dan Wi-Fi; pengaitan data usaha; pemeliharaan, masalah serta serah terima.

Langkah dilengkapi tanda berhasil, pemisahan terminal dan contoh isian yang harus diganti. Cara menyalin perintah dari HTML dijelaskan agar pembungkusan baris PDF tidak merusak perintah. Perintah tidak dijalankan pada server/perangkat pengguna saat membuat panduan.

## Pengujian terarah <!-- Testing -->

- Pembuat dokumen memeriksa ID halaman, sumber, gambar, jangkar, lebar serta tinggi cetak sebelum membuat PDF. [Tata letak final](evidence/layout.json): 74 halaman, tanpa luapan horizontal atau tinggi melebihi area yang ditetapkan. Nomor daftar isi dihitung dari urutan halaman, bukan diketik manual.
- Perender PDF Windows membuka hasil final, mencocokkan hash/jumlah halaman dan merender **74/74 halaman tidak kosong**. [Hasil per halaman](evidence/pages-report.json). Karena Poppler/pustaka PDF Python tidak tersedia, digunakan perender Windows yang sudah dipakai panduan proyek; tidak memasang dependensi baru.
- Seluruh lembar kontak ditinjau. Setelah penjelasan penyalinan perintah, SSH serta pemasangan Linux diperjelas, PDF final dibuat dan dirender ulang; halaman 6, 23 dan 38 ditinjau ulang. Empat lembar kontak lain identik dengan hasil yang sudah ditinjau. Contoh halaman rinci: [admin VPS](evidence/page-025.png), [layanan Windows](evidence/page-037.png), [sertifikat API](evidence/page-051.png) dan [modem pelanggan](evidence/page-055.png).
- Chrome DevTools memeriksa HTML pada desktop 1280 piksel dan perangkat 390 piksel: seluruh gambar termuat, tanpa jangkar hilang atau luapan horizontal. Sesudah perubahan naskah final, halaman dimuat ulang dan diperiksa kembali. Tidak ditemukan pesan konsol galat/peringatan. [Desktop](evidence/browser-desktop.json), [perangkat kecil](evidence/browser-mobile.json).
- Sintaks sumber/pembuat JavaScript dan perender PowerShell diperiksa. **15 blok perintah PowerShell** lulus parser tanpa pelaksanaan. Blok pembuatan administrator lulus `php -l`; blok Python masukan privat diperiksa sintaksnya. Ini pemeriksaan penulisan contoh, bukan bukti pemasangan layanan atau pengujian VPS nyata.
- Cocokkan kebutuhan/perintah dengan composer.json, package-lock.json, konfigurasi SSR/runtime, SetupCommand, CreateFirstAdministrator, DatabaseSeeder, ConnectorDownloads, skrip rilis dan unit connector aktual. Contoh produksi tidak memanggil setup interaktif atau mengganti APP_ENV untuk melewati penolakannya.
- [Pemeriksaan dokumen dan artefak](evidence/document-checks.json) mencatat gerbang rencana/laporan, struktur cetak biru, hash/tautan, sintaks, batas rahasia serta diff. Tes aplikasi, build aplikasi dan pengujian router yang tidak terdampak tidak diulang.

Chrome semula gagal memulai GPU dalam sandbox. Pembuatan PDF kemudian berhasil memakai Chrome terpasang dengan profil khusus workspace melalui eksekusi yang diotorisasi, tanpa menonaktifkan sandbox browser/TLS. Pengukuran awal menemukan daftar isi dan dua halaman terlalu tinggi; halaman tersebut diperbaiki sebelum penerbitan. Ekspor langsung berkas DevTools ditolak konfigurasi akar alat; hasil observasi dikembalikan oleh alat lalu dicatat melalui akses workspace yang sah.

## Penerimaan <!-- Acceptance -->

Permintaan dokumentasi terpenuhi: pembaca memilih lokal atau VPS, mengikuti pemasangan aplikasi serta connector, kemudian mengonfigurasi jaringan hingga CPE dan memahami hasil yang harus diperiksa. Gambar aplikasi berasal dari dokumentasi data contoh sebelumnya; ilustrasi isian/diagram diberi label dan tidak dianggap screenshot produsen atau bukti pengujian baru.

PASS hanya untuk **TASK-NN-DOC-004**. VS-021 tetap **IN_PROGRESS**, kemajuan **21/25**, router **LIMITED**; penyiapan/verifier pusat serta integrasi Laravel/UI masih perlu diselesaikan. Secure Tunnel dijelaskan sebagai komponen lab yang belum menyelesaikan alur aplikasi. Direct API-SSL VS-022 serta penghentian/pemulihan VS-023 belum diterapkan melalui tugas ini.

Uji tunnel RouterOS 6 dan isolasi dua router tetap DEFERRED_BY_USER/NOT_VERIFIED sesuai keputusan pengguna. Pengujian sesi PPPoE berisi data yang ditunda juga tidak dijalankan atau dinyatakan lulus. Tidak ada instalasi OS, migrasi, perubahan database/akun/hak aplikasi, konfigurasi router/OLT/ONT/VM, dependensi atau perubahan sumber nusacore.

## Bukti <!-- Evidence -->

- [Manifest sumber, aset, HTML dan PDF](../../../output/pdf/installation-guide-manifest.json).
- [Tata letak](evidence/layout.json), [halaman PDF](evidence/pages-report.json), [sintaks PowerShell](evidence/powershell-syntax.json), [gerbang dan integritas](evidence/document-checks.json).
- Lembar kontak: [1-12](evidence/contact-001.png), [13-24](evidence/contact-013.png), [25-36](evidence/contact-025.png), [37-48](evidence/contact-037.png), [49-60](evidence/contact-049.png), [61-72](evidence/contact-061.png), [73-74](evidence/contact-073.png).
- [Tinjauan mutu dan batas bukti](evidence/review.md). Semua acuan daring terdapat pada dua halaman akhir panduan; sumber teknis utama adalah kode aktual dan dokumentasi resmi.

## Serah terima <!-- Handoff -->

Tautan pembukaan tersedia di README utama, indeks cetak biru, petunjuk penerapan serta indeks panduan pengguna. Naskah dan skrip publikasi berada di repositori; PNG rinci serta profil Chrome sementara berada di storage/framework/testing/installation-guide yang tidak masuk Git. Manifest menyimpan hash hasil final.

Dokumentasi disimpan melalui commit lokal setelah pemeriksaan; belum ada otorisasi push baru. Lanjutkan pengembangan VS-021 dari NEXT_TASK: penyiapan/verifier pusat, transport baca dan UI menggunakan RouterOS 7/Ubuntu yang tersedia, tanpa menunggu pengujian perangkat yang ditunda. Pekerjaan dokumentasi ini tidak mengubah PLAN VS-021 yang dibekukan.
