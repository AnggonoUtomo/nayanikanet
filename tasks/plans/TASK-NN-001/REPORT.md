# REPORT — Penerimaan fondasi lokal NusaNet

Status: PASS
Task-ID: TASK-NN-001
VS: VS-001
Label: NUSACORE-DELTA
Tanggal: 16 Desember 2026
Base-Commit: bb8b73379f025b1fd93d2943aed4a3d78a7f5327

## Hasil <!-- Result -->

Fondasi aplikasi nyata dapat digunakan di [alamat lokal](http://nayanikabillingnet.test/login). PostgreSQL aplikasi `nayanikanet` dan pengujian `nayanikanet_testing` dibuat terpisah, masing-masing dengan 15 migrasi. Role `nayanikanet` tidak memiliki hak superuser, membuat DB/role, atau replikasi. Kedua DB sebelumnya tidak ada; tidak ada data lama yang dihapus/reset.

Dua akun awal privat aktif: Super System dan Super Admin. Akun dibuat melalui aksi fondasi dan haknya ditetapkan melalui mekanisme yang diaudit. Kata sandi acak hanya berada di berkas lokal yang diabaikan Git, dengan akses folder dibatasi ke pengguna Windows saat ini dan SYSTEM. Lokasi pegangan pengguna: `storage/app/private/task-nn-001/AKUN_LOKAL.txt`. Konfigurasi rahasia DB tetap di `.env` tujuan; nilainya tidak dicatat di sini.

Layanan perenderan sisi server (SSR) berjalan dari hasil build akhir workspace tujuan, hanya pada `127.0.0.1:13716`. Empat dokumen HTTP asli tanpa JavaScript memuat judul/render server dan data penyambungan React: dasbor, pengaturan global, profil, dan daftar modul. Browser nyata membuktikan halaman interaktif, login/logout, pembatasan peran dan tampilan kecil.

MailHog lokal pada `127.0.0.1:1025` menerima pesan uji dan aktivasi NusaNet; tidak ada pengiriman email keluar. Pengaturan pengirim/aktivasi disimpan melalui UI dan tetap ada setelah muat ulang. Dua akun awal tetap dapat dipakai ketika aktivasi untuk akun baru dinyalakan. Akun latihan tanpa peran melalui verifikasi wajib, klik ulang aman, dan menghasilkan tepat satu audit aktivasi; setelah pemeriksaan akun itu dinonaktifkan. DB aplikasi berisi tiga akun dengan dua yang aktif; DB uji berisi nol akun setelah rangkaian pengujian.

Seluruh 1.520 file terlacak sumber NusaCore, commit, keadaan Git dan `.env` sumber tetap sama. Tidak ada modul domain, migrasi tenant, koneksi router, perubahan lockfile, pemasangan dependensi, layanan autostart OS atau push pada tugas ini.

## Perbaikan yang diperlukan selama penerimaan

1. Pengujian lama pada `ExampleTest` mengunci nama NusaCore dan memeriksa seluruh API seolah hanya empat rute Identity. Pengujian kini membuktikan nama aplikasi turunan dapat dikonfigurasi, empat rute Identity tetap tepat, serta seluruh 20 operasi API tepat sesuai kontrak OpenAPI fondasi. Tidak ada rute baru yang dibuat untuk meluluskan pemeriksaan.
2. `ModuleDatabaseStructureTest` masih menghitung 13 migrasi. Diselaraskan ke baseline aktual 15, sekaligus memeriksa lokasi/pemilik migrasi pengaturan email dan kewajiban verifikasi akun. Metadata/migrasi produksi tidak diubah.
3. Browser/SSR menemukan Profil kosong karena `verification.notice` tidak ada pada daftar Ziggy. Dua nama rute yang memang dipakai UI, `verification.notice` dan `verification.send`, ditambahkan ke daftar yang diizinkan. Pengujian regresi gagal sebelum perbaikan, kemudian lulus. Guard, Policy, middleware dan tanda tangan aktivasi tetap berlaku.
4. Tombol tutup navigasi seluler berukuran 36 px. CSS khusus panel navigasi diperbaiki menjadi 44 × 44 px; fokus tetap masuk panel dan kembali ke pemicu melalui `Esc`. Perubahan CSS memerlukan build akhir dan pemeriksaan ukuran ulang.

Perbaikan terbatas pada penerimaan fondasi di tujuan dan diberi label `NUSACORE-DELTA`. Pembatasan pengujian tetap kuat: daftar API diperiksa tepat, dua migrasi tambahan diperiksa pemiliknya, dan rute verifikasi diperiksa URI/metodenya. Tidak ada test yang dilewati atau pemeriksaan keamanan yang dilonggarkan.

## Pengujian <!-- Testing -->

| Pemeriksaan | Hasil |
|---|---|
| Persetujuan pengguna dan `check-plan` sebelum implementasi | Lulus; hash PLAN yang ditinjau tetap `712352f1a1850337e2bfca35d00528ee5dc37d5ab944888f9cbbe627d6cb83d5` |
| Koneksi/role/skema/penyimpanan | Lulus; dua DB tujuan, 15 migrasi masing-masing, skema metadata 15, 29 izin, dua peran platform |
| PHP awal | 278/281 lulus; tiga kegagalan acuan lama dicatat dan diperbaiki berdasarkan kontrak aktual |
| Pengujian ulang dua berkas acuan | 5/5 lulus, 29 pemeriksaan |
| Regresi Ziggy sebelum perbaikan | Gagal sesuai masalah yang ditemukan di browser |
| Regresi Ziggy + identitas/email/halaman pengguna | 19/19 lulus, 206 pemeriksaan |
| PHP akhir setelah perbaikan konfigurasi | **283/283 lulus, 3.367 pemeriksaan** |
| Build klien/SSR akhir setelah CSS berubah | Lulus, tanpa peringatan; layanan SSR dijalankan ulang dari bundel final |
| Komponen/penyimpanan preferensi yang relevan | 10/10 lulus; bukti 38 pengujian komponen dan TypeScript impor yang tidak terdampak tetap dipakai ulang |
| Pint pada konfigurasi/PHP yang berubah | Lulus |
| HTTP/SSR dan logout | Empat halaman 200 dengan isi render server; logout dan akses tamu diarahkan ke login |
| Browser, email, peran, seluler | Lulus; tidak ada luapan halaman pada 320 px, input email 46 px, tombol tutup 44 px, fokus/`Esc` benar |
| Konsol browser dan log SSR akhir | Tidak ada error/warning/issue baru; log kesalahan proses SSR final kosong |
| Pemasangan/doctor/kompatibilitas | Tidak ada temuan kritis; empat peringatan doctor dan tujuh peringatan readiness dicatat di bawah |
| Integritas sumber dan pemindaian rahasia | Sumber tetap utuh; pemeriksaan berkas yang akan dikomit dicatat pada bukti akhir |

Rangkaian PHP penuh diulang setelah konfigurasi Ziggy bersama berubah, karena daftar rute itu dipakai banyak halaman. Setelah lulus tidak diulang lagi untuk perubahan dokumentasi. TypeScript tidak diulang karena tidak ada perubahan TS/TSX atau dependensinya. Build diulang karena CSS berubah; SSR/HTTP/browser terakhir memakai hasil akhir tersebut.

## Penerimaan dan batas hasil <!-- Acceptance -->

- [x] Commit sumber dan baseline diketahui; tests dan metadata aktual tersedia.
- [x] Lingkungan, akun, data, konfigurasi dan proses tujuan terpisah dari sumber.
- [x] Penyimpanan fondasi, login/logout, dua peran platform, pengaturan/email dan verifikasi lokal terbukti berjalan.
- [x] Pengujian PHP, build, SSR, browser, serta regresi masalah yang ditemukan lulus.
- [x] Sumber tidak diubah; bukti, panduan dan serah terima tersedia.
- [x] VS-001 diterima untuk lingkungan lokal sesuai PLAN; belum menyatakan siap produksi.

Doctor mempunyai empat peringatan: belum ada worker ekspor, sinyal penjadwal, uji pemulihan cadangan, dan konfigurasi produksi yang diterima. Readiness menambahkan pengawas runtime, autostart OS dan cadangan otomatis yang belum diterima, sehingga total tujuh peringatan. Tidak ada temuan kritis. SSR saat ini proses lokal sesi; perlu dimulai kembali setelah berhenti/restart. Instalasi autostart dan bukti operasi/pemulihan produksi tetap pekerjaan berikutnya sesuai cetak biru.

Label NusaCore/satu organisasi masih muncul pada bagian UI fondasi; penyesuaian merek lengkap termasuk VS-002. Persetujuan visual mockup VS-003 belum diberikan. Tidak ada operator, keanggotaan tenant atau penagihan persisten yang dibuat; implementasi domain tetap belum dimulai.

## Bukti <!-- Evidence -->

- [Koneksi dan penyimpanan](evidence/database.json), [SSR/HTTP akhir](evidence/http-ssr.json), [browser](evidence/browser.json), [integritas sumber](evidence/source-integrity.json), [ringkasan akhir](evidence/VERIFICATION.json).
- [PHP awal](evidence/php-initial.json), [perbaikan acuan](evidence/php-baseline-focused.json), [regresi Ziggy gagal](evidence/php-ziggy-red.json), [regresi lulus](evidence/php-ziggy-green.json), [PHP akhir](evidence/php-final.json).
- [Diagnostik dan peringatan](evidence/diagnostics.json), [pemindaian berkas commit](evidence/secret-scan.json).
- [Dasbor desktop](evidence/dashboard-desktop.png), [dasbor 320 px](evidence/dashboard-320.png).
- [Panduan lokal](../../../docs/foundation/NUSANET_LOCAL_SETUP.md), [pemetaan kebutuhan](../../../docs/foundation/NUSACORE_REQUIREMENT_MAPPING.md).

## Serah terima <!-- Handoff -->

Pengguna dapat membuka alamat lokal dan membaca pegangan akun privat pada workspace. Jangan memasukkan berkas privat, `.env`, cookie pengujian, pesan/tautan aktivasi atau log mentah ke Git. Bukti publik hanya berisi hasil tersaring. Manifest berisi hash blob Git yang dinormalisasi ke LF; pengecualian runtime/dependensi tetap berlaku.

Setelah `check-report` dan pemeriksaan akhir lulus, simpan commit lokal TASK-NN-001, tanpa push. Berikutnya adalah PLAN VS-002 untuk identitas merek dan integrasi proyek turunan; tidak memulai VS tersebut pada tugas ini. Sebelum VS-004, persetujuan visual VS-003 tetap harus dicatat. Gunakan kembali bukti penerimaan yang masih sah dan jalankan ulang hanya bagian yang terdampak perubahan berikutnya.
