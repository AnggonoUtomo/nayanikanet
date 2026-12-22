# Rencana - Pencocokan PPPoE dan kepemilikan yang dikelola

Status: APPROVED
Task-ID: TASK-NN-020
VS: VS-020
Base-Commit: 80acf84
Label: NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Sediakan halaman Akun PPPoE untuk mencocokkan akun yang ditemukan pada router dengan satu langganan, meminta persetujuan, menetapkan kolom yang boleh dikelola, serta melepaskan pemetaan. Hasil harus dapat dipakai melalui UI, tersimpan, dibatasi operator/izin dan diaudit. Pada tahap ini pengelolaan hanya menyimpan persetujuan dalam aplikasi; tidak ada perintah perubahan RouterOS, pembuatan akun, penghentian/pemulihan layanan atau pemutusan sesi.

## Dependensi <!-- Dependencies -->

- VS-011 COMPLETE. VS-019 diterima COMPLETE/ACCEPTED_WITH_EXCEPTION melalui CHANGE_REQUEST pengguna 22 Desember 2026; check-report VS-019 lulus sebelum rencana ini dibuka. Pengujian sesi PPPoE nyata ditunda, bukan diklaim lulus. Bukti akun/sesi berisi data tetap belum tersedia.
- Acuan: cetak biru bagian 13.4-13.5, BR-065/066, CT-033, ADR-019, DOM-007 serta WS-T14. Rancangan seluruh aplikasi sudah disetujui pada VS-003.
- Gunakan modul RouterOperations yang ada, konteks/Policy, pengamatan PPP_DISCOVER, audit, tabel bersama, popup, Sonner dan sumber panduan tunggal. Tidak menambah dependensi atau mengubah folder nusacore.
- Aplikasi saat ini PostgreSQL skema 30; tabel network_accounts belum tersedia. Cadangkan DB aplikasi sebelum migrasi aditif. Pilih dan periksa DB testing nayanikanet_testing secara eksplisit; tanpa reset/rollback yang menghapus data aplikasi.

## Pemetaan kode yang sudah tersedia

- RouterOperations sudah memiliki model Router/RouterReadJob, Action ManageRouters/RouterJobProtocol, pengamatan, Policy, rute dan halaman router. Gunakan hasil terbaru tanpa menciptakan protokol connector baru.
- CustomerService memiliki langganan dan SubscriptionData. Tambahkan Query publik minimal bila diperlukan untuk pilihan langganan; tidak menulis tabel domain pelanggan/langganan atau membuka data harga bagi Admin Jaringan.
- RouterPolicy sudah mempunyai tenant.network-accounts.discover. Tambahkan kebijakan pemetaan tersendiri dan izin yang diperlukan melalui manifest/registrasi peran yang ada; jangan membuat bypass Gate universal.
- Data router nyata saat ini dua profil/nol akun/nol sesi. Keadaan kosong harus dapat dipakai dengan penjelasan yang jujur, tanpa mengisi hasil perangkat palsu untuk mengaktifkan pemetaan.

## Perubahan terencana <!-- Planned Changes -->

1. Tambahkan migrasi skema 31 untuk network_accounts dan riwayat pemetaan bila diperlukan. Simpan ULID, operator_id, router_id, subscription_id, ppp_username, keadaan, kolom yang disetujui, alasan/pelaku, revisi serta referensi pengamatan. Identitas bisnis adalah router_id + ppp_username yang persis; .id RouterOS hanya petunjuk pengamatan. Kendala DB/transaksi mencegah dua kepemilikan aktif atas target atau langganan yang sama. Riwayat pelepasan dipertahankan, tanpa menghapus akun router.
2. Bangun Query daftar penemuan/pemetaan dari data operator yang sah dan pengamatan PPP_DISCOVER terbaru. DISCOVERED berarti ditemukan tanpa pemetaan terkelola otomatis. Baris akun berisi kata sandi/kolom asing tidak diteruskan. Pengamatan lama, koneksi tidak sah, router konflik atau akun ambigu tidak boleh dianggap siap diadopsi. Akun bernama sama pada router berbeda tetap berbeda; nama ganda pada satu router menjadi CONFLICT.
3. Bangun Action pencocokan, persetujuan, pengelolaan dan pelepasan dengan alasan, kunci permintaan idempoten dan pemeriksaan revisi. Alur DISCOVERED -> MATCHED -> APPROVED -> MANAGED; tampilkan UNMATCHED/CONFLICT/RELEASED sesuai keadaan. Setiap transisi memeriksa ulang operator, langganan, router, nama pengguna, bukti pengamatan dan izin. Perubahan .id saja tidak memindahkan identitas bisnis. Target hilang/berubah tidak diadopsi ke akun lain. Persetujuan mengikat target/kolom/revisi yang tepat; perubahan substansial memerlukan persetujuan baru.
4. Batasi kolom yang diadopsi pada disabled untuk kebutuhan penghentian/pemulihan manual VS-023. Profil dan sesi hanya pengamatan. Tidak ada adopsi kata sandi, pembuatan/penghapusan secret, perubahan profile/firewall/rute atau perintah bebas. MANAGED dalam aplikasi belum mengirim perintah router. RELEASED melepaskan kepemilikan aplikasi, bukan menghapus/mengaktifkan/menonaktifkan akun.
5. Tambahkan Policy tenant.network-accounts.*: Owner membaca pemetaan dan menyetujui/melepas; Admin Jaringan membaca penemuan, mencocokkan, menetapkan pengelolaan setelah persetujuan, serta melepas. Target nama pengguna pada pemetaan boleh dibaca Owner untuk persetujuan, tanpa membuka seluruh data penemuan/sesi mentah. Admin/Kasir tidak mendapat halaman/tindakan. Super System mengikuti hak penuh yang disetujui, konteks operator dan validasi objek tetap. Selama dukungan/impersonasi, tindakan perubahan tetap ditolak. Kontrol tidak berizin tidak dirender; URL langsung tetap ditolak Policy.
6. Tambahkan menu Akun PPPoE dan halaman WS-T14 pada RouterOperations: tabel/penyaring/paginasi, status Indonesia, rincian dan popup pencocokan/persetujuan/pengelolaan/pelepasan. Tampilkan router, nama pengguna, profil, langganan/pelanggan, kolom diadopsi, waktu pengamatan dan alasan konflik. Gunakan popup, bukan sheet, untuk formulir tindakan. Tautan pelanggan/langganan memeriksa izin tujuan; informasi sah tetap teks bila tautan tidak diizinkan. Waktu/tanggal mengikuti pemformat Indonesia yang ada.
7. Catat audit setiap perubahan dengan target/revisi/pelaku efektif dan tanpa kata sandi. Tambahkan contoh idempoten yang jelas berlabel, tidak memalsukan hasil lab atau mengadopsi pelanggan/router nyata. Perbarui sumber JSON panduan tunggal dan panduan kontekstual; jangan mengubah PDF hasil secara manual. Perubahan dokumen/metadata sejalan dengan fitur.

