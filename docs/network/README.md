# Panduan jaringan

- [Panduan satu/beberapa gateway](GATEWAY_MANAGEMENT.md): lokasi registry, contoh tiga server, kapasitas per layanan, pembatasan peer dan pemilihan pada popup. Edisi 26 Desember 2026.
- [Panduan instalasi lengkap/PDF 80 halaman](../installation/README.md): bab gateway pada halaman 64-70. Angka dua pada lab adalah batas tunnel satu layanan, bukan batas jumlah server gateway.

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

Panduan utama aplikasi beserta tujuh PDF peran tetap memakai sumber terpisah `resources/content/user-guide.json`. Revisi gateway ini tidak mengubah tujuh PDF tersebut atau PDF lapangan 24 halaman. Dua CHR dengan sesi PPPoE berisi data sudah lulus pada lab virtual; sesi pelanggan fisik tetap belum dibuktikan dan router LIMITED. Daftar pemeriksaan pada buku lapangan bukan bukti pengujian perangkat sudah dilakukan.

## Gateway SSTP lab

[Penyiapan Secure Tunnel pada aplikasi](SECURE_TUNNEL_SETUP.md) menjelaskan registry pusat, target yang ditetapkan, pekerja antrean, popup akses terenkripsi, verifikasi dan pemulihan alur baca. Bukti dua CHR virtual dipisahkan dari sesi pelanggan fisik dan beberapa gateway hidup yang belum dibuktikan.

[Catatan pemeliharaan gateway Ubuntu](SSTP_LAB_GATEWAY.md) menjelaskan keadaan Accel-PPP yang sudah diuji, alamat privat, startup dan batas pemulihannya. Ini dokumentasi lab TASK-NN-021; bukan perluasan fitur OLT/ONT atau klaim penerimaan seluruh Secure Tunnel.

## Akses langsung dan perpindahan koneksi

[Panduan Direct API-SSL dan perpindahan](DIRECT_API_SSL_SETUP.md) menjelaskan registry privat, akun baca terenkripsi, verifikasi DNS/TLS/sumber, antrean dan popup perpindahan satu router. Endpoint publik nyata masih NOT_VERIFIED; ketersediaan aplikasi bukan penerimaan produksi. Panduan utama dan tujuh PDF diperbarui melalui TASK-NN-022 dengan dua bab/screenshot tambahan; buku instalasi 80 halaman dan buku lapangan 24 halaman tidak ditulis ulang pada tugas ini.

Lihat [kesesuaian uji virtual dengan pemasangan Direct API-SSL nyata](DIRECT_API_SSL_COMPATIBILITY.md) untuk bukti adapter dua CHR serta pemeriksaan publik/produksi yang masih wajib.

## Pemeriksaan kesesuaian terbaru

Sebelum pemasangan nyata, baca [matriks kesesuaian virtual dan produksi](PRODUCTION_COMPATIBILITY.md) serta [penyiapan operasi per pelanggan](NETWORK_JOBS_SETUP.md). Gunakan paket connector 0.5.x untuk tugas tulis dan akun API terpisah. Dua CHR telah diuji, tetapi endpoint publik, modem pelanggan fisik dan penerimaan VS-024 tetap belum terbukti. Produksi belum dinyatakan siap.
