# Pemetaan kebutuhan dan urutan pengembangan NusaNet

Tanggal: 16 Desember 2026. Acuan produk: `PROJECT-BLUEPRINT.md` v1.2. Fondasi sumber: commit `5a0f6f2`. Kondisi proyek yang diperiksa: commit `bb8b733`.

## Hasil pemeriksaan

NusaCore sudah menyediakan fondasi umum: **11 manifest modul, 15 migrasi dan 58 berkas pengujian**, terdiri dari 48 pengujian PHP, delapan berkas pengujian komponen JavaScript dan dua berkas pendukung PHP. Lima modul bisnis pada cetak biru NusaNet belum ada pada kode server. Mockup 29 ruang kerja hanya simulasi di memori browser.

Pemetaan dasar sebelumnya ada di [panduan integrasi](DERIVATIVE_INTEGRATION_GUIDE.md). Dokumen ini melengkapinya dengan bukti sumber aktual dan urutan menuju hasil yang bisa digunakan. [Inventaris pemeriksaan](NUSACORE_CAPABILITY_EVIDENCE.json) memuat jalur/hash kode tanpa kredensial.

Istilah **tersedia** berarti mekanismenya ditemukan pada kode, bukan otomatis diterima di lingkungan NusaNet. Saat pemetaan pada commit `bb8b733`, penerimaan PostgreSQL/PHP/login/SSR belum selesai. Sesudahnya [TASK-NN-001](../../tasks/plans/TASK-NN-001/REPORT.md) menerima fondasi lokal dengan 283 pengujian PHP lulus, dua DB terpisah, akun/email lokal dan SSR/browser. Inventaris di atas tetap mencatat sumber pada waktu pemetaan; satu berkas regresi PHP ditambahkan di tujuan selama penerimaan.

[TASK-NN-002](../../tasks/plans/TASK-NN-002/REPORT.md) melengkapi merek NusaNet dan panduan/pembuktian integrasi modul pada fondasi tersebut. Sebanyak 43 pengujian terarah, TypeScript/build klien/SSR dan penerimaan browser lulus. Belum ada modul domain atau skema operator baru. Persetujuan visual kini diterima melalui [TASK-NN-003](../../tasks/plans/TASK-NN-003/REPORT.md), dengan penegasan satu peran Super System dan impersonasi akun operator.

## Kemampuan fondasi yang dipakai kembali

