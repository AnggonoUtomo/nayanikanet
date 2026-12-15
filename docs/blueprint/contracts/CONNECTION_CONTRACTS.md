# Kontrak — Koneksi Jaringan

Setiap kontrak mengikat akses Web/Internal/API sesuai matriks. Controller dan jalur koneksi tidak boleh menduplikasi aturan bisnis. Nama kolom masukan yang ditulis sebagai kode mempertahankan bentuk teknis aslinya.

## CT-024 — Buat dan Ajukan Profil Koneksi

**Pemilik Domain:** DOM-005  
**Aktor:** Owner/Admin Jaringan  
**Bagian fitur:** VS-015  
**ADR Terkait:** ADR-011, ADR-012, ADR-017, ADR-018

**Tujuan:** Buat profil Local Connector/Secure Tunnel/Direct API-SSL.

**Masukan:** `name,mode,requirements metadata`

**Validasi / Transaksi / Otorisasi:** Mode sesuai daftar izin; data rahasia tidak disimpan sebagai teks biasa; siklus hidup DRAFT→PENDING_REVIEW.

**Keluaran:** Profil diajukan.

**Keselamatan / Aturan Wajib:** Pemilihan mode tidak mengaktifkan koneksi secara otomatis.

**Pengujian Minimum:** semua mode; tidak valid; isolasi tenant

## CT-025 — Periksa/Siapkan/Aktifkan Koneksi

**Pemilik Domain:** DOM-005  
**Aktor:** Super Admin/Super System  
**Bagian fitur:** VS-015  
**ADR Terkait:** ADR-011, ADR-017, ADR-018

**Tujuan:** Periksa, siapkan, verifikasi tanpa perubahan, lalu aktifkan/nonaktifkan.

**Masukan:** `profile,decision,provision metadata,reason`

**Validasi / Transaksi / Otorisasi:** Daftar periksa mode; identitas tenant; tidak ada transaksi basis data yang lama.

**Keluaran:** ACTIVE/DEGRADED/DISABLED.

**Keselamatan / Aturan Wajib:** Tidak boleh aktif tanpa verifikasi yang hanya membaca data.

**Pengujian Minimum:** percobaan ulang; tolak; verifikasi gagal

## CT-026 — Pindahkan Mode Koneksi

**Pemilik Domain:** DOM-005  
**Aktor:** Owner/Admin Jaringan + Super Admin  
**Bagian fitur:** VS-022  
**ADR Terkait:** ADR-011

**Tujuan:** Pindahkan router ke profil baru yang telah diverifikasi.

**Masukan:** `router,new connection,reason`

**Validasi / Transaksi / Otorisasi:** Operator sama; tidak ada peminjaman tugas aktif; pembacaan pada koneksi baru memiliki hasil yang setara.

**Keluaran:** Koneksi baru aktif; akses koneksi lama dicabut/dinonaktifkan saat aman.

**Keselamatan / Aturan Wajib:** Koneksi lama tetap menjadi pilihan pemulihan sampai koneksi baru terverifikasi.

**Pengujian Minimum:** perpindahan mode; pemulihan saat gagal
