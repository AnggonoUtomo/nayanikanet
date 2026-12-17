# PLAN — Pembayaran manual dan kuitansi

Status: DRAFT
Task-ID: TASK-NN-013
VS: VS-013
Base-Commit: ac87010
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Tujuan dan cakupan <!-- Goal and Scope -->

Selesaikan CT-021/022, BR-041–044 dan WS-T08/09 sesuai VS-013, DOM-004, ADR-009/010, BILLING_RULES serta mockup pembayaran yang disetujui. Pengguna menginstruksikan "ok, lanjutkan" sesudah laporan VS-012 menyebut VS-013 berikutnya. Pembayaran manual satu tagihan, sebagian/penuh, pembatalan Owner, kuitansi dan bukti privat opsional; tanpa saldo kredit, gerbang pembayaran, laporan VS-014 atau perubahan router.

## Dependensi <!-- Dependencies -->

VS-012 selesai pada commit lokal ac87010; main dan Git bersih. Hasil baru tidak di-push tanpa otorisasi. Gunakan modul Billing, pengaturan metode/awalan kuitansi operator, konteks segar, kunci operator/tagihan, audit, popup/tabel/panduan NusaCore dan pelindung salinan invoice. Sumber nusacore asal tidak diedit. Tanpa dependensi baru atau migrasi merusak.

## Perubahan terencana <!-- Planned Changes -->

1. Migrasi aditif skema 24: payments dan receipt_sequences. ULID/operator_id, referensi gabungan operator/pelanggan/tagihan, nominal integer positif, metode cash/bank_transfer, tanggal pembayaran, nomor kuitansi unik operator, UUID idempotency_key (kunci permintaan agar pengulangan tidak menambah transaksi), referensi ternormalisasi unik jika diisi, salinan penerima/dokumen dan informasi bukti privat. CONFIRMED/VOIDED, versi, alasan/pelaku/waktu pembatalan; tidak ada hapus. Pelindung DB menjaga fakta pembayaran/kuitansi tetap dan hanya mengizinkan perubahan pembatalan satu arah. Cadangan privat sebelum migrasi aplikasi; pemulihan belum diklaim teruji.
2. Owner/Kasir mencatat; Owner membatalkan; Admin membaca pembayaran/kuitansi. Admin Jaringan tidak memperoleh nominal atau menu. Dukungan pusat hanya membaca sesuai target tanpa mutasi. Izin server dan UI terpisah untuk baca/catat/batal/kuitansi/bukti; kontrol tanpa izin tidak dirender. Super System tetap satu peran dengan seluruh izin.
3. Action memvalidasi daftar kolom, uang integer Rp1 sampai sisa, metode masih diizinkan, tanggal 2000 sampai tanggal setempat hari ini. Kunci operator kemudian tagihan, akses segar, kunci/referensi unik, audit dan hitung ulang jumlah pembayaran CONFIRMED dalam transaksi. Terima hanya UNPAID/PARTIAL; tolak DRAFT/VOID/PAID. Sisa dan status PARTIAL/PAID berubah atomik, bukan pengubahan salinan. Kunci sama dan isi sama mengembalikan pembayaran sebelumnya termasuk jika telah dibatalkan; isi berbeda ditolak. Referensi yang sudah dipakai tetap ditahan setelah pembatalan. Tanpa panggilan HTTP/antrean/router.
4. Pembatalan Owner membutuhkan alasan 5–500 karakter dan versi terbaru, menjaga fakta/nomor/riwayat, menghitung ulang sisa/status tagihan tanpa pembayaran yang dibatalkan. Pembatalan tidak menulis jaringan dan tidak membuka penghapusan pembayaran. Tagihan yang masih memiliki pembayaran terkonfirmasi tidak dapat dibatalkan. Audit bebas referensi/catatan/alasan/nama berkas; kegagalan audit membatalkan perubahan keuangan.
5. Bukti opsional JPEG/PNG/WebP/PDF maksimal 2 MiB, jenis diperiksa server, nama/jalur dihasilkan server di penyimpanan privat. Hash isi menjadi bagian pembandingan percobaan ulang. Simpan hanya setelah izin/tagihan sah; hapus hanya berkas baru milik transaksi bila rollback. Kontrak media fondasi khusus avatar tidak diperluas; layanan bukti milik Billing memakai Storage privat. Unduh melalui rute terotorisasi tenant, selalu sebagai lampiran/no-store/nosniff, tanpa jalur publik atau path di props/audit. Bukti tidak dapat diganti/hapus; bukti pembayaran batal tetap bagian riwayat baca.
6. Halaman Pembayaran memakai tabel/pencarian/penyaring/paginasi/tampilan pribadi. Pencatatan dimulai dari rincian tagihan agar pilihan tetap terikat tagihan yang diperiksa; tombol Catat pembayaran pada daftar mengarahkan ke daftar tagihan. Popup nominal/sisa/metode/tanggal/referensi/bukti, tombol isi sebesar sisa. Rincian tagihan menampilkan riwayat dan sisa. Rincian pembayaran menampilkan konfirmasi/batal, bukti dan popup pembatalan. Hanya CONFIRMED mendapat halaman kuitansi dengan salinan identitas/nominal/penerima, cetak/Simpan PDF lewat browser serta unduh HTML; VOIDED tidak dapat menerbitkan kuitansi baru. Tidak menambah dependensi PDF.
7. Contoh idempoten dua operator, panduan tertulis/mengambang, label izin/audit, metadata skema, REPORT, status dan serah terima. Pengujian terarah/check-report/manifest/rahasia lalu commit lokal; jangan push atau membuka VS-014 otomatis.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes gagal sebelum implementasi untuk sebagian/penuh/kelebihan pembayaran, kunci/referensi ganda, tanggal/metode, pembatalan dan rollback audit. Uji dua proses nyata: pengulangan kunci sama satu pembayaran/nomor/audit dan kunci berbeda berebut sisa tanpa kelebihan. Uji relasi tenant, fakta DB/hapus, empat peran/dukungan/konteks dicabut, metode nonaktif, kuitansi batal dan bukti privat termasuk unggahan berbahaya/rollback. Sesuaikan hanya tes konkurensi invoice yang membersihkan data pengujiannya karena FK baru; tanpa menghapus data aplikasi. Jalankan kelompok Billing/dukungan/registri/peran serta komponen terdampak, Pint/TypeScript/build klien/SSR. Browser Kasir catat sebagian lalu penuh/muat ulang/kuitansi, Owner batalkan/muat ulang, Admin baca tanpa tombol tulis dan jaringan tanpa menu; desktop/320 piksel, fokus/gulir/panduan/konsol. Bukti lama yang tidak terdampak tidak diulang.

## Risiko <!-- Risks -->

Sisa dari klien dapat usang: server menghitung ulang di bawah kunci dan menolak kelebihan. Berkas bukan transaksi DB: pembersihan rollback dibatasi ke jalur baru buatan server; jangan menghapus bukti lama. Pembatalan mengubah sisa tanpa mengubah fakta lama; kuitansi yang sudah pernah dicetak tidak dapat ditarik kembali, halaman/detail menandai pembatalan dan menolak penerbitan baru. Cetak/Simpan PDF memakai kemampuan browser, bukan berkas PDF buatan server. Kuitansi dan pembayaran tidak menyatakan keadaan jaringan.
