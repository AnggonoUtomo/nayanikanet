# REPORT — Siklus hidup layanan berlangganan

Status: PASS
Task-ID: TASK-NN-011
VS: VS-011
Date: 2026-12-17
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Hasil <!-- Result -->

Owner/Admin dapat membuat beberapa layanan per pelanggan dan lokasi melalui popup pada rincian pelanggan. Menu **Langganan** menyediakan tabel server, pencarian, penyaring, pengurutan, paginasi, tampilan pribadi serta rincian. Tombol tambah pada daftar mengarahkan ke pemilihan pelanggan; pelanggan aktif, lokasi tersedia dan paket aktif wajib dipilih. Layanan baru Tertunda (`PENDING`). Kode/nama/kecepatan/harga bulanan paket disalin oleh server dalam transaksi; uang tetap integer rupiah. Awal penagihan adalah tanggal pertama bulan yang dipilih, Januari 2000 sampai Desember 2099.

Selama Tertunda, lokasi, paket dan bulan awal dapat diperbaiki lewat popup. Paket yang sama mempertahankan salinan harga lama, termasuk ketika katalog sudah berubah atau nonaktif; pemilihan paket aktif lain mengambil salinan baru. Setelah aktif, data awal tidak dapat diedit pada tahap ini. Perpindahan yang tersedia: Tertunda ke Aktif/Diakhiri, Aktif ke Ditangguhkan/Diakhiri, Ditangguhkan ke Aktif/Diakhiri. Diakhiri adalah keadaan akhir. Alasan 5–500 karakter dan versi terbaru wajib untuk perubahan status.

Kunci operator dan layanan, pemeriksaan konteks segar, versi, kunci permintaan unik per operator dan audit wajib dalam transaksi melindungi penulisan. Pengulangan pembuatan dengan kunci/masukan sama mengembalikan layanan sebelumnya; masukan berbeda pada kunci sama ditolak. Kunci asing gabungan pada PostgreSQL memastikan pelanggan/lokasi/paket milik operator yang tepat, termasuk lokasi milik pelanggan tersebut. Layanan belum Diakhiri menghalangi arsip pelanggan; semua riwayat layanan menghalangi hapus pelanggan/lokasi. Tidak ada penghapusan layanan. Audit menyimpan pelaku/operator/perubahan status tanpa menyalin alasan bebas.

Admin Jaringan hanya membaca identitas layanan, lokasi, paket dan status; harga serta alasan dihilangkan dari data respons dan tampilan. Pilihan kolom tersimpan tetap tunduk pada izin. Kasir belum mendapat akses. Dukungan pusat hanya membaca sesuai peran target tanpa penulisan layanan. Kontrol tanpa izin tidak dirender dan Policy tetap menolak akses server. Super System tetap satu peran dengan seluruh izin. Perubahan fondasi terbatas pada registri tabel, label izin/audit dan versi skema; sumber nusacore asal tidak diedit.

Pengisi contoh dua operator dan [panduan pengguna](../../../docs/user-guides/SUBSCRIPTIONS.md) tersedia. Gambar panduan menggunakan tampilan Admin Jaringan tanpa nominal. Impor CSV tetap khusus pelanggan dengan package_code kosong; pengaitan paket dilakukan eksplisit setelah lokasi dicatat. Status bisnis tidak menulis router, tidak menyatakan keadaan jaringan dan tidak menerbitkan tagihan/pembayaran. Pemetaan jaringan boleh belum ada.

## Pengujian <!-- Testing -->

Tes awal gagal karena Action belum tersedia. Kelompok domain bertahap membuktikan beberapa layanan, percobaan ulang/salinan harga, seluruh matriks transisi, versi/keadaan akhir, batasan DB, referensi silang, pilihan tidak aktif, audit gagal membatalkan transaksi, empat peran, dukungan dan konteks yang sudah dicabut. Satu tes referensi awal memakai model pelanggan yang belum dimuat ulang setelah arsip; fixture diperbaiki dan kasus itu lulus. Tes katalog yang sebelumnya memakai tabel langganan sementara diganti agar menguji skema/Action langganan nyata.

Integrasi akhir lulus **63 tes/967 pemeriksaan**: langganan, katalog, pelanggan, dukungan, otorisasi UI, peran sistem dan kesehatan modul. Kelompok komponen/panduan lulus **13 tes**. Matriks status memakai pencegahan HTTP liar dan antrean palsu; tidak ada HTTP terkirim atau tugas antrean. Sumber ditinjau untuk cakupan operator, relasi, nominal, penguncian, versi, kewenangan efektif dan penghilangan data sensitif. Tidak ada temuan yang menghalangi penutupan. Bukti percobaan ulang dan batas unik/kunci tersedia; bukan klaim pengujian dua proses langganan bersamaan pada tahap ini.

