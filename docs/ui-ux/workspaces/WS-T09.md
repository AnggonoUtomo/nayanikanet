# WS-T09 — Pembayaran

**Aktor:** Owner / Kasir  
**Bagian fitur:** VS-013  
**Kontrak:** CT-021, CT-022

## Tujuan

Pembayaran manual dan kuitansi.

## Data Utama

- kuitansi
- tagihan
- metode
- nominal
- paid_at
- status

## Tindakan Utama

- catat
- pembatalan
- unduh kuitansi

## Keadaan yang Wajib Ditampilkan

- terkonfirmasi
- dibatalkan

## Izin Akses

`tenant.payments.*; tenant.receipts.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
