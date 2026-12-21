# Laporan — REST API Android pelanggan

Status: PASS
Task-ID: TASK-NN-API-001
VS: VS-025
Tanggal selesai: 21 Desember 2026
Base-Commit: 0301eddb8a081e066d69a7c2bbced288a50bfab5
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Hasil <!-- Result -->

API pelanggan tersedia melalui HTTPS/JSON pada `/api/customer/v1`: login, logout, ganti kata sandi, profil sendiri, serta daftar/rincian langganan, tagihan terbit dan pembayaran terkonfirmasi. Sepuluh operasi terikat kontrak [OpenAPI](../../../docs/api/customer-openapi.json); [panduan API](../../../docs/api/CUSTOMER_API.md) menjelaskan format, penyaring, paginasi, kesalahan, masa berlaku dan integrasi Android.

Owner/Admin mengelola pengaktifan, penggantian kata sandi dan penonaktifan melalui popup pada rincian pelanggan. Formulir kosong saat dibuka, kata sandi tidak dipantulkan ke props/old input/audit, dan kontrol tanpa izin tidak dirender. Dukungan hanya membaca metadata; Kasir/Admin Jaringan tidak memperoleh pengelolaan. [Panduan operator](../../../docs/user-guides/CUSTOMER_ANDROID_ACCESS.md) dan panduan mengambang tersedia.

Identitas `customer_accounts` terpisah dari staf. Token Bearer berlaku maksimal 24 jam dengan kemampuan `customer:self:read`; token pelanggan/staf/connector saling ditolak. Status akun, pelanggan, operator dan modul diperiksa kembali setiap permintaan. Reset, perubahan kata sandi dan penonaktifan mencabut semua token; logout mencabut token perangkat saat ini. Login dibatasi dan pesan kegagalan seragam. Respons berisi kolom yang diizinkan, tanpa catatan internal, kredensial jaringan, pelaku audit atau bukti transfer privat.

Query domain membatasi pasangan operator/pelanggan, termasuk join dan jumlah pembayaran terkonfirmasi. Uang tetap integer rupiah; saldo tidak cocok menghasilkan HTTP 409. Tagihan DRAFT/VOID dan pembayaran VOIDED tidak ditampilkan. Paginasi mempertahankan penyaring dan batas ukuran halaman.

Perubahan fondasi terbatas pada provider autentikasi terpisah, pemeriksaan jenis identitas pada API staf, pengikatan guard izin staf ke `web`, versi skema 30, serta label izin/audit. Modul bertambah menjadi 18, izin menjadi 98; Super System tetap satu peran dengan seluruh izin. Sumber nusacore tidak diedit. Rincian alasan ada pada [keputusan](DECISIONS.md).

## Pengujian terarah <!-- Testing -->

Bukti yang tetap berlaku dipertahankan setelah interupsi; angka berikut adalah beberapa pelaksanaan terpisah, bukan satu suite gabungan.

| Bukti | Hasil dan batasnya |
|---|---|
| [Awal merah](evidence/php-red.txt) | Gagal sebagaimana diharapkan sebelum Action tersedia. |
| [API awal](evidence/php-initial.txt) | 6 tes/82 pemeriksaan lulus: identitas, data sendiri, penolakan lintas pelanggan/operator, metadata/izin dan rahasia. |
| [Siklus token](evidence/php-lifecycle.txt) | 3 tes/33 pemeriksaan lulus: pencabutan, status segar, audit/validasi dan batas login. |
| [Regresi awal](evidence/php-regression.txt) | 57 tes: 47 lulus, 9 gagal, 1 error, 1 risky. Penyebab guard Spatie dan cakupan penghitung rute diperbaiki. Bukti gagal tetap disimpan. |
| [Pemulihan](evidence/php-recovery.txt) | 22 tes/321 pemeriksaan lulus, mencakup seluruh kasus gagal tadi serta tautan paginasi pelanggan. |
| [Batas akhir](evidence/php-final-boundaries.txt) | 3 tes/55 pemeriksaan lulus: dukungan terkendali hanya membaca, Admin mengelola setelah pemisahan antarmuka modul, dan kesesuaian sepuluh rute/kontrak. |
| [Komponen awal](evidence/components-initial.txt), [pemulihan](evidence/components-recovery.txt) | Benturan pembersihan berkas sementara diperbaiki; 18 tes komponen lulus. |
| [TypeScript](evidence/typescript-initial.txt), [build](evidence/build.txt), [Pint](evidence/pint.txt) | TypeScript tanpa diagnostik, build klien/SSR lulus; 34 berkas PHP diformat, kode keluar 0. Berkas TypeScript kosong merupakan keluaran tanpa diagnostik, bukan laporan suite. |
| [Kontrak](evidence/contract-validation.json) | OpenAPI 3.1, 10 operasi/19 skema, referensi tersedia. Tujuh respons HTTPS aktual diperiksa terhadap bagian skema yang didukung: jenis, required, kolom tambahan, enum, pola, batas dan format. Pemeriksa OpenAPI formal NOT_AVAILABLE; tidak menambah dependensi. |

