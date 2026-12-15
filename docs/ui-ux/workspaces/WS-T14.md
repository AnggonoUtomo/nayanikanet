# WS-T14 — Akun PPPoE

**Aktor:** Admin Jaringan  
**Bagian fitur:** VS-020  
**Kontrak:** CT-032, CT-033

## Tujuan

Penemuan data, konflik, pemetaan, kepemilikan yang dikelola, sesi.

## Data Utama

- nama pengguna
- router
- profil
- langganan
- keadaan pengelolaan
- sesi

## Tindakan Utama

- temukan data
- cocokkan
- setujui/kelola
- lepas

## Keadaan yang Wajib Ditampilkan

- ditemukan
- dicocokkan
- disetujui
- yang dikelola
- konflik
- dilepas

## Izin Akses

`tenant.network-accounts.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
