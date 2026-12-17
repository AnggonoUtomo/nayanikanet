# REPORT — Laporan penagihan dan kelayakan pemulihan

Status: PASS
Task-ID: TASK-NN-014
VS: VS-014
Date: 2026-12-18
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Hasil <!-- Result -->

**Laporan penagihan** sudah tersedia untuk Owner/Admin/Kasir: tabel bersama dengan pencarian, periode, keadaan, kolom, pengurutan, paginasi dan tampilan pribadi. Ringkasan seluruh hasil memuat total terbit, pembayaran CONFIRMED, sisa dan jumlah lewat tempo; draf/VOID dikecualikan. Saldo dihitung dari total dikurangi pembayaran terkonfirmasi, termasuk beberapa pembayaran sebagian. Saldo sumber yang tidak cocok ditandai, bukan diperbaiki diam-diam. Umur dikelompokkan belum lewat/1–7/8–30/lebih 30 hari. Tanggal acuan memakai kalender operator dan hanya menentukan umur; saldo tetap keadaan saat dimuat, bukan rekonstruksi historis.

Ekspor CSV langsung mengikuti seluruh hasil penyaring, urutan serta kolom terlihat, maksimal 10.000 baris. Token terenkripsi terikat pelaku/operator/penyaring/hash isi dan berlaku sepuluh menit. Data berubah atau token kedaluwarsa menolak ekspor dan meminta muat ulang. Pembacaan halaman/ekspor memakai transaksi REPEATABLE READ, yaitu keadaan data yang konsisten selama proses baca. Audit ekspor wajib sebelum respons diberikan; tanpa berkas publik atau arsip unduhan. CSV melindungi teks yang dapat dibaca sebagai rumus spreadsheet. Bukti dan referensi bebas pembayaran tidak disertakan. Ekspor domain umum berantre CT-038/WS-T18 tetap VS-024.

Beranda operator menggunakan Query baca Billing dan CustomerService: jumlah pelanggan/langganan aktif, ringkasan periode dan tren enam periode tagihan yang benar-benar tersimpan. Pembayaran dikelompokkan menurut periode tagihan dan mencakup semua tanggal penerimaan; ini bukan arus kas berdasarkan tanggal pembayaran. Jaringan menampilkan belum tersedia/UNKNOWN, bukan kesehatan palsu. Model baca tidak menjadi sumber kebenaran. Waktu diamati tersedia; sesudah lima menit UI menandai data mungkin berubah dan menyediakan muat ulang.

Indikator pada dasbor dan rincian tagihan memeriksa seluruh tagihan terbit layanan lintas periode. Keadaan tanpa tagihan, masih bersisa, layak ditinjau secara penagihan dan saldo perlu diperiksa dibedakan. Tagihan satu periode lunas belum cukup bila periode lain masih bersisa. Dasbor menampilkan lima layanan terbaru beserta status bisnisnya. Layanan Diakhiri tidak dipulihkan hanya karena saldo nol. Keadaan router tetap UNKNOWN dan indikator tidak mengirim perintah jaringan.

Policy memeriksa akses/konteks segar. Admin Jaringan memperoleh indikator tanpa nominal di props maupun UI, tanpa menu laporan. Dukungan membaca sesuai target dan tidak mengekspor. Kontrol tanpa izin tidak dirender, termasuk angka keuangan pada dasbor jika props keliru berisi nilai. Tiga izin baru terdaftar; Super System tetap satu peran dengan semua izin. Pengisi contoh memakai data tagihan/pembayaran dua operator yang sudah ada. [Panduan tertulis](../../../docs/user-guides/BILLING_REPORTS.md), panduan mengambang dan gambar khusus jaringan tanpa nominal tersedia. Sumber nusacore tidak diedit; tidak ada migrasi, dependensi baru, perubahan uang/status atau penulisan router.

## Pengujian <!-- Testing -->

Tes awal gagal karena BillingReport belum ada, kemudian karena Policy belum didaftarkan. Domain awal lulus 1 tes/10 pemeriksaan. Penempatan rute laporan sempat mewarisi awalan tenant.invoices sehingga navigasi manifest gagal; rute dipindah ke kelompok tanpa awalan tersebut dan HTTP awal lulus 3 tes/39 pemeriksaan.

