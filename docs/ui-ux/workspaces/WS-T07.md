# WS-T07 — Tagihan

**Aktor:** Owner / Admin / Kasir  
**Bagian fitur:** VS-012  
**Kontrak:** CT-019, CT-020, CT-023

## Tujuan

Tagihan dan tunggakan.

## Data Utama

- nomor
- pelanggan
- periode
- jatuh tempo
- total
- sisa tagihan
- status

## Tindakan Utama

- buat
- terbitkan
- pembatalan
- detail
- ekspor

## Keadaan yang Wajib Ditampilkan

- draf
- belum dibayar
- sebagian
- lunas
- pembatalan
- penanda tunggakan

## Izin Akses

`tenant.invoices.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
