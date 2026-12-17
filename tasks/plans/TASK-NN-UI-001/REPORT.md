# REPORT — Komponen mengikuti hak akses

Status: PASS
Task-ID: TASK-NN-UI-001
VS: VS-008
Date: 2026-12-17
Label: NUSACORE-DELTA; NUSANET-DOMAIN

## Hasil <!-- Result -->

Komponen tindakan tanpa hak akses tidak dirender: simpan pengaturan operator, panel aktivitas terlarang, masuk operator/keanggotaan tidak aktif, kotak penugasan peran/izin di luar wewenang dan simpan tampilan pribadi selama dukungan. Pengaturan operator/global baca saja menampilkan nilai sebagai teks, bukan editor nonaktif. Matriks peran dilindungi tetap memperlihatkan status izin tanpa kontrol perubahan.

Tautan cepat beranda operator mengikuti izin masing-masing melalui NusaPermissionGuard. Sidebar dan palet sudah memakai izin efektif dari UiAuthorization; keduanya diperiksa dan dipertahankan. Kelompok/tindakan kosong tidak muncul. Aturan wajib ini ditambahkan pada AGENTS dan panduan dukungan. Tidak mengubah matriks peran atau kewenangan server. Profil, notifikasi pribadi dan preferensi tetap mengikuti kemampuan akun masing-masing, walaupun tidak memerlukan peran tenant.

## Pengujian <!-- Testing -->

Lima regresi awal gagal sebelum perubahan. Regresi tambahan simpan tampilan dan editor baca saja juga gagal dahulu. Kelompok komponen/otorisasi/panduan/tabel lulus 25 tes; setelah perbaikan teks baca saja hanya pengaturan/tampilan terdampak diulang, 10 tes lulus. Pengujian akhir visibilitas diperluas untuk pengaturan global dan penugasan peran: delapan tes lulus. Angka kelompok saling tumpang tindih, bukan jumlah unik.

PHP terarah menghasilkan 12 tes lulus dan satu kesalahan pada tes baru karena Inertia memberikan Collection (kumpulan data), bukan array. Konversi pada tes diperbaiki; tes empat peran saja diulang dan lulus dengan 94 pemeriksaan. Pencabutan izin, penolakan akses langsung serta sesi dukungan tetap teruji. Pint merapikan berkas tes. TypeScript serta build klien/SSR akhir lulus; build diulang karena tampilan baca saja berubah, tanpa mengulang tes server yang tidak terdampak.

Browser nyata: Owner baca saja tidak mempunyai tombol simpan/pengelolaan anggota/simpan tampilan; Admin biasa melihat simpan pada profil usaha tetapi tidak pada metode pembayaran; nilai metode tetap terbaca sebagai teks tanpa input. Profil Admin tidak menampilkan panel audit terlarang. Kasir dan Admin Jaringan hanya melihat navigasi yang sesuai, tanpa tautan cepat anggota/pengaturan. Palet Kasir tidak memuat perintah terlarang. Super System melihat matriks peran dilindungi tanpa kotak perubahan atau tombol simpan izin. Tampilan 1440/320 px diperiksa; halaman metode akhir 320 px tidak melebar. Konsol akhir bersih. Sesi dukungan pemeriksaan ditutup, tidak mengubah pengaturan/data bisnis.

## Penerimaan <!-- Acceptance -->

- [x] Komponen tindakan yang tidak diizinkan disembunyikan, termasuk pintasan.
- [x] Informasi baca tetap tersedia tanpa editor yang menyesatkan.
- [x] Tindakan yang sah tetap muncul; nonaktif sementara hanya untuk proses/isian/status yang relevan.
- [x] Empat peran dan sesi dukungan mengikuti kewenangan; URL langsung tetap ditolak server.
- [x] Tidak ada perubahan sumber NusaCore, migrasi, dependensi, router, matriks peran atau VS-009.

Penerimaan untuk fitur aplikasi yang sudah tersedia sampai VS-008. Bukan klaim fitur pelanggan/penagihan/jaringan berikutnya sudah tersedia. Mockup statis tidak diubah. Bukti browser memakai akun lokal yang sudah ada; tidak membuat akun atau sesi palsu.

## Bukti <!-- Evidence -->

[Gagal awal](evidence/red.txt), [regresi tabel](evidence/table-red.txt), [regresi baca saja](evidence/readonly-red.txt), [komponen](evidence/components-final.txt), [pengaturan akhir](evidence/readonly-final.txt), [visibilitas akhir](evidence/visibility-final.txt), [PHP awal](evidence/php.txt), [empat peran akhir](evidence/php-roles-final.txt), [Pint](evidence/pint-final.txt), [TypeScript akhir](evidence/typescript-readonly.txt), [build akhir](evidence/build-readonly.txt), [browser](evidence/browser.json), [gambar akhir 320 px](evidence/admin-methods-320.png), [dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json).

## Serah terima <!-- Handoff -->

Muat ulang aplikasi untuk aset terbaru. SSR lokal telah memakai build terakhir; penunjuk proses tetap privat pada through-vs008. Kredensial tidak berubah dan tidak masuk bukti/Git. Commit lokal sesudah laporan, manifest dan pemindaian rahasia lulus. Tidak ada push. Tetap menunggu pemeriksaan pengguna sebelum VS-009.
