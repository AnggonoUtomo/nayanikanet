# WS-T10 — Laporan Penagihan

**Aktor:** Owner / Admin / Kasir  
**Bagian fitur:** VS-014  
**Kontrak:** CT-023

## Tujuan

Sisa tagihan, tunggakan, pembayaran, dan ekspor.

## Data Utama

- umur piutang
- sisa tagihan
- pembayaran
- periode

## Tindakan Utama

- penyaring
- ekspor

## Keadaan yang Wajib Ditampilkan

- mutakhir
- ekspor usang
- kosong

## Izin Akses

`tenant.reports.billing`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
