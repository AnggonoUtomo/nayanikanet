# REPORT — Tugas connector dan batas rahasia lokal

Status: PASS
Task-ID: TASK-NN-018
VS: VS-018
Date: 2026-12-19
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Hasil <!-- Result -->

VS-018 menyelesaikan permintaan tugas diagnostik dari UI, peminjaman/konfirmasi/hasil melalui HTTPS, jurnal lokal, pencegahan pengulangan yang tidak diketahui, ekspor diagnostik aman serta penyimpanan kredensial router lokal terenkripsi. Instruksi pengguna "ok, lanjut berikutnya" diberikan setelah VS-018 disebut sebagai tahap berikutnya. PLAN/APPROVAL/hash lulus sebelum implementasi. Basis 21c2151 adalah commit lokal VS-017; origin/main tetap a4689b4. Tidak ada push baru.

Tugas CONNECTOR_DIAGNOSTIC memeriksa program/penyimpanan privat, **tanpa koneksi router**. Antrean connector_jobs/attempts milik DOM-006 menyimpan ikatan operator/profil/instalasi, alasan, revisi keputusan, kunci/hash permintaan, percobaan, masa berlaku dan hasil terbatas. Tugas baru menggantikan tugas connector yang belum selesai. Permintaan sama tidak menggandakan tugas; isi berbeda ditolak. Satu tugas aktif ditegakkan indeks. Riwayat/identitas dan hasil terminal dijaga database.

Admin Jaringan meminta/membatalkan; Owner membaca dan mengekspor; Admin/Kasir tanpa akses tugas. Pusat memerlukan izin diagnostik untuk mengelola/mengekspor. Dukungan hanya membaca sesuai target. Empat izin tenant dan satu pusat ditambahkan, total **92**; Super System tetap satu peran dengan seluruh izin. Menu/tombol/pintasan/panduan mengikuti izin; Policy dan keanggotaan segar tetap acuan server.

Tiga API jobs/lease, jobs/{id}/ack dan jobs/{id}/result memakai kredensial instalasi, tanda tangan atas data serta hash payload, waktu/nonce, batas ukuran/laju dan daftar kolom ketat. Lease disimpan sebelum respons. Izin pelaku asli, revisi profil/instalasi serta keputusan terbaru diperiksa ulang. Masa tugas sepuluh menit, lease paling lama 60 detik. Sebelum konfirmasi lease boleh diganti; sesudah konfirmasi, hasil yang tidak diketahui menjadi VERIFYING/EXECUTION_UNKNOWN dan tidak dipinjamkan ulang. Hasil sama tidak menambah pengamatan/audit; hasil berbeda/lama/salah ikatan ditolak. Audit wajib dan perubahan tugas berada dalam transaksi; tidak ada panggilan eksternal di dalamnya.

Go **0.3.0/protokol 1** menyediakan jobs sekali dan pemrosesan tugas dalam run/service. Jurnal disimpan sebelum pelaksanaan dan sebelum pengiriman hasil. Proses kembali dengan STARTED mengirim belum diketahui tanpa pelaksanaan ulang; penawaran acknowledged melindungi kasus jurnal hilang. Kunci OS menolak dua proses. Hasil tertunda dikirim ulang, bukan dieksekusi ulang. Jurnal tidak sah menghasilkan LOCAL_STATE_UNAVAILABLE/kode 2. Catatan CLOSED lewat 24 jam dapat dibersihkan, batas 500 catatan.

secret-put membaca kredensial hanya melalui stdin, tanpa kata sandi pada argumen/keluaran/cloud. Windows memakai DPAPI akun berjalan. Linux memakai AES-256-GCM pustaka standar Go dengan kunci acak lokal, berkas 0600/direktori 0700; jalur/izin tidak aman ditolak. Tidak ada dependensi atau algoritme kriptografi baru. Kunci Linux tetap memerlukan pembatasan akun OS; bukan perlindungan dari administrator yang menguasai perangkat. Linux baru dibuktikan build, belum pelaksanaan enkripsi/layanan aktual.