| Kebutuhan | Bukti kode aktual | Keputusan dan penyesuaian |
|---|---|---|
| Login, sesi, kata sandi, aktivasi email | [Identity](../../app/Modules/System/Identity/module.php), [verifikasi akun](../../app/Modules/System/Identity/Http/Web/EmailVerificationController.php) | Gunakan kembali; uji pada tujuan. Aktivasi akun perlu dihubungkan dengan proses aktivasi operator. |
| Pengguna pusat | [MutateUser](../../app/Modules/System/UserManagement/Application/Actions/MutateUser.php) | Pertahankan `users` global. Pembuatan pengguna pusat tidak otomatis membuat keanggotaan tenant. |
| Izin dan peran platform | [AccessRules](../../app/Modules/System/AccessControl/Domain/AccessRules.php) | Pertahankan `super-system`/`super-admin`. Empat peran tenant berasal dari keanggotaan operator, bukan hak global untuk semua tenant. |
| Pengaturan global/email | [GlobalSettings](../../app/Modules/System/GlobalSettings/module.php), [ConfiguredMail](../../app/Modules/System/GlobalSettings/Application/ConfiguredMail.php) | Gunakan kembali; buat pengaturan operator terpisah. Tidak ada SMTP per tenant pada MVP. |
| Audit | [RecordAudit](../../app/Modules/System/AuditLog/Application/Actions/RecordAudit.php) | Gunakan penyimpanan yang ada; tambahkan operator, pelaku asli/efektif dan perubahan yang disaring pada aksi domain. |
| Catatan login | [LoginLog](../../app/Modules/System/LoginLog/module.php) | Gunakan kembali dengan penyamaran identitas dan batas informasi kegagalan. |
| Penyamaran pengguna untuk dukungan | [ImpersonationPolicy](../../app/Modules/System/Impersonation/Policies/ImpersonationPolicy.php) | Perlu operator tujuan, alasan, masa berlaku dan pembatasan mutasi; fondasi umum belum menjadi dukungan tenant lengkap. |
| Kerangka UI, tema, palet, panduan, notifikasi | [ApplicationLayout](../../resources/js/Layouts/ApplicationLayout.tsx), [ApplicationShell](../../app/Core/ApplicationShell/module.php) | Pertahankan komponen/11 aksen; adaptasi merek, kelompok navigasi, konteks dan halaman bisnis sesuai rancangan yang disetujui. |
| Tabel, penyaring, paginasi, ekspor | [TableRegistry](../../app/Core/Tables/TableRegistry.php) | Tabel bisnis tetap membutuhkan ID, registrasi, kueri terbatas operator, daftar kolom/penyaring yang diizinkan dan Policy. |
| Media privat | [Media](../../app/Core/Media/module.php) | Gunakan kepemilikan/otorisasi fondasi bila diperlukan; jangan membuka URL privat. |
| Penemuan modul dan migrasi | [ModuleCatalog](../../app/Core/Modules/ModuleCatalog.php) | Lokasi bisnis tepat `app/Modules/NusaNet/<Module>`. Manifest tidak otomatis memasang rute, izin DB, hak Super Admin atau semua perintah UI. |
| Metadata skema | [ApplicationVersion](../../app/Core/Application/Queries/ApplicationVersion.php), [CheckCompatibility](../../app/Core/Application/Queries/CheckCompatibility.php) | Skema saat ini 15. Migrasi bisnis harus diikuti pembaruan metadata dan bukti ledger DB; jangan menaikkan angka tanpa migrasi. |
| Kondisi/kesiapan sistem | [SystemHealth](../../app/Modules/System/SystemHealth/module.php), [ReadinessCommand](../../app/Core/Console/Commands/ReadinessCommand.php) | Gunakan untuk cloud; tambahkan pengamatan connector/koneksi/router/tugas. Connector terhubung tidak membuktikan router terjangkau. |
| Pencadangan/pemulihan | [PostgresBackup](../../app/Modules/System/GlobalSettings/Infrastructure/Backup/PostgresBackup.php) | Mekanisme tersedia; penerimaan pemulihan terisolasi tujuan belum dilakukan. Cadangan penuh hanya platform; tenant mendapat ekspor domain. |

Penyesuaian merek VS-002 sudah dilakukan hanya di tujuan, bukan folder sumber `C:\laragon\www\nusacore`. Identitas kompatibilitas, identifier teknis dan arsip/ilustrasi fondasi tetap NusaCore. Perubahan umum fondasi berlabel `NUSACORE-DELTA`; kode bisnis berlabel `NUSANET-DOMAIN`.

## Pemetaan seluruh kebutuhan bisnis

Rentang berikut mencakup seluruh BR-001 sampai BR-080 pada [daftar kebutuhan](../blueprint/requirements/REQUIREMENT_REGISTER.md). Status menyatakan ketersediaan kode, bukan kelulusan produksi.

