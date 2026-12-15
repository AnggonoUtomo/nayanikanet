# WS-T13 — Router

**Aktor:** Admin Jaringan / Owner hanya baca  
**Bagian fitur:** VS-019  
**Kontrak:** CT-030, CT-031

## Tujuan

Router, jalur koneksi, versi RouterOS yang tepat, kemampuan, dan kondisi.

## Data Utama

- identitas
- model
- versi
- koneksi
- status
- keberhasilan terakhir

## Tindakan Utama

- daftarkan
- pengujian
- detail
- permintaan perpindahan mode

## Keadaan yang Wajib Ditampilkan

- belum diuji
- didukung
- terbatas
- tidak terjangkau
- tidak didukung

## Izin Akses

`tenant.routers.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