UI memakai tabel/paginasi/tampilan pribadi, popup/rincian, Sonner, status efektif/waktu diamati, percobaan dan panduan. Ekspor JSON hanya kolom aman; tanpa alamat, nama pengguna, kata sandi, jalur berkas, alasan bebas atau respons router. Contoh dua operator berupa CANCELLED/DEMO_NO_EXECUTION, tanpa lease atau keberhasilan buatan. [Panduan pengguna](../../../docs/user-guides/CONNECTOR_JOBS.md), [protokol](../../../docs/connector/CONNECTOR_TASK_PROTOCOL.md), [API](../../../docs/api/connector-openapi.yaml), [sumber program](../../../connector/README.md), dan [keputusan/tinjauan](DECISIONS.md) diperbarui.

CT-034 hanya dipenuhi pada fondasi pengiriman yang relevan. network_jobs dan operasi router DOM-007 belum dibuat. Diagnostik lokal boleh pada profil penyiapan yang disetujui, sedangkan penjaga penulisan router tetap membutuhkan ACTIVE/ONLINE/READY. **Selesai berarti diagnostik program selesai; router tetap UNKNOWN, profil PAIRING.** Tidak ada penagihan, pemulihan pelanggan, RouterOS atau VS-019 otomatis.

## Pengujian <!-- Testing -->

Tes awal gagal karena ManageConnectorJobs belum tersedia. Permintaan awal lulus **1/5**; protokol dasar kemudian **3/22**. Kelompok domain/HTTP menjalankan **7 tes: 6 lulus, 1 gagal, 54 pemeriksaan**. Pemeriksa unduhan web semula mengharapkan Cache-Control persis, padahal middleware menambahkan perlindungan cache; diperbaiki untuk memeriksa no-store/private. Pemeriksa berikutnya memakai post HTML namun mengharapkan 422, sementara validasi HTML mengarahkan 302; jalur uji diubah menjadi postJson. Kasus web akhir lulus **1/26**, tanpa perubahan perilaku aplikasi.

Tambahan keputusan terakhir lulus **3/22**: isi berbeda dengan kunci sama, hasil akhir berbeda, revisi profil/izin pelaku berubah dan pencabutan instalasi. Setelah alasan dinormalisasi serta alasan pembatalan dipertahankan pada peristiwa, dua kasus terkait lulus **2/13**. Kasus domain mencakup TTL, lease baru sebelum konfirmasi, tidak mengulang setelah konfirmasi, lintas tenant, signature/versi/kolom rahasia, rollback audit dan hasil idempoten. Kelompok bertumpang tindih tidak dijumlahkan sebagai suite unik.

Dua pengujian **proses PHP bersamaan lulus 2/15**: kedua proses mendapat satu lease/percobaan dan hasil bersamaan hanya satu peristiwa. Fixture dibersihkan dengan ID terbatas hanya pada nayanikanet_testing, dengan assertion database; tidak ada reset/penghapusan data aplikasi. Regresi terkait pair, sinyal, kompatibilitas, peran dan dukungan lulus **45 tes/686 pemeriksaan**. Pengujian tambahan dukungan pada route tugas menolak penulisan/ekspor dan lulus 1 tes/55 pemeriksaan. Bukti lama yang tidak terdampak dipertahankan.

Go lulus untuk penyimpanan DPAPI/keluaran aman, kunci dua proses, hasil tertunda tanpa eksekusi ulang, jenis/TTL salah, penawaran sudah dikonfirmasi tanpa jurnal, serta **proses anak yang benar-benar keluar setelah pelaksanaan**. Proses berikutnya melihat STARTED dan mengirim EXECUTION_UNKNOWN; pencatat pelaksanaan tetap satu. Setelah penguatan izin/jurnal/status respons, tes Go lulus kembali. Kasus tambahan berkas jurnal rusak memastikan program berhenti sebelum permintaan atau pelaksanaan apa pun, dan lulus. Build Windows/Linux lulus. Tidak mengklaim mati listrik, sistem berkas rusak nyata, Linux atau SCM/systemd aktual.

