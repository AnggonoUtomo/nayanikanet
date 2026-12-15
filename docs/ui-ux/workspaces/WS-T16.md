# WS-T16 — Pengaturan Operator

**Aktor:** Owner / Admin  
**Bagian fitur:** VS-004  
**Kontrak:** CT-013

## Tujuan

Profil, tanggal tagihan/penagihan, zona waktu, metode pembayaran, dan koneksi bawaan.

## Data Utama

- kelompok pengaturan
- nilai bertipe

## Tindakan Utama

- perbarui
- pratinjau tagihan

## Keadaan yang Wajib Ditampilkan

- valid
- tidak valid
- tersimpan

## Izin Akses

`tenant.settings.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
