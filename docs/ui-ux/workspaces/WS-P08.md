# WS-P08 — Pengaturan Global & Email

**Aktor:** Super System / Super Admin berizin  
**Bagian fitur:** VS-002  
**Kontrak:** CT-007

## Tujuan

Pengaturan sistem bertipe dan konfigurasi email.

## Data Utama

- kelompok
- kunci
- nilai disamarkan
- status email

## Tindakan Utama

- perbarui
- uji email
- batalkan cache

## Keadaan yang Wajib Ditampilkan

- valid
- tidak valid
- pengujian
- gagal

## Izin Akses

`system.settings.*`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
