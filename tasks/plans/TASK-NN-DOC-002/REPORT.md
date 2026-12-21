# Laporan - Panduan siklus kerja lengkap dan PDF bergambar

Status: PASS
Task-ID: TASK-NN-DOC-002
VS: VS-003
Tanggal: 21 Desember 2026
Base-Commit: 21105e2
Label: NUSACORE-DELTA; NUSANET-DOMAIN

## Hasil <!-- Result -->

Instruksi pengguna untuk panduan rinci dari awal sampai akhir, secara global dan menurut peran, dalam Bahasa Indonesia sederhana serta screenshot sudah dipenuhi. Sumber [user-guide.json](../../../resources/content/user-guide.json) memuat 31 bab: petunjuk, alur umum, matriks hak, aktivasi, operator, pengaturan/anggota, paket/pelanggan/impor/lokasi/langganan, tagihan/penerbitan/pembayaran/kuitansi/laporan, jaringan/connector/diagnostik/router, API pelanggan, penutupan, pemeliharaan, enam jalur peran dan kendala/istilah. Setiap bab mencantumkan pelaksana, prasyarat, letak menu, langkah, hasil, pemeriksaan dan kendala.

Halaman **Akun > Panduan pengguna** (`/account/guide`) tersedia di sidebar/palet dengan daftar isi, pencarian isi, pilihan bacaan dan unduhan PDF. Sheet **?** tetap tersedia, dilengkapi tautan ke bab terkait dan PDF. Memilih bacaan peran tidak mengganti akun atau hak. Tautan tindakan usaha tidak ditanam ke naskah; menu aplikasi tetap memakai izin efektif. Konteks sesi operator pada halaman panduan diperiksa ulang melalui resolver yang sudah ada agar menu kerja yang sah tetap tersedia. Konteks kedaluwarsa/tidak sah tidak memberi menu tenant, tetapi staf tetap dapat membaca dokumentasi. Autentikasi web staf dan Gate identitas diterapkan pada halaman/unduhan; token pelanggan tidak membuka keduanya. Unduhan hanya menerima tujuh nama publikasi tetap, tanpa masukan jalur berkas.

Ada 12 screenshot nyata dengan akun/data contoh, nomor, keterangan dan peran: halaman panduan, pemilih operator, paket, popup pelanggan, langganan, tagihan, pembayaran, kuitansi, laporan, koneksi, diagnostik dan router. Gambar diambil dari halaman baca atau popup kosong; tidak menyimpan transaksi/token atau menghubungi perangkat. Foto menampilkan bagian layar yang relevan; formulir/halaman panjang tetap dapat digulir dalam aplikasi. Kondisi jaringan contoh tidak dianggap bukti perangkat.

[Naskah lengkap](../../../docs/user-guides/USER_GUIDE.md), halaman aplikasi dan seluruh PDF memakai sumber isi yang sama. Generator memakai Chrome terpasang dengan profil sementara khusus workspace; renderer Windows membuka dan merender semua halaman. Tidak menambah dependensi. Panduan modul lama diperbarui untuk membuang klaim akses tertunda, penagihan yang belum tersedia, isian rupiah lama, versi connector lama dan batas developer yang sudah diganti keputusan Super System.

| Publikasi | Bab | Halaman A4 |
|---|---:|---:|
| [Lengkap](../../../output/pdf/user-guide/panduan-lengkap.pdf) | 31 | 50 |
| [Super System](../../../output/pdf/user-guide/panduan-super-system.pdf) | 26 | 45 |
| [Super Admin](../../../output/pdf/user-guide/panduan-super-admin.pdf) | 11 | 22 |
| [Owner](../../../output/pdf/user-guide/panduan-owner.pdf) | 25 | 44 |
| [Admin](../../../output/pdf/user-guide/panduan-admin.pdf) | 22 | 38 |
| [Kasir](../../../output/pdf/user-guide/panduan-kasir.pdf) | 12 | 24 |
| [Admin Jaringan](../../../output/pdf/user-guide/panduan-admin-jaringan.pdf) | 12 | 25 |

## Pengujian terarah <!-- Testing -->

