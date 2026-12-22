# Laporan - Pencocokan PPPoE dan kepemilikan yang dikelola

Status: PASS
Task-ID: TASK-NN-020
VS: VS-020
Label: NUSANET-DOMAIN; NUSACORE-DELTA terbatas pada pengaitan tabel dan identitas nama akun di middleware
Tanggal: 23 Desember 2026

## Hasil <!-- Result -->

Halaman **Operator > Akun PPPoE** (`/tenant/network-accounts`) sudah dapat digunakan untuk pencocokan langganan, persetujuan Owner, penetapan Dikelola oleh Admin Jaringan serta pelepasan melalui popup. Rincian menampilkan identitas pelanggan/langganan, profil pengamatan, kolom yang diadopsi, alasan, waktu Indonesia dan riwayat revisi. Tabel bersama menyediakan pencarian, penyaring, pengurutan, paginasi dan tampilan pribadi. Panduan mengambang, menu dan tautan tujuan mengikuti izin.

Skema 31 menambah `network_accounts` dan `network_account_events` tanpa mengganti data bisnis. Identitas menggunakan router dan nama pengguna persis; ID sementara RouterOS `.id` bukan kunci bisnis. Kendala unik bersyarat mencegah dua pemetaan aktif untuk satu target maupun satu langganan. Kunci transaksi operator, profil, connector, router dan langganan, revisi, kunci permintaan serta riwayat tetap menjaga keputusan. Percobaan ulang keputusan lama tidak menghidupkan pemetaan yang dilepas. Kegagalan audit membatalkan transaksi.

Pengamatan harus PPP_DISCOVER yang berhasil, terbaru, kurang dari lima menit, cocok identitas/revisi profil dan connector aktif dengan sinyal terbaru. Nama ganda pada router yang sama menjadi Konflik; target hilang menjadi Target tidak ditemukan. Perubahan `.id` saja diterima; perubahan nama/profil/kondisi atau langganan memerlukan keputusan baru. Target harus khusus layanan `pppoe`, nama maksimal 160 karakter, dan kondisi `disabled` dikenali. `service=any` tidak diadopsi pada tahap ini. Pelepasan kepemilikan aplikasi tetap dapat dilakukan saat bukti usang atau router tidak terjangkau.

Owner membaca target yang sudah dipetakan dan menyetujui/melepas. Admin Jaringan membaca penemuan dan mencocokkan/mengelola/melepas. Admin/Kasir tidak mendapat menu, tindakan atau halaman. Super System mempunyai seluruh izin dengan konteks operator yang sah. Selama impersonasi, tindakan perubahan ditolak. Endpoint memakai sesi staf Web; tidak menambah endpoint/token Android atau hak pelanggan.

Semua perubahan VS-020 hanya pada aplikasi. Hanya kolom `disabled` yang diadopsi sebagai persetujuan untuk tahap berikutnya. Tidak ada pembuatan/penghapusan akun, penulisan router, pemutusan sesi, perubahan profil, transaksi penagihan atau pembayaran. Status router nyata tetap LIMITED. Go dan folder sumber NusaCore tidak berubah.

## Perbaikan pendukung dalam cakupan

- `RouterJobProtocol` kini menyimpan waktu pengamatan baru dengan offset zona waktu. Tes menemukan pergeseran tujuh jam ketika zona PostgreSQL berbeda; data historis tetap utuh. Regresi waktu diuji di Asia/Jakarta.
- Registri izin UI dihubungkan ke NetworkAccountPolicy. Pemeriksaan browser sempat menemukan tombol/menu belum muncul pada peran yang berhak; kini sama dengan Policy server.
- `SubscriptionData` menyediakan Query publik minimal tanpa harga untuk target jaringan. Pelanggan/lokasi terhapus serta langganan diakhiri tidak layak diadopsi. Tidak menulis tabel domain pelanggan.
- **NUSACORE-DELTA:** pengaitan tabel baru pada TableRegistry dan pengecualian `ppp_username` dari pemangkasan spasi pada middleware. Tes HTTP membuktikan `pelanggan` dan ` pelanggan ` tidak tertukar. Tidak ada bypass Gate umum.

## Pengujian <!-- Testing -->

Pengujian menggunakan `nayanikanet_testing`; tidak melakukan reset database aplikasi atau menulis router.

| Pemeriksaan | Hasil dan bukti |
|---|---|
| Tes pemetaan awal dan regresi pembacaan router | 17 tes / 196 pemeriksaan lulus: [php-tests.txt](evidence/php-tests.txt). Meliputi enam kasus pemetaan dan sebelas kasus pembacaan yang terdampak waktu pengamatan. |
| Izin UI/impersonasi/waktu pengamatan | 2 tes / 30 pemeriksaan lulus: [permission-time-tests.txt](evidence/permission-time-tests.txt). Tes peran diulang karena registri UI berubah; tes waktu/impersonasi baru. |
| Identitas persis melalui HTTP | 1 tes / 6 pemeriksaan lulus: [exact-username.txt](evidence/exact-username.txt). |
| Nama sama pada dua router dalam satu operator | 1 tes / 5 pemeriksaan lulus: [two-routers.txt](evidence/two-routers.txt). |
| Pelanggan terhapus dan percobaan ulang lama setelah pelepasan | 1 tes / 6 pemeriksaan lulus: [archived-customer.txt](evidence/archived-customer.txt). |
| Regresi data langganan lintas empat peran | 1 tes / 53 pemeriksaan lulus setelah Query minimal diperbarui: [subscription-regression.txt](evidence/subscription-regression.txt). |
| Komponen React dan penyembunyian tindakan | 27 tes lulus: [components.txt](evidence/components.txt). Termasuk kasus pemetaan baru. |
| TypeScript, build klien dan SSR | Lulus: [typecheck.txt](evidence/typecheck.txt), [build.txt](evidence/build.txt). Build terakhir sesudah sumber panduan kontekstual berubah. |
| Format PHP | Pint pada berkas berubah, lulus setelah perapian: [pint-final.txt](evidence/pint-final.txt). |
| Publikasi panduan | 3 tes Node serta 5 tes PHP / 77 pemeriksaan lulus. Ketujuh PDF dibuka, dirender dan seluruh halamannya tidak kosong: [validasi panduan](evidence/guide-validation.json). |

