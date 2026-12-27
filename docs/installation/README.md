# Panduan instalasi lengkap NusaNet

Edisi: 27 Desember 2026. Panduan untuk pembaca awam ini berisi **85 halaman dan 78 bab**, dengan **9 tangkapan layar aplikasi, 8 diagram alur dan 12 ilustrasi isian**. Isinya mencakup satu/beberapa gateway, operasi per pelanggan, pemulihan dan penerimaan uji coba. Ada langkah bertahap, tanda berhasil, penanganan masalah serta lembar serah terima.

- [Baca HTML di browser](INSTALLATION_GUIDE.html). Buka berkas ini dengan Chrome/Edge; gambar sudah tertanam sehingga tidak memerlukan internet. Tautan sumber daring tetap memerlukan internet.
- [Unduh/buka PDF siap cetak](../../output/pdf/panduan-instalasi-lengkap-nusanet.pdf).
- [Sumber naskah yang dapat diperbarui](../../resources/content/installation-guide.mjs).
- [Laporan hasil dan batas pemeriksaan](../../tasks/plans/TASK-NN-DOC-004/REPORT.md).
- [Panduan gateway terperinci dan contoh JSON](../network/GATEWAY_MANAGEMENT.md).
- [Temuan/revisi gateway edisi terbaru](../../tasks/plans/TASK-NN-DOC-005/REPORT.md).
- [Hasil pembaruan operasi dan batas penerimaan VS-024](../../tasks/plans/TASK-NN-024/REPORT.md).
- [Contoh satu alur pelanggan untuk pembinaan awal](../training/LIFECYCLE_EXAMPLE.md): satu perintah pada salinan pelatihan, dari pendaftaran sampai penutupan, tanpa mengubah akun/hak akses atau perangkat. Panduan tambahan ini terpisah dari PDF instalasi edisi di atas.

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
| H | Status tunnel, daftar/kapasitas gateway, popup pusat, gateway lab, cadangan/pemulihan, operasi dan penerimaan uji coba | 63-83 |
| Acuan | Sumber resmi dan petunjuk pemeliharaan | 84-85 |

Bab gateway khusus: halaman **64** membedakan jumlah server/peer/pelanggan; **65** contoh registry tiga gateway; **66** dua peer dalam satu gateway; **67** kapasitas tiap server; **68** pemilihan popup; **69** penambahan/pemindahan; **70** membedakan VM lab asal dan salinan. Bab server/jaringan lainnya tetap pada urutan sebelumnya.

Untuk pemasangan lokal, baca A → B → D sampai H. Untuk VPS, baca A → C → D sampai H. Tidak perlu memasang kedua jenis server sekaligus. Contoh VPS memakai **Debian 13 amd64**; penyesuaian Ubuntu dijelaskan tanpa menganggap paket PHP bawaan selalu memenuhi syarat.

## Batas petunjuk

Pembaruan penerimaan setelah publikasi PDF: pengguna sudah menerima hasil aplikasi b372f0d secara bersyarat untuk pemasangan nyata terbatas. [Penerimaan Owner/platform](../../tasks/plans/TASK-NN-024/OWNER_PLATFORM_ACCEPTANCE.md) dan [tambahan yang disetujui](../../tasks/plans/TASK-NN-024/ACCEPTANCE_ADDENDUM.md) menjadi acuan status terbaru. Penanganan dependensi ditunda; pemeriksaan server/jalur/pelanggan uji dilaksanakan saat pemasangan sebelum penggunaan rutin. Gateway tambahan hanya diperlukan untuk Secure Tunnel.

Jalur Local Connector menggunakan **paket 0.5.x** dan API-SSL terverifikasi. Akun pembaca hanya memakai `read,api`; operasi henti/pulih satu pelanggan memerlukan akun tulis terpisah sesuai [panduan operasi jaringan](../network/NETWORK_JOBS_SETUP.md). Contoh jaringan mengikuti keterangan pengguna: modem ISP memberi DHCP kepada MikroTik, lalu OLT/ONT melayani pelanggan PPPoE. VLAN/IP serta isian modem adalah contoh yang harus dicocokkan dengan model dan jaringan sebenarnya.

