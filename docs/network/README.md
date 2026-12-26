# Panduan jaringan

- [Panduan konfigurasi MikroTik, OLT dan modem pelanggan (PDF)](../../output/pdf/panduan-konfigurasi-mikrotik-olt-pelanggan.pdf): DHCP dari modem ISP, PPPoE pelanggan melalui jaringan optik, ONT mode router/bridge, LAN/Wi-Fi, pemeriksaan dan pemecahan masalah. Edisi 23 Desember 2026, 24 halaman. Nomor VLAN 100 dan alamat merupakan contoh; model OLT serta VLAN aktual belum dikonfirmasi.
- [Sumber panduan yang dapat diedit](MIKROTIK_CUSTOMER_SETUP_GUIDE.html). Buka di browser untuk membaca atau mengubah naskah ini sebelum membuat ulang PDF.
- [Arsitektur jaringan aplikasi](NETWORK_ARCHITECTURE.md), [keselamatan jaringan](NETWORK_SAFETY.md), [kompatibilitas RouterOS](ROUTEROS_COMPATIBILITY.md).

## Membuat dan memeriksa PDF

Jalankan dari root proyek pada Windows yang sudah mempunyai Chrome:

```powershell
node scripts/docs/build-network-setup-guide.mjs
powershell -NoProfile -ExecutionPolicy Bypass -File scripts/docs/render-network-setup-guide.ps1
```

Jika Chrome dipasang di lokasi lain, isi variabel lingkungan `GUIDE_CHROME` dengan jalur program yang benar. Tidak ada dependensi baru. Generator memeriksa tujuan daftar isi dan ukuran isi pada lebar cetak, lalu menghasilkan satu PDF serta [manifest hash](../../output/pdf/network-setup-guide-manifest.json). Renderer PDF Windows membuka, menghitung dan merender setiap halaman, memeriksa hash dan menyimpan lembar kontak serta laporan pada `storage/framework/testing/network-setup-guide`. Tinjau semua lembar kontak dan halaman rinci sebelum menerima perubahan.

Gambar dibuat sebagai ilustrasi vektor di naskah; bukan screenshot perangkat. Naskah sengaja tidak memuat skrip konfigurasi massal, kredensial, alamat pelanggan nyata atau CLI OLT yang ditebak. Buku ini mendokumentasikan penyiapan manual perangkat, tanpa menambah fitur OLT/ONT pada NusaNet atau mengubah perangkat saat pembuatan PDF.

Panduan utama aplikasi beserta tujuh PDF peran tetap memakai sumber terpisah `resources/content/user-guide.json`. Tugas ini tidak mengubahnya. Pengujian sesi PPPoE nyata tetap ditunda pengguna dan router nyata tetap LIMITED; daftar pemeriksaan pada buku ini bukan bukti pengujian perangkat sudah dilakukan.

## Gateway SSTP lab

[Penyiapan Secure Tunnel pada aplikasi](SECURE_TUNNEL_SETUP.md) menjelaskan registry pusat, target yang ditetapkan, pekerja antrean, popup akses terenkripsi, verifikasi dan pemulihan alur baca. Batas lab dan pengujian yang ditunda dicantumkan secara terpisah.

[Catatan pemeliharaan gateway Ubuntu](SSTP_LAB_GATEWAY.md) menjelaskan keadaan Accel-PPP yang sudah diuji, alamat privat, startup dan batas pemulihannya. Ini dokumentasi lab TASK-NN-021; bukan perluasan fitur OLT/ONT atau klaim penerimaan seluruh Secure Tunnel.