Penerimaan browser menemukan crypto.randomUUID tidak tersedia pada HTTP lokal. Regresi komponen yang menghapus API tersebut gagal sebelum perbaikan. Kunci UUID kemudian dibuat server dan dipertahankan selama popup terbuka; **enam tes komponen terdampak** serta **satu tes empat peran/53 pemeriksaan** lulus. TypeScript dan build klien/SSR diulang setelah perubahan ini dan lulus; SSR lokal memakai bundel akhir. Pint lulus, termasuk perapian impor Query setelah perbaikan HTTP. Bukti integrasi lain tetap sah dan tidak diulang. Kelompok saling tumpang tindih, tidak dijumlahkan sebagai tes unik atau klaim seluruh suite.

Browser Owner nyata membuktikan tambah Tertunda, edit lokasi/paket, aktivasi bisnis, tangguhkan, pulihkan dan akhiri, dengan muat ulang. Harga akhir Rp250.000 dan awal Januari 2027 sesuai data tersimpan. Alat pengisian bulan sempat tidak mengubah nilai input native; validasi menolak isian kosong. Pengisian melalui papan ketik kemudian berhasil dan bulan tersimpan diverifikasi. Popup tetap di tengah dengan fokus di dalamnya; pada layar 320 piksel halaman dan dialog tidak melebar. Desktop 1440 piksel diperiksa.

Admin Jaringan masuk melalui akun nyata dan melihat daftar tanpa harga/tombol tambah maupun navigasi pelanggan/paket. Rincian layanan Tertunda juga tanpa harga/alasan/tombol ubah/status, sehingga pengujian hak akses tidak hanya mengandalkan layanan terminal. Daftar/rincian/panduan pada 320 piksel tidak melebar; gambar panduan benar-benar termuat. Konsol akhir Owner dan Admin Jaringan tanpa error/warn.

## Penerimaan <!-- Acceptance -->

- [x] Beberapa layanan per pelanggan/lokasi, popup tambah/perbaikan dan relasi tenant terlindungi.
- [x] Salinan paket/harga integer, awal bulan dan percobaan ulang tersedia.
- [x] Seluruh matriks status, versi dan keadaan akhir diuji tanpa efek samping jaringan.
- [x] Referensi layanan nyata menghalangi arsip/hapus yang tidak sah.
- [x] Owner/Admin mengelola; Admin Jaringan hanya membaca tanpa nominal; Kasir dan penulisan dukungan ditolak.
- [x] Audit wajib, contoh idempoten, panduan, browser, build dan laporan tersedia.

Migrasi aplikasi dilakukan secara aditif setelah cadangan privat 88.323 bita dibuat; cadangan belum diuji pemulihan. Skema 22, modul 13, izin 57 dan empat pemeriksaan kompatibilitas aktual lulus. Delapan akun/dua peran global tetap; Super System satu peran dengan 57 izin. Lima layanan contoh/uji tersimpan: dua Aktif, dua Tertunda, satu Diakhiri. Dua layanan operator pembanding tetap. Layanan uji browser memiliki revision 6, paket CONTOH-50, harga Rp250.000, awal 2027-01-01, lokasi Jalan Contoh Lokal 2 dan enam audit sesuai tindakan. Jumlah pelanggan enam/lokasi lima/paket lima tetap; sesi dukungan aktif nol. Tidak ada tabel tagihan/router.

## Bukti <!-- Evidence -->

[Gagal awal](evidence/red.txt), [domain awal](evidence/domain-first.txt), [domain bertahap](evidence/domain.txt), [referensi akhir](evidence/references-final.txt), [integrasi](evidence/integration.txt), [komponen/panduan](evidence/components.txt), [regresi HTTP gagal](evidence/http-popup-red.txt), [regresi HTTP akhir](evidence/http-popup-final.txt), [peran setelah perbaikan HTTP](evidence/roles-http.txt), [TypeScript akhir](evidence/typescript-http.txt), [build akhir](evidence/build-http.txt), [Pint](evidence/pint.txt), [Pint Query akhir](evidence/pint-http.txt), [penerapan migrasi](evidence/application-migration.json), [keadaan aplikasi](evidence/runtime.json), [browser](evidence/browser.json), [Admin Jaringan desktop](evidence/network-desktop.png), [popup status 320 piksel](evidence/status-dialog-320.png), [pemeriksaan dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json).

## Serah terima <!-- Handoff -->

Periksa menu **Langganan**, atau **Pelanggan → rincian → Langganan pelanggan** sebagai Owner/Admin. Akun dan penunjuk proses/cadangan tetap privat pada through-vs008; kredensial tidak berubah. SSR memakai hasil build akhir, tetapi belum mempunyai pengaturan mulai otomatis setelah Windows dimulai ulang. Jangan menjalankan ulang skrip apply-011.php: migrasi sudah selesai dan prasyarat skema awal telah berubah.

Perapian status dokumentasi TASK-NN-DOC-001 sudah menjadi commit lokal 3c98ed3. Status, indeks tugas, catatan serah terima dan spesifikasi VS-011 diselaraskan dengan laporan ini; PLAN beku tidak diedit. VS-012 mengenai pengaturan penagihan/tagihan bulanan menjadi tugas berikutnya setelah instruksi baru. Hasil baru dibuat sebagai commit lokal setelah pemeriksaan laporan/manifest/rahasia, tanpa push otomatis. Tidak ada dependensi baru, reset, penghapusan fisik data aplikasi atau operasi router.
