# Kontrak — Fondasi dan Sistem

Setiap kontrak mengikat akses Web/Internal/API sesuai matriks. Controller dan jalur koneksi tidak boleh menduplikasi aturan bisnis. Nama kolom masukan yang ditulis sebagai kode mempertahankan bentuk teknis aslinya.

## CT-001 — Siapkan Basis Proyek Turunan

**Pemilik Domain:** DOM-001  
**Aktor:** Pengembang/Super System  
**Bagian fitur:** VS-001  
**ADR Terkait:** ADR-001, ADR-002, ADR-022

**Tujuan:** Membuat repositori NusaNet dari commit NusaCore yang diketahui.

**Masukan:** commit dasar, repositori tujuan, identitas merek

**Validasi / Transaksi / Otorisasi:** Jangan membawa .env, APP_KEY, DB, media, cache, sesi, cadangan; pengujian kondisi awal dulu.

**Keluaran:** Repositori dapat dijalankan, dibuild, dan memiliki bukti kondisi awal SSR/pengujian.

**Keselamatan / Aturan Wajib:** Penyiapan dapat dijalankan ulang dengan kondisi yang sama dan pemindaian dependensi terlarang.

**Pengujian Minimum:** kloning baru; pemindaian data rahasia; build; pengujian kondisi awal

## CT-002 — Autentikasi dan Akhiri Sesi

**Pemilik Domain:** DOM-001  
**Aktor:** Pengguna platform/tenant  
**Bagian fitur:** VS-002  
**ADR Terkait:** ADR-001, ADR-005

**Tujuan:** Masuk/keluar NusaCore dengan pemeriksaan status aktif dan verifikasi email.

**Masukan:** `email, password, remember`

**Validasi / Transaksi / Otorisasi:** Batasi percobaan, gunakan kesalahan umum, rotasi sesi; akun nonaktif/dihapus/belum terverifikasi ditolak.

**Keluaran:** Sesi aktif atau proses keluar selesai.

**Keselamatan / Aturan Wajib:** Catatan login disamarkan; tidak mengungkap keberadaan akun.

**Pengujian Minimum:** valid/tidak valid; nonaktif; belum terverifikasi; pembatasan percobaan; pemakaian ulang

## CT-003 — Verifikasi dan Kirim Ulang Aktivasi Akun

**Pemilik Domain:** DOM-001  
**Aktor:** Pengguna/Super Admin  
**Bagian fitur:** VS-002  
**ADR Terkait:** ADR-007

**Tujuan:** Aktivasi akun memakai URL bertanda tangan dan pengiriman ulang yang terkontrol.

**Masukan:** URL bertanda tangan atau permintaan pengiriman ulang

**Validasi / Transaksi / Otorisasi:** Masa berlaku, tanda tangan, pembatasan laju permintaan, dan otorisasi target.

**Keluaran:** email_verified_at terisi atau email masuk antrean.

**Keselamatan / Aturan Wajib:** Klik ulang aman; data rahasia email disamarkan.

**Pengujian Minimum:** valid/kedaluwarsa/dimanipulasi; pembatasan pengiriman ulang; kegagalan email

## CT-004 — Kelola Pengguna Platform

**Pemilik Domain:** DOM-001  
**Aktor:** Super System/Super Admin  
**Bagian fitur:** VS-002  
**ADR Terkait:** ADR-005, ADR-021

**Tujuan:** Kelola akun internal NusaNet pusat.

**Masukan:** `name,email,status,platform role`

**Validasi / Transaksi / Otorisasi:** Email unik; batas peran; perlindungan pemilik hak istimewa terakhir.

**Keluaran:** Pengguna platform dibuat/diperbarui/dinonaktifkan.

**Keselamatan / Aturan Wajib:** Tidak membuat keanggotaan tenant secara otomatis.

**Pengujian Minimum:** buat/perbarui/nonaktifkan; peran terlarang; akun sendiri terkunci

## CT-005 — Kelola Peran dan Izin Platform

**Pemilik Domain:** DOM-001  
**Aktor:** Super System  
**Bagian fitur:** VS-002  
**ADR Terkait:** ADR-005, ADR-007

**Tujuan:** Izin akses ditentukan kode dan peran platform dilindungi.

**Masukan:** `role, permission keys`

**Validasi / Transaksi / Otorisasi:** Hanya kunci terdaftar; peran dilindungi; batalkan cache izin akses.

**Keluaran:** Keadaan peran/pratinjau hak efektif.

**Keselamatan / Aturan Wajib:** Sinkronisasi aman diulang tanpa efek ganda; Super System tidak boleh terkunci tanpa sengaja.

**Pengujian Minimum:** sinkronisasi dua kali; peran yang dilindungi; pembaruan cache

## CT-006 — Sesi Dukungan Terkontrol

**Pemilik Domain:** DOM-001  
**Aktor:** Super System/Super Admin  
**Bagian fitur:** VS-008  
**ADR Terkait:** ADR-005, ADR-021

**Tujuan:** Dukungan tenant dengan alasan, masa berlaku, tenant tujuan, serta pelaku asli dan efektif.

**Masukan:** `operator,target user,reason,duration`

**Validasi / Transaksi / Otorisasi:** Target tidak boleh diri sendiri, memiliki hak lebih tinggi, atau telah dihapus; penulisan keamanan tertentu dilarang.

**Keluaran:** Sesi dukungan aktif dengan penanda terlihat atau telah dihentikan.

**Keselamatan / Aturan Wajib:** Super Admin tidak menjadi anggota tenant secara diam-diam.

**Pengujian Minimum:** mulai/hentikan/masa berlaku; tindakan terlarang; lintas tenant

## CT-007 — Perbarui Pengaturan Global Sistem Bertipe

**Pemilik Domain:** DOM-001  
**Aktor:** Super System/Super Admin berizin  
**Bagian fitur:** VS-002  
**ADR Terkait:** ADR-006, ADR-007

**Tujuan:** Mengubah pengaturan global NusaCore.

**Masukan:** kunci terdaftar dan nilai sesuai tipe

**Validasi / Transaksi / Otorisasi:** Validasi tipe, rentang, izin perubahan, dan data rahasia; pembatalan cache.

**Keluaran:** Pengaturan global diperbarui.

**Keselamatan / Aturan Wajib:** Pengaturan tenant tidak boleh masuk ke Pengaturan Global.

**Pengujian Minimum:** tipe valid/tidak valid; hanya baca; penyamaran data rahasia

## CT-008 — Pencadangan dan Pemulihan Penuh

**Pemilik Domain:** DOM-001  
**Aktor:** Super System  
**Bagian fitur:** VS-024  
**ADR Terkait:** ADR-020

**Tujuan:** Menjalankan pencadangan/pemulihan platform dengan pemeriksaan integritas dan validasi ulang.

**Masukan:** jenis cadangan, arsip, dan konfirmasi

**Validasi / Transaksi / Otorisasi:** Autentikasi ulang, kompatibilitas aplikasi/skema, mode pemeliharaan, cadangan pengaman, dan pemulihan perubahan.

**Keluaran:** Arsip valid atau pemulihan selesai/dikembalikan ke kondisi sebelumnya.

**Keselamatan / Aturan Wajib:** Pemulihan penuh hanya untuk Super System; keadaan jaringan saat berjalan tidak langsung dipercaya.

**Pengujian Minimum:** uji pencadangan/pemulihan; arsip yang dimanipulasi; pencabutan sesi
