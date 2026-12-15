# WS-T04 — Impor Pelanggan

**Aktor:** Owner / Admin  
**Bagian fitur:** VS-009  
**Kontrak:** CT-015

## Tujuan

Unggah, pratinjau, validasi, dan simpan CSV.

## Data Utama

- file
- status baris
- kecocokan paket
- duplikat

## Tindakan Utama

- unduh format contoh
- pratinjau
- commit
- kesalahan

## Keadaan yang Wajib Ditampilkan

- draf
- pratinjau
- sebagian baris gagal
- selesai

## Izin Akses

`tenant.customers.import`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
