# REPORT — Siklus hidup profil koneksi jaringan

Status: PASS
Task-ID: TASK-NN-015
VS: VS-015
Date: 2026-12-18
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Hasil <!-- Result -->

Modul NetworkConnection menyediakan profil Local Connector, Secure Tunnel dan Direct API-SSL. Local Connector direkomendasikan. Owner/Admin Jaringan membuat dan memperbaiki draf/penolakan lewat popup, kemudian mengajukan pemeriksaan. Admin membaca, Kasir tidak mendapat akses. Dukungan hanya membaca sesuai target. Super Admin/Super System berizin memeriksa lintas operator, menyetujui/menolak, mencatat persyaratan, memverifikasi, mengaktifkan dengan bukti sah atau menonaktifkan. Menu, tombol dan panduan tindakan mengikuti izin; Policy tetap memeriksa akses server dan konteks terbaru.

Persetujuan menjadi PROVISIONING, bukan ACTIVE. Daftar periksa lengkap menjadi PAIRING untuk connector atau VERIFYING untuk alternatif. Pemeriksa hanya baca memakai identitas operator/profil dan sidik konfigurasi. Aktivasi terpisah membutuhkan PASSED yang sesuai, lengkap dan belum melewati lima menit. Hasil lama ditolak setelah versi/percobaan berubah. Pemanggilan pemeriksa berada di luar transaksi penguncian. Kegagalan dan UNKNOWN tidak mengaktifkan profil.

**Pemeriksa aplikasi VS-015 menghasilkan UNKNOWN/ADAPTER_UNAVAILABLE karena jalur aktual belum tersedia.** Aktivasi positif dibuktikan dengan pemeriksa khusus pengujian. Tidak ada koneksi atau penulisan router nyata. Pemasangan connector, sinyal berkala, router dan jalur alternatif tetap mengikuti tahap terkait. Status DEGRADED/OFFLINE terwakili dalam model; penentuan kesehatan berkala mengikuti VS-017. Mode tetap sejak dibuat; migrasi mode mengikuti VS-022.

Metadata memakai daftar kolom terbatas. Connector tidak menerima kredensial; tunnel hanya identitas peer; Direct API-SSL hanya host publik/domain, port dan maksimal 16 sumber IP/CIDR sempit. TLS wajib; formulir tidak menerima kata sandi, private key, token atau perintah bebas. Validasi metadata tidak menjalankan DNS/jaringan. Riwayat alasan berada di domain; audit umum hanya menyimpan identitas/status/versi. Penguncian operator/profil, versi, UUID permintaan dan hash isi mencegah perubahan ganda. Riwayat dan hasil verifikasi tidak dapat diubah/dihapus; tidak ada rute hapus profil.

Skema aditif 25 menambah tiga tabel. Modul ke-15 dan sepuluh izin baru tersinkron. Super System tetap satu peran dengan seluruh 79 izin. NUSACORE-DELTA terbatas pada registri tabel/izin, alfabet izin bertanda hubung sesuai kontrak, pemberian izin pusat, label audit, daftar Ziggy dan versi skema. [Keputusan](DECISIONS.md) mencatat sidik JSONB, waktu berzona dan batas pemeriksa. Tabel bersama, contoh idempoten dua operator, [panduan tertulis](../../../docs/user-guides/NETWORK_CONNECTIONS.md) dan panduan mengambang bergambar tersedia. Tanpa dependensi baru dan tanpa mengedit sumber nusacore.

## Pengujian <!-- Testing -->

Tes awal gagal sebelum Action tersedia. Lima kasus domain terakhir lulus 66 pemeriksaan: tiga mode, alur keputusan, data terlarang, percobaan ulang, versi, audit gagal, bukti lulus/gagal/kedaluwarsa/salah identitas/tidak lengkap, exception, serta hasil lama setelah nonaktif/percobaan baru. Pengujian menemukan urutan kunci JSONB dan offset zona waktu; keduanya diperbaiki tanpa mengubah zona global. Tes HTTP mencakup empat peran, isolasi operator, tampilan pribadi asing, pencabutan konteks dan izin pusat. Dukungan juga membaca tanpa perubahan.