Gambar aplikasi berasal dari dokumentasi data contoh yang sudah ada; bukan sesi pemasangan baru. Formulir MikroTik/modem merupakan ilustrasi yang dilabeli, bukan screenshot merek tertentu. Tidak ada kata sandi, token, kunci privat atau serial perangkat yang ditambahkan ke panduan.

VS-021, VS-022 dan VS-023 **COMPLETE/ACCEPTED_WITH_EXCEPTION** sesuai laporan masing-masing. Dua CHR 6.49.24/7.25.3 beserta sesi PPPoE berisi data dan operasi henti/pulih sudah diuji pada cakupan virtual. Endpoint Direct API-SSL publik **DEFERRED_BY_USER/NOT_VERIFIED**, router **LIMITED** dan Ubuntu 12.04 **LAB_ONLY**. VS-024 menyediakan laporan, ekspor, pengaman pemulihan serta catatan penerimaan; pengujian kapasitas/pemulihannya hanya pada data sintetis terisolasi. Hasil aplikasi VS-024 sudah diterima Owner/platform secara bersyarat. Server tujuan dan pelanggan fisik diperiksa saat pemasangan nyata sebelum penggunaan rutin. Revisi panduan tidak menjalankan ulang uji perangkat atau mengaktifkan konfigurasi contoh.

Penyusunan panduan tidak menjalankan setup, migrasi, layanan baru, perubahan VM atau konfigurasi perangkat pada lingkungan pengguna. Perintah adalah petunjuk pemasangan manual; contoh yang melibatkan hak administrasi harus diterapkan oleh penanggung jawab pada target yang benar.

## Memperbarui dan membuat ulang

1. Perbarui `resources/content/installation-guide.mjs`; enam bab gateway berasal dari `resources/content/gateway-guide.mjs` dan contoh JSON di `docs/network/examples`. Gunakan akhir baris LF sesuai `.gitattributes` sebelum merakit agar checksum tetap cocok setelah checkout pada Windows/Linux. Pertahankan perintah sebagai `String.raw` agar garis miring Windows, PHP dan shell tidak berubah. Ubah naskah sumber, bukan HTML/PDF hasil rakitan. Manifest mencatat hash sumber pendukung juga.
2. Gambar memakai aset data contoh yang sudah disetujui di `public/guides/manual`; diagram dan ilustrasi isian dirakit dari sumber naskah. Jangan mengganti dengan data pelanggan atau rahasia nyata.
3. Jalankan `node scripts/docs/build-installation-guide.mjs`. Skrip memakai Chrome terpasang dan profil khusus di `storage/framework/testing/installation-guide`, tanpa mengunduh dependensi. Tetapkan `GUIDE_CHROME` bila lokasi Chrome/Edge berbeda. Batas gambar, halaman, nomor isi, jangkar dan lebar cetak diperiksa sebelum PDF dibuat.
4. Pada Windows jalankan `powershell -NoProfile -File scripts/docs/render-installation-guide.ps1`. Perender PDF Windows memeriksa hash/jumlah halaman, merender semua halaman dan menyusun lembar kontak. Tinjau semua lembar kontak serta halaman rinci, terutama perintah, tabel dan formulir.
5. Periksa `output/pdf/installation-guide-manifest.json`. Isinya hash naskah/HTML/PDF/aset dan hasil pemeriksaan halaman. Jumlah halaman pada tabel di atas harus disesuaikan bila urutan berubah.

Dokumen ini terpisah dari [panduan pemakaian aplikasi per peran](../user-guides/README.md) dan [panduan lapangan jaringan 24 halaman](../network/README.md). Tujuh PDF penggunaan juga sudah diperbarui pada edisi 27 Desember 2026; masing-masing memakai sumber dan manifest sendiri.

## Pemeriksaan kesesuaian terbaru

Sebelum pemasangan nyata, baca [matriks kesesuaian virtual dan produksi](../network/PRODUCTION_COMPATIBILITY.md) serta [penyiapan operasi per pelanggan](../network/NETWORK_JOBS_SETUP.md). Gunakan paket connector 0.5.x untuk tugas tulis dan akun API terpisah. Dua CHR telah diuji, tetapi endpoint publik, modem pelanggan fisik dan penerimaan VS-024 tetap belum terbukti. Produksi belum dinyatakan siap.
