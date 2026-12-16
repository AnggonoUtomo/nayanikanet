# REPORT — Skema, pengaturan dan konteks operator

Status: PASS
Task-ID: TASK-NN-004
VS: VS-004
Label: NUSANET-DOMAIN
Base-Commit: 9127792155bb7ba66a66ad54c0d8109b2fb45e26
Tanggal: 16 Desember 2026

## Hasil <!-- Result -->

VS-004 selesai sesuai batas [PLAN](PLAN.md) yang disetujui pengguna melalui pesan "ok, disetujui bro." [APPROVAL](APPROVAL.md) menyimpan hash byte rencana `b7e035689ef7e0118b0c29310d2276a8af60abadeb60a9a0d4e418a38ee74b26`; check-plan lulus sebelum implementasi. PLAN tetap utuh sebagai artefak persetujuan.

Modul `nusanet.operator-management` menyediakan dua migrasi aditif, model/factory/pengisi contoh, kontrak pemeriksaan akses, konteks lingkup permintaan, middleware, registry pengaturan, Action/Query, Policy, audit dan formulir WS-T16. Semua pengaturan dibaca/diubah dengan konteks operator yang diperiksa ulang; penyimpanan memakai transaksi, kunci per operator dan pemeriksaan versi. Nama/zona waktu bersumber dari operators. Nilai penagihan memakai bilangan bulat.

Empat kelompok formulir memakai komponen, tema, palet, Sonner dan panduan NusaCore. Metode pembayaran hanya Owner; Admin tidak dapat menyiasati pembatasan melalui permintaan langsung. Kunci tidak dikenal/rahasia ditolak dan tidak masuk sesi isian lama. Audit mencatat operator/pelaku serta perubahan; tampilan audit menyamarkan nilai pribadi. [Panduan pengguna](../../../docs/user-guides/OPERATOR_SETTINGS.md) mencatat aturan dan batas ketersediaan.

**Akses tenant aplikasi biasa masih ditolak**, termasuk bagi akun pusat, karena keanggotaan nyata belum tersedia. Implementasi bawaan `DenyOperatorAccess` tetap menolak; pengganti pemeriksa akses hanya berada pada tests/Support. Tidak ada rute uji, peran tenant global tambahan, sakelar demo, atau pintasan Super System. Banyak keanggotaan dan dukungan tenant lengkap belum diterima. Alur operator/Owner tetap VS-006, dukungan lengkap VS-008. Persetujuan VS-004 tidak mengubah urutan tersebut.

DB aplikasi sudah memakai 17 migrasi setelah cadangan lokal berhasil dibuat. Akun tetap tiga (dua admin aktif, satu latihan nonaktif), dua peran pusat, operator/pengaturan aplikasi masih kosong. Sebanyak 32 izin terdaftar; satu Super System mendapat seluruh izin, sedangkan Super Admin tidak diberi tiga izin tenant secara global. Sumber NusaCore tidak ditulis.

## Penyesuaian fondasi — NUSACORE-DELTA

- Metadata skema 15 menjadi 17 pada ApplicationVersion/nusacore.json; product tetap NusaCore.
- Daftar Ziggy memuat dua rute tenant.settings. CSS bidang alamat memakai token dan aset awal bersama agar render server tidak menunggu pemuatan JavaScript untuk tampil benar.
- Panduan, label izin, label kejadian/modul/subjek audit dan hitungan perubahan mengenali Pengaturan Operator. Tidak mengubah tabel audit atau memberi modul fondasi ketergantungan kelas domain NusaNet.
- Acuan pengujian diperbarui untuk 12 modul, 17 migrasi, 32 izin dan 61 penugasan izin awal: 32 Super System + 29 Super Admin. Modul probe pengujian memakai nama berbeda dari modul operator nyata.

Tidak ada dependensi/lockfile baru, tabel keanggotaan, API tenant, pekerjaan antrean, pelanggan, transaksi penagihan, koneksi atau operasi router.

## Pengujian <!-- Testing -->

