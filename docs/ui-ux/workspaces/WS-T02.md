# WS-T02 — Pelanggan

**Aktor:** Owner / Admin  
**Bagian fitur:** VS-009  
**Kontrak:** CT-014

## Tujuan

Daftar pelanggan.

## Data Utama

- nomor
- nama
- telepon
- layanan
- status

## Tindakan Utama

- buat
- ubah
- arsip
- impor

## Keadaan yang Wajib Ditampilkan

- memuat
- kosong
- tanpa hasil
- kesalahan

## Izin Akses

`tenant.customers.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
