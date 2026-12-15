# WS-T12 — Pemasangan Connector

**Aktor:** Owner / Admin Jaringan  
**Bagian fitur:** VS-017  
**Kontrak:** CT-027, CT-028

## Tujuan

Token, penyiapan, sinyal berkala, versi, dan pencabutan akses.

## Data Utama

- status token
- instalasi
- platform
- versi
- terakhir terhubung

## Tindakan Utama

- minta token
- pasangkan
- penyiapan
- cabut akses

## Keadaan yang Wajib Ditampilkan

- belum dipasangkan
- terhubung
- usang
- terputus
- dicabut aksesnya
- tidak kompatibel

## Izin Akses

`tenant.connectors.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
