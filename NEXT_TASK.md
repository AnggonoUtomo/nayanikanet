# Tugas Berikutnya — VS-004 / Skema, pengaturan dan konteks operator

## Kondisi yang sudah diterima

VS-001/VS-002 menerima fondasi lokal dan integrasi NusaNet. [REPORT TASK-NN-003](tasks/plans/TASK-NN-003/REPORT.md) menutup persetujuan rancangan 29 ruang kerja. [APPROVAL](tasks/plans/TASK-NN-003/APPROVAL.md) dan [keputusan Super System](tasks/plans/TASK-NN-003/DECISIONS.md) menjadi pegangan implementasi.

Super System tetap satu peran global dengan seluruh izin terdaftar. Akses sebagai Owner/Admin/Kasir/Admin Jaringan melalui impersonasi terhadap akun pengguna operator. Contoh dukungan mockup hanya baca; impersonasi tenant lengkap mengikuti VS-008. Jangan menempelkan empat peran tenant pada akun pusat atau membuat jalur tenant langsung tambahan.

Mockup yang disetujui tetap tersedia di http://nayanikabillingnet.test/mockups/nusanet/. Enam berkas statis tidak berubah. Domain/operator/keanggotaan belum diimplementasikan; persetujuan tampilan tidak menyatakan transaksi atau Policy tenant sudah berjalan.

## Tujuan persiapan VS-004

Siapkan satu PLAN konkret dengan memetakan modul NusaCore aktual dan [spesifikasi VS-004](docs/blueprint/vertical-slices/specifications/VS-004.md). Referensi kebutuhan: BR-017/018/023/024/025/026; kontrak CT-009/012/013; ADR-004/005/006; ruang kerja WS-P02/P03/T16.

Cakupan resmi:

- Skema operators dan operator_settings, dengan identitas ULID serta aturan relasi/keunikan yang tepat.
- Konteks operator pada permintaan; operator tidak valid ditolak dan pengaturan/query dibatasi ke operator terkait.
- Daftar pengaturan operator bertipe, terpisah dari Pengaturan Global.
- Pembuat data uji/pengisi data yang aman diulang serta pengujian migrasi, konteks dan validasi pengaturan.
- UI, izin/Policy, audit dan panduan yang benar-benar diperlukan hasil VS ini; gunakan modul/komponen fondasi, bukan kerangka kosong.

Keanggotaan/peran tenant, pelanggan, penagihan, connector dan impersonasi tenant lengkap tetap di luar VS-004. Tetapkan batas implementasi konteks dalam PLAN agar tidak membuat seolah pengguna sudah bisa mengakses operator sebelum dependensinya tersedia. Jalur pendaftaran operator/Owner yang dapat digunakan tetap dituju pada VS-006.

## Pelaksanaan

Rencana harus ditinjau/disetujui eksplisit, lalu check-plan dijalankan sebelum implementasi. Jangan membuat migrasi atau memulai kode domain otomatis dari penutupan VS-003. Aplikasi yang sudah berisi data tidak direset; perubahan skema harus aditif dan pengujian hanya pada DB uji khusus tujuan.

Saat migrasi benar-benar ditambah, perbarui total ApplicationVersion::SCHEMA dan nusacore.json.schema_version sesuai berkas yang dirilis/ledger; nilai product NusaCore tetap identitas kompatibilitas. Gunakan namespace dua tingkat App\Modules\NusaNet\<Module> dan panduan integrasi; manifest tidak otomatis membuat Policy, menu, izin peran atau kemampuan token.

## Pegangan lokal dan Git

[Aplikasi nyata](http://nayanikabillingnet.test/login) menggunakan pegangan akun privat di storage/app/private/task-nn-001/AKUN_LOKAL.txt. Jangan mencetak kredensial ke chat/dokumen/Git. Lihat [panduan lokal](docs/foundation/NUSANET_LOCAL_SETUP.md) untuk DB dan SSR; sumber C:\laragon\www\nusacore tidak boleh diubah.

Commit sampai 4dc8cca sudah di-push atas otorisasi sebelumnya. Hasil VS-003 menjadi commit lokal; push memerlukan otorisasi baru. SSR belum autostart dan penerimaan worker/penjadwal/cadangan/pemulihan/produksi tetap belum selesai. Gunakan ulang bukti yang masih sah; uji ulang hanya perubahan dan risiko yang terdampak.

## Referensi minimum

- AGENTS.md, bagian 6–8 dan 15 cetak biru utama.
- docs/blueprint/vertical-slices/specifications/VS-004.md.
- Kontrak operator, ADR-004/005/006 dan DOM-002.
- docs/foundation/DERIVATIVE_INTEGRATION_GUIDE.md serta MODULE_CONVENTION.md.
- REPORT/DECISIONS TASK-NN-003 dan pemetaan kebutuhan aktual.

Seluruh dokumen, komunikasi dan UI menggunakan Bahasa Indonesia sederhana; nama file dan identifier teknis dipertahankan.
