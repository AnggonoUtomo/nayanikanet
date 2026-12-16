# PLAN — Skema, pengaturan dan konteks operator

Status: DRAFT
Task-ID: TASK-NN-004
VS: VS-004
Base-Commit: 9127792155bb7ba66a66ad54c0d8109b2fb45e26
Label: NUSANET-DOMAIN
Tanggal: 16 Desember 2026

## Tujuan dan cakupan <!-- Goal and Scope -->

Membangun penyimpanan operator, pengaturan operator bertipe, serta pemeriksaan konteks yang menolak akses bila kewenangan operator belum terbukti. Formulir Pengaturan Operator mengikuti rancangan WS-T16 yang sudah diterima. Pengaturan Global dan akun pusat yang sudah berjalan tetap dapat digunakan.

Pengguna meminta "ok, lanjut ke step berikutnya bro" setelah commit VS-003 berhasil di-push. Pesan ini menjadi dasar persiapan rencana; persetujuan implementasi rencana konkret ini dicatat pada [APPROVAL](APPROVAL.md).

Referensi: [VS-004](../../../docs/blueprint/vertical-slices/specifications/VS-004.md), bagian 6–8 dan 15 cetak biru, DOM-002, ADR-004/005/006, CT-009/012/013, BR-017/018/023/024/025/026, WS-P02/P03/T16, [keputusan VS-003](../TASK-NN-003/DECISIONS.md), serta panduan integrasi dan konvensi modul pada `docs/foundation`.

Di luar cakupan: pendaftaran operator/Owner dan perpindahan status melalui UI (VS-006), tabel/peran keanggotaan dan pengelolaannya, impersonasi tenant lengkap (VS-008), pelanggan, penerbitan tagihan/pembayaran, unggah logo baru, profil koneksi/router, API/ekspor/antrean baru, dependensi baru, perubahan sumber NusaCore, dan push hasil tugas.

## Dependensi dan kondisi aktual <!-- Dependencies -->

