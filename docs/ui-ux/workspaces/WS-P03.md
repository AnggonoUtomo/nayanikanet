# WS-P03 — Rincian Operator dan Pendaftaran Awal

**Aktor:** Super Admin / Super System  
**Bagian fitur:** VS-006  
**Kontrak:** CT-003, CT-006, CT-010, CT-011

## Tujuan

Profil, Owner, siklus hidup, sesi dukungan, kesiapan.

## Data Utama

- profil
- anggota
- aktivasi
- koneksi
- audit

## Tindakan Utama

- aktifkan/nonaktifkan sementara/tutup
- pengiriman ulang
- mulai dukungan

## Keadaan yang Wajib Ditampilkan

- tertunda
- aktif
- dihentikan sementara
- ditutup
- dukungan aktif

## Izin Akses

`platform.operators.update; platform.support.start`. Policy/Gate di sisi server tetap menjadi acuan kewenangan.

## Kontrak UI

Gunakan judul halaman NusaCore, tabel/penyaring/paginasi, status yang jelas maknanya, Sonner, formulir/dialog yang mudah diakses, tata letak responsif, dan panduan sesuai halaman. Tindakan jaringan yang masih tertunda tidak boleh ditampilkan sebagai terkonfirmasi.
