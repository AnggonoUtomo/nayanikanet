# REPORT — Lokasi layanan dan paket internet

Status: PASS
Task-ID: TASK-NN-010
VS: VS-010
Date: 2026-12-17
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Hasil <!-- Result -->

Owner/Admin dapat mencatat beberapa lokasi melalui rincian pelanggan, menambah/edit lewat popup dan menghapus lunak lokasi tanpa riwayat layanan. Pelanggan arsip tidak menerima lokasi baru/perubahan. Kunci asing gabungan operator/pelanggan, konteks segar, versi dan kunci transaksi mencegah referensi lintas operator serta penimpaan perubahan lama. Riwayat lokasi tetap menghalangi hapus pelanggan.

Menu Paket internet menyediakan tabel server, pencarian, penyaring, paginasi, tampilan pribadi dan popup tambah/edit. Kode unik per operator; harga bulat rupiah 0–999999999999, tanpa float atau pembulatan. Status Aktif/Nonaktif disimpan melalui editor. Sesuai [penjelasan mockup yang disetujui](ADDENDUM.md), penonaktifan mempertahankan layanan lama dan menutup pemilihan paket baru. Ini menggantikan penolakan penonaktifan pada rancangan awal PLAN; hash PLAN asli tetap utuh.

Kontrak PackagePriceSnapshot mengembalikan salinan data/harga paket aktif. Perubahan paket tidak menulis langganan atau tagihan. Informasi pemakaian dan pemeriksa referensi lokasi siap disambungkan pada VS-011. Belum ada langganan/tagihan nyata; package_code pada impor pelanggan tetap kosong agar paket tidak diabaikan diam-diam atau membuat layanan tersirat.

Izin efektif, sidebar/palet, panduan, audit dan contoh dua operator tersedia. Kasir/Admin Jaringan tidak memperoleh pengelolaan; sesi dukungan hanya membaca sesuai target. Tindakan tanpa izin tidak dirender dan server tetap menolak. Audit tidak menyimpan alamat, catatan atau deskripsi bebas. Perubahan fondasi terbatas pada registri tabel, label izin/audit, ikon dan versi skema. Sumber NusaCore asal tidak diedit.

## Pengujian <!-- Testing -->

Dua tes awal gagal karena Action belum tersedia. Pemeriksaan awal menemukan kunci struktur audit yang kurang; ditambahkan sebelum pengujian berikutnya. Kelompok katalog/dukungan awal lulus 18 tes/305 pemeriksaan. Setelah mengikuti aturan penonaktifan pada mockup, katalog dan pendaftaran/status operator lulus 14 tes/155 pemeriksaan. Satu tes tambahan memakai tabel langganan sementara pada koneksi pengujian: pemakaian terdeteksi, lokasi terpakai tidak dapat dihapus, penonaktifan paket/harga baru tidak mengubah status/harga layanan lama, dan pemilihan paket nonaktif ditolak; lulus 1 tes/8 pemeriksaan. Tabel sementara bukan implementasi VS-011 atau migrasi aplikasi.

Integrasi pelanggan/impor, otorisasi UI, registri modul dan peran sistem lulus 42 tes/548 pemeriksaan. Kelompok komponen/panduan lulus 12 tes; setelah penjelasan paket diperbarui, hanya empat tes komponen pelanggan/katalog terdampak diulang dan lulus. Kelompok saling tumpang tindih; tidak dijumlahkan sebagai tes unik. Bukan klaim seluruh suite.

TypeScript, build klien/SSR dan Pint lulus. Build akhir diulang karena penjelasan status paket berubah; bukti lain yang tidak terdampak dipertahankan. Pint terakhir merapikan impor tes tambahan. Tinjauan sumber memeriksa cakupan operator, batas nominal, transaksi/audit, versi, penyajian teks aman dan tampilan tanpa izin. Tidak ada temuan yang menghalangi penyelesaian.