| Pemeriksaan | Hasil dan batas bukti |
|---|---|
| Skema PostgreSQL pengujian | Up/down/up hanya dua migrasi baru pada `nayanikanet_testing` lulus; unik, kunci asing, status/tipe dan pengisi dua kali teruji. Tidak ada reset/fresh atau pemulihan skema DB aplikasi. |
| Pengujian gabungan PHP | 66/66 lulus, 770 pemeriksaan: skema, konteks, pengaturan, katalog, struktur DB, Super System, kompatibilitas, GlobalSettings serta audit/aktivitas/izin terkait. |
| Perapian profil setelah tinjauan | Dua pengujian terkait/21 pemeriksaan lulus. Audit kini memakai nama yang sudah dirapikan persis seperti nama tersimpan. Hasil lain yang tidak terdampak dipertahankan. |
| Komponen/panduan | 14/14 lulus; tiga tes bidang/serialisasi diulang dan lulus setelah perapian UI. Tidak mengulang seluruh suite JavaScript. |
| TypeScript, build dan format PHP | TypeScript lulus. Build klien/SSR akhir lulus; pengulangan karena temuan visual dan pemuatan CSS awal. Pint berkas PHP terdampak lulus. |
| Uji mutasi Policy | Mengganti syarat Owner menjadi Admin membuat pengujian pembatasan gagal. Berkas dipulihkan ke byte asli dan pengujian gabungan sesudahnya lulus. |
| Browser akun aplikasi | Super System/Super Admin masuk dan kembali ke Dasbor; menu tenant tidak muncul. GET tenant.settings menghasilkan 403, tanpa formulir. Super System diperiksa pada 1440/320 px, Super Admin pada 320 px. Navigasi seluler/Esc/fokus lulus. Konsol Dasbor akhir bersih; pesan resource 403 pada uji penolakan adalah hasil yang diharapkan. |
| Render server formulir | Props dari permintaan integrasi berkonteks uji dirender oleh proses SSR bundel akhir. Formulir profil dilihat di browser sebagai HTML statis pada 1440/320 px; tidak meluap, textarea 96 px, tombol 44 px, konsol pratinjau akhir bersih. Ini bukan sesi atau penyimpanan browser tenant nyata; tidak menguji klik/simpan browser tenant. |
| DB aplikasi/cadangan | Cadangan privat 57.062 byte dibuat sebelum migrasi. Ledger 15→17, akun/peran tetap, izin 32, data operator kosong. Cadangan ini belum diuji pemulihannya dan bukan penerimaan pemulihan produksi. |
| Integritas sumber | Seluruh 1.520 hash byte asli, HEAD `5a0f6f2` dan Git bersih sumber sesuai acuan impor. |

Perintah gabungan PHP dan keluaran asli tersedia pada bukti di bawah. Bukti fondasi/mockup yang tidak terdampak dipakai ulang; tidak mengulang 283 tes historis, 29 ruang kerja atau 22 kombinasi tema. Pengujian keanggotaan nyata, lintas tenant pada API/ekspor/antrean dan impersonasi lengkap mengikuti VS pemiliknya.

Temuan yang diperbaiki: acuan katalog probe bertabrakan dengan modul baru; pemeriksa HTML mengasumsikan urutan atribut dan kunci bertitik sebagai objek bersarang; nilai yang ditolak sempat masuk sesi lama; audit nama belum memakai bentuk yang dirapikan; bidang alamat/tombol perlu gaya fondasi. Pemeriksa hash sumber awal keliru menormalkan CRLF, padahal acuan impor memakai byte asli; hanya pemeriksa dikoreksi, sumber tetap utuh. Seluruh bukti akhir terkait lulus.

## Penerimaan <!-- Acceptance -->

- [x] Operator tidak valid/aktif tanpa bukti akses ditolak; akun/pelaku diperiksa ulang dan konteks dibersihkan antarpermintaan.
- [x] Pembacaan/penulisan pengaturan selalu dibatasi operator; ID operator palsu dan referensi silang ditolak.
- [x] Pengaturan bertipe, aturan tanggal, metode manual dan mode bawaan teruji; tidak menyentuh jaringan atau menerbitkan tagihan.
- [x] Formulir, Policy, audit, pengisi contoh aman diulang, panduan dan bukti tersedia sesuai batas dependensi.
- [x] Dua migrasi aditif diterapkan setelah cadangan; tidak merusak data/akun lama.
- [x] REPORT/check-report, status/serah terima, manifest dan pemeriksaan Git diselesaikan sebelum commit lokal. Push tidak diotorisasi.

## Bukti <!-- Evidence -->

- [Pengujian PHP gabungan](evidence/php-tests.json), [profil akhir](evidence/profile-final.json), [komponen/panduan](evidence/component-tests.txt), [bidang akhir](evidence/component-final.txt).
- [Uji mutasi](evidence/mutation.json), [migrasi aplikasi dan cadangan](evidence/application-migration.json), [integritas sumber](evidence/source-integrity.json).
- [Render SSR](evidence/settings-ssr.json), [penerimaan akhir](evidence/acceptance.json), [browser](evidence/browser.json), [build/format](evidence/build.json), [pemeriksaan dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json).
- [Pratinjau SSR desktop](evidence/settings-ssr-desktop.png) dan [320 px](evidence/settings-ssr-mobile.png) menggunakan data uji. HTML/props serta kredensial/cadangan/log SSR berada di penyimpanan privat yang diabaikan Git.

## Serah terima <!-- Handoff -->

Empat dari 24 VS selesai. Berikutnya persiapan PLAN VS-005 tentang isolasi tenant dan perangkat pengujian penolakan, dengan batas keanggotaan tetap dijelaskan. Jangan memulai implementasi VS-005 tanpa rencana/persetujuan tersendiri. PLAN VS-004 yang disetujui tidak diubah atau diberi centang baru; penyelesaian mengikuti laporan ini.

SSR bundel akhir berjalan pada port 13716; penunjuk PID terbaru di `storage/app/private/task-nn-004/ssr.pid` dan penunjuk VS-001/002 diperbarui. Proses masih bersifat sesi lokal, belum autostart. Worker, penjadwal, cadangan otomatis/pemulihan dan penerimaan produksi tetap mengikuti pekerjaan operasi. Tidak ada router atau sumber NusaCore yang diubah. Hasil disimpan sebagai commit lokal; push memerlukan otorisasi baru.
