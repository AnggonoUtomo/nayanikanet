# WS-T18 — Laporan dan Ekspor

**Aktor:** Peran tenant sesuai cakupan  
**Bagian fitur:** VS-024  
**Kontrak:** CT-037, CT-038

## Tujuan

Ekspor domain dan laporan operasional.

## Data Utama

- laporan
- penyaring
- status
- masa berlaku

## Tindakan Utama

- buat
- unduh

## Keadaan yang Wajib Ditampilkan

- dalam antrean
- siap
- kedaluwarsa
- gagal

## Izin Akses

`tenant.exports.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
