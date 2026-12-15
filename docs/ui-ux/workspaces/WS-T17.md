# WS-T17 — Pengguna Tenant

**Aktor:** Owner / Admin terbatas  
**Bagian fitur:** VS-007  
**Kontrak:** CT-011

## Tujuan

Keanggotaan dan peran tenant tetap.

## Data Utama

- nama
- email
- peran
- status
- terverifikasi

## Tindakan Utama

- undang
- perubahan peran
- nonaktifkan

## Keadaan yang Wajib Ditampilkan

- menunggu aktivasi
- aktif
- nonaktif

## Izin Akses

`tenant.users.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
