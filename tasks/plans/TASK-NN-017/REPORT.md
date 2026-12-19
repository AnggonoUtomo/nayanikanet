# REPORT — Sinyal berkala dan kondisi Local Connector

Status: PASS
Task-ID: TASK-NN-017
VS: VS-017
Date: 2026-12-19
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Hasil <!-- Result -->

VS-016 sudah di-push sesuai instruksi pengguna; HEAD dan origin/main sama pada **a4689b4e81948473b11fe28a02b391e5d2ac1074** sebelum VS-017. Instruksi yang sama mengotorisasi kelanjutan tahap berikutnya sesuai serah terima. PLAN/APPROVAL/hash VS-017 lulus pemeriksaan sebelum implementasi; PLAN tetap beku.

VS-017 menyediakan POST /api/connector/v1/heartbeat, penyimpanan sinyal/waktu laporan/kondisi minimum, aturan versi serta tampilan kondisi tenant/pusat. Permintaan memakai kredensial instalasi dan tanda tangan standar yang mengikat seluruh data termasuk health. TLS, JSON, ukuran, batas laju, tenant/profil/instalasi/platform, waktu, nonce dan pencabutan diperiksa. Laporan harus meningkat ketat; data lama/pengulangan tidak mengganti sinyal terbaru. Operator/profil/modul nonaktif menutup akses. Kredensial/tanda tangan/pesan mentah tidak masuk riwayat atau keluaran.

ONLINE berarti sinyal paling lama 90 detik; STALE setelah 90 sampai 300 detik; OFFLINE sesudah 300 detik atau belum ada sinyal. Label, penyaring dan urutan dihitung saat baca, sehingga tidak bergantung penjadwal. REVOKED didahulukan. Versi minimum 0.2.0, seri kompatibel 0.2.x/protokol 1. Instalasi sah dengan versi/protokol berbeda dicatat INCOMPATIBLE_VERSION dan respons menyebut compatible false/versi minimum. Audit wajib mencatat pergantian kondisi/versi/protokol/health, bukan setiap sinyal rutin. Revisi keputusan pencabutan tidak bertambah akibat sinyal. Nonce lama dibersihkan sesudah sepuluh menit pada instalasi terkait.

Program Go **0.2.0** menyediakan heartbeat sekali dan run berulang, jeda bertambah untuk gangguan sementara, variasi acak, batas waktu serta pembatalan. Penolakan permanen menghentikan proses dengan kode 2. Identitas DPAPI/izin Linux tetap dipakai; tidak ada dependensi tambahan atau bypass TLS. Dukungan Windows SCM dan contoh unit systemd beserta panduan mulai/henti/mulai ulang/hapus pemasangan tersedia. **SCM Windows dan pelaksanaan Linux/systemd belum diuji sebagai layanan OS aktual.** Layanan tidak dipasang otomatis pada komputer pengguna; akun layanan harus sesuai pemilik identitas. Penghentian lewat Ctrl+C pada pembungkus PTY menghasilkan kode shell 1, sehingga tidak diklaim sebagai bukti keluar rapi kode 0; pembatalan loop dibuktikan pada tes Go.

UI memakai izin/popup/tabel/panduan yang ada. Owner/Admin Jaringan mengelola, Admin membaca dan memuat ulang kondisi, Kasir tanpa menu, dukungan mengikuti pembatasan baca sebelumnya. Rincian menampilkan waktu cloud/perangkat/pengamatan, kondisi program, versi minimum dan router secara terpisah. Tidak ada izin baru; Super System tetap satu peran dengan seluruh 87 izin. Gambar panduan diperbarui dengan data contoh aman.

**ONLINE bukan bukti router sehat.** Sinyal tidak mengaktifkan profil, menulis router, mengubah pembayaran atau memulihkan layanan pelanggan. Pemeriksa publik kesiapan penulisan menolak modul/profil/kondisi/versi/ikatan yang tidak sah dan harus berada dalam transaksi. Endpoint tugas belum ada; writes_available selalu false dan router_state UNKNOWN. CT-039 hanya dipenuhi pada pemisahan lapisan connector yang relevan; panel seluruh lapisan tetap VS-024. [Panduan layanan](../../../docs/user-guides/LOCAL_CONNECTOR_HEALTH.md), [protokol](../../../docs/connector/CONNECTOR_PROTOCOL.md), [API](../../../docs/api/connector-openapi.yaml), dan [keputusan/tinjauan](DECISIONS.md) tersedia.

## Pengujian <!-- Testing -->

Tes gagal awal membuktikan ReceiveHeartbeat belum tersedia. Pelaksanaan pertama gagal karena karakter pemisah aturan validasi di dalam regex versi; aturan regex diubah menjadi elemen array. Empat kasus domain kemudian lulus **4 tes/51 pemeriksaan**: persistensi dan batas umur, urutan/pengulangan/manipulasi/lintas tenant/pencabutan, versi/protokol tidak kompatibel serta HTTP/rollback audit.