Komponen **16 tes**, TypeScript, build klien/SSR dan Pint lulus. Tinjauan akhir menyelaraskan label seri sinyal 0.2.x/0.3.x dan waktu tugas kosong menjadi Belum ada. TypeScript/build diulang karena perubahan UI tersebut; browser rincian yang terdampak lulus dengan konsol bersih. Bukti alur/izin yang tidak berubah dipertahankan. Pemeriksa OpenAPI formal tidak tersedia dan tidak diklaim; struktur/referensi dokumen serta kontrak HTTP/wire diuji terarah.

## Penerimaan <!-- Acceptance -->

- [x] Ikatan tenant/profil/instalasi/lease dan akses lintas tenant diperiksa server/program.
- [x] Peminjaman/hasil ganda tidak menggandakan percobaan, pengamatan atau audit; pelaksanaan yang belum diketahui tidak diulang.
- [x] Program menyimpan rahasia lokal dan tidak mengirimkannya ke cloud; hasil/ekspor memakai daftar kolom aman.
- [x] Server/UI/Policy/audit/contoh/panduan/pengujian/laporan tersedia sesuai cakupan.

Penerimaan nyata memakai Windows 0.3.0 dan Laravel/PostgreSQL aktual melalui **HTTPS CA Laragon tervalidasi**. Admin Jaringan meminta dua tugas lewat UI: satu diproses dengan jobs sekali, satu melalui run latar tanpa perintah manual. Keduanya SUCCEEDED/COMPLETED, masing-masing satu percobaan. Rincian menampilkan versi/platform/protokol/penyimpanan Siap dan router Belum diketahui. CLI secret-put memakai data sintetis acak dan menghasilkan berkas DPAPI 390 bita; nilai rahasia tidak ada pada berkas terenkripsi, stdout, audit atau pengamatan cloud. Tidak ada router yang dihubungi.

Unduhan berizin melalui HTTPS menghasilkan HTTP 200/lampiran/checksum cocok: Windows **7.320.576 bita**, Linux **7.127.200 bita**. Ekspor diagnostik Owner HTTP 200/lampiran berisi tepat daftar kolom aman. Pemeriksa awal salah menganggap urutan kunci JSONB tetap; setelah membandingkan himpunan kunci, lulus tanpa perubahan aplikasi. Dua permintaan ekspor tercatat sebagai dua audit yang sah. Simpan berkas melalui dialog unduhan browser tetap belum diklaim terverifikasi.

Browser membuktikan Owner tanpa tombol permintaan, Admin/Kasir nol tautan tugas, Admin Jaringan/pusat mendapat tampilan berizin, tabel/hasil aktual dan tampilan pribadi tersimpan. Desktop 1440 dan seluler 320 tanpa pelebaran; popup 304 piksel/fokus di dalam. Panduan/gambar termuat, konsol lima akun bersih. Pengiriman tugas pada popup dan hasil diuji langsung; pembatalan dibuktikan lewat tes domain/HTTP, bukan diklaim sebagai penerimaan klik pembatalan browser.