| Kebutuhan | Kondisi aktual | Pekerjaan/VS |
|---|---|---|
| BR-001–BR-002 | Fondasi/repo/konfigurasi diterima lokal; operasi produksi belum diterima | Fondasi, VS-001 |
| BR-003–BR-006 | Login/verifikasi lokal diterima; hubungan aktivasi ke operator belum ada | Identity, VS-002/VS-006 |
| BR-007–BR-010 | Pengguna/izin platform diterima lokal; tidak membuat keanggotaan operator otomatis | UserManagement/AccessControl, VS-002 |
| BR-011–BR-012 | Impersonasi umum tersedia; dukungan tenant belum ada | Adaptasi dukungan, VS-008 |
| BR-013–BR-014 | Pengaturan global tersedia; pengaturan operator belum ada | GlobalSettings + OperatorManagement, VS-002/VS-004 |
| BR-015–BR-016 | Mekanisme cadangan tersedia; pemulihan tujuan/validasi ulang jaringan belum dibuktikan | Operasi platform, VS-024 |
| BR-017–BR-026 | Belum diimplementasikan pada server | OperatorManagement, VS-004–VS-007 |
| BR-027–BR-030 | Belum diimplementasikan pada server | Pelanggan/arsip/impor, VS-009 |
| BR-031–BR-036 | Belum diimplementasikan pada server | Lokasi/paket/langganan, VS-010–VS-011 |
| BR-037–BR-040 | Belum diimplementasikan pada server | Tagihan bulanan aman diulang/bersamaan, VS-012 |
| BR-041–BR-044 | Belum diimplementasikan pada server | Pembayaran manual/sebagian/kuitansi, VS-013 |
| BR-045–BR-046 | Belum diimplementasikan pada server | Laporan penagihan terbatas operator, VS-014 |
| BR-047–BR-050 | Profil/pengajuan/pemeriksaan/penyiapan dan pelindung aktivasi tersedia pada VS-015 | Pemeriksa bawaan UNKNOWN; jalur aktual mengikuti VS-016/017/021/022. Bukti aktivasi positif memakai pemeriksa pengujian. |
| BR-051–BR-052 | Belum diimplementasikan pada server | Perpindahan koneksi terverifikasi, VS-022 |
| BR-053–BR-058 | Pemasangan/token/identitas/pencabutan VS-016 dan sinyal/kondisi/versi minimum VS-017 tersedia; program Windows diuji HTTPS aktual, Linux baru build | Dukungan SCM/unit systemd tersedia, pelaksanaan layanan OS belum diuji; pengiriman tugas diagnostik/jurnal dan rahasia RouterOS lokal tersedia VS-018; operasi router tetap tahap berikutnya. Pemasangan bukan bukti router sehat. |
| BR-059–BR-064 | Belum diimplementasikan pada server/perangkat | RouterOS 6/7 dan penemuan data hanya baca, VS-019 |
| BR-065–BR-066 | Belum diimplementasikan pada server | Pemetaan PPPoE MANAGED tepat, VS-020 |
| BR-067–BR-072 | Belum diimplementasikan pada server/perangkat | Tindakan manual per pelanggan dan pembacaan ulang hasil, VS-023 |
| BR-073–BR-080 | Komponen umum tersedia; model baca bisnis dan penerimaan akhir belum ada | Reports/operasi/pengujian akhir, VS-024 |

Secure Tunnel VS-021 dan Direct API-SSL VS-022 tetap diwajibkan cetak biru, meskipun beberapa kebutuhan merujuk VS yang lain.

## Modul bisnis yang harus dibuat

| Modul di `app/Modules/NusaNet` | Kepemilikan dan batas |
|---|---|
| `OperatorManagement` | Operator, keanggotaan, pengaturan, konteks, pendaftaran awal dan siklus hidup. `users` tetap global; menonaktifkan operator tidak memanggil router. |
| `CustomerManagement` | Pelanggan, lokasi, paket, langganan dan impor. Simpan `operator_id`, tolak relasi lintas operator, pisahkan status bisnis/jaringan. |
| `Billing` | Tagihan, pembayaran, kuitansi dan laporan penagihan. Uang integer rupiah; tagihan tidak ganda; pembayaran sebagian boleh, kelebihan dilarang; tidak memanggil router. |
| `Network` | Profil koneksi, connector, router, pemetaan PPPoE, pengamatan dan tugas. Hanya target MANAGED tepat; operasi dibatasi; kredensial connector tetap lokal; hasil ambigu wajib dibaca ulang. |
| `Reports` | Dasbor/model baca dan ekspor sesuai izin. Tidak menjadi sumber kebenaran transaksi atau jalan pintas membaca tenant lain. |