Kelompok integrasi menjalankan 50 tes: 49 lulus, satu gagal karena ekspektasi jumlah modul masih 14. Kasus itu diperbaiki pada dua ekspektasinya dan lulus tersendiri 1 tes/38 pemeriksaan. Bukti 49 kasus yang tidak terdampak tetap dipakai; tidak mengklaim satu eksekusi integrasi seluruhnya hijau. Pengujian dua proses nyata dengan kunci sama lulus dalam kelompok concurrency-and-registry; hanya kasus jumlah modul tersebut yang gagal pada kelompok awal. Hasilnya satu profil/peristiwa/audit. Regresi rute Ziggy pusat tambahan lulus 1 tes/7 pemeriksaan sesudah browser menemukan rute belum dimasukkan dalam daftar klien.

Komponen akhir 14 tes lulus. Kegagalan awal komponen berasal dari stub formulir yang tidak merender anak/label; perangkat tes diperbaiki memakai komponen bidang aktual. TypeScript lulus setelah pemanggilan transform dan post Inertia dipisah. Build klien/SSR serta Pint lulus. Build penerimaan terakhir diulang karena textarea popup diganti ke kelas bersama catalog-textarea agar lebarnya mengikuti formulir. Bukti perilaku yang tidak terdampak tidak diulang. Seluruh pengujian jaringan menggunakan pemeriksa pengujian atau pemeriksa bawaan tanpa akses router.

Tinjauan sumber memeriksa daftar masukan, Policy/konteks segar, pemisahan platform/tenant, referensi gabungan operator, kunci/versi/idempotensi, transaksi audit wajib, batas bukti, pelepasan kunci sebelum pemeriksa, keluaran terbatas, penyembunyian kontrol serta ketiadaan operasi router. Pelindung database ACTIVE mewajibkan referensi/waktu bukti; kecocokan, hasil dan masa berlaku bukti diperiksa Action server. Tidak ada temuan sumber yang menghalangi penyelesaian fitur; penyimpangan operasional migrasi tetap dinyatakan di bawah.

## Penerimaan <!-- Acceptance -->

- [x] Tiga mode terwakili, Local Connector direkomendasikan.
- [x] Draf/pengajuan/keputusan/penyiapan/riwayat tersimpan dan mengikuti izin.
- [x] Aktivasi menolak bukti tidak sah; daftar periksa tidak dianggap bukti koneksi.
- [x] Isolasi, audit, percobaan ulang dan hasil lama diuji.
- [x] UI/popup, contoh, panduan, build dan verifikasi aplikasi tersedia.
- [ ] Cadangan sebelum migrasi aplikasi VS-015: **terlewati**, bukan dianggap terpenuhi.

Browser Owner membuat Uji UI VS015 lokal, mengubah nama dengan alasan dan mengajukan. Pusat menyetujui, mencentang empat persyaratan dan memverifikasi. Hasil tersimpan UNKNOWN/ADAPTER_UNAVAILABLE, PAIRING dan tombol aktivasi tidak dirender. Penonaktifan menjadi DISABLED, versi 8, tetap setelah muat ulang. Admin tidak memiliki tombol perubahan pada draf, Kasir tidak memiliki tautan koneksi dan Admin Jaringan memiliki tombol pembuatan. Tenant/pusat pada 1440/320 tidak melebar; formulir 320 lebar 304 piksel, bidang 45–46 piksel, textarea 118 piksel, badan popup panjang dapat digulir. Fokus awal masuk isian. Gambar panduan kedua konteks termuat; konsol akhir lima akun tanpa error/warn. Tampilan textarea awal yang terlalu sempit diperbaiki dan diperiksa ulang pada popup Direct API-SSL terakhir.

