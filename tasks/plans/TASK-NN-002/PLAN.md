# PLAN — Identitas NusaNet dan integrasi proyek turunan

Status: DRAFT
Task-ID: TASK-NN-002
VS: VS-002
Base-Commit: 76d2024dcbb3ce5df3fcebd8fc1a2759eb833b82
Label: NUSACORE-DELTA
Tanggal: 16 Desember 2026

## Tujuan dan cakupan <!-- Goal and Scope -->

Aplikasi nyata tampil sebagai **NusaNet Cloud** dari halaman beranda, masuk, ruang kerja hingga halaman kesalahan. Pengembang mempunyai panduan integrasi modul NusaNet yang sesuai kode aktual. Fondasi dan tampilan bersama tetap digunakan.

Permintaan pengguna: "commit/push dulu bro lalu ke vs-002". Commit mockup `bb8b733` dan penerimaan fondasi `76d2024` sudah dikirim ke `origin/main`. Rencana konkret VS-002 ini disiapkan untuk ditinjau; persetujuan implementasinya dicatat terpisah pada [APPROVAL](APPROVAL.md).

Referensi: [VS-002](../../../docs/blueprint/vertical-slices/specifications/VS-002.md), bagian 4–5 dan 17–19 cetak biru, ADR-001/002/003/007/022, CT-001/004/005/007, BR-001/002/007/008/009/010/013/014, serta WS-P06/P07/P08/P10/P11. Kemampuan pengguna, peran, pengaturan dan audit diwarisi; perluasan konteks operator tetap mengikuti VS berikutnya.

Di luar cakupan: skema/migrasi tenant, operator/keanggotaan, pelanggan, penagihan, connector/router, perancangan ulang UI, persetujuan visual VS-003, deployment/autostart, dependensi baru/pembaruan paket, penyalinan ulang NusaCore dan push hasil VS-002.

## Dependensi dan kondisi repositori <!-- Dependencies -->

