# Laporan — Satu alur contoh untuk pelatihan awal

Status: PASS
Task-ID: TASK-NN-DEMO-001
VS: VS-024
Label: NUSANET-DOMAIN
Date: 2026-12-27
Acceptance: COMPLETE

## Hasil pekerjaan <!-- Result -->

Pengguna menyetujui [PLAN](PLAN.md) melalui jawaban **"setuju bro"**. [APPROVAL](APPROVAL.md) mencatat hash e2ffae6738778a7b12f3411306e7e3a6b8485e56381c194b873908e37876dbcc; check-plan PASS. Naskah PLAN tetap beku, termasuk status DRAFT pada saat penyusunannya.

Tersedia `LifecycleExampleSeeder` dan satu perintah `php artisan nusanet:seed-lifecycle --operator=LATIHAN-NUSANET --confirm-training`. Perintah terdaftar melalui modul Laporan dan operasi, tanpa mengubah DatabaseSeeder atau pengisi akun/izin lama. Seeder hanya menerima terminal pada lingkungan lokal/testing, operator khusus aktif, Owner yang memenuhi aturan akun dan seluruh Policy terkait, serta target yang belum berisi data bisnis/jaringan.

Cerita membuat satu pelanggan/lokasi fiktif, paket 20 Mbps Rp150.000, langganan Tertunda lalu Aktif, satu tagihan Draf lalu terbit, pembayaran Rp100.000, penangguhan administratif manual, pelunasan Rp50.000, pengaktifan kembali manual, pengakhiran langganan dan arsip pelanggan. Kedua pembayaran terkonfirmasi serta kuitansi tetap tersimpan; sisa Rp0. Pelunasan dicatat saat langganan masih Ditangguhkan. Pembayaran tidak otomatis memulihkan layanan. Setelah diakhiri, langganan tidak lagi menjadi calon tagihan berikutnya.

Penulisan melalui Action domain dan satu transaksi dengan kunci operator. Audit mencatat tindakan yang benar-benar dijalankan dengan Owner yang digunakan. Penanda penyelesaian menyimpan hash isi cerita untuk pemeriksaan ulang; bukan kredensial atau bukti jaringan. Pengulangan mempertahankan identitas, periode, nomor urut, tagihan, pembayaran dan audit. Benturan, data berubah atau konfigurasi jaringan menyebabkan penolakan, bukan penimpaan/reset.

[Panduan pembina](../../../docs/training/LIFECYCLE_EXAMPLE.md) menjelaskan prasyarat, perintah, cerita berurutan, menu/filter, tugas tiap peran, dua saldo kuitansi, laporan dan pemecahan masalah. Tiga gambar contoh lama diberi keterangan asalnya. Panduan ditautkan dari indeks instalasi dan panduan pengguna; tidak mengubah PDF yang sudah diterbitkan.

## Pengujian <!-- Testing -->

- Tes awal gagal karena kelas pengisi belum tersedia, sebelum implementasi dibuat.
- Pengujian akhir `php vendor/phpunit/phpunit/phpunit --filter=LifecycleExample --no-progress`: **15/15 lulus, 154 pemeriksaan**, seluruh penulisan pada PostgreSQL nayanikanet_testing.
- Dua proses PHP nyata: satu membuat dan satu memakai hasil yang sama; tetap satu pelanggan/langganan/tagihan, dua pembayaran, satu nomor tagihan, dua nomor kuitansi dan satu audit penyelesaian.
- Pengujian mencakup pembatalan pada tahap akhir, pengulangan melintasi bulan, batas pergantian tahun/zona waktu, lingkungan produksi, konfirmasi, target, Owner, Policy, metode pembayaran, data terhapus sementara, konfigurasi jaringan dan data contoh yang diubah.
- Hash seluruh akun, keanggotaan, role, permission dan tabel penghubung, operator/pengaturan serta jaringan tetap sama. Pelanggan operator pembanding juga tetap sama. Tidak ada HTTP keluar, antrean pekerjaan, email, notifikasi atau pemanggilan transport.
- Permintaan halaman aplikasi melalui kernel HTTP/Inertia berhasil membaca pelanggan Diarsipkan, langganan Diakhiri, tagihan Lunas, dua kuitansi serta laporan terkonfirmasi Rp150.000/sisa Rp0. Ini bukan pengujian visual browser baru.
- Pemeriksaan gaya PHP terarah, struktur/tautan cetak biru, persetujuan, perbedaan Git dan laporan dijalankan. Bukti lengkap dicatat pada [direktori bukti](evidence/README.md).

## Penerimaan dan batas hasil <!-- Acceptance -->

Bagian fitur pengisi data/panduan diterima melalui pemeriksaan teknis sesuai PLAN. Tidak ada perubahan role/permission, akun, keanggotaan, kata sandi, Policy, skema, dependensi, UI, sumber NusaCore atau perangkat. Tidak membuat keputusan penerimaan aplikasi atas nama akun lain.

Pemeriksaan baca saja pada basis data workspace menemukan **operator LATIHAN-NUSANET belum ada**. Seeder belum dijalankan pada basis data bisnis aktif. Penanggung jawab perlu menyiapkan operator/Owner melalui aplikasi pada salinan pelatihan, kemudian menjalankan perintah yang didokumentasikan. Ini prasyarat penggunaan yang memang direncanakan, bukan pengisian otomatis atau perubahan akses tersembunyi.

Status produksi tidak berubah: 25/25 VS aplikasi telah diterima dengan pengecualian terdahulu; pemeriksaan lokasi dan batas perangkat/publik tetap berlaku. Penanganan dependensi masih ditunda pengguna. Keberhasilan contoh administratif tidak membuktikan PPPoE, modem pelanggan, gateway atau kesiapan server nyata.

## Bukti <!-- Evidence -->

- [Hasil tes ringkas](evidence/phpunit-result.json) dan [rincian 15 kasus](evidence/phpunit.xml).
- [Pemeriksaan target lokal yang hanya membaca](evidence/local-target.json).
- [Hasil pemeriksaan rencana](evidence/plan-gate.txt), [tinjauan kualitas](evidence/quality-review.json) dan [manifest sumber](evidence/source-manifest.json).
- Sumber utama: `app/Modules/NusaNet/ReportingOperations/Infrastructure/Seeders/LifecycleExampleSeeder.php`, `Console/SeedLifecycleCommand.php`, dua kelas tes Feature dan satu pekerja proses bersama pada tests/Support.

## Serah terima <!-- Handoff -->

Gunakan panduan pembina pada salinan pelatihan yang terpisah. Pelanggan akhir memang Diarsipkan: pilih filter Diarsipkan/Semua status untuk melihatnya. Jangan menghapus transaksi atau mengubah mode produksi agar contoh dapat diulang. Penyiapan jaringan dan operasi perangkat mengikuti panduan/otorisasi tersendiri.

Setelah check-report lulus, status/serah terima diperbarui dan perubahan dibuat sebagai commit lokal. Push belum diotorisasi untuk tugas ini. Implementasi baru tidak membuka VS berikutnya, tidak mengubah PLAN beku VS-024 dan tidak menjalankan ulang uji perangkat yang sudah memiliki bukti sah.