Jumlah pada tabel adalah per eksekusi, bukan penjumlahan tes unik. Perlindungan proses bersamaan diuji melalui kendala unik PostgreSQL dan dua koneksi yang saling mengunci operator; tidak mengklaim pengujian beban HTTP massal. [Catatan tes gagal/perbaikan](evidence/red-and-corrections.json) mempertahankan temuan tanpa mengarang hasil perangkat.

## Penerimaan <!-- Acceptance -->

Chrome DevTools yang diaktifkan pengguna membuktikan alur dengan fixture (data sintetis pengujian) melalui login staf biasa pada server/database testing terpisah. Pencocokan 00.16.45 WIB, persetujuan Owner 00.17.30 WIB, Dikelola 00.18.07 WIB dan Dilepas 00.19.08 WIB pada 23 Desember 2026 tersimpan sebagai revisi 1-4. Pelepasan berhasil sesudah pengamatan usang. Popup desktop 1440 piksel serta 320 piksel diperiksa; lebar dokumen seluler 320, popup 302 dengan batas kiri/kanan 8/312, fokus alasan bekerja. Owner/Admin Jaringan tanpa galat konsol pada pemeriksaan. Admin/Kasir tidak memiliki tautan pada dasbor; kunjungan URL terlarang menghasilkan 403 yang memang diharapkan.

Penerimaan aplikasi `nayanikanet` memeriksa Policy, menu dan Query untuk Owner, Admin Jaringan, Admin, Kasir serta Super System. Lima izin baru tersinkron. Seeder contoh idempoten menghasilkan satu riwayat Dilepas yang jelas berlabel, pada router contoh belum diuji; tidak membuat pengamatan palsu atau mengadopsi router nyata. Seluruh 13 tabel bisnis sama dengan catatan sebelum migrasi. Cadangan privat 218.206 byte dibuat sebelum skema 30 menjadi 31; pemulihan cadangan ini belum diuji.

Panduan satu sumber JSON sudah menjadi 32 bab/13 gambar, edisi 23 Desember 2026. Halaman aplikasi, naskah dan tujuh PDF dibangkitkan dari sumber yang sama. Bab pemetaan dan screenshot data sintetis diperiksa secara visual. Halaman lama memakai template yang tetap dan bukti lama yang masih sah; tidak mengulang pengujian perangkat/Go yang tidak berubah.

## Bukti <!-- Evidence -->

- [Penerimaan browser](evidence/browser-acceptance.json), [riwayat nyata dari browser testing](evidence/browser-history.txt), [popup pencocokan](evidence/popup-match.png), [tabel Owner](evidence/owner-managed.png), [popup 320 piksel](evidence/mobile-popup.png).
- [Penerimaan aplikasi](evidence/application-acceptance.json), [cadangan/migrasi](evidence/backup-and-migration.json).
- [Panduan lengkap](../../../docs/user-guides/USER_GUIDE.md), [sumber isi](../../../resources/content/user-guide.json), [PDF lengkap](../../../output/pdf/user-guide/panduan-lengkap.pdf), [manifest PDF](../../../output/pdf/user-guide/manifest.json).

Bukti browser ini baru dan terpisah dari hasil historis VS-019. Bukan pengujian pemetaan akun fisik: router lab tetap tidak memiliki akun/sesi PPPoE berisi data. Pengecualian pengujian sesi VS-019 tetap DEFERRED_BY_USER/NOT_VERIFIED dan tidak berubah menjadi bukti lulus. Pengujian beban besar, operasi router serta jalur Secure Tunnel/Direct API-SSL belum termasuk VS-020.

## Serah terima <!-- Handoff -->

VS-020 COMPLETE setelah pemeriksaan laporan; kemajuan menjadi 21/25. Berikutnya VS-021 memerlukan rencana dan persetujuan sendiri, belum diimplementasikan. Status/indeks/catatan serah terima diperbarui. Commit lokal dibuat setelah pemeriksaan; tidak ada otorisasi push baru.

Cadangan, kredensial fixture dan profil browser sementara disimpan di `storage/app/private/network-accounts/TASK-NN-020` atau direktori testing yang diabaikan Git, tanpa rahasia pada bukti. Database testing memuat fixture berlabel yang terpisah dari aplikasi. Jangan menjalankan ulang pembaruan router, membuat sesi palsu pada lab, mengubah riwayat pengamatan atau memulihkan/reset database untuk mencoba fitur ini.
