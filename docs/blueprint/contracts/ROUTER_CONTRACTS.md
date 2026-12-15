# Kontrak — Operasi Router dan PPPoE

Setiap kontrak mengikat akses Web/Internal/API sesuai matriks. Controller dan jalur koneksi tidak boleh menduplikasi aturan bisnis. Nama kolom masukan yang ditulis sebagai kode mempertahankan bentuk teknis aslinya.

## CT-030 — Daftarkan Router

**Pemilik Domain:** DOM-007  
**Aktor:** Owner/Admin Jaringan  
**Bagian fitur:** VS-019  
**ADR Terkait:** ADR-011, ADR-016

**Tujuan:** Hubungkan router ke koneksi aktif/terverifikasi.

**Masukan:** `name,connection,connector optional,endpoint/ref`

**Validasi / Transaksi / Otorisasi:** Operator sama; satu profil aktif; identitas unik.

**Keluaran:** Router UNTESTED.

**Keselamatan / Aturan Wajib:** Tidak ada router yang aktif di bawah dua operator.

**Pengujian Minimum:** connector/langsung/tunnel; duplikat

## CT-031 — Periksa Kemampuan Router

**Pemilik Domain:** DOM-007  
**Aktor:** Admin Jaringan/Super Admin melalui dukungan  
**Bagian fitur:** VS-019  
**ADR Terkait:** ADR-015, ADR-016

**Tujuan:** Baca identitas, versi, model, data PPP yang diizinkan, dan izin akses.

**Masukan:** `router,correlation id`

**Validasi / Transaksi / Otorisasi:** Penguraian ketat; versi tepat; tanpa perubahan data.

**Keluaran:** Status kemampuan dan hasil pengamatan.

**Keselamatan / Aturan Wajib:** Tidak terjangkau berarti UNKNOWN/UNREACHABLE, bukan pelanggan OFFLINE.

**Pengujian Minimum:** ROS6/7; autentikasi; penguraian; kolom tidak dikenal

## CT-032 — Temukan Data PPP

**Pemilik Domain:** DOM-007  
**Aktor:** Admin Jaringan  
**Bagian fitur:** VS-019  
**ADR Terkait:** ADR-015, ADR-019

**Tujuan:** Baca profil PPP, akun secret, dan sesi aktif.

**Masukan:** `router,cursor/filter`

**Validasi / Transaksi / Otorisasi:** Samarkan kata sandi/data sensitif; batasi laju permintaan; normalkan tipe.

**Keluaran:** Kelompok hasil penemuan data/konflik.

**Keselamatan / Aturan Wajib:** Tidak ada perubahan router atau pemetaan terkelola otomatis.

**Pengujian Minimum:** duplikasi pada router berbeda; penyamaran kata sandi; data sesi aktif usang

## CT-033 — Setujui/Lepas Pemetaan PPP yang Dikelola

**Pemilik Domain:** DOM-007  
**Aktor:** Admin Jaringan/Owner sesuai kebijakan  
**Bagian fitur:** VS-020  
**ADR Terkait:** ADR-019

**Tujuan:** Petakan langganan ke router+nama pengguna dan tetapkan kolom yang dikelola.

**Masukan:** `subscription,router,username,action,managed fields`

**Validasi / Transaksi / Otorisasi:** Pemetaan tepat pada operator yang sama; deteksi konflik; persetujuan.

**Keluaran:** DISCOVERED/MATCHED/APPROVED/MANAGED/RELEASED.

**Keselamatan / Aturan Wajib:** .id bukan identitas bisnis; akun yang belum dikelola tidak disentuh.

**Pengujian Minimum:** pencocokan/konflik/pelepasan; perubahan .id

## CT-034 — Buat Tugas Jaringan

**Pemilik Domain:** DOM-007  
**Aktor:** Admin Jaringan/layanan aplikasi  
**Bagian fitur:** VS-023  
**ADR Terkait:** ADR-019

**Tujuan:** Buat operasi tersimpan andal dengan target tepat dan sesuai daftar izin.

**Masukan:** `type,account,reason,decision revision`

**Validasi / Transaksi / Otorisasi:** Akun yang dikelola; koneksi aktif; izin akses; penghentian sementara darurat.

**Keluaran:** Tugas berstatus PENDING/VALIDATING.

**Keselamatan / Aturan Wajib:** Tidak ada pemanggilan router di dalam transaksi basis data.

**Pengujian Minimum:** duplikat; revisi usang; izin dicabut

## CT-035 — Hentikan Layanan Akun PPP yang Dikelola

**Pemilik Domain:** DOM-007  
**Aktor:** Admin Jaringan  
**Bagian fitur:** VS-023  
**ADR Terkait:** ADR-010, ADR-019

**Tujuan:** Nonaktifkan akun secret dan akhiri sesi dengan target tepat, lalu baca ulang hasilnya.

**Masukan:** tugas jaringan

**Validasi / Transaksi / Otorisasi:** Validasi ulang kondisi terbaru; target router+nama pengguna tepat; baca sebelum menulis.

**Keluaran:** SUCCEEDED/PENDING_CONNECTION/FAILED/SUPERSEDED.

**Keselamatan / Aturan Wajib:** Dilarang mengulang tanpa mengetahui hasil sebelumnya; hanya per pelanggan.

**Pengujian Minimum:** batas waktu habis setelah perubahan tersimpan; pekerja antrean ganda; pembayaran bersamaan dengan operasi jaringan

## CT-036 — Pulihkan/Selaraskan Akun PPP

**Pemilik Domain:** DOM-007  
**Aktor:** Admin Jaringan/pekerja antrean  
**Bagian fitur:** VS-023  
**ADR Terkait:** ADR-010, ADR-019

**Tujuan:** Aktifkan akun secret dengan target tepat dan verifikasi keadaan yang diinginkan/diamati terbaru.

**Masukan:** tugas jaringan/pengamatan

**Validasi / Transaksi / Otorisasi:** Seluruh penahanan; revisi terbaru; kolom yang dikelola; kemutakhiran data.

**Keluaran:** Hasil akhir terverifikasi/tertunda/berbeda dari keadaan yang diinginkan.

**Keselamatan / Aturan Wajib:** Berhasil berarti akun secret aktif; pelanggan belum tentu terhubung.

**Pengujian Minimum:** sudah aktif; usang; terputus/terhubung kembali; perbedaan akibat perubahan manual