Owner mencabut instalasi uji melalui UI. Proses latar berhenti dengan HTTP 401. Pemeriksa semula mencoba run kedua sebelum kunci proses dilepas dan ditolak kunci; sesudah proses pertama berhenti, native Go terbukti HTTP 401/**kode 2**. Tidak ada proses atau kredensial instalasi uji aktif tersisa.

Cadangan privat dibuat **sebelum migrasi aplikasi** pada skema 27: **161.891 bita**, SHA-256 **ec9b63ee0981bceb0e2592067e2e71772ec195cb9658c28a62478d8dd342d42d**, pemulihan belum diuji. Database aplikasi/testing diperiksa eksplisit. Skema **28**, modul **16**, izin **92**, delapan akun/dua peran global, Super System satu peran/92 izin; empat kompatibilitas lulus. Contoh dua kali idempoten dan sembilan kelompok data lama tetap.

Keadaan akhir: empat tagihan/empat pembayaran/lima langganan tetap, sisa utama Rp50.000/pembanding Rp125.000. Tujuh profil tanpa aktivasi baru, satu verifikasi UNKNOWN. Empat instalasi seluruhnya REVOKED, tujuh token historis, 35 peristiwa connector dan 41 nonce tersimpan. Empat tugas: dua contoh CANCELLED/tanpa pelaksanaan dan dua SUCCEEDED/satu percobaan masing-masing. Dukungan aktif nol, tabel router belum ada. Sumber nusacore bersih/tidak diedit. Riwayat penyimpangan cadangan VS-015 tetap dipertahankan.

## Bukti <!-- Evidence -->

[Rencana](PLAN.md), [persetujuan](APPROVAL.md), [gagal awal](evidence/red.txt), [migrasi testing](evidence/testing-migration.json), [permintaan](evidence/request-initial.txt), [protokol](evidence/protocol-initial.txt), [domain/HTTP awal](evidence/domain-security.txt), [web awal](evidence/web-recovery.txt), [web akhir](evidence/web-final.txt), [keputusan](evidence/decisions-final.txt), [alasan](evidence/reason-final.txt), [dua proses](evidence/concurrency.txt), [regresi](evidence/integration.txt), [Go gagal awal](evidence/go-red.txt), [Go penyimpanan](evidence/go-vault.txt), [Go proses](evidence/go-crash.txt), [Go akhir](evidence/go-final.txt), [jurnal rusak](evidence/go-journal-final.txt), [dukungan](evidence/support-final.txt), [build program](evidence/build-connector-final.txt), [program aktual](evidence/program-runtime.json), [pencabutan awal](evidence/revocation-initial.json), [pencabutan](evidence/program-revoked.json), [penyimpanan aktual](evidence/local-vault.json), [unduhan](evidence/download-http.json), [diagnostik awal](evidence/diagnostics-initial.json), [diagnostik](evidence/diagnostics-http.json), [komponen](evidence/components.txt), [TypeScript akhir](evidence/typescript-acceptance.txt), [build UI akhir](evidence/build-acceptance.txt), [Pint](evidence/pint.txt), [Pint akhir](evidence/pint-final.txt), [cadangan](evidence/backup-before.json), [sinkronisasi](evidence/application-sync.json), [aplikasi](evidence/runtime.json), [browser](evidence/browser.json), [desktop](evidence/tugas-desktop.png), [seluler](evidence/tugas-320.png), [popup](evidence/detail-320.png), [dokumen](evidence/document-checks.txt), [rahasia](evidence/secret-scan.json).

## Serah terima <!-- Handoff -->

Hasil VS-017 masih commit lokal 21c2151, origin/main a4689b4. VS-018 dibuat sebagai commit lokal sesudah pemeriksaan dokumen/manifest/rahasia. Push baru tidak diotorisasi. PLAN beku tetap DRAFT sebagai riwayat; APPROVAL/REPORT menjadi status persetujuan/hasil. Tugas berikutnya VS-019 setelah instruksi baru.

Buka Tugas Jaringan sebagai Owner/Admin Jaringan atau Tugas dan diagnostik dari Connector pusat. Program rilis privat 0.3.0 dibangun dengan connector/build.ps1. Identitas program-018 telah dicabut; gunakan identitas baru untuk pengganti yang diotorisasi. Kredensial router sintetis, jurnal, akun, cadangan dan alat tetap privat; tidak ada rahasia pada Git atau dokumentasi. Jangan memasang layanan OS otomatis, mengaktifkan kembali identitas uji, mengulang alat migrasi lama pada skema baru, mengubah nusacore atau menulis router produksi.

Berikutnya **VS-019: pendaftaran router dan penemuan data hanya baca melalui connector**. Gunakan antrean/tanda tangan/TTL/jurnal/daftar operasi dan kontrak rahasia lokal yang ada, lalu tambah operasi bertipe sesuai spesifikasi. Jangan menganggap diagnostik program sebagai bukti router sehat atau melonggarkan syarat ACTIVE/MANAGED untuk penulisan di tahap selanjutnya. Linux, layanan OS aktual, mati listrik dan pemulihan cadangan tetap belum diverifikasi.
