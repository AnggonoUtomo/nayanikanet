# REPORT — Keanggotaan dan peran tetap

Status: PASS
Task-ID: TASK-NN-007
VS: VS-007
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Hasil <!-- Result -->

Pengguna Operator menyediakan tabel/paginasi/tampilan pribadi terikat operator dan formulir bersama. Owner mengelola empat peran; Admin hanya Kasir/Admin Jaringan; dua peran tersebut tidak mengelola anggota atau pengaturan. Akun baru wajib aktivasi; akun global aktif terverifikasi boleh ditetapkan lewat email tepat tanpa mengubah identitas/sandi/peran global. Akun pusat dan duplikasi ditolak. Penangguhan hanya berlaku pada operator terkait. Tidak ada peran khusus.

Owner terakhir dilindungi pada perubahan keanggotaan dan jalur akun global (hapus/nonaktif/ganti email/penugasan peran platform). Jembatan peristiwa fondasi memeriksa domain tanpa menulis lintas domain. Tambahan rencana mencatat temuan presisi/versi: migrasi aditif 19 menambah penghitung revision, sehingga versi lama tidak berulang saat nilai kembali sama. Cadangan sebelum migrasi dibuat; akun/data lama dipertahankan. Hash PLAN asli tetap utuh.

## Pengujian <!-- Testing -->

Tes awal gagal: Action/rute belum ada dan perubahan akun global masih bisa memutus Owner terakhir. Gabungan keanggotaan/onboarding/pengaturan/isolasi/pengguna: 36 tes, 277 pemeriksaan lulus. Sesudah perluasan penjagaan penugasan peran platform, ulang terarah keanggotaan/AccessControl/onboarding: 24 tes, 242 pemeriksaan lulus. Termasuk batas peran, duplikasi, lintas tenant, tampilan palsu, Owner terakhir, akun pusat, audit gagal menggulung balik, versi lama setelah peran bolak-balik dan penangguhan terisolasi. Angka kelompok bukan jumlah unik. Pint, TypeScript dan build klien/SSR lulus; build tidak diulang setelah perubahan akhir yang hanya PHP/dokumentasi.

Browser nyata membuktikan aktivasi email/login tiga staf dan Owner pembanding; penambahan pengguna global terverifikasi melalui UI; penangguhan A menolak sesi A sedangkan B tetap dapat diakses; pemulihan A; pembatasan tombol Admin; ukuran 1440/320 dan konsol Owner bersih. Resource 403 pada Kasir saat akses dicabut adalah hasil penolakan yang diharapkan.

## Penerimaan <!-- Acceptance -->

- [x] Matriks empat peran ditegakkan server dan UI.
- [x] Tidak ada peran khusus; peran platform tetap terpisah.
- [x] Keanggotaan unik, Owner terakhir, versi dan isolasi operator teruji.
- [x] Delapan akun lokal, dua operator aktif, enam keanggotaan aktif; dua peran platform dan 38 izin terdaftar. Akun pusat memiliki nol keanggotaan.
- [x] Audit, pengisi contoh lokal, panduan dan navigasi tersedia.

## Bukti <!-- Evidence -->

[Pengujian](evidence/php.txt), [regresi akhir](evidence/php-owner-final.txt), [runtime](evidence/runtime.json), [browser](evidence/browser.json), [migrasi/cadangan](evidence/application-migration.json), [tambahan rencana](ADDENDUM.md), [build](evidence/build.txt), [TypeScript](evidence/typescript.txt), [dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json), [panduan](../../../docs/user-guides/OPERATOR_MEMBERS.md). Cadangan belum diuji pemulihannya. Fitur bisnis pelanggan/tagihan/jaringan tetap tahap berikutnya, tidak diklaim tersedia.

## Serah terima <!-- Handoff -->

Lanjut VS-008 sesuai otorisasi pengguna. Data empat peran sudah nyata/aktif sehingga target dukungan dapat menggunakan keanggotaan sebenarnya. Kredensial/tautan hanya privat through-vs008; tidak dicantumkan di laporan. Skema 19, tidak ada push, reset, dependensi baru, router atau perubahan sumber nusacore. Commit lokal setelah pemeriksaan laporan/manifest.
