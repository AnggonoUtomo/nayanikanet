# Panduan instalasi lengkap NusaNet

Edisi: 26 Desember 2026. Panduan untuk pembaca awam ini berisi **82 halaman dan 75 bab**, dengan **8 tangkapan layar aplikasi, 8 diagram alur dan 12 ilustrasi isian**. Revisi ini memperjelas satu/beberapa gateway, menambahkan enam bab pengaturan dan memperbarui status Secure Tunnel. Ada langkah bertahap, tanda berhasil, penanganan masalah serta lembar serah terima.

- [Baca HTML di browser](INSTALLATION_GUIDE.html). Buka berkas ini dengan Chrome/Edge; gambar sudah tertanam sehingga tidak memerlukan internet. Tautan sumber daring tetap memerlukan internet.
- [Unduh/buka PDF siap cetak](../../output/pdf/panduan-instalasi-lengkap-nusanet.pdf).
- [Sumber naskah yang dapat diperbarui](../../resources/content/installation-guide.mjs).
- [Laporan hasil dan batas pemeriksaan](../../tasks/plans/TASK-NN-DOC-004/REPORT.md).
- [Panduan gateway terperinci dan contoh JSON](../network/GATEWAY_MANAGEMENT.md).
- [Temuan/revisi gateway edisi terbaru](../../tasks/plans/TASK-NN-DOC-005/REPORT.md).

## Pilih jalur yang dibutuhkan

| Bagian | Isi | Halaman PDF |
|---|---|---|
| A | Cara membaca, istilah, topologi, kebutuhan dan lembar alamat | 6-10 |
| B | Windows/Laragon, PostgreSQL, kode privat, Laravel, HTTPS dan layanan latar | 11-18 |
| C | Linux/VPS, SSH, paket PHP, Node, database, akun pertama, Nginx, HTTPS dan systemd | 19-29 |
| D | Email/pencadangan, operator/peran, profil, paket connector, Windows/Linux, diagnostik dan pendaftaran router | 30-41 |
| E | Cadangan dan port MikroTik, DHCP ISP, VLAN, PPPoE, NAT, firewall, sertifikat dan akun baca API | 42-52 |
| F | OLT, tag VLAN, ONT/router pelanggan, mode bridge serta LAN/Wi-Fi | 53-58 |
| G | Pemeriksaan satu pelanggan, data usaha, pemetaan PPPoE dan penagihan | 59-62 |
| H | Status tunnel, daftar/kapasitas gateway, popup pusat, gateway lab, cadangan/pemulihan dan serah terima | 63-80 |
| Acuan | Sumber resmi dan petunjuk pemeliharaan | 81-82 |

Bab gateway khusus: halaman **64** membedakan jumlah server/peer/pelanggan; **65** contoh registry tiga gateway; **66** dua peer dalam satu gateway; **67** kapasitas tiap server; **68** pemilihan popup; **69** penambahan/pemindahan; **70** membedakan VM lab asal dan salinan. Bab server/jaringan lainnya tetap pada urutan sebelumnya.

Untuk pemasangan lokal, baca A → B → D sampai H. Untuk VPS, baca A → C → D sampai H. Tidak perlu memasang kedua jenis server sekaligus. Contoh VPS memakai **Debian 13 amd64**; penyesuaian Ubuntu dijelaskan tanpa menganggap paket PHP bawaan selalu memenuhi syarat.

## Batas petunjuk

Jalur utama aplikasi menggunakan **Local Connector 0.4.1**, API-SSL terverifikasi dan akun RouterOS hanya `read,api`. Contoh jaringan mengikuti keterangan pengguna: modem ISP memberi DHCP kepada MikroTik, lalu OLT/ONT melayani pelanggan PPPoE. VLAN/IP serta isian modem adalah contoh yang harus dicocokkan dengan model dan jaringan sebenarnya.

Gambar aplikasi berasal dari dokumentasi data contoh yang sudah ada; bukan sesi pemasangan baru. Formulir MikroTik/modem merupakan ilustrasi yang dilabeli, bukan screenshot merek tertentu. Tidak ada kata sandi, token, kunci privat atau serial perangkat yang ditambahkan ke panduan.

Secure Tunnel VS-021 **COMPLETE/ACCEPTED_WITH_EXCEPTION**, router **LIMITED**, dan VS-022 masih DRAFT/PENDING. Dua CHR 6.49.24/7.25.3 beserta sesi PPPoE berisi data sudah lulus pada satu gateway virtual. Sesi pelanggan fisik, beberapa server gateway hidup, kapasitas dan pemulihan produksi belum terbukti. Petunjuk Ubuntu 12.04 tetap LAB_ONLY. Revisi panduan tidak menjalankan ulang uji perangkat atau mengaktifkan konfigurasi contoh.

Penyusunan panduan tidak menjalankan setup, migrasi, layanan baru, perubahan VM atau konfigurasi perangkat pada lingkungan pengguna. Perintah adalah petunjuk pemasangan manual; contoh yang melibatkan hak administrasi harus diterapkan oleh penanggung jawab pada target yang benar.

## Memperbarui dan membuat ulang

1. Perbarui `resources/content/installation-guide.mjs`; enam bab gateway berasal dari `resources/content/gateway-guide.mjs` dan contoh JSON di `docs/network/examples`. Pertahankan perintah sebagai `String.raw` agar garis miring Windows, PHP dan shell tidak berubah. Ubah naskah sumber, bukan HTML/PDF hasil rakitan. Manifest mencatat hash sumber pendukung juga.
2. Gambar memakai aset data contoh yang sudah disetujui di `public/guides/manual`; diagram dan ilustrasi isian dirakit dari sumber naskah. Jangan mengganti dengan data pelanggan atau rahasia nyata.
3. Jalankan `node scripts/docs/build-installation-guide.mjs`. Skrip memakai Chrome terpasang dan profil khusus di `storage/framework/testing/installation-guide`, tanpa mengunduh dependensi. Tetapkan `GUIDE_CHROME` bila lokasi Chrome/Edge berbeda. Batas gambar, halaman, nomor isi, jangkar dan lebar cetak diperiksa sebelum PDF dibuat.
4. Pada Windows jalankan `powershell -NoProfile -File scripts/docs/render-installation-guide.ps1`. Perender PDF Windows memeriksa hash/jumlah halaman, merender semua halaman dan menyusun lembar kontak. Tinjau semua lembar kontak serta halaman rinci, terutama perintah, tabel dan formulir.
5. Periksa `output/pdf/installation-guide-manifest.json`. Isinya hash naskah/HTML/PDF/aset dan hasil pemeriksaan halaman. Jumlah halaman pada tabel di atas harus disesuaikan bila urutan berubah.

Dokumen ini terpisah dari [panduan pemakaian aplikasi per peran](../user-guides/README.md) dan [panduan lapangan jaringan 24 halaman](../network/README.md). Tidak mengubah sumber atau tujuh PDF panduan penggunaan sebelumnya.

## Pemeriksaan kesesuaian terbaru

Sebelum pemasangan nyata, baca [matriks kesesuaian virtual dan produksi](../network/PRODUCTION_COMPATIBILITY.md) serta [penyiapan operasi per pelanggan](../network/NETWORK_JOBS_SETUP.md). Gunakan paket connector 0.5.x untuk tugas tulis dan akun API terpisah. Dua CHR telah diuji, tetapi endpoint publik, modem pelanggan fisik dan penerimaan VS-024 tetap belum terbukti. Produksi belum dinyatakan siap.