Aplikasi terverifikasi skema 25/modul 15/izin 79, delapan akun/dua peran global, Super System satu peran/79 izin dan empat pemeriksaan kompatibilitas lulus. Lima profil tersimpan (tiga DRAFT utama, satu PENDING_REVIEW pembanding, satu DISABLED pengujian), 13 peristiwa dan satu verifikasi UNKNOWN. Empat tagihan/empat pembayaran/lima langganan/enam pelanggan/lima lokasi/lima paket tetap. Tagihan utama total Rp150.000, CONFIRMED Rp100.000, sisa Rp50.000/versi 5; pembanding sisa Rp125.000. Hash data lama tetap selama sinkronisasi/contoh dua kali. Sesi dukungan aktif nol dan tabel router belum ada.

**Penyimpangan migrasi:** perintah awal migrate --env=testing memakai database aplikasi karena .env.testing tidak tersedia. Migrasi aditif terpasang sebelum cadangan VS-015. Pengguna sudah diberi tahu; tidak ada rollback/reset/penghapusan, dan nilai/status/data bisnis lama diperiksa tetap. Cadangan privat baru dibuat **sesudah migrasi**, 134.286 bita, SHA256 9962733dbc6c16f5ebccee63c848ccde34af83ec43d125818cffc21a77cc4f6e. Pemulihan belum diuji. Status PASS mencatat hasil fitur dan verifikasi, **bukan klaim kepatuhan urutan cadangan**. Migrasi pengujian selanjutnya memakai koneksi eksplisit dan memeriksa current_database() terlebih dahulu.

## Bukti <!-- Evidence -->

[Awal gagal](evidence/red.txt), [domain terakhir](evidence/domain-security-final.txt), [integrasi 49 lulus](evidence/integration.txt), [dua proses](evidence/concurrency-and-registry.txt), [registri diperbaiki](evidence/registry-final.txt), [Ziggy akhir](evidence/ziggy-final.txt), [komponen](evidence/components-final.txt), [TypeScript](evidence/typescript-final.txt), [build penerimaan](evidence/build-acceptance.txt), [Pint akhir](evidence/pint-acceptance.txt), [migrasi pengujian eksplisit](evidence/testing-migration-verified.txt), [penyimpangan migrasi](evidence/migration-deviation.json), [sinkronisasi](evidence/application-sync.json), [aplikasi](evidence/runtime.json), [browser](evidence/browser.json), [desktop tenant](evidence/tenant-desktop.png), [desktop pusat](evidence/platform-desktop.png), [tenant 320](evidence/tenant-320.png), [popup 320](evidence/popup-320.png), [popup akhir Direct API-SSL](evidence/direct-popup-320.png), [hasil UNKNOWN](evidence/unknown.png), [dokumen](evidence/document-checks.txt), [rahasia](evidence/secret-scan.json).

## Serah terima <!-- Handoff -->

VS-014 sudah di-push ke origin/main pada fbadafc atas instruksi pengguna, HEAD/remote sama sebelum tahap ini. VS-015 disimpan sebagai commit lokal sesudah pemeriksaan laporan/manifest/rahasia. Tidak ada push hasil baru atau pembukaan VS-016 otomatis. PLAN/hash persetujuan tetap beku; DRAFT pada PLAN merupakan status historis sesuai panduan status dokumen.

Buka Koneksi jaringan sesuai konteks operator/pusat. Tiga contoh mode utama tetap draf sehingga dapat dipakai memeriksa pengajuan berikutnya. Profil uji browser dinonaktifkan dengan riwayat tetap. Jalur nyata belum tersedia; jangan mengganti UNKNOWN dengan sukses buatan. Berikutnya VS-016 pemasangan Local Connector dan identitas instalasi setelah instruksi baru.

Akun, cadangan, PID/log dan alat tetap privat. SSR memakai build penerimaan; mulai otomatis setelah Windows menyala belum dikonfigurasi. Jangan menjalankan ulang apply-013.php atau migrasi memakai --env=testing tanpa memeriksa database: tidak ada .env.testing, sedangkan PHPUnit memakai konfigurasi eksplisit phpunit.xml. Cadangan VS-015 dibuat sesudah migrasi dan belum diuji pemulihan.
