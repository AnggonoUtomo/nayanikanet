# Kontrak — Pelaporan dan Operasi

Setiap kontrak mengikat akses Web/Internal/API sesuai matriks. Controller dan jalur koneksi tidak boleh menduplikasi aturan bisnis. Nama kolom masukan yang ditulis sebagai kode mempertahankan bentuk teknis aslinya.

## CT-037 — Baca Dasbor

**Pemilik Domain:** DOM-008  
**Aktor:** Aktor platform/tenant yang berwenang  
**Bagian fitur:** VS-024  
**ADR Terkait:** ADR-004, ADR-021

**Tujuan:** Tampilkan indikator kinerja/model baca sesuai cakupan dengan informasi kemutakhiran data.

**Masukan:** `filters,date range,operator context`

**Validasi / Transaksi / Otorisasi:** Cakupan, izin akses, observed_at, tanpa data rahasia.

**Keluaran:** Data dasbor.

**Keselamatan / Aturan Wajib:** Model baca tidak pernah menjadi sumber kebenaran.

**Pengujian Minimum:** perbandingan platform dan tenant; metrik usang

## CT-038 — Ekspor Data Domain Tenant

**Pemilik Domain:** DOM-008  
**Aktor:** Owner/Admin/pelaku yang berwenang atas sumber daya  
**Bagian fitur:** VS-024  
**ADR Terkait:** ADR-020, ADR-021

**Tujuan:** Ekspor pelanggan, tagihan, dan pembayaran; bukan cadangan penuh basis data.

**Masukan:** `resource,filters,columns,format`

**Validasi / Transaksi / Otorisasi:** Daftar yang diizinkan, cakupan, ukuran, masa berlaku akses privat.

**Keluaran:** Dokumen/unduhan yang diotorisasi.

**Keselamatan / Aturan Wajib:** Tidak ada cadangan penuh atau ekspor lintas tenant.

**Pengujian Minimum:** cakupan; masa berlaku; ekspor berukuran besar

## CT-039 — Baca Kondisi Tiap Lapisan

**Pemilik Domain:** DOM-008  
**Aktor:** Super System/Super Admin/Admin Jaringan dibatasi sesuai konteks  
**Bagian fitur:** VS-024  
**ADR Terkait:** ADR-012, ADR-016, ADR-021

**Tujuan:** Bedakan kondisi cloud, connector, jalur koneksi, router, dan tugas.

**Masukan:** `scope/filter`

**Validasi / Transaksi / Otorisasi:** Penyamaran data rahasia, kemutakhiran data, dan cakupan peran.

**Keluaran:** Ringkasan/rincian kondisi.

**Keselamatan / Aturan Wajib:** Connector ONLINE tidak membuktikan router dapat dijangkau.

**Pengujian Minimum:** connector terhubung/router tidak dapat diakses; tunnel tidak dapat diakses; kredensial tidak valid

## CT-040 — Periksa Kesiapan Uji Coba dan Putuskan Lanjut/Tunda

**Pemilik Domain:** DOM-008  
**Aktor:** Super System/Super Admin/pemilik produk/pemilik operator uji coba  
**Bagian fitur:** VS-024  
**ADR Terkait:** ADR-016, ADR-020, ADR-022

**Tujuan:** Evaluasi syarat penerimaan dan bukti sebelum produksi.

**Masukan:** `gate results,risks,signatures`

**Validasi / Transaksi / Otorisasi:** Bukti tidak boleh direkayasa; keadaan terhambat/bersyarat dinyatakan jelas.

**Keluaran:** Keputusan lanjut/tunda dan risiko tersisa.

**Keselamatan / Aturan Wajib:** Dilarang mengklaim siap produksi tanpa bukti laboratorium, pemulihan, isolasi, dan uji coba.

**Pengujian Minimum:** bukti tidak tersedia; pemeriksaan bersyarat; uji pemulihan perubahan