## Urutan pekerjaan dan pemeriksaan

1. Tulis tes gagal terarah untuk identitas pemetaan, transisi, konflik, revisi/idempotensi, isolasi operator, Policy dan batas rahasia.
2. Cadangkan aplikasi; tambahkan skema, Model/Action/Query/Policy dan audit. Jalankan tes terkait sampai lulus, tanpa menulis router.
3. Sambungkan menu/halaman/popup dan data contoh/panduan. Verifikasi komponen, tipe, build dan pemeriksaan format hanya pada bagian terdampak.
4. Periksa alur UI dengan peran Owner/Admin Jaringan/Admin/Kasir serta Super System dalam konteks operator; desktop dan 320 px, fokus popup dan konsol. Bedakan bukti browser baru dari bukti historis. Jika sesi browser/alat tidak tersedia, catat keterbatasan nyata dan jangan mengarang hasil.
5. Jalankan penerimaan DB aplikasi tanpa transaksi/tagihan baru, kebocoran operator atau perintah RouterOS. REPORT/check-report, status/serah terima dan commit lokal setelah bagian fitur selesai. Push hanya dengan otorisasi baru.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

- Satu langganan dapat dicocokkan ke target router+username yang sah, disetujui, dikelola dan dilepas melalui popup; alasan/status/riwayat tersimpan serta diaudit.
- Nama sama pada router berbeda aman; duplikasi target, langganan/operator salah, perubahan .id, bukti usang/hilang, pelaku tidak berizin dan permintaan ulang/bersamaan diuji. Tidak ada akun tidak terkait yang disentuh.
- Izin server dan antarmuka konsisten; tombol/tautan/pintasan yang tidak sah tersembunyi. Super System tetap seluruh izin tanpa melewati aturan objek. Akun pelanggan Android tidak mendapat endpoint staf baru.
- Pengamatan kosong pada lab tetap kosong dan dijelaskan. Kasus pemetaan memakai fixture/perangkat lunak berlabel; bukan bukti sesi PPPoE nyata. Penundaan pengguna tidak menghapus validasi keamanan atau mengizinkan penulisan perangkat.
- Data pelanggan/langganan/tagihan/pembayaran lama tetap, cadangan/migrasi tercatat, tidak ada dependensi baru atau perubahan nusacore. Tes lulus yang tidak terdampak dipakai kembali.
- REPORT tidak dinyatakan PASS sebelum bukti implementasi/penerimaan yang diwajibkan tersedia. VS-021 tidak otomatis dibuka sebelum pemeriksaan laporan lulus.

## Risiko dan pemulihan <!-- Risks -->

Kesalahan identitas atau konflik dapat memberi kepemilikan pada akun yang salah. Mitigasinya target persis, kendala DB, revisi, data pengamatan segar dan persetujuan eksplisit; .id tidak menjadi kunci bisnis. Kepemilikan bukan izin melewati Policy atau menulis perangkat pada tahap ini.

Pengamatan dapat berubah antara popup dibuka dan disimpan; Action memeriksa ulang pada transaksi. Kegagalan audit harus membatalkan perubahan pemetaan. Pelepasan mempertahankan riwayat dan menaikkan revisi agar keputusan lama tidak berlaku kembali. Migrasi hanya aditif; tidak melakukan rollback penghapus data aplikasi atau pemulihan DB tanpa otorisasi.

Rencana disetujui pengguna pada 22 Desember 2026 melalui pesan: "ok, disetujui bro. lanjutkna". Implementasi mengikuti cakupan di atas, tanpa perubahan router atau otorisasi push baru.

## Acuan

[VS-020](../../../docs/blueprint/vertical-slices/specifications/VS-020.md), [kontrak router](../../../docs/blueprint/contracts/ROUTER_CONTRACTS.md), [ADR-019](../../../docs/blueprint/architecture/ADR-019.md), [WS-T14](../../../docs/ui-ux/workspaces/WS-T14.md), dan [pengecualian VS-019](../TASK-NN-019/CHANGE_REQUEST.md).
