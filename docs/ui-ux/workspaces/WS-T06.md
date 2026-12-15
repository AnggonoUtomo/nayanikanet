# WS-T06 — Langganan

**Aktor:** Owner / Admin; Admin Jaringan hanya baca  
**Bagian fitur:** VS-011  
**Kontrak:** CT-018

## Tujuan

Layanan dan siklus hidup bisnis.

## Data Utama

- pelanggan
- lokasi
- paket
- status
- awal penagihan
- pemetaan

## Tindakan Utama

- buat
- aktifkan
- penghentian layanan bisnis
- akhiri

## Keadaan yang Wajib Ditampilkan

- tertunda
- aktif
- dihentikan sementara
- diakhiri

## Izin Akses

`tenant.subscriptions.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
