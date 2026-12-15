# WS-P11 — Kondisi Sistem

**Aktor:** Super System / Super Admin  
**Bagian fitur:** VS-024  
**Kontrak:** CT-039

## Tujuan

Kondisi aplikasi, basis data, SSR, antrean, penjadwal, connector, jalur koneksi, router, dan cadangan.

## Data Utama

- komponen
- status
- observed_at
- rincian disamarkan

## Tindakan Utama

- muat ulang
- insiden
- konfirmasi penerimaan

## Keadaan yang Wajib Ditampilkan

- sehat
- menurun
- tidak dapat diakses
- usang
- tidak diketahui

## Izin Akses

`system.health.view`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
