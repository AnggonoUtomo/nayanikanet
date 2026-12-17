# REPORT — Pembayaran manual dan kuitansi

Status: PASS
Task-ID: TASK-NN-013
VS: VS-013
Date: 2026-12-17
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Hasil <!-- Result -->

Pembayaran manual tunai/transfer sudah dapat digunakan dari rincian tagihan. Owner/Kasir mencatat lewat popup; pembayaran sebagian mengurangi sisa dan pelunasan mengubah tagihan menjadi PAID. Nominal bilangan bulat rupiah wajib positif dan tidak melebihi sisa terbaru. Metode diperiksa terhadap pengaturan operator dan tanggal dibatasi sampai hari ini pada zona waktu operator. Admin membaca, Owner membatalkan dengan alasan/versi, Admin Jaringan tidak memperoleh menu atau nominal. Dukungan hanya membaca sesuai target; kontrol tanpa izin tidak dirender. Super System tetap satu peran dengan seluruh izin.

Satu pembayaran terkait satu tagihan. Kunci operator lalu tagihan, pemeriksaan akses segar, jumlah CONFIRMED, batas unik dan audit wajib berada dalam transaksi. UUID idempotency_key adalah kunci permintaan yang mencegah pengulangan menambah transaksi: isi sama mengembalikan pembayaran sebelumnya, termasuk sesudah VOIDED; isi berbeda ditolak. Referensi dihapus spasi tepinya dan dibandingkan tanpa membedakan huruf besar/kecil dalam operator; nomor yang dibatalkan tetap menahan referensi. Dua proses berkunci sama menghasilkan satu pembayaran/nomor/audit; dua nominal yang bersama-sama melebihi sisa hanya mengizinkan satu pemenang.

Pembatalan satu arah mempertahankan fakta, nomor, bukti dan salinan kuitansi. Sisa/status tagihan dihitung ulang tanpa pembayaran VOIDED; audit gagal membatalkan perubahan keuangan. Pelindung PostgreSQL menolak ubah fakta, hapus pembayaran dan perubahan lanjutan pembayaran batal. Tagihan dengan pembayaran CONFIRMED tetap tidak dapat dibatalkan. Tidak ada saldo kredit atau perubahan router.

Kuitansi CONFIRMED menyajikan salinan identitas, nominal, penerima dan sisa saat pembayaran; tersedia halaman cetak/Simpan PDF melalui browser serta unduh HTML tanpa dependensi baru. Pembayaran batal tetap terlihat sebagai riwayat tetapi tidak menerbitkan kuitansi baru. Dokumen yang sudah dicetak sebelumnya tidak dapat ditarik kembali. Bukti opsional JPEG/PNG/WebP/PDF maksimal 2 MiB diperiksa server, disimpan privat dengan nama buatan server, dan diunduh hanya melalui rute tenant terotorisasi sebagai lampiran/no-store/nosniff. Jalur/nama berkas pengguna tidak masuk props atau audit. Hash isi diperiksa pada pengulangan; rollback membersihkan hanya berkas baru milik transaksi tersebut.

Tabel bersama, pencarian, penyaring, pengurutan, paginasi, tampilan pribadi, label izin/audit, contoh idempoten dua operator dan [panduan tertulis](../../../docs/user-guides/PAYMENTS.md)/mengambang tersedia. Penyesuaian fondasi terbatas pada registri tabel/izin/audit dan metadata skema.

## Pengujian <!-- Testing -->

Lima tes awal gagal karena ManagePayments belum tersedia. Domain awal kemudian lulus 3 tes/32 pemeriksaan. Integrasi akhir lulus **54 tes/858 pemeriksaan** untuk pembayaran, dua proses nyata, tagihan, dukungan, kesehatan modul, peran dan otorisasi UI. Tambahan pengujian HTTP multipart, pengulangan setelah lunas, tagihan asing dan konteks dicabut lulus **1 tes/8 pemeriksaan**. Kelompok awal bertumpang tindih dan tidak dijumlahkan sebagai tes unik atau klaim seluruh suite.

Bukti mencakup sebagian/penuh/kelebihan, integer/referensi termasuk "0", metode nonaktif, tanggal operator, kunci/referensi ganda, versi lama, VOIDED akhir, perubahan/hapus langsung DB, audit gagal, MIME/ukuran berkas/rollback, unduh privat, kuitansi batal, tenant asing, peran, dukungan dan pencabutan konteks. Tes dua proses memakai database nayanikanet_testing; pembersihan hanya data pengujian sendiri dengan pelindung riwayat diaktifkan kembali dalam transaksi yang sama. Tidak ada panggilan atau penulisan router.

Satu kegagalan HTTP awal berasal dari ekspektasi Cache-Control yang terlalu persis: middleware aplikasi menambahkan perlindungan lebih kuat. Pemeriksaan diubah untuk memastikan no-store tetap ada, lalu integrasi lulus. Komponen lulus **10 tes**, termasuk kontrol/panduan sesuai izin dan popup tanpa ketergantungan crypto.randomUUID pada browser HTTP lokal. Peringatan key React perangkat tes berasal dari stub tabel yang mengembalikan array; konsol browser aktual bersih. TypeScript, build klien/SSR dan Pint lulus. Build akhir mengikutkan perbaikan teks pemisah riwayat dan penjelasan beranda; formatter akhir hanya mengubah tata letak PHP. Bukti perilaku yang masih sah tidak diulang.

