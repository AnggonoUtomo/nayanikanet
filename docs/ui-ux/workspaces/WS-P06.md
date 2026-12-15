# WS-P06 — Pengguna Platform

**Aktor:** Super System / Super Admin  
**Bagian fitur:** VS-002  
**Kontrak:** CT-004

## Tujuan

Kelola pengguna internal pusat.

## Data Utama

- nama
- email
- peran
- status
- login terakhir

## Tindakan Utama

- buat/perbarui/nonaktifkan
- kirim ulang aktivasi

## Keadaan yang Wajib Ditampilkan

- aktif
- nonaktif
- belum terverifikasi
- dihapus

## Izin Akses

`system.users.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
