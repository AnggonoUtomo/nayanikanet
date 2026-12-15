# WS-P01 — Dasbor Platform

**Aktor:** Super System / Super Admin  
**Bagian fitur:** VS-024  
**Kontrak:** CT-037, CT-039

## Tujuan

Ringkasan operator, koneksi, connector, tugas, kondisi, cadangan.

## Data Utama

- status operator
- kondisi koneksi
- kondisi connector
- tugas gagal
- status pencadangan

## Tindakan Utama

- buka detail
- saring periode

## Keadaan yang Wajib Ditampilkan

- memuat
- kosong
- usang
- menurun
- kesalahan

## Izin Akses

`platform.dashboard.view`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
