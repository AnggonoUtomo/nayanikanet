# WS-P05 — Daftar Connector

**Aktor:** Super Admin / Super System  
**Bagian fitur:** VS-017  
**Kontrak:** CT-027, CT-028, CT-029

## Tujuan

Pantau connector, versi, sinyal berkala, pemasangan, pencabutan akses, dan peminjaman tugas.

## Data Utama

- instalasi
- tenant
- versi
- platform
- terakhir terhubung
- status

## Tindakan Utama

- terbitkan/cabut token
- cabut akses
- diagnostik

## Keadaan yang Wajib Ditampilkan

- belum dipasangkan
- terhubung
- usang
- terputus
- dicabut aksesnya
- tidak kompatibel

## Izin Akses

`platform.connectors.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
