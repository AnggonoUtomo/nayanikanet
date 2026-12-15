# Kontrak — Operator dan Keanggotaan

Setiap kontrak mengikat akses Web/Internal/API sesuai matriks. Controller dan jalur koneksi tidak boleh menduplikasi aturan bisnis. Nama kolom masukan yang ditulis sebagai kode mempertahankan bentuk teknis aslinya.

## CT-009 — Buat Operator

**Pemilik Domain:** DOM-002  
**Aktor:** Super Admin  
**Bagian fitur:** VS-006  
**ADR Terkait:** ADR-004, ADR-005

**Tujuan:** Membuat tenant/operator dengan pendaftaran awal.

**Masukan:** `code,name,timezone,contact`

**Validasi / Transaksi / Otorisasi:** Kode unik; zona waktu valid; tanpa pendaftaran mandiri terbuka.

**Keluaran:** Operator DRAFT/PENDING_ACTIVATION.

**Keselamatan / Aturan Wajib:** Tidak mengakses data tenant sebelum konteks operator ditetapkan.

**Pengujian Minimum:** pembuatan, duplikasi, dan pelaku tanpa izin

## CT-010 — Ubah Siklus Hidup Operator

**Pemilik Domain:** DOM-002  
**Aktor:** Super System/Super Admin  
**Bagian fitur:** VS-006  
**ADR Terkait:** ADR-005, ADR-010

**Tujuan:** Mengaktifkan, menonaktifkan sementara, atau menutup tenant tanpa memutus pelanggan pada router.

**Masukan:** `operator,target status,reason`

**Validasi / Transaksi / Otorisasi:** Perpindahan status valid; Owner wajib; penutupan/ekspor wajib mengikuti pemeriksaan retensi.

**Keluaran:** Status operator berubah.

**Keselamatan / Aturan Wajib:** Penonaktifan sementara akses aplikasi tidak memanggil RouterOS.

**Pengujian Minimum:** aktifkan/nonaktifkan sementara/tutup; tidak memutus jaringan

## CT-011 — Undang atau Tetapkan Anggota Tenant

**Pemilik Domain:** DOM-002  
**Aktor:** Owner/Admin/Super Admin saat pendaftaran awal  
**Bagian fitur:** VS-007  
**ADR Terkait:** ADR-005

**Tujuan:** Membuat keanggotaan dengan peran tetap.

**Masukan:** `user/email,operator,role_key`

**Validasi / Transaksi / Otorisasi:** Daftar peran tetap yang diizinkan; keanggotaan unik; perlindungan Owner terakhir.

**Keluaran:** Keanggotaan tertunda/aktif.

**Keselamatan / Aturan Wajib:** Peran tenant tidak dapat menaikkan kewenangan menjadi peran platform.

**Pengujian Minimum:** duplikat; batas peran; Owner terakhir; lintas tenant

## CT-012 — Tentukan Konteks Operator Saat Ini

**Pemilik Domain:** DOM-002  
**Aktor:** Pengguna tenant terautentikasi/sesi dukungan  
**Bagian fitur:** VS-004  
**ADR Terkait:** ADR-004, ADR-005

**Tujuan:** Menetapkan current_operator_id yang valid.

**Masukan:** operator yang diminta

**Validasi / Transaksi / Otorisasi:** Keanggotaan/sesi dukungan aktif; operator aktif.

**Keluaran:** Konteks operator saat ini atau penolakan akses.

**Keselamatan / Aturan Wajib:** Jangan mempercayai operator_id yang disembunyikan di antarmuka.

**Pengujian Minimum:** valid/tidak tersedia/dipalsukan; banyak keanggotaan

## CT-013 — Perbarui Pengaturan Operator Bertipe

**Pemilik Domain:** DOM-002  
**Aktor:** Owner/Admin sesuai kunci  
**Bagian fitur:** VS-004  
**ADR Terkait:** ADR-006

**Tujuan:** Kelola profil, penagihan, zona waktu, tagihan, dan mode koneksi bawaan per tenant.

**Masukan:** kunci dan nilai sesuai tipe

**Validasi / Transaksi / Otorisasi:** Daftar kunci operator dan cakupan operator.

**Keluaran:** Pengaturan operator diperbarui.

**Keselamatan / Aturan Wajib:** Pengaturan umum tidak boleh memuat data rahasia, alamat akses, atau token.

**Pengujian Minimum:** cakupan; tidak valid tipe; pilihan cadangan
