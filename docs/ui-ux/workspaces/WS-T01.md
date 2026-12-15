# WS-T01 — Dasbor Tenant

**Aktor:** Semua peran tenant sesuai cakupan  
**Bagian fitur:** VS-014  
**Kontrak:** CT-037

## Tujuan

Ringkasan pelanggan, penagihan, pembayaran, koneksi, router, dan tugas tertunda.

## Data Utama

- pelanggan aktif
- sisa tagihan
- pembayaran
- koneksi
- router kondisi

## Tindakan Utama

- buka modul
- saring periode

## Keadaan yang Wajib Ditampilkan

- memuat
- kosong
- usang
- menurun

## Izin Akses

`tenant.dashboard.view`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
