# Kontrak — Pelanggan dan Layanan

Setiap kontrak mengikat akses Web/Internal/API sesuai matriks. Controller dan jalur koneksi tidak boleh menduplikasi aturan bisnis. Nama kolom masukan yang ditulis sebagai kode mempertahankan bentuk teknis aslinya.

## CT-014 — Kelola Pelanggan

**Pemilik Domain:** DOM-003  
**Aktor:** Owner/Admin  
**Bagian fitur:** VS-009  
**ADR Terkait:** ADR-004

**Tujuan:** Tambah, baca, ubah, hapus, dan arsipkan pelanggan tenant.

**Masukan:** `number,name,phone,notes,status`

**Validasi / Transaksi / Otorisasi:** Nomor pelanggan unik per operator; batasi seluruh relasi pada operator terkait.

**Keluaran:** Data pelanggan.

**Keselamatan / Aturan Wajib:** Dilarang membaca/menulis lintas tenant.

**Pengujian Minimum:** CRUD; duplikat; pengarsipan layanan aktif

## CT-015 — Impor CSV Pelanggan

**Pemilik Domain:** DOM-003  
**Aktor:** Owner/Admin  
**Bagian fitur:** VS-009  
**ADR Terkait:** ADR-004

**Tujuan:** Pratinjau, validasi, dan simpan hasil impor pelanggan.

**Masukan:** `template CSV, import key`

**Validasi / Transaksi / Otorisasi:** Validasi judul kolom, baris, paket, dan duplikasi; tanpa pemetaan router.

**Keluaran:** Hasil per baris dan pelanggan yang dibuat.

**Keselamatan / Aturan Wajib:** Percobaan ulang tidak membuat duplikat; pratinjau tidak menulis data.

**Pengujian Minimum:** pratinjau; sebagian data tidak valid; percobaan ulang file yang sama

## CT-016 — Kelola Lokasi Layanan

**Pemilik Domain:** DOM-003  
**Aktor:** Owner/Admin  
**Bagian fitur:** VS-010  
**ADR Terkait:** ADR-004

**Tujuan:** Kelola beberapa lokasi pemasangan.

**Masukan:** `customer,address,notes`

**Validasi / Transaksi / Otorisasi:** Pelanggan/lokasi berasal dari operator yang sama.

**Keluaran:** Lokasi layanan.

**Keselamatan / Aturan Wajib:** Tidak ada kunci asing lintas tenant.

**Pengujian Minimum:** beberapa lokasi; lintas tenant referensi

## CT-017 — Kelola Paket Internet

**Pemilik Domain:** DOM-003  
**Aktor:** Owner/Admin  
**Bagian fitur:** VS-010  
**ADR Terkait:** ADR-008

**Tujuan:** Kelola kode, nama, kecepatan, dan harga paket.

**Masukan:** `code,name,speed label,integer price,active`

**Validasi / Transaksi / Otorisasi:** Unik per operator; tanpa float; terapkan aturan paket yang sedang digunakan.

**Keluaran:** Paket aktif/nonaktif.

**Keselamatan / Aturan Wajib:** Perubahan harga tidak mengubah salinan data tagihan yang telah terbit.

**Pengujian Minimum:** uang; duplikat; penonaktifan paket yang digunakan

## CT-018 — Kelola Siklus Hidup Langganan

**Pemilik Domain:** DOM-003  
**Aktor:** Owner/Admin  
**Bagian fitur:** VS-011  
**ADR Terkait:** ADR-008, ADR-010

**Tujuan:** Layanan bisnis berstatus PENDING/ACTIVE/SUSPENDED/TERMINATED.

**Masukan:** `customer,location,package,billing start,target status`

**Validasi / Transaksi / Otorisasi:** Operator sama; perpindahan status valid; tidak ada penulisan router tersirat.

**Keluaran:** Keadaan langganan.

**Keselamatan / Aturan Wajib:** Keadaan bisnis terpisah dari keadaan jaringan yang diamati.

**Pengujian Minimum:** matriks keadaan; tanpa efek samping; lintas tenant referensi