Kelompok integrasi menjalankan **23 tes: 22 lulus, 1 gagal, 214 pemeriksaan**. Kasus gagal memakai mock ModuleAvailability yang terlalu sempit sehingga pemeriksaan modul lain menjadi HTTP 500. Mock diperbaiki tanpa mengubah aturan aplikasi; kasus operator/profil/modul nonaktif dan pembatasan laju lulus **1/12**. Kelompok ini juga mencakup regresi pair/identity/peran dan kompatibilitas. Bukti 22 kasus lulus tetap dipakai; tidak diklaim satu eksekusi seluruh kelompok hijau.

Setelah penambahan metadata audit yang aman, dua kasus terdampak lulus **2/19**. Pemeriksa penulisan kemudian diperketat pada modul/transaksi dan kompatibilitas identity diperluas untuk pembaruan; kasus pembaruan/pemulihan serta kondisi/penjaga profil lulus **2/11**. Tes membuktikan penyaring ONLINE/STALE/OFFLINE tetap satu tenant, sinyal rutin tidak menambah audit, DEGRADED memblokir kesiapan, nonce lama dibersihkan dan sinyal tidak mengaktifkan profil. Kelompok bertumpang tindih tidak dijumlahkan sebagai tes unik atau seluruh suite.

Tiga kasus Go lulus: TLS/penyimpanan/pair/identity/heartbeat dan tanda tangan standar; batas kesalahan/sertifikat/pengalihan; loop yang pulih setelah gangguan, jeda dan berhenti karena pencabutan/pembatalan. Tes Go diulang setelah penambahan kiriman heartbeat pada server TLS pengujian. Build Windows/Linux lulus tanpa dependensi baru. Komponen **15 tes**, TypeScript, build klien/SSR dan Pint lulus. Setelah temuan tombol popup, TypeScript/build penerimaan diulang hanya untuk perubahan UI tersebut. Tidak ada pengulangan seluruh suite atau klaim validator OpenAPI formal.

Bukti VS-016 yang tidak terdampak tetap berlaku untuk token sekali pakai/rahasia memori popup, pemasangan dua proses, unduhan berizin, Policy dan pembatasan dukungan. Regresi pair/peran yang ikut integrasi lulus pada sumber VS-017. Pemulihan jaringan nyata di luar penghentian/memulai ulang proses belum diuji; percobaan ulang gangguan sementara dibuktikan pada tes loop.

## Penerimaan <!-- Acceptance -->

- [x] Sinyal berkala bukan bukti kondisi router; UI, API dan profil tetap membedakannya.
- [x] Versi/protokol tidak kompatibel tidak memenuhi pemeriksa penulisan; versi minimum dan kondisi terlihat.
- [x] Tidak menerima pesan peringatan bebas atau data rahasia; hanya health bertipe serta petunjuk aman.
- [x] Waktu tidak mutakhir, laporan lama/berulang, manipulasi dan akses dicabut ditolak.
- [x] Server/UI/Policy/audit/contoh/panduan/pengujian/laporan tersedia sesuai cakupan.

Program Windows hasil build dipasangkan dan mengirim sinyal ke Laravel/PostgreSQL aktual melalui **HTTPS CA Laragon tervalidasi**. Browser memperlihatkan STALE sebelum proses run, lalu ONLINE sesudah berjalan. Proses dihentikan; penyaring STALE menjadi kosong sesudah umur melewati 300 detik dan penyaring OFFLINE menampilkan instalasi yang tepat, tanpa mengubah waktu database. Memulai run kembali mengembalikan ONLINE. Profil tetap PAIRING dan router Belum diketahui.

Owner mencabut akses lewat popup; loop aktual berhenti sesudah HTTP 401. Kode native Go diperiksa melalui Symfony Process dan terbukti **2**, terpisah dari kode shell PowerShell. Ditemukan peringatan submit pada tombol perpindahan popup; type=button ditambahkan, build diperbarui dan alur buka/isi/cabut diulang memakai instalasi penerimaan baru. Tipe tombol terverifikasi button dan konsol akhir bersih. Instalasi pengganti itu juga dicabut dan programnya ditolak HTTP 401/kode 2. Tidak ada proses sinyal atau kredensial uji aktif tersisa.

Browser tenant/pusat pada 1440/320 piksel tanpa pelebaran dokumen; popup 304 piksel pada layar 320. Admin membaca/memuat ulang tanpa tombol token/unduhan, Admin Jaringan mendapat tindakan sesuai izin, Kasir nol tautan connector. Panduan kedua konteks termuat dan menjelaskan kondisi/versi/router. Lima akun pada pemeriksaan normal bersih; peringatan Owner tadi diperbaiki dan alur terkait lulus ulang tanpa peringatan.

