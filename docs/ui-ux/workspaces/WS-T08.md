# WS-T08 — Rincian Tagihan

**Aktor:** Peran tenant sesuai cakupan  
**Bagian fitur:** VS-013  
**Kontrak:** CT-020, CT-021, CT-036

## Tujuan

Salinan rincian, pembayaran, sisa tagihan, dan tampilan kelayakan pemulihan.

## Data Utama

- rincian
- periode
- pembayaran
- sisa tagihan
- indikator

## Tindakan Utama

- terbitkan/pembatalan
- catat pembayaran
- ajukan pemulihan sesuai peran

## Keadaan yang Wajib Ditampilkan

- dapat dibayar
- lunas
- pembatalan
- tampilan kelayakan

## Izin Akses

`resource permissions`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
