# Kontrak — Program Local Connector

Setiap kontrak mengikat akses Web/Internal/API sesuai matriks. Controller dan jalur koneksi tidak boleh menduplikasi aturan bisnis. Nama kolom masukan yang ditulis sebagai kode mempertahankan bentuk teknis aslinya.

## CT-027 — Pasangkan/Cabut Akses Local Connector

**Pemilik Domain:** DOM-006  
**Aktor:** Owner/Admin Jaringan; Super Admin menerbitkan token  
**Bagian fitur:** VS-016  
**ADR Terkait:** ADR-012, ADR-013, ADR-014

**Tujuan:** Pasangkan identitas instalasi menggunakan token sekali pakai.

**Masukan:** `token,public key/fingerprint,platform,version`

**Validasi / Transaksi / Otorisasi:** Hash, masa berlaku, sekali pakai; ikatan operator/profil; kebijakan versi.

**Keluaran:** Connector terhubung/datanya usang atau aksesnya dicabut.

**Keselamatan / Aturan Wajib:** Token lintas tenant atau yang dipakai ulang ditolak.

**Pengujian Minimum:** penggunaan ulang/manipulasi/masa berlaku/pencabutan akses

## CT-028 — Sinyal Berkala, Versi, dan Kondisi Connector

**Pemilik Domain:** DOM-006  
**Aktor:** Program connector  
**Bagian fitur:** VS-017  
**ADR Terkait:** ADR-013

**Tujuan:** Laporkan last_seen, platform, versi, dan kondisi minimum.

**Masukan:** `version,platform,health,time`

**Validasi / Transaksi / Otorisasi:** Pemeriksaan kredensial, versi protokol, waktu, dan data kiriman.

**Keluaran:** Sinyal berkala diterima/respons versi minimum.

**Keselamatan / Aturan Wajib:** Sinyal berkala bukan bukti kondisi router; versi yang tidak kompatibel tidak boleh menulis.

**Pengujian Minimum:** usang; versi yang tidak cocok; dicabut aksesnya

## CT-029 — Peminjaman/Konfirmasi/Hasil Tugas Jaringan

**Pemilik Domain:** DOM-006  
**Aktor:** Program connector  
**Bagian fitur:** VS-018  
**ADR Terkait:** ADR-013, ADR-014

**Tujuan:** Pengiriman tugas yang tersimpan andal dan dibatasi daftar izin, TTL, serta pencegahan efek ganda.

**Masukan:** permintaan peminjaman, konfirmasi penerimaan, dan hasil/pengamatan yang telah disamarkan

**Validasi / Transaksi / Otorisasi:** Ikatan operator/profil/connector; daftar perintah yang diizinkan; tanda tangan.

**Keluaran:** Tugas dipinjamkan atau hasil diterima.

**Keselamatan / Aturan Wajib:** Cloud tidak pernah menerima kata sandi RouterOS; efek ganda dicegah.

**Pengujian Minimum:** peminjaman tugas ganda; proses berhenti mendadak setelah pemanggilan; masa berlaku; lintas tenant
