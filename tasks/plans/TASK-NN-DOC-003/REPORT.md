# Laporan - Panduan konfigurasi MikroTik sampai modem pelanggan

Status: PASS
Task-ID: TASK-NN-DOC-003
VS: VS-020
Tanggal: 23 Desember 2026
Base-Commit: 3a100b4
Label: NUSANET-DOMAIN

## Hasil <!-- Result -->

Push yang diminta sebelum pekerjaan panduan telah berhasil: origin/main pada repositori privat mencapai 3a100b402efe0dc7d33d84d591d6c646516ab186. Tidak mengulang push setelah interupsi.

Tersedia satu [PDF panduan khusus](../../../output/pdf/panduan-konfigurasi-mikrotik-olt-pelanggan.pdf), 24 halaman A4 berbahasa Indonesia sederhana. [Naskah HTML](../../../docs/network/MIKROTIK_CUSTOMER_SETUP_GUIDE.html) memuat daftar isi bertaut dan nomor halaman, tiga ilustrasi vektor, tabel isian Winbox, urutan pemasangan, hasil yang diharapkan, pemecahan masalah serta lembar kerja tanpa kolom kata sandi.

Topologi mengikuti jawaban pengguna: modem ISP dengan DHCP → MikroTik → OLT → ONT/modem pelanggan beragam merek. Pilihan utama ONT melakukan PPPoE; pilihan tambahan ONT bridge menuju router terpisah. Dibahas jalur administrasi, cadangan/Safe Mode, pembagian port RB951Ui-2HnD, VLAN tagged/untagged, pemetaan layanan optik secara umum, pool/profil/akun PPPoE, NAT/DNS, firewall, FastTrack/antrean, LAN/Wi-Fi dan pencocokan NusaNet.

VLAN 100, alamat, nama akun/profil dan batas kecepatan diberi label contoh. Model OLT, teknologi PON dan VLAN aktual belum dikonfirmasi; tidak mengarang CLI vendor, ambang daya optik universal atau hasil pengujian. Dua belas rujukan resmi ditautkan pada halaman akhir. Diagram merupakan ilustrasi, bukan screenshot perangkat. Penyiapan optik dijelaskan sebagai pekerjaan manual administrator, tanpa menambahkan fitur OLT/ONT pada aplikasi.

## Pengujian terarah <!-- Testing -->

- Generator memeriksa 24 halaman unik, tujuan daftar isi, naskah tanpa aset/skrip eksternal dan pengukuran pada lebar cetak A4. [Hasil tata letak](evidence/layout.json): tidak ada luapan horizontal atau tinggi melewati area cetak 264 mm; tinggi terbesar 260,85 mm pada halaman firewall.
- Renderer Windows membuka PDF dan memverifikasi hash serta jumlah halaman. [Laporan halaman](evidence/pdf-pages.json): **24/24 halaman** berhasil dirender dan tidak kosong.
- Seluruh keluaran final ditinjau pada [lembar kontak 1-12](evidence/contact-001.png) dan [13-24](evidence/contact-013.png). Halaman rinci firewall, ONT, lembar kerja dan sumber juga diperiksa; [contoh rinci firewall](evidence/page-015.png). Teks, tabel, diagram, nomor halaman dan daftar isi terbaca tanpa tumpang tindih atau pemotongan.
- Sintaks generator JavaScript dan renderer PowerShell lulus. Gerbang rencana/laporan serta validasi tautan cetak biru diperiksa; hasil disimpan pada [gerbang dokumen](evidence/document-checks.txt).

Chrome semula gagal memulai GPU dalam sandbox. Eksekusi lokal yang terotorisasi memakai Chrome terpasang dan profil khusus workspace berhasil; tidak memasang dependensi atau mematikan sandbox/TLS. PDF dibuat ulang sekali setelah alamat sumber admin diperjelas, kemudian seluruh halaman final dirender ulang. Tes aplikasi, database dan router tidak dijalankan karena tidak ada perubahan pada bagian tersebut.

## Penerimaan <!-- Acceptance -->

Permintaan PDF khusus konfigurasi terpenuhi dan mengikuti topologi DHCP/OLT yang telah dikonfirmasi pengguna. Sumber dapat dibaca langsung di browser, PDF dapat dicetak dan dibuat ulang menggunakan [petunjuk pemeliharaan](../../../docs/network/README.md). Nomor daftar isi sesuai urutan 24 halaman PDF.

Tinjauan isi membedakan DHCP ISP, alamat sesi PPPoE dan DHCP rumah; menghindari ether1 menjadi LAN, mempertahankan akses admin ketika memisahkan ether3, serta menjelaskan keterbatasan port 100 Mbps dan PoE-out pasif. Firewall dijelaskan sebagai rancangan hasil akhir yang dipadankan dengan aturan lama; bukan skrip tempel/reset. Metode tag ONT/router dijelaskan sebagai pilihan yang harus konsisten. Tidak ada kredensial, private key, nomor seri pelanggan atau data pelanggan nyata pada naskah maupun gambar.

## Bukti <!-- Evidence -->

[Manifest publikasi](../../../output/pdf/network-setup-guide-manifest.json) memuat hash naskah, PDF, urutan halaman dan hasil pengukuran. PDF final berukuran 395.399 byte; SHA256:

```text
9463e9784d41b51e0547e60566a1ac863e88737bec7b69fbbc8b377ba18aa4ff
```

Skrip pembuat berada di `scripts/docs/build-network-setup-guide.mjs`; renderer di `scripts/docs/render-network-setup-guide.ps1`. Sumber sementara, profil Chrome dan PNG rinci berada pada direktori testing yang diabaikan Git. Hanya bukti terpilih tanpa data rahasia disertakan di tugas ini. Diff hanya mencakup dokumentasi, artefak publikasi, skrip publikasi dan catatan status. Panduan utama aplikasi/tujuh PDF lama, kode domain, database, konfigurasi perangkat dan folder nusacore tidak diubah.

## Serah terima <!-- Handoff -->

TASK-NN-DOC-003 selesai. Jumlah VS selesai tetap 21/25; VS-021 belum dibuka dan memerlukan rencana/persetujuan sendiri. Pengujian akun/sesi PPPoE fisik berisi data tetap DEFERRED_BY_USER/NOT_VERIFIED; VS-019 COMPLETE/ACCEPTED_WITH_EXCEPTION dan router nyata tetap LIMITED. Buku ini tidak mengklaim pemeriksaan lapangan baru.

Hasil panduan disimpan sebagai commit lokal setelah gerbang lulus. Otorisasi push sebelumnya telah dipenuhi sebelum penulisan panduan dan tidak dipakai untuk push baru. Jika model OLT, teknologi PON serta VLAN nyata sudah diketahui, perbarui bagian yang relevan pada naskah lalu buat/render ulang PDF; jangan menebak konfigurasi vendor.