Tinjauan sumber memeriksa masukan yang diizinkan, Policy/konteks segar, relasi gabungan tenant, integer, kunci/unik, fakta tetap, audit transaksional, bukti privat, rollback dan render tindakan sesuai izin. Tidak ditemukan penghalang penutupan. Sumber nusacore tetap bersih/tidak diedit; tidak ada dependensi baru.

## Penerimaan <!-- Acceptance -->

- [x] Pembayaran sebagian/penuh, sisa terbaru dan pencegahan kelebihan tersedia.
- [x] Pengulangan serta dua proses tidak menggandakan transaksi/nomor/audit.
- [x] Pembatalan Owner menjaga riwayat dan menghitung ulang tagihan.
- [x] Kuitansi dan bukti privat terotorisasi; VOIDED menolak kuitansi baru.
- [x] Isolasi operator, empat peran, dukungan dan kontrol tersembunyi diuji.
- [x] UI, contoh, panduan, build, penerimaan browser dan laporan tersedia.

Browser Kasir mencatat Rp50.000 transfer pada tagihan Februari yang sebelumnya memiliki contoh Rp25.000: sisa Rp75.000, kuitansi kedua menunjukkan salinan sisa tersebut. Kasir melunasi Rp75.000, muat ulang menunjukkan Lunas dan tombol pencatatan hilang. Owner membatalkan pembayaran Rp50.000 dengan alasan uji lokal; muat ulang menunjukkan Dibatalkan tanpa tombol kuitansi/pembatalan. Tagihan kembali Sebagian dengan pembayaran terkonfirmasi Rp100.000 dan sisa Rp50.000; Kasir kembali mendapat tombol pencatatan. Admin membaca nominal/kuitansi tanpa tombol tulis; Admin Jaringan tanpa menu Tagihan/Pembayaran.

Desktop 1440 dan seluler 320 diperiksa; popup terpusat 304 piksel pada layar 320, fokus di dalam dan halaman tidak melebar. Panduan Admin memuat gambar serta menyembunyikan instruksi tulis. Konsol akhir Owner/Kasir/Admin/Admin Jaringan tanpa error/warn. Pemilih berkas browser menolak jalur lokal alat, sehingga unggah tidak diklaim lulus melalui browser; alur unggah/unduh positif dan batasnya dibuktikan oleh HTTP multipart. Tombol cetak dan dokumen diperiksa, tetapi dialog cetak/berkas PDF hasil ekspor belum diuji. Satu pembacaan browser mengalami batas waktu tinjauan izin otomatis; tindakan pembatalan dan pemeriksaan berikutnya berhasil.

Cadangan privat **109.117 bita** dibuat sebelum migrasi aditif; pemulihan belum diuji. Skema **24**, modul **14**, izin **66**, delapan akun/dua peran global tetap. Super System satu peran dengan seluruh 66 izin. Empat pemeriksaan kompatibilitas aktual lulus. Empat pembayaran contoh/uji (tiga CONFIRMED/satu VOIDED), empat tagihan (satu DRAFT/satu VOID/dua PARTIAL), dua urutan kuitansi. Tagihan utama Rp150.000 memiliki CONFIRMED Rp100.000/sisa Rp50.000/revision 5; operator pembanding satu pembayaran Rp25.000/sisa Rp125.000. Pelanggan enam/lokasi lima/paket lima/langganan lima tetap, sesi dukungan aktif nol, tabel router tidak ada. Pengisi contoh dijalankan dua kali tanpa duplikasi.

## Bukti <!-- Evidence -->

[Gagal awal](evidence/red.txt), [domain](evidence/domain.txt), [migrasi pengujian](evidence/testing-migration.txt), [HTTP awal](evidence/domain-http.txt), [integrasi akhir](evidence/integration.txt), [HTTP bukti akhir](evidence/http-proof-final.txt), [komponen](evidence/components.txt), [TypeScript](evidence/typescript.txt), [build akhir](evidence/build-final.txt), [Pint akhir](evidence/pint-close.txt), [Pint tes tambahan](evidence/pint-test-final.txt), [migrasi aplikasi](evidence/application-migration.json), [keadaan aplikasi](evidence/runtime.json), [browser](evidence/browser.json), [desktop](evidence/payments-desktop.png), [popup 320](evidence/payment-dialog-320.png), [dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json).

## Serah terima <!-- Handoff -->

Buka **Tagihan → rincian tagihan → Catat pembayaran** sebagai Owner/Kasir. Menu **Pembayaran** menampilkan riwayat, rincian, kuitansi dan pembatalan yang diizinkan. Data uji utama masih memiliki sisa Rp50.000 untuk pemeriksaan pengguna. Bukti browser tidak menggunakan bukti transfer nyata. Tidak ada pemulihan layanan otomatis atau ketergantungan konfirmasi pada router.

Hasil sampai VS-011 sudah di-push pada 8539115. VS-012 pada ac87010 dan VS-013 disimpan sebagai commit lokal tanpa push otomatis. Status, indeks, spesifikasi VS-013 dan serah terima diperbarui; PLAN/hash persetujuan tetap utuh. Berikutnya VS-014 (laporan penagihan dan indikator kelayakan pemulihan) setelah instruksi baru; belum diimplementasikan.

Akun, cadangan, PID/log dan alat penerapan tetap privat pada through-vs008. SSR memuat build akhir; mulai otomatis sesudah Windows dihidupkan ulang belum dikonfigurasi. Jangan jalankan ulang apply-013.php karena prasyarat skema 23 sudah berubah. Tidak ada reset, penghapusan fisik data aplikasi atau penulisan router.