- VS-002/003 selesai; REPORT VS-003 PASS dan rancangan APPROVED. Cabang `main`, lokal dan `origin/main` sama pada `9127792`; kondisi Git bersih sebelum persiapan. Remote tujuan `https://github.com/AnggonoUtomo/nayanikanet.git`.
- Kode tujuan memiliki 11 modul fondasi dan 15 migrasi. Belum ada `App\Modules\NusaNet`. Autoload `App\`, `ModuleCatalog`, provider dan penemuan migrasi dua tingkat sudah mendukung modul baru tanpa perubahan mekanisme penemuan.
- Pola yang dipakai: `GlobalSettings/Domain/SettingsRegistry`, `Application/Actions/UpdateSettings`, kueri bernilai lingkup permintaan, Policy dan provider. Pengaturan operator menggunakan tabel/registry tersendiri; tidak menambah data tenant ke `global_settings`.
- `AuditLog/Application/Actions/RecordAudit` sudah mewajibkan struktur tersaring dan mendukung pelaku asli/efektif serta sesi impersonasi. ID operator disimpan dalam `context` audit, bukan mengubah tabel audit fondasi.
- `EnsureSystemRoles` sudah menambahkan seluruh izin terdaftar ke satu peran `super-system`. Manifest tidak otomatis membuat izin DB/menu/Policy. Peran tenant tidak ditambahkan sebagai peran global akun pusat.
- DB aplikasi `nayanikanet`, DB pengujian `nayanikanet_testing`. Sumber `C:\laragon\www\nusacore` tidak boleh ditulis. Tidak membaca/menyalin kredensial ke bukti.

## Batas konteks sebelum keanggotaan tersedia

CT-012 mensyaratkan operator aktif dan keanggotaan aktif atau sesi dukungan yang sah. VS-004 mengecualikan peran keanggotaan; WS-P02/P03 dan pendaftaran pertama dimiliki VS-006. Jangan mengatasi urutan ini dengan memberi akun pusat akses tenant langsung, mempercayai ID sesi saja, atau membuat Owner palsu.

Pada VS-004, sediakan kontrak pemeriksaan akses operator dengan implementasi bawaan yang **menolak seluruh akses tenant** selama bukti keanggotaan/sesi dukungan belum tersedia. Konteks permintaan hanya dapat dibentuk setelah pemeriksaan ini berhasil. Pengujian jalur sah memakai implementasi pengganti khusus pengujian; pengganti tersebut tidak didaftarkan dalam aplikasi biasa, konfigurasi lokal, atau pengisi data.

Dengan batas ini, formulir dan alur simpan pengaturan diuji pada konteks sah dalam lingkungan pengujian, tetapi **belum bisa digunakan akun aplikasi biasa**. Pembukaan akses melalui keanggotaan nyata disambungkan pada VS pendaftaran/keanggotaan terkait dan impersonasi pada VS-008. REPORT harus membedakan pengujian integrasi dengan penerimaan browser akun nyata; jangan mengklaim seluruh CT-012, banyak keanggotaan atau alur bisnis pertama sudah selesai. Alur operator/Owner yang bisa digunakan tetap menjadi sasaran VS-006.

## Rencana perubahan <!-- Planned Changes -->

Kerjakan urutan berikut dalam kelompok kecil. Daftar ini menjadi daftar tugas proyek; tidak membuat rencana paralel pada `tasks/plan.md` atau `tasks/todo.md`.

### 1. Penyimpanan operator

- [ ] Buat modul nyata `app/Modules/NusaNet/OperatorManagement`, manifest `nusanet.operator-management`, provider dan model `Operator`; jangan membuat modul/folder kosong lain.
- [ ] Tambah satu migrasi aditif `create_operators`: ULID `id`, `code` unik maksimal 50, `name` maksimal 200, `status`, `timezone` maksimal 64, `activated_at` boleh kosong, waktu pembuatan/perubahan UTC. Batasi status ke `DRAFT/PENDING_ACTIVATION/ACTIVE/SUSPENDED/CLOSED`. Validasi kode konsisten dan zona waktu yang dikenal. Belum ada aksi pengaktifan/penutupan publik.
- [ ] Buktikan keunikan, status dan pembacaan kembali model pada PostgreSQL pengujian; tidak mengubah tabel `users`.

Berkas utama: manifest/provider, model Operator, migrasi pertama, `OperatorSchemaTest`. Dependensi: penerimaan VS-003. Hasil: tabel identitas operator yang valid; bukan pendaftaran operator siap pakai.

### 2. Penyimpanan pengaturan

- [ ] Tambah migrasi aditif kedua `create_operator_settings`: ULID `id`, `operator_id` dengan kunci asing tanpa penghapusan berantai, `key`, `type`, `value` JSONB, `updated_by` ke pengguna global dan waktu pembuatan/perubahan. Unik `(operator_id,key)`; tipe dibatasi ke tipe registry yang digunakan. Tidak menambahkan `operator_id` pada pengguna global.
- [ ] Buat model, pembuat data uji dan pengisi contoh aman diulang untuk operator/pengaturan. Jalankan contoh hanya pada DB pengujian atau lingkungan lokal dengan perintah eksplisit, bukan otomatis saat bootstrap/migrasi. Operator contoh tetap DRAFT, tanpa akun/keanggotaan. Operator ACTIVE untuk pengujian hanya fixture pada DB uji.
- [ ] Pemetaan autoload seeder huruf kecil hanya ditambah bila benar-benar diperlukan; tidak menambah paket atau mengubah versi dependensi.

Berkas utama: migrasi kedua, model pengaturan, factory, seeder, pengujian penyimpanan. Dependensi: langkah 1. Hasil: nilai dengan nama kunci sama boleh berbeda antaroperator dan tidak dapat menunjuk operator yang tidak ada.

### Pemeriksaan antara: skema

- [ ] Kedua migrasi dapat dijalankan, dipulihkan dan dijalankan kembali pada DB uji yang dipastikan khusus tujuan, tanpa reset/drop/fresh. Tidak menjalankan pemulihan migrasi pada DB aplikasi.
- [ ] Perbarui `ApplicationVersion::SCHEMA` dan `nusacore.json.schema_version` dari 15 menjadi 17 sesuai dua migrasi yang benar-benar dirilis. `product = NusaCore` tetap identitas kompatibilitas. Sesuaikan pemeriksaan total migrasi yang terdampak.

### 3. Konteks dan pembatasan akses

- [ ] Buat kontrak pemeriksa akses, konteks tak berubah dan resolver pada lingkup permintaan. Konteks memuat operator dan pelaku efektif yang telah diperiksa; bukan sekadar string ID. Implementasi bawaan menolak akses seperti batas yang dijelaskan di atas.
- [ ] Daftarkan middleware hanya pada rute tenant baru, sesudah autentikasi, pemeriksaan akun/verifikasi dan resolusi impersonasi fondasi. Periksa operator ada/ACTIVE, pelaku aktif/terverifikasi bila diwajibkan dan bukti akses. Hapus keadaan konteks pada akhir permintaan; permintaan kedua tidak boleh mewarisi operator pertama.
- [ ] ID dari rute/sesi hanya kandidat. Tolak ketidaksesuaian `operator_id`/`current_operator_id` pada badan atau query permintaan; jangan menerima `role_key` dari klien. Tidak ada pengecualian otomatis bagi Super System/Super Admin atau sesi impersonasi fondasi yang belum terikat tenant.
- [ ] Action/Query/Policy pengaturan wajib menerima konteks sah dan memeriksa ulang operator/pelaku sebelum perubahan. Seluruh pencarian pengaturan eksplisit memakai `operator_id`; larang pembacaan seluruh tenant atau cache nilai tanpa pembeda operator.

Berkas utama: kontrak dan konteks, resolver, middleware, provider/alias, `OperatorContextTest`. Dependensi: langkah 1–2. Hasil: akses tanpa bukti ditolak, termasuk bagi akun pusat; pengujian konteks sah tidak membuka jalur khusus pada aplikasi biasa.

### 4. Daftar pengaturan dan pembacaan terbatas

- [ ] Buat `OperatorSettingsRegistry` dengan empat kelompok sesuai mockup: profil usaha, penagihan, metode pembayaran, koneksi bawaan. Definisi berisi tipe, aturan, nilai bawaan dan kewenangan kunci; tolak kunci/atribut yang tidak dikenal.
- [ ] Tetapkan kunci awal: `profile.address`, `profile.phone`, `billing.invoice_prefix`, `billing.receipt_prefix`, `billing.issue_day`, `billing.due_day`, `billing.grace_days`, `billing.footer`, `payment.methods`, `network.default_mode`. Nama/zona waktu tetap menjadi sumber tunggal pada `operators`, diubah melalui aksi pengaturan yang sama bila konteks sah.
- [ ] Nama/alamat wajib saat menyimpan profil; telepon berupa teks terbatas. Awalan nomor teks terbatas tanpa karakter kontrol. Hari terbit/jatuh tempo bilangan bulat 1–28, jatuh tempo tidak sebelum terbit; tenggang 0–31 sesuai mockup. Metode berupa daftar unik dari metode manual yang ada pada mockup; hanya Owner boleh mengubahnya. Mode enum `local_connector/secure_tunnel/direct_api_ssl`; tidak membuat/memindahkan koneksi aktif.
- [ ] Gunakan zona waktu valid dan pilihan UI Indonesia sesuai mockup. Nilai bawaan terbit 1, jatuh tempo 10, tenggang 0, mode `local_connector`; profil kosong ditampilkan perlu dilengkapi. Nilai bawaan tidak menulis DB saat dibaca. Pengaturan operator yang hilang memakai bawaan registry; hanya memakai nilai global bila ada padanan sah, bukan membocorkan nilai operator lain. Preferensi pengguna tetap milik fondasi dan tidak dipakai untuk mengubah aturan penagihan.

Berkas utama: registry, kueri nilai/versi, validasi, `OperatorSettingsValidationTest`. Dependensi: konteks. Hasil: nilai bertipe dan pilihan cadangan deterministik; tidak menyimpan token, kata sandi, host/IP router, sertifikat atau identitas connector.

### 5. Perubahan tersimpan, Policy dan audit

- [ ] Buat Action pembaruan dengan transaksi, pemeriksaan konteks/Policy, daftar kunci yang diizinkan dan pemeriksaan versi agar perubahan lama tidak menimpa penyimpanan terbaru. Kunci per operator saat mengubah data; jangan memakai satu kunci global untuk seluruh tenant.
- [ ] Policy mendefinisikan `tenant.settings.view`, `tenant.settings.update` dan `tenant.settings.update_payment_methods`; izin terdaftar secara aditif dan tersinkron ke satu Super System. Kewenangan efektif Owner/Admin tetap berasal dari bukti keanggotaan kelak, bukan pemberian role global baru. Admin tidak boleh menyiasati pembatasan metode pembayaran melalui permintaan langsung; Kasir/Admin Jaringan ditolak.
- [ ] Catat hanya perubahan yang terjadi, operator, pelaku asli/efektif dan konteks sesi yang valid lewat `RecordAudit`. Audit dan perubahan harus berhasil dalam transaksi yang sama; kegagalan audit membatalkan perubahan. Jangan merekam request/model mentah atau data rahasia. Jangan menambahkan kolom tenant ke tabel audit fondasi untuk tugas ini.

Berkas utama: Action, Policy, pencatat audit, seeder izin, pengujian fitur. Dependensi: langkah 3–4. Hasil: simpan/baca ulang persisten terisolasi, perubahan tanpa izin/versi lama ditolak dan tidak meninggalkan perubahan sebagian.

### 6. Formulir sesuai WS-T16

- [ ] Buat controller tipis, rute GET/PUT `/tenant/settings` bernama `tenant.settings.index/update`, halaman `resources/js/Pages/NusaNet/OperatorManagement/Settings.tsx`, dan panduan Indonesia. Pakai komponen, layout, 11 aksen, Sonner dan aksesibilitas NusaCore; tidak membuat sistem desain baru.
- [ ] Empat tab mengikuti mockup, menampilkan operator tujuan, nilai tersimpan, kesalahan validasi, perubahan belum disimpan dan pembatasan metode pembayaran untuk Admin. Pratinjau hanya contoh tanggal/awalan, tidak menerbitkan tagihan. Logo/unggah berkas tidak ditambahkan.
- [ ] Rute dan menu wajib melewati konteks/Policy yang sama; jangan menampilkan menu tenant yang bisa dibuka akun pusat tanpa bukti akses. Integrasikan Ziggy/palet/panduan hanya untuk rute yang digunakan. Pengujian SSR/Inertia menggunakan konteks uji sah; browser aplikasi nyata membuktikan penolakan akses dan halaman pusat tetap bekerja. Jangan menambah rute uji atau tombol memilih peran di aplikasi biasa demi demo.

Berkas utama: rute/controller, halaman TSX, panduan, integrasi Ziggy/menu yang diperlukan. Dependensi: langkah 5. Hasil: formulir siap disambungkan ke keanggotaan nyata, dengan batas ketersediaan yang jujur.

### 7. Penerimaan dan penutupan

- [ ] Setelah persetujuan, jalankan `python agent/scripts/check-plan tasks/plans/TASK-NN-004` sebelum implementasi. Simpan bukti pengujian terarah, penerapan dua migrasi aditif pada DB aplikasi yang telah diperiksa, serta seeding izin aditif tanpa mengubah akun pusat yang ada.
- [ ] Tulis REPORT, panduan batas akses/pengaturan, perbarui STATUS/NEXT_TASK/TASK_INDEX/SESSION_HANDOFF dan MANIFEST. Jalankan `check-report`, validasi dokumentasi, pemeriksaan diff/rahasia; simpan commit lokal setelah VS selesai. Perubahan metadata/middleware/label fondasi diberi penanda `NUSACORE-DELTA` pada laporan; domain utama `NUSANET-DOMAIN`. Push memerlukan otorisasi tersendiri.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

1. **Skema PostgreSQL tujuan:** kedua migrasi, pemulihan hanya dua migrasi baru pada DB uji, keunikan kode dan `(operator_id,key)`, kunci asing, status/tipe, seeder dua kali tidak menggandakan/menimpa data pengguna. Periksa koneksi sebelum pengujian; tidak memakai SQLite sebagai bukti JSONB/batasan PostgreSQL.
2. **Konteks dan Policy:** tamu, akun nonaktif/belum terverifikasi, operator hilang/tidak ACTIVE, ID palsu/rute-sesi-body berbeda, tidak ada bukti akses, Super System tanpa konteks, impersonasi fondasi tanpa tenant, dua permintaan berurutan dan A/B. Jalur sah diuji memakai pemeriksa akses khusus pengujian; banyak keanggotaan nyata belum tersedia dan dinyatakan belum diterima.
3. **Pengaturan:** simpan lalu baca ulang A/B, kunci sama berbeda nilai, tipe JSON salah termasuk string angka/boolean, kunci rahasia/tidak dikenal ditolak, aturan tanggal, mode tidak memindah jaringan, metode pembayaran hanya Owner, no-op tanpa audit ganda, versi lama dan kegagalan audit tidak mengubah data. Sumber nama/zona waktu tidak bertentangan dengan nilai profil.
4. **UI terarah:** pengujian komponen untuk validasi/tab/perubahan belum disimpan/izin; pemeriksaan respons SSR dan props tidak membawa data tenant lain. TypeScript/build klien dan SSR setelah UI berubah; Pint hanya PHP yang disentuh. Browser nyata pada desktop dan 320 px untuk penolakan tenant serta regresi masuk/navigasi pusat. Jangan mengklaim simpan lewat browser akun tenant nyata sebelum keanggotaan tersedia.
5. **Integrasi fondasi yang terdampak:** katalog modul/izin, sinkron Super System, metadata/total migrasi, GlobalSettings yang tidak boleh menerima kunci tenant, dan audit. Jalankan kelompok pengujian baru dan regresi terkait; jangan mengulang seluruh suite/29 mockup/22 tema bila tidak terdampak. Bukti lama yang masih sah boleh dipakai ulang dengan penjelasan.

Penerimaan VS-004: dua tabel terpasang tanpa merusak data lama; operator tidak valid ditolak; semua pembacaan/perubahan pengaturan dibatasi konteks; tidak ada referensi silang tenant; formulir/Policy/audit/panduan tersedia dan diuji sesuai batas dependensi. Jumlah VS selesai tidak bertambah selama rencana masih menunggu persetujuan.

## Risiko dan pemulihan <!-- Risks -->

| Risiko | Pengendalian |
|---|---|
| Menganggap seluruh izin Super System memberi akses tenant langsung | Konteks/Policy tetap wajib, implementasi awal menolak akses; penegasan VS-003 menjadi acuan. |
| Ketergantungan keanggotaan membuat klaim fitur terlalu jauh | Batas tersedia dicatat di atas; pengganti pemeriksa hanya pengujian, tidak ada demo bypass. REPORT membedakan uji konteks sah dari runtime nyata. |
| Nilai/query/cache bocor antaroperator | Konteks lingkup permintaan, pembatasan operator eksplisit, pengujian A/B dan dua permintaan. |
| Migrasi/metadata tidak konsisten | Dua migrasi baru terpisah, total 17 diuji; tidak menyunting migrasi lama atau menjalankan reset/fresh. |
| Perubahan serentak hilang atau audit gagal | Transaksi, kunci per operator, pemeriksaan versi dan kegagalan audit membatalkan transaksi. |
| Pengaturan dianggap mengubah tagihan/koneksi yang sudah ada | Formulir menjelaskan pilihan bawaan; tidak memanggil penagihan, RouterOS atau tugas jaringan. |

Sebelum migrasi aplikasi, buat cadangan lokal yang tersimpan privat dan catat keberhasilannya tanpa rahasia. Cadangan ini bukan pengujian pemulihan produksi. Bila penerapan gagal, hentikan langkah berikutnya dan periksa hasil/ledger; jangan mengulang membabi buta. Pemulihan kode memakai commit aman tanpa reset paksa. Tabel yang sudah berisi data tidak dihapus; pemulihan skema aplikasi memerlukan penilaian dan persetujuan tersendiri. Pengujian down/up hanya di DB uji yang telah diverifikasi.