Integrasi akhir lulus **59 tes/935 pemeriksaan**: tujuh kasus laporan, pembayaran, tagihan, dukungan, kesehatan modul, peran sistem dan otorisasi UI. Tambahan pengikatan token pada pelaku lain dalam operator sama serta pencabutan keanggotaan lulus **1 tes/4 pemeriksaan**. Pemeriksaan akhir membatasi masukan ekspor hanya token (penyaring tidak dapat diganti lewat badan permintaan); dua kasus terdampak untuk ekspor normal dan akses/kolom lulus **2 tes/18 pemeriksaan**. Kelompok awal bertumpang tindih dan tidak dijumlahkan sebagai tes unik; tidak mengklaim seluruh suite. Tes tambahan sempat memakai enum REVOKED yang tidak tersedia; data uji diperbaiki ke SUSPENDED lalu hanya kasus itu diulang.

Bukti mencakup sebagian/penuh/VOIDED, periode/keadaan/pencarian literal, penolakan pengurutan berbahaya/tampilan asing, umur pada batas 0/1/7/8/30/31 hari dan pergantian hari Asia/Jayapura, kelayakan lintas periode/tanpa tagihan/saldo tidak cocok. Tiga belas tagihan membuktikan ringkasan 13 pada halaman 10 dan halaman berikutnya 3, sementara CSV tetap memuat 13 hasil. Query paginasi memakai salinan agar tidak membatasi ringkasan. Token asing/rusak/usang/kedaluwarsa ditolak; kolom terlihat dan pelindung rumus CSV diuji. Pengujian batas ekspor memeriksa penolakan jumlah 10.001, bukan uji beban 10.000 baris nyata. Audit gagal menolak unduhan. Tes mencegah HTTP/antrean jaringan dan tidak mengubah router.

Ekspektasi rumus CSV awal memakai pelolosan HTML sehingga gagal pada teks CSV yang sudah benar; pemeriksaan diubah ke teks mentah. Komponen akhir lulus **12 tes**, termasuk kontrol laporan/panduan dan dasbor tanpa nominal meskipun props berisi angka. TypeScript dan build klien/SSR lulus. Build penerimaan terakhir mengikuti perapian kisi kartu dan warna tren sesuai tema. Pint lulus; bukti perilaku yang tidak terdampak dipertahankan. Peringatan key React perangkat tes berasal dari stub header, sementara konsol browser akhir bersih.

Tinjauan sumber memeriksa batas modul dan pembacaan lintas domain melalui Query, tidak ada mutasi uang/status, cakupan operator pada invoice maupun agregasi pembayaran, integer rupiah, daftar penyaring/pengurutan/kolom, Policy segar, pembatasan dukungan, token/hash/masa berlaku, transaksi konsisten, lampiran/no-store/nosniff, audit wajib dan perlindungan rumus. Jalur ekspor tabel umum tidak diberi kemampuan export; unduhan laporan melalui aksi khusus yang memeriksa token. Tidak ada temuan yang menghalangi penutupan.

## Penerimaan <!-- Acceptance -->

- [x] Laporan, ringkasan, umur, periode, penyaring dan paginasi memakai data operator aktual.
- [x] Tunggakan dihitung, bukan status tersimpan atau pemicu jaringan.
- [x] Ekspor seluruh penyaring/kolom, token usang/kedaluwarsa, audit dan isolasi diuji.
- [x] Dasbor sesuai peran, waktu data/keadaan kosong/usang dan indikator lintas periode tersedia.
- [x] Kelayakan hanya indikator; tidak ada tindakan jaringan otomatis.
- [x] Contoh idempoten, panduan, browser, build dan laporan tersedia.

Browser Owner melihat satu tagihan terbit utama: total Rp150.000, terkonfirmasi Rp100.000, sisa Rp50.000, belum lewat tempo karena jatuh tempo Februari 2027. Owner dan Kasir berhasil mengunduh CSV 197 bita dengan nilai tersebut. Kasir memilih lewat tempo sehingga hasil kosong/nol, lalu mengganti penyaring lewat kontrol UI dan tagihan kembali terlihat. Desktop 1440 dan seluler 320 tidak melebar; bidang tanggal 46 piksel. Admin melihat ringkasan/tren periode Februari dan tautan laporan. Admin Jaringan melihat status/indikator tanpa nominal atau menu laporan. Gambar panduan jaringan berbeda dan tidak mengandung angka keuangan; instruksi periode keuangan disembunyikan.