Seluruh 11 kasus unik CustomerMobileApiTest memperoleh bukti lulus melalui pelaksanaan terarah di atas; tidak mengklaim satu pelaksanaan penuh 11 kasus atau seluruh suite proyek. Perubahan PHP terakhir hanya pemformatan, sehingga hasil logika yang masih sah tidak diulang sebagai ritual penutupan.

## Penerimaan aktual <!-- Acceptance -->

- [HTTPS](evidence/https-api.json) memakai CA Laragon tervalidasi: profil/daftar/rincian HTTP 200, token pelanggan pada API staf ditolak, tagihan pihak lain 404, konteks operator dari query ditolak 422, perubahan kata sandi/logout mencabut token. Pengaktifan Owner dan reset Admin pada rute Web aktual menghasilkan HTTP 303.
- [Kelanjutan HTTPS](evidence/https-resumed.json) memakai token baru setelah interupsi dua hari; tujuh respons aktual menjadi masukan pemeriksaan kontrak. Token lama yang sudah kedaluwarsa tidak dipakai sebagai bukti pencabutan.
- [Reset lewat browser](evidence/browser-reset-http.json) membuktikan token yang baru aktif langsung ditolak 401 dan login dengan kata sandi baru berhasil. [Penonaktifan lewat browser](evidence/https-revoked.json) kembali menolak token aktif dengan 401, status akun nonaktif dan token berlaku nol.
- [Ringkasan browser](evidence/browser.json), [popup 320 px](evidence/access-dialog-320.png), [tampilan akhir](evidence/access-desktop.png): Owner memakai popup, formulir awal kosong, fokus di dialog, lebar dialog 304 px pada layar 320 px, tanpa luapan horizontal; desktop 1440 px dan konsol akhir tanpa error/peringatan. Pengujian Admin aktual melalui HTTP dan PHPUnit; tidak diklaim sebagai sesi browser Admin terpisah.
- [Keadaan akhir](evidence/runtime.json): skema 30/modul 18/izin 98, delapan akun staf/dua peran global, Super System satu peran/98 izin, empat pemeriksaan kompatibilitas lulus. Dua belas tabel bisnis/jaringan lama identik terhadap salinan sebelum migrasi; empat tagihan/empat pembayaran/lima langganan tetap. Sisa utama Rp50.000 dan pembanding Rp125.000.
- Satu akun pelanggan contoh kini nonaktif, revisi 6, token nol. Sesi dukungan aktif nol, delapan profil jaringan tanpa ACTIVE, lima connector uji seluruhnya REVOKED. Dua router/satu tugas baca/satu pengamatan lama tetap; tidak ada kontak atau perubahan router.

Migrasi aditif telah dijalankan pada database testing yang diperiksa namanya dan database aplikasi setelah [cadangan sebelum migrasi](evidence/backup-before.json). Cadangan privat 207.115 byte, SHA256 `be17ac8cfea45f350fe93cc57ee37b713fa2cfd6f91835eeb3e8052eb6114895`; **pemulihan cadangan belum diuji**. [Sinkronisasi aplikasi](evidence/application-sync.json) juga membuktikan pengisi contoh dua kali idempoten tanpa mengubah kata sandi/aktivasi lama.

## Bukti dan pemeriksaan penutupan <!-- Evidence -->

Rujukan utama adalah berkas pada tabel dan daftar di atas. [Pemeriksaan dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json) dan [manifest](evidence/manifest.json) melengkapi pemeriksaan patch/index sebelum commit. Manifest dihitung dari blob Git yang akan disimpan, dengan mengecualikan berkas manifest itu sendiri. PLAN dan hash persetujuan tetap utuh. Pemindaian mencakup nilai rahasia lokal yang dikenal dan larangan jalur runtime privat; bukan klaim audit keamanan menyeluruh.

Penerimaan ini bersifat lokal. Aplikasi Android asli belum dibuat/diuji, alamat produksi/perangkat Android belum diuji, pemeriksa OpenAPI formal belum tersedia, dan pemulihan cadangan belum dibuktikan. Hal tersebut tidak dinyatakan lulus. Pengujian perangkat router VS-019 tetap ditunda/NOT_VERIFIED sesuai keputusan pengguna dan tidak termasuk penerimaan VS-025.

## Serah terima <!-- Handoff -->

VS-025 COMPLETE, jumlah selesai 19/25. Owner/Admin dapat membuka **Pelanggan → rincian pelanggan → Aktifkan akses Android**, menetapkan kata sandi privat dan memberikan kode operator/nomor pelanggan kepada pemiliknya. Tidak ada kata sandi umum atau akses pelanggan contoh aktif yang ditinggalkan.

Gunakan OpenAPI/panduan untuk pengembangan Android berikutnya. Kode Android atau perluasan API membutuhkan tugas tersendiri. VS-019 tetap IN_PROGRESS dengan lab ditunda pengguna; VS-020–024 tidak dibuka. Status dan catatan serah terima diperbarui. Hasil disimpan sebagai commit lokal setelah pemeriksaan penutupan; **tidak ada otorisasi push baru**.
