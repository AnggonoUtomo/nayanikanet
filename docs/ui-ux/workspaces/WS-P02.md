# WS-P02 — Operator

**Aktor:** Super Admin  
**Bagian fitur:** VS-006  
**Kontrak:** CT-009, CT-010

## Tujuan

Daftar dan pendaftaran awal tenant.

## Data Utama

- kode
- nama
- status
- Owner
- kesiapan

## Tindakan Utama

- buat
- penyaring
- buka detail

## Keadaan yang Wajib Ditampilkan

- memuat
- kosong
- tanpa hasil
- kesalahan

## Izin Akses

`platform.operators.view/create`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
