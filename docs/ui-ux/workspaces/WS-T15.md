# WS-T15 — Tugas Jaringan

**Aktor:** Admin Jaringan / Owner hanya baca  
**Bagian fitur:** VS-023  
**Kontrak:** CT-034, CT-035, CT-036

## Tujuan

Tugas penghentian/pemulihan layanan, percobaan, pembacaan ulang hasil, dan perbedaan keadaan.

## Data Utama

- operasi
- target
- koneksi
- status
- percobaan
- hasil

## Tindakan Utama

- permintaan
- batalkan tugas tertunda
- periksa
- percobaan ulang melalui tugas baru

## Keadaan yang Wajib Ditampilkan

- tertunda
- memvalidasi
- berjalan
- verifikasi
- berhasil
- menunggu koneksi
- gagal
- dibatalkan
- digantikan

## Izin Akses

`tenant.network-jobs.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
