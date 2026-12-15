# WS-P04 — Koneksi Jaringan

**Aktor:** Super Admin  
**Bagian fitur:** VS-015  
**Kontrak:** CT-025

## Tujuan

Periksa, siapkan, verifikasi, dan aktifkan profil koneksi.

## Data Utama

- tenant
- mode
- status
- verifikasi terakhir
- jumlah router

## Tindakan Utama

- setujui/tolak
- penyiapan
- verifikasi
- nonaktifkan

## Keadaan yang Wajib Ditampilkan

- tertunda
- penyiapan
- pemasangan
- verifikasi
- aktif
- menurun
- terputus
- dinonaktifkan

## Izin Akses

`platform.network-connections.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
