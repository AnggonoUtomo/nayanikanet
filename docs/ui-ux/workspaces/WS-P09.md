# WS-P09 — Pencadangan dan Pemulihan

**Aktor:** Super System  
**Bagian fitur:** VS-024  
**Kontrak:** CT-008

## Tujuan

Riwayat cadangan, impor, integritas, dan pemulihan.

## Data Utama

- arsip
- ukuran
- status
- integritas
- pelaku

## Tindakan Utama

- buat
- unduh/impor
- pemulihan

## Keadaan yang Wajib Ditampilkan

- tertunda
- berjalan
- selesai
- gagal
- pemulihan perubahan

## Izin Akses

`system.backup.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