- [Tes panduan](evidence/guide-tests.txt): lima kasus PHP/77 pemeriksaan lulus, meliputi tamu/nonaktif, baca staf tanpa pemberian izin bisnis, tujuh unduhan sah/nama lain 404, token pelanggan 401, navigasi Owner tetap tersedia dan konteks operator palsu tidak memberi hak. [Kasus navigasi merah](evidence/navigation-red.txt) gagal sebelum pemulihan konteks, lalu lulus dalam hasil akhir.
- [Tes publikasi dan bantuan](evidence/publication-tests.txt): 11 kasus JavaScript lulus. Sumber isi/semua gambar cocok hash manifest, tujuh PDF cocok sidik isi dan pilihan bab peran, naskah mencakup isi sumber, bantuan singkat tetap menyaring langkah menurut izin. ApplicationShellTest juga lulus 10 kasus/148 pemeriksaan pada pelaksanaan terpisah; sumber perilaku lama tidak diubah lagi setelah bukti tersebut.
- [Build](evidence/build.txt), [TypeScript](evidence/typescript.txt) dan [Pint](evidence/pint.txt) lulus. SSR proyek ini dimuat ulang setelah build. TypeScript yang tidak menghasilkan keluaran berarti perintah berhasil dengan kode keluar nol.
- [Pemeriksaan halaman PDF](evidence/pdf-pages.json): ketujuh PDF berhasil dibuka dan **248 dari 248 halaman** dirender serta tidak kosong. Seluruh lembar kontak final ditinjau; sampul, daftar isi, tabel peran/istilah, gambar, nomor halaman dan halaman akhir terbaca tanpa tumpang tindih atau pemotongan teks. Halaman rinci juga diperiksa. Manifest publikasi menyimpan hash sumber/gambar/PDF, daftar bab dan jumlah halaman.

Pembuatan awal Chrome dibatasi sandbox pada proses GPU; perintah yang sama berhasil dalam eksekusi terotorisasi dengan profil workspace sendiri, tanpa mematikan validasi keamanan atau memasang paket. Pemeriksaan visual awal menemukan catatan pendek pada halaman tersendiri; jarak dan pengelompokan hasil diperbaiki lalu semua PDF dibuat/dirender ulang. Hanya bukti keluaran final yang menjadi dasar penerimaan.

## Penerimaan aplikasi <!-- Acceptance -->

[Catatan browser](evidence/browser.json) dan [bukti seluler](evidence/mobile-guide.png) mencatat desktop 1440/1100 px serta 320 px. Pilihan Kasir + pencarian kuitansi menyaring bab dan menunjuk PDF Kasir; Admin Jaringan + pencarian jalur peran menampilkan satu bab/PDF yang benar. Pencarian tanpa hasil memberi petunjuk menghapus pencarian. Lebar dokumen 320 px pada layar 320 px, kontrol 44 px dan tidak ada gambar rusak.

Dari bantuan Pelanggan akun Owner, **Baca alur lengkap** menutup sheet dan membuka `#pelanggan`; judul bab berada sekitar 95 px di bawah atas layar, termasuk setelah muat ulang. Navigasi operator Owner tetap tersedia setelah konteks server diverifikasi. Admin Jaringan membuka panduan melalui sidebar dan tetap tanpa tautan pelanggan/paket/tagihan/pembayaran/laporan keuangan. Unduhan PDF lengkap pada browser HTTPS memberi HTTP 200; konsol akhir Owner/Super System/Admin Jaringan bersih. Semua kombinasi hak domain tidak diulang karena Policy/domain tidak berubah.

## Bukti dan tinjauan <!-- Evidence -->

[Data tetap](evidence/data-unchanged.json): 12 tabel bisnis/jaringan identik dengan dasar yang sudah diterima, tagihan/pembayaran tetap 4/4, skema 30. Super System tetap satu akun/satu peran/98 izin/membership nol; akun pelanggan contoh nonaktif dan audit pemilihan operator tetap satu. Sumber nusacore diperiksa baca saja: bersih pada 5a0f6f2, tidak diedit. Tidak ada migrasi, perintah perangkat, perubahan peran atau dependensi.

[Tinjauan](evidence/review.txt) mencakup konsistensi alur dengan Policy, otorisasi endpoint, konteks opsional yang diverifikasi ulang, nama publikasi tetap, escaping React/HTML, aksesibilitas, tata letak dan batas tahap. [Gerbang dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json) dan [manifest](evidence/manifest.json) melengkapi penutupan. PLAN/hash persetujuan tetap beku.

## Serah terima <!-- Handoff -->

TASK-NN-DOC-002 selesai sebagai penyempurnaan bantuan VS-003. Jumlah VS selesai tetap **19/25**. VS-019 tetap IN_PROGRESS/NOT_VERIFIED, pengujian perangkat ditunda pengguna; VS-020-024 tidak dibuka. Panduan menyatakan pemetaan MANAGED, operasi penghentian/pemulihan router dan aplikasi Android belum tersedia. Pembayaran tidak otomatis memulihkan layanan.

Origin/main sudah dipush sampai 21105e2 sebelum tugas ini. Hasil panduan dibuat commit lokal setelah gerbang selesai, tanpa otorisasi push baru. Pembaruan berikutnya mengubah sumber JSON lalu menjalankan generator, renderer dan tes terarah sesuai [petunjuk pemeliharaan](../../../docs/user-guides/README.md). Tunggu arahan pengguna berikutnya.
