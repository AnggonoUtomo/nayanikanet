# WS-P10 — Catatan Audit dan Login

**Aktor:** Super System / Super Admin dibatasi sesuai konteks  
**Bagian fitur:** VS-002  
**Kontrak:** CT-002, CT-006

## Tujuan

Audit pelaku asli/efektif dan peristiwa login.

## Data Utama

- pelaku
- pelaku efektif
- operator
- peristiwa
- waktu
- hasil

## Tindakan Utama

- penyaring
- detail
- ekspor sesuai cakupan

## Keadaan yang Wajib Ditampilkan

- memuat
- tanpa hasil
- disamarkan untuk melindungi data rahasia

## Izin Akses

`system.audit.view; system.login-log.view`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
