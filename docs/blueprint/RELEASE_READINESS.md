# Kesiapan Rilis

## Pemeriksaan A — Cetak biru

PASS bila struktur, cakupan, ketertelusuran, dan kumpulan referensi tugas konsisten. Paket v1.2 menargetkan Pemeriksaan A PASS setelah validator dan pemeriksaan manual.

## Pemeriksaan B — Implementasi

Belum dijalankan. Memerlukan semua VS, pengujian, UI, panduan, audit, dan bukti regresi.

## Pemeriksaan C — Uji Coba/Produksi

Belum dijalankan. Memerlukan matriks RouterOS 6/7, pemulihan connector, validasi tunnel/koneksi langsung, isolasi tenant, uji pencadangan/pemulihan, pemeriksaan beban/keamanan, dan persetujuan hasil uji coba.

## Posisi 26 Desember 2026

22 dari 25 VS selesai, termasuk VS-019 dan VS-021 dengan pengecualian pengujian yang terdokumentasi. Integrasi Secure Tunnel satu RouterOS 7 lab lulus; gateway tetap LAB_ONLY dan router LIMITED. Pemeriksaan B belum dapat dinyatakan lulus menyeluruh: VS-022 Direct API-SSL/perpindahan mode, VS-023 operasi layanan manual serta VS-024 penerimaan produksi belum selesai. Pemeriksaan C tetap belum dijalankan; uji restore, beban, keamanan operasional dan keputusan uji coba masih diperlukan. Penundaan ROS6 melalui tunnel/dua router/sesi nyata bukan hasil lulus.

## Pemeriksaan ulang terbaru - 26 Desember 2026

**24/25 VS diterima**, setelah VS-022 dan VS-023 diterima dengan pengecualian endpoint publik yang belum tersedia. Penulisan/pemulihan satu akun tepat berhasil pada dua CHR, termasuk sesi PPPoE dan isolasi. Pengujian Linux, aplikasi, UI serta PDF tersedia pada [REPORT VS-023](../../tasks/plans/TASK-NN-023/REPORT.md). Status sebelumnya di atas adalah riwayat.

Pemeriksaan B belum lulus menyeluruh karena VS-024 belum selesai. Pemeriksaan C/produksi tetap **TUNDA**: restore penuh, beban, pemantauan, layanan boot/reboot, server/alamat tujuan, endpoint publik dan satu pelanggan fisik yang diotorisasi masih perlu penerimaan. Ubuntu lab bukan gateway produksi. [Matriks kesesuaian dan temuan](../network/PRODUCTION_COMPATIBILITY.md) menjadi acuan pemindahan virtual ke nyata; tidak ada jaminan seluruh pemasangan bebas kendala.