Local Connector merupakan program pendamping di jaringan operator. Tidak menambah Hotspot, RADIUS, OLT/ONT, gerbang pembayaran, portal pelanggan, buku besar, atau penghentian otomatis/massal.

## Urutan tugas dan hasil yang bisa digunakan

Urutan resmi tetap [TASK_INDEX](../../TASK_INDEX.md) dan [katalog dependensi](../blueprint/vertical-slices/VS_CATALOG.md). Rencana berikut memperjelas hasil tanpa menyetujui banyak VS sekaligus.

| Urutan | VS | Hasil konkret/penerimaan |
|---:|---|---|
| 1 | VS-001 | DB aplikasi/pengujian terpisah, migrasi fondasi, akun privat, login dan SSR tujuan berjalan; hasil pengujian PHP/kondisi dicatat. Gunakan ulang bukti build/komponen yang masih sah. |
| 2 | VS-002 | Aplikasi memakai merek NusaNet; fondasi tetap berfungsi; integrasi namespace/menu/izin/skema terdokumentasi. |
| 3 | VS-003 | Persetujuan visual seluruh rancangan dicatat melalui TASK-NN-003; keputusan Super System/impersonasi diterima. |
| 4 | VS-004 | Operator, pengaturan dan konteks memiliki penyimpanan nyata; konteks tidak sah ditolak server. |
| 5 | VS-005 | Pengujian dua tenant menolak tebakan ID dan akses tanpa cakupan melalui query/URL/ekspor/tugas. |
| 6 | VS-006 | **Alur bisnis pertama:** Super Admin membuat operator/Owner → aktivasi akun → Owner login ke ruang operator; data tersimpan dan diaudit. |
| 7 | VS-007 | Owner mengelola staf dengan empat peran tetap; tidak ada eskalasi platform atau kehilangan Owner terakhir. |
| 8 | VS-008 | Dukungan pusat memakai operator/alasan/masa berlaku dan audit pelaku asli/efektif. |
| 9 | VS-009 | Pelanggan/arsip/impor tervalidasi dapat dipakai, tersimpan dan terisolasi. |
| 10 | VS-010 | Lokasi dan paket bulanan dapat dipakai; harga baru tidak mengubah salinan tagihan lama. |
| 11 | VS-011 | Langganan dan siklus hidup layanan nyata, terpisah dari hasil pengamatan router. |
| 12 | VS-012 | Tagihan bulanan dibuat/diterbitkan tanpa duplikat saat diulang atau bersamaan. |
| 13 | VS-013 | **Penagihan manual bisa digunakan:** pelanggan → lokasi/paket → langganan → tagihan → pembayaran sebagian/pelunasan → kuitansi. Tidak memerlukan router. |
| 14 | VS-014 | Penerimaan, sisa, tunggakan dan kelayakan pemulihan terbaca sesuai operator/peran. |
| 15 | VS-015 | Profil tiga mode koneksi mengikuti pengajuan/verifikasi/aktivasi. |
| 16 | VS-016 | Pemasangan connector memakai token sekali pakai dan identitas sah. |
| 17 | VS-017 | Sinyal berkala/versi/kondisi connector terpantau; kondisi router tetap terpisah. |
| 18 | VS-018 | Pengiriman/peminjaman tugas terbatas waktu/operasi; tugas lama tidak mengalahkan keputusan terbaru. |
| 19 | VS-019 | RouterOS 6/7 didaftarkan dan ditemukan tanpa mengubah perangkat. |
| 20 | VS-020 | Pemetaan router/nama pengguna tepat; akun belum MANAGED tidak boleh ditulis. |
| 21 | VS-021 | Secure Tunnel diterima dengan pemeriksaan peer/rute/sumber. |
| 22 | VS-022 | Direct API-SSL memverifikasi TLS/sumber; perpindahan mode menjaga pilihan pemulihan. |
| 23 | VS-023 | Suspend/restore manual per pelanggan dibuktikan dengan pembacaan ulang di laboratorium, termasuk hasil ambigu. |
| 24 | VS-024 | Laporan/ekspor, pemulihan terisolasi, penguatan dan uji coba memenuhi bukti sebelum produksi. |

