# WS-T03 — Rincian Pelanggan

**Aktor:** Peran tenant sesuai cakupan  
**Bagian fitur:** VS-023  
**Kontrak:** CT-014, CT-018, CT-023, CT-035, CT-036

## Tujuan

Pelanggan 360 ringkas.

## Data Utama

- profil
- lokasi
- langganan
- penagihan
- jaringan

## Tindakan Utama

- ubah oleh peran
- buka tagihan
- ajukan tindakan jaringan

## Keadaan yang Wajib Ditampilkan

- aktif
- dihentikan sementara
- belum dipetakan
- tugas tertunda

## Izin Akses

`resource permissions`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
