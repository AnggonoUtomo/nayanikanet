# Laporan — Tautan dan tombol sesuai hak akses

Status: PASS
Task-ID: TASK-NN-UI-003
VS: VS-008
Tanggal: 21 Desember 2026
Base-Commit: 028bfe397a9c7e5266d1c2a0d43e3d38fb1fd1cf
Label: NUSACORE-DELTA; NUSANET-DOMAIN

## Hasil <!-- Result -->

`NusaPermissionLink` menjadi komponen tautan bersama dengan izin tujuan wajib. Komponen memakai keputusan efektif `auth.permissions` melalui pemeriksa izin yang sama dengan tombol/sidebar. Tanpa izin, elemen tautan/tombol, href dan titik fokus tidak dirender. Nomor/nama yang sah dibaca dapat tetap tampil melalui teks `fallback`, yaitu teks pengganti tanpa tautan.

Sebanyak 33 tautan pada 21 berkas tampilan NusaNet sudah memakai komponen ini: pelanggan/impor, langganan, tagihan, pembayaran/kuitansi, laporan, operator, koneksi dan connector. Tautan Catat pembayaran memerlukan izin mencatat pembayaran serta melihat tagihan; Tambah langganan memerlukan izin membuat langganan serta melihat pelanggan. Tautan cepat Token API pada dasbor sistem juga memerlukan izin efektif dan penanda server sekaligus.

Tombol lain yang sudah memakai NusaPermissionGuard atau keputusan Policy per objek tetap dipertahankan. Kondisi proses/formulir belum sah tetap boleh menonaktifkan tombol. Tautan profil, tema, keluar dan halaman masuk mengikuti kewenangan akun masing-masing. Tidak ada perubahan matriks peran, Policy/server, skema, seed, data bisnis, audit domain, dependensi atau sumber nusacore. Tidak ada operasi router. Mockup Android tetap ditunda.

## Pengujian <!-- Testing -->

| Bukti | Hasil |
|---|---|
| [Reproduksi](evidence/components-red.txt) | Empat tes baru gagal dahulu pada tautan connector, tambah langganan, catat pembayaran dan nomor tagihan; membuktikan tautan belum memeriksa izin tujuan. |
| [Percobaan awal](evidence/components-green.txt) | Tersisa satu fixture positif yang belum menyertakan izin tujuan tagihan dan satu pemuat tes lama yang belum mengikuti impor dasbor. Keduanya diperbaiki; bukti gagal dipertahankan. |
| [Pemulihan](evidence/components-recovery.txt) | Seluruh 32 tes komponen terkait lulus. Mencakup kontrol tanpa izin, pengguna tamu, izin kosong/dicabut, nomor transaksi tetap terbaca tanpa href, serta kontrol yang muncul kembali saat diizinkan. Stub tabel kini benar-benar menjalankan render sel, bukan menyembunyikan semua sel. |
| [Dasbor sistem](evidence/dashboard-link.txt) | Satu kasus tambahan lulus: tautan Token API memerlukan izin efektif dan penanda server. Total 33 kasus unik lulus melalui dua pelaksanaan terarah, bukan satu suite 33 kasus. |
| [TypeScript](evidence/typescript.txt) | `npm run typecheck` lulus, termasuk tipe properti Inertia dan penerusan ref. |
| [Build](evidence/build.txt) | `npm run build` klien dan SSR lulus. Proses SSR yang diperiksa sebagai milik workspace dimuat ulang memakai bundle akhir. |

PHP/Policy tidak berubah; suite domain/API yang bukti lulusnya masih berlaku tidak diulang. Perubahan setelah build hanya dokumentasi dan satu tes tambahan dasbor, tanpa perubahan sumber aplikasi. Konsol tes yang sempat memuat peringatan key berasal dari stub header lama yang mengembalikan array; stub diperbaiki memakai Fragment, lalu hasil pemulihan bersih.

## Penerimaan <!-- Acceptance -->

[Browser aktual](evidence/browser.json) membuktikan Admin Jaringan tidak mempunyai tautan ke pelanggan/tagihan/pembayaran/anggota/pengaturan atau tombol Tambah langganan pada halaman langganan, sementara tiga tautan rincian langganan yang diizinkan tetap tersedia. Desktop 1440 px dan [seluler 320 px](evidence/network-320.png) tidak meluap horizontal. Permintaan langsung ke `/tenant/customers` menghasilkan HTTP 403. Error konsol pada skenario negatif tersebut memang respons 403; halaman yang diizinkan sesudahnya bersih.

Owner tetap melihat tautan Catat pembayaran serta masing-masing tiga tautan rincian tagihan/pembayaran pada tabel pembayaran. Konsol halaman Owner bersih. Pengujian browser memakai akun contoh lokal; kombinasi izin parsial, izin dicabut dan teks pengganti dibuktikan melalui tes render, tanpa mengubah peran atau izin akun contoh.

Navigasi browser pertama sempat melewati batas 10 detik; pemeriksaan HTTP lokal berhasil 200 dan navigasi dengan batas 30 detik berhasil. Tidak ada perubahan konfigurasi layanan untuk mengatasi batas waktu tersebut.

## Bukti penutupan <!-- Evidence -->

[Pemeriksaan dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json) dan [manifest](evidence/manifest.json) mencatat pemeriksaan sebelum commit. PLAN tetap beku sesuai hash APPROVAL. Tinjauan patch memeriksa kode izin aktual, teks pengganti tanpa kontrol, pemisahan otorisasi server, penerusan ref, batas perubahan dan bukti tes. [Panduan sistem desain](../../../docs/ui-ux/DESIGN_SYSTEM.md) menjelaskan penggunaan komponen.

Tidak ada klaim seluruh aplikasi diuji ulang dengan semua akun atau perangkat Android. Pengujian difokuskan pada komponen/halaman yang berubah dan perwakilan akun yang relevan; hasil lama yang tidak terdampak dipertahankan.

## Serah terima <!-- Handoff -->

Perbaikan selesai sebagai penerimaan lanjutan VS-008; jumlah bagian fitur tetap 19/25. Commit API `028bfe3` sudah dipush sebelumnya. Hasil perbaikan ini dibuat commit lokal setelah gerbang penutupan lulus; push baru belum diotorisasi. VS-019 tetap IN_PROGRESS/NOT_VERIFIED dengan lab ditunda pengguna; VS-020–024 tidak dibuka. Mockup Android ditunda sesuai instruksi terbaru.
