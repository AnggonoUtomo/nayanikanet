# Daftar Kebutuhan Terperinci

| ID | Kebutuhan | Owner | Contract | ADR | VS |
|---|---|---|---|---|---|
| BR-001 | Membuat repositori NusaNet dari commit NusaCore yang diketahui. | DOM-001 | CT-001 | ADR-001 | VS-001 |
| BR-002 | Penyiapan dapat dijalankan ulang dengan kondisi yang sama dan pemindaian dependensi terlarang. | DOM-001 | CT-001 | ADR-022 | VS-001 |
| BR-003 | Masuk/keluar NusaCore dengan pemeriksaan status aktif dan verifikasi email. | DOM-001 | CT-002 | ADR-001 | VS-002 |
| BR-004 | Catatan login disamarkan; tidak mengungkap keberadaan akun. | DOM-001 | CT-002 | ADR-005 | VS-002 |
| BR-005 | Aktivasi akun memakai URL bertanda tangan dan pengiriman ulang yang terkontrol. | DOM-001 | CT-003 | ADR-007 | VS-002 |
| BR-006 | Klik ulang aman; data rahasia email disamarkan. | DOM-001 | CT-003 | ADR-007 | VS-002 |
| BR-007 | Kelola akun internal NusaNet pusat. | DOM-001 | CT-004 | ADR-005 | VS-002 |
| BR-008 | Tidak membuat keanggotaan tenant secara otomatis. | DOM-001 | CT-004 | ADR-021 | VS-002 |
| BR-009 | Izin akses ditentukan kode dan peran platform dilindungi. | DOM-001 | CT-005 | ADR-005 | VS-002 |
| BR-010 | Sinkronisasi aman diulang tanpa efek ganda; Super System tidak boleh terkunci tanpa sengaja. | DOM-001 | CT-005 | ADR-007 | VS-002 |
| BR-011 | Dukungan tenant dengan alasan, masa berlaku, tenant tujuan, serta pelaku asli dan efektif. | DOM-001 | CT-006 | ADR-005 | VS-008 |
| BR-012 | Super Admin tidak menjadi anggota tenant secara diam-diam. | DOM-001 | CT-006 | ADR-021 | VS-008 |
| BR-013 | Mengubah pengaturan global NusaCore. | DOM-001 | CT-007 | ADR-006 | VS-002 |
| BR-014 | Pengaturan tenant tidak boleh masuk ke Pengaturan Global. | DOM-001 | CT-007 | ADR-007 | VS-002 |
| BR-015 | Menjalankan pencadangan/pemulihan platform dengan pemeriksaan integritas dan validasi ulang. | DOM-001 | CT-008 | ADR-020 | VS-024 |
| BR-016 | Pemulihan penuh hanya untuk Super System; keadaan jaringan saat berjalan tidak langsung dipercaya. | DOM-001 | CT-008 | ADR-020 | VS-024 |
| BR-017 | Membuat tenant/operator dengan pendaftaran awal. | DOM-002 | CT-009 | ADR-004 | VS-006 |
| BR-018 | Tidak mengakses data tenant sebelum konteks operator ditetapkan. | DOM-002 | CT-009 | ADR-005 | VS-006 |
| BR-019 | Mengaktifkan, menonaktifkan sementara, atau menutup tenant tanpa memutus pelanggan pada router. | DOM-002 | CT-010 | ADR-005 | VS-006 |
| BR-020 | Penonaktifan sementara akses aplikasi tidak memanggil RouterOS. | DOM-002 | CT-010 | ADR-010 | VS-006 |
| BR-021 | Membuat keanggotaan dengan peran tetap. | DOM-002 | CT-011 | ADR-005 | VS-007 |
| BR-022 | Peran tenant tidak dapat menaikkan kewenangan menjadi peran platform. | DOM-002 | CT-011 | ADR-005 | VS-007 |
| BR-023 | Menetapkan current_operator_id yang valid. | DOM-002 | CT-012 | ADR-004 | VS-004 |
| BR-024 | Jangan mempercayai operator_id yang disembunyikan di antarmuka. | DOM-002 | CT-012 | ADR-005 | VS-004 |
| BR-025 | Kelola profil, penagihan, zona waktu, tagihan, dan mode koneksi bawaan per tenant. | DOM-002 | CT-013 | ADR-006 | VS-004 |
| BR-026 | Pengaturan umum tidak boleh memuat data rahasia, alamat akses, atau token. | DOM-002 | CT-013 | ADR-006 | VS-004 |
| BR-027 | Tambah, baca, ubah, hapus, dan arsipkan pelanggan tenant. | DOM-003 | CT-014 | ADR-004 | VS-009 |
| BR-028 | Dilarang membaca/menulis lintas tenant. | DOM-003 | CT-014 | ADR-004 | VS-009 |
| BR-029 | Pratinjau, validasi, dan simpan hasil impor pelanggan. | DOM-003 | CT-015 | ADR-004 | VS-009 |
| BR-030 | Percobaan ulang tidak membuat duplikat; pratinjau tidak menulis data. | DOM-003 | CT-015 | ADR-004 | VS-009 |
| BR-031 | Kelola beberapa lokasi pemasangan. | DOM-003 | CT-016 | ADR-004 | VS-010 |
| BR-032 | Tidak ada kunci asing lintas tenant. | DOM-003 | CT-016 | ADR-004 | VS-010 |
| BR-033 | Kelola kode, nama, kecepatan, dan harga paket. | DOM-003 | CT-017 | ADR-008 | VS-010 |
| BR-034 | Perubahan harga tidak mengubah salinan data tagihan yang telah terbit. | DOM-003 | CT-017 | ADR-008 | VS-010 |
| BR-035 | Layanan bisnis berstatus PENDING/ACTIVE/SUSPENDED/TERMINATED. | DOM-003 | CT-018 | ADR-008 | VS-011 |
| BR-036 | Keadaan bisnis terpisah dari keadaan jaringan yang diamati. | DOM-003 | CT-018 | ADR-010 | VS-011 |
| BR-037 | Membuat tagihan bulanan tetap yang aman diulang tanpa efek ganda. | DOM-004 | CT-019 | ADR-008 | VS-012 |
| BR-038 | Percobaan ulang yang berjalan bersamaan hanya menghasilkan satu tagihan. | DOM-004 | CT-019 | ADR-008 | VS-012 |
| BR-039 | Terbitkan draf atau batalkan dengan alasan. | DOM-004 | CT-020 | ADR-008 | VS-012 |
| BR-040 | Dilarang menghapus permanen atau mengubah diam-diam. | DOM-004 | CT-020 | ADR-008 | VS-012 |
| BR-041 | Mencatat pembayaran tunai/transfer untuk satu tagihan. | DOM-004 | CT-021 | ADR-009 | VS-013 |
| BR-042 | Tidak ada kelebihan pembayaran/saldo kredit; kegagalan router tidak memengaruhi pembayaran. | DOM-004 | CT-021 | ADR-010 | VS-013 |
| BR-043 | Membuat kuitansi dari pembayaran terkonfirmasi. | DOM-004 | CT-022 | ADR-009 | VS-013 |
| BR-044 | Pembayaran yang dibatalkan/belum dikonfirmasi tidak dapat menghasilkan kuitansi. | DOM-004 | CT-022 | ADR-009 | VS-013 |
| BR-045 | Laporan dan ekspor sisa tagihan, tunggakan, dan pembayaran. | DOM-004 | CT-023 | ADR-008 | VS-014 |
| BR-046 | Tidak ada data lintas tenant. | DOM-004 | CT-023 | ADR-021 | VS-014 |
| BR-047 | Buat profil Local Connector/Secure Tunnel/Direct API-SSL. | DOM-005 | CT-024 | ADR-011 | VS-015 |
| BR-048 | Pemilihan mode tidak mengaktifkan koneksi secara otomatis. | DOM-005 | CT-024 | ADR-018 | VS-015 |
| BR-049 | Periksa, siapkan, verifikasi tanpa perubahan, lalu aktifkan/nonaktifkan. | DOM-005 | CT-025 | ADR-011 | VS-015 |
| BR-050 | Tidak boleh aktif tanpa verifikasi yang hanya membaca data. | DOM-005 | CT-025 | ADR-018 | VS-015 |
| BR-051 | Pindahkan router ke profil baru yang telah diverifikasi. | DOM-005 | CT-026 | ADR-011 | VS-022 |
| BR-052 | Koneksi lama tetap menjadi pilihan pemulihan sampai koneksi baru terverifikasi. | DOM-005 | CT-026 | ADR-011 | VS-022 |
| BR-053 | Pasangkan identitas instalasi menggunakan token sekali pakai. | DOM-006 | CT-027 | ADR-012 | VS-016 |
| BR-054 | Token lintas tenant atau yang dipakai ulang ditolak. | DOM-006 | CT-027 | ADR-014 | VS-016 |
| BR-055 | Laporkan last_seen, platform, versi, dan kondisi minimum. | DOM-006 | CT-028 | ADR-013 | VS-017 |
| BR-056 | Sinyal berkala bukan bukti kondisi router; versi yang tidak kompatibel tidak boleh menulis. | DOM-006 | CT-028 | ADR-013 | VS-017 |
| BR-057 | Pengiriman tugas yang tersimpan andal dan dibatasi daftar izin, TTL, serta pencegahan efek ganda. | DOM-006 | CT-029 | ADR-013 | VS-018 |
| BR-058 | Cloud tidak pernah menerima kata sandi RouterOS; efek ganda dicegah. | DOM-006 | CT-029 | ADR-014 | VS-018 |
| BR-059 | Hubungkan router ke koneksi aktif/terverifikasi. | DOM-007 | CT-030 | ADR-011 | VS-019 |
| BR-060 | Tidak ada router yang aktif di bawah dua operator. | DOM-007 | CT-030 | ADR-016 | VS-019 |
| BR-061 | Baca identitas, versi, model, data PPP yang diizinkan, dan izin akses. | DOM-007 | CT-031 | ADR-015 | VS-019 |
| BR-062 | Tidak terjangkau berarti UNKNOWN/UNREACHABLE, bukan pelanggan OFFLINE. | DOM-007 | CT-031 | ADR-016 | VS-019 |
| BR-063 | Baca profil PPP, akun secret, dan sesi aktif. | DOM-007 | CT-032 | ADR-015 | VS-019 |
| BR-064 | Tidak ada perubahan router atau pemetaan terkelola otomatis. | DOM-007 | CT-032 | ADR-019 | VS-019 |
| BR-065 | Petakan langganan ke router+nama pengguna dan tetapkan kolom yang dikelola. | DOM-007 | CT-033 | ADR-019 | VS-020 |
| BR-066 | .id bukan identitas bisnis; akun yang belum dikelola tidak disentuh. | DOM-007 | CT-033 | ADR-019 | VS-020 |
| BR-067 | Buat operasi tersimpan andal dengan target tepat dan sesuai daftar izin. | DOM-007 | CT-034 | ADR-019 | VS-023 |
| BR-068 | Tidak ada pemanggilan router di dalam transaksi basis data. | DOM-007 | CT-034 | ADR-019 | VS-023 |
| BR-069 | Nonaktifkan akun secret dan akhiri sesi dengan target tepat, lalu baca ulang hasilnya. | DOM-007 | CT-035 | ADR-010 | VS-023 |
| BR-070 | Dilarang mengulang tanpa mengetahui hasil sebelumnya; hanya per pelanggan. | DOM-007 | CT-035 | ADR-019 | VS-023 |
| BR-071 | Aktifkan akun secret dengan target tepat dan verifikasi keadaan yang diinginkan/diamati terbaru. | DOM-007 | CT-036 | ADR-010 | VS-023 |
| BR-072 | Berhasil berarti akun secret aktif; pelanggan belum tentu terhubung. | DOM-007 | CT-036 | ADR-019 | VS-023 |
| BR-073 | Tampilkan indikator kinerja/model baca sesuai cakupan dengan informasi kemutakhiran data. | DOM-008 | CT-037 | ADR-004 | VS-024 |
| BR-074 | Model baca tidak pernah menjadi sumber kebenaran. | DOM-008 | CT-037 | ADR-021 | VS-024 |
| BR-075 | Ekspor pelanggan, tagihan, dan pembayaran; bukan cadangan penuh basis data. | DOM-008 | CT-038 | ADR-020 | VS-024 |
| BR-076 | Tidak ada cadangan penuh atau ekspor lintas tenant. | DOM-008 | CT-038 | ADR-021 | VS-024 |
| BR-077 | Bedakan kondisi cloud, connector, jalur koneksi, router, dan tugas. | DOM-008 | CT-039 | ADR-012 | VS-024 |
| BR-078 | Connector ONLINE tidak membuktikan router dapat dijangkau. | DOM-008 | CT-039 | ADR-021 | VS-024 |
| BR-079 | Evaluasi syarat penerimaan dan bukti sebelum produksi. | DOM-008 | CT-040 | ADR-016 | VS-024 |
| BR-080 | Dilarang mengklaim siap produksi tanpa bukti laboratorium, pemulihan, isolasi, dan uji coba. | DOM-008 | CT-040 | ADR-022 | VS-024 |
