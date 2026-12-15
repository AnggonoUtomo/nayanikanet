# Kontrak — Penagihan dan Pembayaran

Setiap kontrak mengikat akses Web/Internal/API sesuai matriks. Controller dan jalur koneksi tidak boleh menduplikasi aturan bisnis. Nama kolom masukan yang ditulis sebagai kode mempertahankan bentuk teknis aslinya.

## CT-019 — Buat Tagihan Bulanan

**Pemilik Domain:** DOM-004  
**Aktor:** Owner/Admin/Kasir/penjadwal  
**Bagian fitur:** VS-012  
**ADR Terkait:** ADR-008

**Tujuan:** Membuat tagihan bulanan tetap yang aman diulang tanpa efek ganda.

**Masukan:** `operator,period,dry-run`

**Validasi / Transaksi / Otorisasi:** Kunci kewajiban unik; salinan tetap harga, rincian, dan tanggal.

**Keluaran:** Simulasi tanpa penyimpanan atau tagihan DRAFT/UNPAID.

**Keselamatan / Aturan Wajib:** Percobaan ulang yang berjalan bersamaan hanya menghasilkan satu tagihan.

**Pengujian Minimum:** percobaan ulang/proses bersamaan; tanggal; salinan

## CT-020 — Terbitkan atau Batalkan Tagihan

**Pemilik Domain:** DOM-004  
**Aktor:** Owner/Admin/Kasir sesuai izin akses  
**Bagian fitur:** VS-012  
**ADR Terkait:** ADR-008

**Tujuan:** Terbitkan draf atau batalkan dengan alasan.

**Masukan:** `invoice,action,reason`

**Validasi / Transaksi / Otorisasi:** Salinan tagihan terbit tidak dapat diubah; lindungi status lunas/batal.

**Keluaran:** Tagihan diterbitkan/dibatalkan.

**Keselamatan / Aturan Wajib:** Dilarang menghapus permanen atau mengubah diam-diam.

**Pengujian Minimum:** penerbitan dua kali; keadaan pembatalan; tidak dapat diubah

## CT-021 — Konfirmasi atau Batalkan Pembayaran Manual

**Pemilik Domain:** DOM-004  
**Aktor:** Kasir/Owner  
**Bagian fitur:** VS-013  
**ADR Terkait:** ADR-009, ADR-010

**Tujuan:** Mencatat pembayaran tunai/transfer untuk satu tagihan.

**Masukan:** `invoice,method,amount,paid_at,reference,proof optional`

**Validasi / Transaksi / Otorisasi:** nominal>0 dan <= sisa tagihan; cegah kunci/referensi ganda.

**Keluaran:** Pembayaran CONFIRMED/VOIDED dan sisa tagihan.

**Keselamatan / Aturan Wajib:** Tidak ada kelebihan pembayaran/saldo kredit; kegagalan router tidak memengaruhi pembayaran.

**Pengujian Minimum:** pembayaran sebagian/penuh/bersamaan/ganda/tanpa kelebihan pembayaran

## CT-022 — Buat Kuitansi

**Pemilik Domain:** DOM-004  
**Aktor:** Kasir/Owner/Admin dengan akses baca  
**Bagian fitur:** VS-013  
**ADR Terkait:** ADR-009

**Tujuan:** Membuat kuitansi dari pembayaran terkonfirmasi.

**Masukan:** `payment,format`

**Validasi / Transaksi / Otorisasi:** Cakupan tenant; nomor tetap; dokumen disimpan privat bila disimpan.

**Keluaran:** Kuitansi/referensi unduhan.

**Keselamatan / Aturan Wajib:** Pembayaran yang dibatalkan/belum dikonfirmasi tidak dapat menghasilkan kuitansi.

**Pengujian Minimum:** keunikan nomor; autentikasi; dibatalkan

## CT-023 — Baca Laporan Penagihan

**Pemilik Domain:** DOM-004  
**Aktor:** Owner/Admin/Kasir  
**Bagian fitur:** VS-014  
**ADR Terkait:** ADR-008, ADR-021

**Tujuan:** Laporan dan ekspor sisa tagihan, tunggakan, dan pembayaran.

**Masukan:** `filters,as_of,pagination`

**Validasi / Transaksi / Otorisasi:** Penyaring sesuai daftar izin; tunggakan merupakan hasil perhitungan; cakupan tenant.

**Keluaran:** Laporan berpaginasi/ekspor.

**Keselamatan / Aturan Wajib:** Tidak ada data lintas tenant.

**Pengujian Minimum:** sebagian; tunggakan; cakupan ekspor
