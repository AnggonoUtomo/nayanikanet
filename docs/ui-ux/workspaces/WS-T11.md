# WS-T11 — Koneksi Jaringan

**Aktor:** Owner / Admin Jaringan  
**Bagian fitur:** VS-015  
**Kontrak:** CT-024, CT-026

## Tujuan

Profil koneksi dan pemilihan mode.

## Data Utama

- nama
- mode
- status
- router
- verifikasi terakhir

## Tindakan Utama

- buat/ubah draf
- ajukan
- permintaan perpindahan mode

## Keadaan yang Wajib Ditampilkan

- draf
- tertunda
- penyiapan
- pemasangan
- verifikasi
- aktif
- menurun
- terputus
- dinonaktifkan

## Izin Akses

`tenant.network-connections.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
