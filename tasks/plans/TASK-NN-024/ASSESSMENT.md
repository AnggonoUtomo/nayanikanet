# Pemetaan awal VS-024 terhadap kode yang tersedia

Status: ASSESSED
Task-ID: TASK-NN-024
VS: VS-024
Label: NUSANET-DOMAIN
Tanggal: 27 Desember 2026

Pemetaan ini menjadi dasar PLAN yang sudah disetujui. Uraian kekurangan di bawah mencatat keadaan sebelum implementasi; hasil terbaru mengikuti REPORT VS-024.
Commit-Dasar: 8300bcff77107026c76524c45595de5b22a8e713

Ini pemeriksaan kode dan dokumen, bukan hasil pengujian runtime baru. Hasil VS-022/023 yang masih sah tidak diulang untuk penyusunan rencana. Keduanya telah diterima dengan pengecualian endpoint publik; rencana lama kini mengikuti urutan biasa setelah keduanya.

| Kebutuhan | Dasar yang sudah ada | Kekurangan/tindakan |
|---|---|---|
| CT-037 dasbor | BillingDashboard, ServiceOverview, dasbor tenant dan beranda NusaCore | Dasbor platform masih berfokus pada akun/token; ringkasan kondisi lintas domain serta waktu bukti jaringan perlu dilengkapi. BillingDashboard memuat daftar layanan untuk ringkasan; perlu agregasi yang sesuai skala. |
| CT-038 ekspor | ExportBillingReport memeriksa pelaku/operator, token 10 menit, snapshot dan rumus CSV; TableExports menyediakan antrean/unduhan privat, tanda tangan dan batas 10.000 baris | CustomersTable/InvoicesTable/PaymentsTable belum menyediakan seluruh alur ekspor domain yang disyaratkan. Periksa ulang izin/konteks saat pengerjaan dan unduhan; jangan mencampur layanan ekspor yang punya cakupan berbeda. |
| CT-039 kondisi | SystemDiagnostics memeriksa runtime/database/SSR/antrean/penjadwal/penyimpanan/cache/cadangan/keamanan; halaman koneksi/connector/router memiliki pengamatan masing-masing | Perlu kondisi berlapis sesuai operator, sumber bukti dan kemutakhiran. Kondisi antrean saat ini secara khusus membuktikan table-exports, bukan otomatis seluruh antrean jaringan. |
| CT-008 cadangan | BackupManager, BackupArchive, BackupStore, PostgresBackup, autentikasi ulang dan konfirmasi; SettingsPolicy membatasi manageBackups pada Super System | Pemulihan sudah menghapus isi tabel sementara melalui dump, menghapus remember_token, membersihkan cache izin dan menyediakan cadangan pengaman; belum ada pengaitan wajib untuk membatalkan bukti/kepercayaan domain jaringan yang dipulihkan. Tidak boleh langsung mempercayai profil ACTIVE/pengamatan sukses dari arsip. |
| Pemulihan lintas lapisan | PostgresBackup mengecualikan sesi/token personal/antrean/cache dari data dump | Perlu pembuktian pencabutan seluruh akses yang relevan, generasi pemulihan tahan balik, invalidasi lease/hasil lama, bukti jaringan baru dan pemulihan konfigurasi lokal yang terpisah dari database. |
| CT-040 keputusan uji coba | ACCEPTANCE_GATES G01-G15 dan laporan tiap tugas | Belum ada satu alur pencatatan keputusan berizin beserta bukti, risiko dan persetujuan pemilik; tidak boleh otomatis lulus dari adanya file. |
| Kapasitas/pemulihan bencana | Cadangan terenkripsi sebelum migrasi VS-022, data lama dibandingkan | Hash dan perbandingan tabel lama bukan bukti restore. Uji pemulihan NusaNet dan beban terukur 100/400/800 pelanggan belum tersedia. |
| UI/panduan | Rancangan WS-P01/P09/P10/P11 dan WS-T01/T10/T18, komponen NusaCore dan panduan sumber tunggal | Lengkapi tampilan yang sudah disetujui, semua kontrol tanpa hak disembunyikan, screenshot dan PDF sesuai peran. |

## Temuan yang harus ditangani lebih dahulu

1. Pengamanan setelah pemulihan harus dirancang sebelum melakukan restore: jangan menghidupkan kembali bukti atau tugas yang sudah tidak berlaku. Jangan melonggarkan trigger riwayat untuk menyetel ulang bukti.
2. Bukti cadangan berbeda dari bukti pemulihan. Siapkan target database/media terisolasi, periksa identitasnya, lalu ukur hasil nyata.
3. VS-022/023 telah diterima COMPLETE/ACCEPTED_WITH_EXCEPTION. Endpoint publik tetap NOT_VERIFIED, dan penerimaan VS-024 tidak otomatis mewarisi pengecualian baru. Dua CHR membuktikan alur virtual, bukan seluruh pemasangan produksi.
4. Panduan operasi memuat kebijakan setelah pemulihan, tetapi kebijakan tertulis belum membuktikan integrasi runtime. Tidak ada label siap produksi berdasarkan pemeriksaan sumber ini.

## Bukti lama yang tetap berlaku dan batasnya

- VS-022: lihat REPORT dan matriks Direct API-SSL untuk penerimaan aplikasi serta adapter produksi pada dua CHR. Endpoint publik tetap belum terbukti.
- VS-023: 27 tes/292 pemeriksaan aplikasi-pemetaan, 12 pemeriksaan browser, Go/vet, Linux native, build/SSR dan panduan diterima sesuai REPORT. Program tulis produksi lulus pada dua CHR; target salah ditolak, pelanggan router lain tetap aktif, konfigurasi kembali sama. Bukti ini perlu dipetakan terhadap perubahan pemulihan, bukan diulang seluruhnya saat perencanaan.
- LAB-004: isolasi dua CHR dan sesi PPPoE virtual sudah dibuktikan sesuai laporan tugasnya. Ini bukan pengujian sesi pelanggan fisik atau gateway produksi.
- Tidak ada pengujian perangkat, migrasi, perubahan aplikasi atau pemulihan database baru pada tahap pemetaan ini.

## Dampak VS-023 pada pengaman pemulihan

- `network_jobs` memiliki identitas tetap, hasil terminal terlindungi dan riwayat yang tidak boleh dihapus. Pemulihan harus membatalkan keabsahan tugas melalui generasi/validasi terpisah tanpa merusak riwayat.
- `network_job_attempts` menyimpan lease dan izin singkat. Pemulihan tidak cukup hanya mengosongkan tabel antrean Laravel: connector atau pelaksana server mungkin sudah memegang izin.
- `NetworkJobProtocol` dan `NetworkJobs` memeriksa keputusan/revisi, tetapi belum menjadi bukti perlindungan terhadap pengembalian seluruh database ke keadaan lama. Generasi di luar arsip diperlukan dan harus ikut mengikat alur permintaan/hasil.
- `CoordinateDataRestore` mengunci permintaan Web; `RunNetworkJob` memanggil pelaksana dari antrean. Jalur antrean/CLI dan izin yang sudah di luar proses harus diperiksa tersendiri; jangan menganggap pengunci middleware Web melindungi semuanya.
- `BackupManager` memulihkan database/media dan dapat mengembalikan cadangan pengaman. Pengaman domain harus selesai sebelum mode pemeliharaan dibuka, termasuk ketika jalur kegagalan atau proses mati terjadi.
- Bukti saat ini menyatakan konfigurasi gateway Ubuntu masih dipulihkan manual setelah reboot. Ini tetap kekurangan lingkungan produksi, bukan alasan memperluas tugas menjadi perubahan VM.