- VS-001 sudah selesai lokal: [REPORT](../TASK-NN-001/REPORT.md), 283 pengujian PHP lulus, build klien/SSR dan browser diterima. Kode dasar sekarang `76d2024`; cabang `main` dan `origin/main` sama. Repositori tujuan `https://github.com/AnggonoUtomo/nayanikanet.git`.
- Workspace tujuan `C:\laragon\www\nayanikabillingnet`. Sumber `C:\laragon\www\nusacore` tidak boleh diubah. Commit asal fondasi `5a0f6f20de673be60403d39ae0a3000bebe52329` tetap menjadi acuan.
- DB aplikasi `nayanikanet` dan DB uji `nayanikanet_testing` sudah dipisahkan. Tidak ada kebutuhan migrasi, pengisi data contoh baru atau perubahan akun pada VS ini. Rahasia tetap pada konfigurasi/penyimpanan privat yang tidak dilacak Git.
- `APP_NAME` sudah NusaNet Cloud dan props `appName` sudah dibagikan. Namun `resources/js/app.tsx` masih memberi judul tab NusaCore; layout, halaman beranda/masuk/kesalahan dan beberapa judul bagian juga masih memuat merek fondasi.
- PSR-4, yaitu pemetaan namespace kelas ke folder, sudah memetakan `App\` ke `app/`. `ModuleCatalog` menemukan `app/Modules/*/*/module.php`; `FoundationServiceProvider` mendaftarkan provider manifest. `MigrationPaths` juga mencakup dua tingkat tersebut. Namespace `App\Modules\NusaNet\<Module>` tidak membutuhkan provider/namespace induk kosong.
- Manifest runtime tetap 11 modul dan skema fondasi 15. `ApplicationVersion` mensyaratkan `nusacore.json.product = NusaCore`; identitas kompatibilitas ini tidak diganti menjadi merek UI.
- Referensi implementasi: [panduan NusaCore](../../../docsNusacore/implementation/PROJECT_INTEGRATION.md), [panduan turunan](../../../docs/foundation/DERIVATIVE_INTEGRATION_GUIDE.md), [konvensi modul](../../../docs/foundation/MODULE_CONVENTION.md), dan [pemetaan aktual](../../../docs/foundation/NUSACORE_REQUIREMENT_MAPPING.md).

## Rencana perubahan <!-- Planned Changes -->

Kerjakan berurutan; tiap langkah mempunyai hasil yang dapat diperiksa.

1. **Samakan identitas halaman masuk dan kerangka aplikasi.** Gunakan nama aplikasi dari konfigurasi yang sudah ada untuk judul tab klien/SSR, merek header/footer, teks masuk dan navigasi seluler. Pertahankan lambang huruf N, komponen, ukuran dan 11 tema yang tersedia. Ganti keterangan fondasi/satu organisasi dengan keterangan platform pengelolaan internet RT/RW, tanpa menampilkan menu atau klaim fitur bisnis yang belum tersedia.
   - Berkas utama: `resources/js/app.tsx`, `resources/js/Layouts/IdentityLayout.tsx`, `resources/js/Layouts/ApplicationLayout.tsx`, `resources/js/Pages/System/Auth/Login.tsx`.
   - Penerimaan: judul dan merek konsisten; masuk/keluar, navigasi dan preferensi tampilan tetap bekerja.
2. **Samakan halaman publik dan label ruang kerja.** Sesuaikan pengenalan beranda, merek halaman kesalahan, label bagian dasbor dan halaman sistem yang masih menyebut NUSACORE. Sesuaikan keterangan pengguna pusat dan panduan yang terdampak agar tidak menyiratkan pengguna hanya milik satu operator. Gunakan istilah Indonesia seperti "Peran dan izin" untuk label UI yang disentuh. Kerjakan kelompok kecil per halaman; jangan mengganti seluruh teks NusaCore secara massal.
   - Berkas utama: `resources/js/Pages/System/Welcome.tsx`, `Errors/Http.tsx`, `Dashboard.tsx`, halaman sistem terkait dan `resources/js/Support/WorkspaceGuides.ts`.
   - Penerimaan: UI produk menyebut NusaNet; nama teknis, atribusi fondasi dan metadata diagnostik tetap benar. Tidak ada perubahan aksi, hak akses atau cakupan data.
3. **Buktikan dan dokumentasikan integrasi modul NusaNet.** Lengkapi panduan turunan/konvensi dengan namespace `App\Modules\NusaNet\<Module>`, lokasi halaman `resources/js/Pages/NusaNet/<Module>`, manifest, provider pemuat rute, Policy, izin dan pengisi izin aditif. Jelaskan pemetaan PSR-4 tambahan untuk folder `database/seeders` berhuruf kecil saat seeder nyata dibuat, tanpa menambahkan pemetaan ke folder yang belum ada.
   - Jelaskan bahwa manifest tidak otomatis membuat menu grup baru, palet perintah, panduan, izin Super Admin, kemampuan token API atau kompatibilitas skema. Daftarkan hanya ketika alur nyata membutuhkannya. Jangan menambahkan API di luar kontrak.
   - Tambahkan pemeriksaan terarah namespace NusaNet pada pengujian katalog menggunakan definisi uji, bukan manifest/modul domain runtime. Gunakan kembali penemuan modul, provider dan migrasi fondasi yang sudah ada; tidak mengubahnya bila tidak ada penghalang nyata.
   - Berkas utama: `docs/foundation/DERIVATIVE_INTEGRATION_GUIDE.md`, `MODULE_CONVENTION.md`, `tests/Feature/ModuleCatalogTest.php`. Dokumentasikan perbedaan merek NusaNet dan identitas kompatibilitas NusaCore. Panduan lokal hanya diperbarui jika langkah menjalankan aplikasi berubah.
4. **Terima hasil dan tutup VS-002.** Jalankan pemeriksaan terarah di bawah, simpan bukti tanpa rahasia, tulis REPORT, perbarui status/serah terima/manifest dan commit lokal berlabel `NUSACORE-DELTA`. Persetujuan rancangan seluruh aplikasi tetap menjadi pekerjaan VS-003 sebelum domain VS-004.

Tidak ada perubahan dependensi/lockfile, migrasi, akun/peran tersimpan, pengaturan email atau operasi jaringan yang direncanakan. Policy, audit dan data contoh diwarisi tanpa perubahan perilaku; REPORT menjelaskan penerapannya, bukan membuat lapisan baru hanya demi daftar penyelesaian.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

- Sebelum implementasi, catat persetujuan eksplisit dan hash byte PLAN pada APPROVAL, lalu `python agent/scripts/check-plan tasks/plans/TASK-NN-002`. Jangan menandai APPROVED sendiri dari keberadaan draf.
- Jalankan `php artisan test --filter='ModuleCatalogTest|ApplicationShellTest|ExampleTest|ProfileVerificationRoutesTest'` pada DB uji khusus tujuan setelah perubahan terkait. Namespace NusaNet diterima, 11 modul fondasi/rute tetap sah, API fondasi tetap sesuai kontrak, dan Profil tetap memiliki rute verifikasi.
- Jalankan pengujian Pengguna/Kontrol Akses/Pengaturan hanya bila perubahan sisi server/konfigurasi benar-benar menyentuhnya. Gunakan ulang bukti 283 pengujian VS-001 untuk perilaku yang tidak berubah; tidak menjalankan ulang seluruh suite secara ritual.
- Karena TSX berubah, jalankan `npm run typecheck` dan satu `npm run build` akhir untuk klien/SSR. Jalankan pengujian komponen yang terdampak bila perilaku komponen berubah. Tidak menulis test yang hanya mencocokkan teks merek.
- Jalankan ulang hanya proses SSR milik tujuan dengan bundel akhir pada port 13716. Buktikan HTML awal yang dirender server serta penyambungan React tanpa kesalahan pada halaman masuk, dasbor, pengaturan dan profil. Judul tab/halaman harus konsisten sebelum dan sesudah navigasi.
- Browser nyata pada desktop dan 320 px: beranda/pengenalan, masuk/keluar, dasbor, pengguna, peran/izin, pengaturan, audit/login, modul/kondisi sistem dan satu halaman kesalahan. Periksa label merek, batas izin dua peran pusat, menu seluler/fokus, palet perintah, panduan, tema terang/gelap dan konsol. Bukti 11 aksen yang tidak diubah tetap dipakai ulang.
- Periksa kode sumber agar tidak ada Wayfinder/Boost, modul domain kosong atau perubahan metadata skema 15. Pastikan sumber NusaCore tetap utuh dan tidak ada rahasia/runtime masuk Git.
- `python agent/scripts/validate-blueprint`, `git diff --check`, dan `python agent/scripts/check-report tasks/plans/TASK-NN-002` harus lulus sebelum commit. Laporan menautkan bukti pemeriksaan aktual dan menjelaskan batas yang belum diterima. Peringatan produksi VS-001 tidak diselesaikan diam-diam pada tugas merek ini.

## Risiko dan pemulihan perubahan <!-- Risks -->

| Risiko | Pengendalian |
|---|---|
| Penggantian merek merusak kompatibilitas fondasi | Pertahankan nama kelas/perintah/rute/izin, kunci penyimpanan, `nusacore.json` dan metadata versi. Ganti hanya identitas produk yang terlihat pengguna. |
| Judul/props berbeda antara SSR dan klien | Pakai konfigurasi nama yang konsisten dan uji HTML awal serta perpindahan halaman pada bundel yang sama. |
| Pendaftaran modul kosong mengesankan domain sudah tersedia | Buktikan kontrak namespace melalui pengujian; dokumentasikan integrasi modul pertama tanpa menambah modul runtime kosong. |
| Perubahan UI memengaruhi kewenangan | Tidak mengubah Policy/Gate atau penugasan peran; verifikasi menu dan akses langsung sesuai dua peran pusat. |
| Pekerjaan melebar ke tenant/produksi | Pertahankan batas VS-002; laporkan kekurangan untuk VS pemiliknya. Persetujuan visual tetap terpisah. |
| Mengganggu SSR aplikasi lain/sumber | Periksa jalur proses dan port tujuan sebelum menghentikan/menjalankan SSR; jangan menyentuh proses sumber. |

Pemulihan: kembalikan hanya perubahan kode VS-002 yang tercatat, bangun ulang bundel tujuan dan jalankan SSR tujuan bila perlu. Tidak ada pemulihan DB yang diperlukan karena tidak ada perubahan skema/data. Jangan memakai `reset --hard`, menghapus data, atau menimpa perubahan pengguna. Push hasil tugas memerlukan otorisasi tersendiri.