Setelah lebih dari lima menit, penanda usang muncul secara nyata. Tab lama sempat menerima 409 setelah pergantian build selama pekerjaan; muat ulang penuh memuat build baru, lalu tombol Muat ulang menghasilkan HTTP 200 dan waktu diamati baru. Chrome memberi peringatan unduhan blob melalui HTTP lokal, tetapi CSV berhasil; ini bukan klaim lingkungan HTTPS produksi. Konsol keempat akun setelah muat ulang akhir tanpa error/warn. Gambar panduan laporan/jaringan termuat dan tindakan mengikuti izin. Teks pemisah yang rusak akibat pembacaan encoding alat diperbaiki dan diverifikasi pada build akhir.

Sinkronisasi izin tanpa migrasi mempertahankan hash data dasar; pengisi contoh dijalankan dua kali tanpa perubahan data. Aplikasi tetap skema **24**, modul **14**, izin **69**, delapan akun/dua peran global. Super System satu peran/69 izin, empat pemeriksaan kompatibilitas aktual lulus. Empat pembayaran (tiga CONFIRMED/satu VOIDED), empat tagihan, lima langganan, enam pelanggan/lima lokasi/lima paket tetap. Tiga audit ekspor tersimpan dari penerimaan browser. Laporan utama sisa Rp50.000 dan pembanding Rp125.000; pembanding lewat tempo kelompok 8–30 hari. Sesi dukungan aktif nol dan tabel router tidak ada. Cadangan privat VS-013 tetap tersedia, belum diuji pemulihan; tahap ini tidak membutuhkan migrasi atau cadangan baru.

## Bukti <!-- Evidence -->

[Gagal awal](evidence/red.txt), [domain lulus](evidence/domain-final.txt), [HTTP awal](evidence/http-routes.txt), [integrasi akhir](evidence/integration.txt), [tambahan akses](evidence/access-final.txt), [ekspor akhir](evidence/export-final.txt), [Pint ekspor akhir](evidence/pint-export-final.txt), [komponen akhir](evidence/components-final.txt), [TypeScript](evidence/typescript-final.txt), [build penerimaan](evidence/build-acceptance.txt), [Pint](evidence/pint.txt), [Pint tes tambahan](evidence/pint-additional.txt), [sinkronisasi aplikasi](evidence/application-sync.json), [keadaan aplikasi](evidence/runtime.json), [browser](evidence/browser.json), [laporan desktop](evidence/report-desktop.png), [laporan 320](evidence/report-320.png), [dasbor](evidence/dashboard-desktop.png), [dasbor jaringan](evidence/network-desktop.png), [pemeriksaan dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json).

## Serah terima <!-- Handoff -->

Buka **Laporan penagihan** sebagai Owner/Admin/Kasir. Pada **Beranda Operator**, pilih periode Februari 2027 untuk contoh tagihan utama yang sudah memiliki pembayaran; periode Desember operator utama belum mempunyai tagihan terbit sehingga ringkasan nol merupakan data nyata. Admin Jaringan membaca indikator tanpa angka keuangan. Selalu muat ulang sebelum keputusan terbaru; indikator tidak menyatakan keadaan router atau menjalankan pemulihan.

Hasil VS-012/013 sudah di-push pada **6ca6e23** atas instruksi pengguna, lokal/remote terverifikasi sama sebelum tahap ini. VS-014 dibuat sebagai commit lokal setelah pemeriksaan dokumen/manifest/rahasia, tanpa push otomatis. PLAN/hash persetujuan tetap utuh; status, indeks, spesifikasi dan serah terima diselaraskan. Berikutnya VS-015 siklus hidup profil koneksi jaringan setelah instruksi baru; tidak dibuka otomatis.

SSR memuat build penerimaan akhir; mulai otomatis setelah Windows menyala belum dikonfigurasi. Akun, PID/log dan skrip penerapan/pemeriksa tetap privat di through-vs008. Jangan menjalankan ulang apply-013.php karena skema sudah berubah; apply-014.php hanya sinkronisasi izin/contoh yang idempoten. Sumber nusacore Git bersih; tidak ada reset, penghapusan fisik aplikasi atau koneksi router.