Unduhan HTTPS bersesi bagi kedua program menghasilkan HTTP 200/lampiran dan checksum cocok: Windows **7.266.304 bita**, Linux **7.061.664 bita**. Rilis privat 0.2.0 tersedia; penyimpanan berkas melalui dialog browser belum diklaim terverifikasi, mengikuti batas bukti VS-016. Linux hanya build; layanan SCM/systemd aktual, reboot otomatis dan router belum diuji.

Cadangan privat dibuat **sebelum migrasi aplikasi** pada skema 26: **158.833 bita**, SHA-256 **bc3c03a7ba4d2137f30f5026bddf1efc34c41edf4d4c955150f5e0e06c661076**, pemulihan belum diuji. Nama database testing/aplikasi diperiksa eksplisit. Skema menjadi **27**, modul **16**, izin **87**, delapan akun/dua peran global, Super System satu peran/87 izin; empat kompatibilitas lulus. Contoh dua kali idempoten. Sembilan kelompok data bisnis/profil lama tetap, sisa utama Rp50.000/pembanding Rp125.000; empat tagihan/empat pembayaran/lima langganan tetap.

Keadaan akhir: tujuh profil, dua profil contoh pemasangan tetap PAIRING, satu verifikasi UNKNOWN/ADAPTER_UNAVAILABLE, tiga instalasi seluruhnya REVOKED, enam token historis, 17 peristiwa connector dan tujuh nonce tersimpan setelah pemangkasan. Dukungan aktif nol, tabel router belum ada. Status Git sumber nusacore bersih; sumber itu tidak diedit. Penyimpangan cadangan VS-015 tetap merupakan riwayat dan tidak dihapus oleh cadangan baru.

## Bukti <!-- Evidence -->

[Push sebelumnya](evidence/push-before.txt), [gagal awal](evidence/red.txt), [migrasi testing](evidence/testing-migration.json), [domain awal gagal](evidence/domain-initial.txt), [domain](evidence/domain.txt), [integrasi](evidence/integration.txt), [mock diperbaiki](evidence/disabled-recovery.txt), [audit](evidence/audit-final.txt), [pembaruan/penjaga](evidence/upgrade-guard.txt), [Go gagal awal](evidence/go-red.txt), [Go awal](evidence/go.txt), [Go kiriman](evidence/go-wire.txt), [build program](evidence/build-connector.txt), [program nyata](evidence/program-runtime.json), [program dicabut](evidence/program-revoked.json), [uji tombol](evidence/program-runtime-final.json), [uji tombol dicabut](evidence/program-revoked-final.json), [unduhan](evidence/download-http.json), [komponen](evidence/components.txt), [TypeScript](evidence/typescript-acceptance.txt), [build UI](evidence/build-acceptance.txt), [Pint](evidence/pint.txt), [cadangan](evidence/backup-before.json), [sinkronisasi](evidence/application-sync.json), [aplikasi](evidence/runtime.json), [browser](evidence/browser.json), [popup 320](evidence/detail-320.png), [pusat 320](evidence/pusat-320.png), [operator OFFLINE 320](evidence/operator-offline-320.png), [operator akhir](evidence/operator-final.png), [pusat akhir](evidence/pusat-final.png), [dokumen](evidence/document-checks.txt), [rahasia](evidence/secret-scan.json).

## Serah terima <!-- Handoff -->

VS-017 disimpan sebagai commit lokal setelah pemeriksaan laporan/dokumen/manifest/rahasia. Push hasil baru tidak diotorisasi. VS-018 tidak dibuka otomatis. PLAN beku tetap DRAFT secara historis; APPROVAL dan REPORT menjadi status persetujuan/hasil.

Buka Pemasangan Connector atau Connector pusat. Instalasi penerimaan telah dicabut; gunakan identitas baru/direktori --state-dir baru bila memasang pengganti. Rilis dapat dibangun dengan connector/build.ps1. Akun/cadangan/identitas/alat tetap privat. Cadangan belum diuji pemulihan. Jangan menjalankan alat migrasi 013/015/016/017 kembali karena prasyarat skema awal telah berubah. SSR memakai build penerimaan; autostart SSR bukan bagian layanan connector.

Berikutnya **VS-018: peminjaman/konfirmasi/hasil tugas, TTL, pencegahan efek ganda, data rahasia RouterOS lokal dan diagnostik**, setelah instruksi baru. Gunakan autentikasi/urutan/penjaga versi yang sudah ada; jangan membuat jalur akun pengguna atau menganggap ONLINE sebagai router sehat. Jangan menambah dependensi, memasang layanan OS otomatis, menulis router produksi, mengubah sumber nusacore atau melakukan push tanpa otorisasi.