Setiap VS tetap memerlukan PLAN, persetujuan eksplisit, pengujian terarah, REPORT yang lulus dan commit. [TASK-NN-001](../../tasks/plans/TASK-NN-001/REPORT.md) dan [TASK-NN-002](../../tasks/plans/TASK-NN-002/REPORT.md) selesai untuk lingkungan lokal. VS-003 juga selesai melalui [laporan persetujuan](../../tasks/plans/TASK-NN-003/REPORT.md). Berikutnya persiapan PLAN VS-004; tidak memulai domain tanpa persetujuan rencananya.

## Batas selesai alur bisnis pertama

Alur VS-006 dianggap bisa digunakan setelah prasyarat VS-001–VS-005 diterima dan seluruh kondisi ini terbukti:

1. Super Admin berizin menyimpan operator serta akun/relasi Owner; pengulangan aman. Tidak ada pendaftaran mandiri publik.
2. Jika aktivasi email aktif, pesan diterima penangkap email lokal tujuan; tautan bertanda tangan dan klik ulang aman. Akun yang belum memenuhi syarat tidak langsung memperoleh akses tenant.
3. Operator ACTIVE memiliki Owner sah. Owner login, mengakses/melengkapi profil operator yang menjadi haknya, dan melihat data yang tetap ada setelah muat ulang/login ulang.
4. ID operator pada URL/payload tidak dapat dipakai untuk menyeberang tenant. Keanggotaan staf selain Owner tetap VS-007.
5. Audit menyimpan konteks operator/pelaku; penghentian akses aplikasi tidak memanggil router.
6. UI nyata sesuai rancangan yang disetujui, panduan/data contoh tersedia, pengujian alur/lintas tenant/email lulus dan REPORT diterima.

Tonggak ini belum berarti penagihan selesai. Penagihan manual pertama baru lengkap pada VS-013, dengan transaksi dan kuitansi tersimpan.

## Kekurangan yang masih harus ditutup

- Temuan ZIP lama pada bagian 4.4 cetak biru tidak semuanya berlaku lagi: tests sudah tersedia dan metadata skema sudah 15. [Baseline aktual](NUSACORE_SYNC_BASELINE.md) menjadi bukti pembanding; tidak mengubah makna cetak biru.
- Penerimaan fondasi yang belum ada saat pemetaan sudah ditutup melalui TASK-NN-001, termasuk DB/role/akun dan SSR/browser aplikasi nyata. Modul bisnis tetap belum diimplementasikan.
- Mockup statis tetap simulasi; keberadaannya tidak menjadi bukti transaksi domain persisten.
- Catatan historis fixture keamanan Vite tidak dipakai sebagai pengecualian otomatis. Pemeriksaan PHP akhir di tujuan lulus 283/283 tanpa test yang dilewati; tiga acuan tests lama dan daftar Ziggy diperbaiki sesuai kontrak aktual, bukan melalui pembaruan paket.
- PLAN TASK-NN-001 sudah disetujui eksplisit dan selesai dilaksanakan. Persetujuan visual VS-003 sudah dicatat; rencana domain tetap memerlukan persetujuan tersendiri. Batas kesiapan produksi/operasi/pemulihan akhir tercatat pada REPORT dan tidak disamakan dengan penerimaan lokal.

Pekerjaan pemetaan ini hanya dokumentasi: tidak mengubah kode domain, basis data, rahasia atau folder sumber NusaCore.