Browser Owner nyata membuktikan tambah paket, perubahan harga menjadi Rp185.000, status Nonaktif serta hasil setelah muat ulang. Lokasi uji ditambah, diedit dan dihapus lunak; dua lokasi contoh tetap terlihat setelah muat ulang. Popup berada di tengah layar; tabel/panel/dialog pada 320 piksel tidak melebarkan halaman. Desktop 1440 piksel diperiksa. Kasir masuk ke konteks operator contoh tanpa navigasi pelanggan/paket. Konsol akhir pada paket, rincian pelanggan dan Kasir tanpa error/warn. Pemilihan opsi otomatis sempat memakai nilai teknis alih-alih teks; diperbaiki menjadi Nonaktif dan hasil tersimpan diverifikasi.

## Penerimaan <!-- Acceptance -->

- [x] Beberapa lokasi per pelanggan, popup, versi dan hapus lunak tersedia.
- [x] Referensi lintas operator ditolak Action/rute dan kunci asing DB.
- [x] Katalog paket, kode unik, harga integer dan status aktif/nonaktif tersedia.
- [x] Salinan harga tetap utuh; paket nonaktif tidak dapat dipilih untuk layanan baru.
- [x] Pemakaian paket/lokasi diuji dengan data langganan sementara tanpa mengubah layanan lama.
- [x] Izin empat peran, dukungan, audit wajib, contoh idempoten, panduan dan penerimaan browser tersedia.

Basis data aplikasi: cadangan privat dibuat sebelum migrasi aditif; pemulihan cadangan belum diuji. Skema 21, modul 13, izin 52; akun tetap delapan dan peran global dua. Super System tetap satu peran dengan seluruh 52 izin. Empat pemeriksaan kompatibilitas aktual lulus. Empat lokasi terlihat, lima dipertahankan termasuk lokasi uji terhapus lunak; lima paket termasuk paket uji nonaktif. Operator pembanding tetap dua lokasi/dua paket contoh. Tiga audit paket uji dan tiga audit lokasi uji sesuai tindakan browser. Pelanggan lama tidak diubah; sesi dukungan aktif nol, tabel langganan aplikasi belum ada.

## Bukti <!-- Evidence -->

[Gagal awal](evidence/red.txt), [domain awal](evidence/domain-first.txt), [katalog/dukungan](evidence/catalog-support.txt), [katalog/status operator akhir](evidence/catalog-final.txt), [paket yang digunakan](evidence/used-package.txt), [integrasi](evidence/integration.txt), [komponen/panduan](evidence/components.txt), [komponen akhir](evidence/components-final.txt), [TypeScript](evidence/typescript.txt), [build akhir](evidence/build-final.txt), [Pint](evidence/pint.txt), [Pint tes tambahan](evidence/pint-final.txt), [penerapan migrasi](evidence/application-migration.json), [keadaan aplikasi](evidence/runtime.json), [browser](evidence/browser.json), [paket desktop](evidence/packages-desktop.png), [lokasi desktop](evidence/locations-desktop.png), [popup 320 piksel](evidence/package-dialog-320.png), [pemeriksaan dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json).

## Serah terima <!-- Handoff -->

Periksa menu **Paket internet** serta **Pelanggan → rincian → Lokasi pemasangan** sebagai Owner/Admin. [Panduan pengguna](../../../docs/user-guides/SERVICE_CATALOG.md) menjelaskan batas fitur dan pengelolaan status. SSR lokal memakai build akhir; akun dan penunjuk proses tetap privat pada through-vs008. Proses lokal belum mempunyai pengaturan mulai otomatis setelah Windows dimulai ulang.

VS-011 berikutnya menyelesaikan layanan berlangganan. Gunakan kunci operator yang sama, relasi gabungan dan kontrak salinan harga di dalam transaksi pemilihan layanan; paket yang sudah nonaktif harus ditolak untuk layanan baru. Penagihan tetap VS-012. Tidak membuka tahap berikutnya otomatis. Commit lokal setelah pemeriksaan laporan/manifest/rahasia, tanpa push baru. Tidak ada dependensi baru, reset, penghapusan fisik data aplikasi atau operasi router.
