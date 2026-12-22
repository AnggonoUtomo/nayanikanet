# REPORT — Router dan penemuan PPP hanya baca

Status: PASS
Acceptance: ACCEPTED_WITH_EXCEPTION
Task-ID: TASK-NN-019
VS: VS-019
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Penerimaan terbaru dengan pengecualian - 22 Desember 2026

Pengguna menginstruksikan penundaan pengujian sesi PPPoE dan meminta melanjutkan seolah tahap selesai. [Permintaan perubahan yang disetujui](CHANGE_REQUEST.md) mencatat keputusan tersebut. VS-019 diterima COMPLETE untuk alur proyek dengan ACCEPTED_WITH_EXCEPTION. Pembacaan nyata 6.49.24 dan 7.25.3, TLS/login, dua profil serta hasil kosong akun/sesi sudah lulus; data bisnis dan proyeksi sebelum/sesudah tetap. Pengujian sesi nyata DEFERRED_BY_USER; baris akun/sesi berisi data tetap NOT_VERIFIED, bukan PASS.

REPORT PASS pada bagian terbaru berarti penerimaan pekerjaan berdasarkan bukti yang tersedia dan pengecualian pengguna, bukan klaim seluruh pengujian perangkat selesai. [Bukti penundaan](evidence/session-test-deferral.json) dipisahkan dari bukti uji. Tidak menjalankan ulang tes yang masih sah, mengubah data aplikasi/router, membuat akun/sesi PPP, atau menaikkan LIMITED menjadi SUPPORTED. Selesai proyek 20/25 dengan satu pengecualian pengujian terbuka. Setelah check-report laporan ini lulus, rencana VS-020 boleh disiapkan dengan persetujuan sendiri. Bagian selanjutnya adalah riwayat dan dapat memuat gerbang yang berlaku sebelum keputusan ini.

## Pembaruan penerimaan v7 - 22 Desember 2026

[TASK-NN-LAB-003](../TASK-NN-LAB-003/REPORT.md) PASS. Pengguna menaikkan RB951Ui-2HnD/mipsbe yang sama dari 6.49.24 ke 7.25.3 beserta wireless dan memperbaiki jam pascapemasangan. Bukti v6 dipertahankan, v7 diuji bergantian sesuai permintaan pengguna. TLS/login read,api serta dua tugas aplikasi aktual ROUTER_INSPECT/PPP_DISCOVER SUCCEEDED/COMPLETED masing-masing satu percobaan. Dua profil/nol akun/sesi, proyeksi sebelum/sesudah serta 13 tabel bisnis tetap. Query props Admin Jaringan/Owner lulus, bukan sesi browser baru. Sumber aplikasi/connector tidak berubah; tidak mengulang tes lama yang masih sah.

[Bukti v7](../TASK-NN-LAB-003/evidence/cloud-read-v7.json) mencatat hasil/audit, perbandingan dan batasnya. Profil ACTIVE/router LIMITED tanpa daemon heartbeat; tidak ada perintah perubahan router oleh connector/agen. Pemasangan/koreksi jam oleh pengguna adalah penyiapan terpisah. VS-019 tetap IN_PROGRESS/NOT_VERIFIED sampai baris akun dan sesi PPPoE nyata berisi data diterima. Penambahan akun/sesi lab belum diotorisasi, VS-020 belum dibuka dan selesai 19/25.

## Pembaruan penerimaan - 22 Desember 2026

[TASK-NN-LAB-001](../TASK-NN-LAB-001/REPORT.md) PASS untuk penyiapan dan baca nyata RB951Ui-2HnD/mipsbe/6.49.24 long-term. TLS/login read,api, identitas/kemampuan, ROUTER_INSPECT dan PPP_DISCOVER melalui rilis Windows 0.4.1 serta aplikasi aktual lulus. Dua profil, nol akun/sesi PPPoE; tiga hasil COMPLETED satu percobaan, audit dan props peran sah. Proyeksi PPP awal/akhir serta 13 tabel bisnis tetap. Profil lab baru ACTIVE, router LIMITED, lima instalasi lama tetap REVOKED. Tidak ada perintah perubahan router atau daemon heartbeat.

Ditemukan finished_at bergeser tujuh jam karena belum dicast tanggal. Perbaikan RouterReadJob sesuai cakupan pengelolaan hasil VS-019 menambah immutable_datetime. Tes reproduksi gagal tepat 25.200 detik; tiga tes terarah hasil/idempotensi/kedaluwarsa PASS/26 pemeriksaan pada nayanikanet_testing. Satu pembacaan nyata tambahan membuktikan konfirmasi 19.09.49 WIB/selesai 19.09.50 WIB. Dua waktu historis salah tidak diubah. Sumber Go/paket tetap, tanpa pengulangan Go/build/browser yang tidak terdampak. Pint hanya pada dua berkas terkait.

Bukti: [hasil perangkat/aplikasi](../TASK-NN-LAB-001/evidence/cloud-read-20261222.json), [tes gagal](evidence/timezone-red-20261222.txt), [tes lulus](evidence/timezone-green-20261222.txt), [matriks versi](../../../docs/network/ROUTEROS_COMPATIBILITY.md). Browser historis di bawah bukan sesi baru. Log pemasangan TASK-NN-LAB-002 sudah diterima dan laporan pembaruan PASS. VS-019 IN_PROGRESS/NOT_VERIFIED: RouterOS 7 dan akun/sesi PPP nyata berisi data belum diterima. Selesai 19/25, VS-020 belum dibuka, tanpa push.

## Riwayat penerimaan sebelumnya

Catatan terbaru 19 Desember 2026: pengguna menunda pengujian dan meminta REST API untuk Android pelanggan. Penerimaan perangkat di bawah tetap belum terverifikasi; status laporan tidak berubah. Fokus baru dicatat pada [rencana API pelanggan](../TASK-NN-API-001/PLAN.md) dan permintaan perubahannya. Pengujian lab dilanjutkan hanya ketika pengguna menghendakinya.

## Hasil <!-- Result -->

Push awal telah mengirim VS-017/018 ke repository privat pada e0c36af. Implementasi perangkat lunak VS-019 tersedia, tetapi **penerimaan perangkat RouterOS 6/7 nyata belum dijalankan**. Karena itu VS-019 belum COMPLETE, laporan belum PASS, tidak membuka VS-020 dan belum membuat commit penerimaan modul selesai. Pengguna kemudian kembali meminta push; [persetujuan penyimpanan](PUSH_APPROVAL.md) mengotorisasi commit/push kemajuan ini. Bukti yang masih sah dipertahankan tanpa pengujian ulang yang tidak diperlukan.

Modul RouterOperations memiliki daftar router, Policy tenant, popup pendaftaran/permintaan, tabel bersama/tampilan pribadi, hasil/riwayat, contoh serta panduan. Owner membaca tanpa nama akun/sesi PPP pada props; Admin Jaringan mendaftarkan/meminta pembacaan; Admin/Kasir tidak mendapat menu; dukungan hanya membaca sesuai target. Super System tetap satu peran dengan seluruh 96 izin.

Skema 29 menambah routers/router_read_jobs/router_observations secara aditif. Kunci tenant/profil/instalasi, revisi, UUID/hash, lease/ack, TTL, audit dan sidik unik global mencegah hasil lama atau duplikasi mengadopsi keadaan baru. Adopsi sidik diserialkan lintas operator; konflik tidak memindahkan kepemilikan. Pengamatan serta tugas terminal dilindungi sebagai riwayat tetap. DOM-006 menyediakan transport publik; DOM-007 memiliki tugas baca, bukan network_jobs penulisan.

Go 0.4.0 memakai klien API asli native-read/1 dari pustaka standar, API-SSL tervalidasi, login modern sejak 6.43, proplist/daftar operasi tetap, batas ukuran/waktu/baris dan penguraian ketat. Hanya akun PPPoE/any dan sesi PPPoE diteruskan. Kata sandi tidak diminta; properti asing dibuang sebelum hasil dikirim. Jurnal router privat/terenkripsi terpisah memakai mekanisme pencegahan pengulangan yang sama. Diagnostik lama tetap kompatibel. Tidak ada dependensi baru, perubahan nusacore, koneksi router nyata atau penulisan perangkat.

Verifikator Local Connector sekarang memakai sinyal sehat serta diagnostik bertanda tangan mutakhir/sesuai revisi dan versi. Verifikasi/aktivasi pusat tetap terpisah. Ini memverifikasi jalur program; kesehatan router tetap UNKNOWN. Jalur alternatif tidak dibuat seolah tersedia.

## Pengujian <!-- Testing -->

- PHP gagal awal: Action belum ada. Delapan kasus unik router akhirnya lulus melalui bukti terarah: enam awal menghasilkan empat lulus/satu kegagalan ekspektasi HTML/satu masukan fixture tidak lengkap; dua kasus tersebut lulus setelah memakai assertInertia dan revisi fixture yang benar. Dua kasus tambahan batas audit/izin/pengulangan HTTP lulus 2/22. Pemeriksaan akhir hasil/props setelah penguatan daftar kolom dan kemutakhiran lulus 2/34; pendaftaran setelah nilai awal model diperjelas lulus 1/7. Ini bukan klaim satu eksekusi suite delapan kasus.
- Regresi yang terdampak lulus **32 kasus/377 pemeriksaan** untuk pairing/sinyal/tugas/profil yang cocok dengan penyaring perintah. Dukungan dan penerimaan terbaru yang terdampak lulus **4/102**. Tidak menjalankan ulang seluruh proyek.
- Go lulus untuk parser TLS sintetis berlabel ROS6/7, autentikasi/TLS salah, versi asing, batas kata, kolom kata sandi tambahan, jurnal hasil tertunda tanpa pengulangan dan urutan wire diagnostik setelah pemulihan. Setelah penyaringan PPPoE diperketat, go test lulus kembali. Ini **bukan lab perangkat**. Build Windows/Linux akhir lulus; Linux/SCM/systemd/mati listrik belum diuji langsung.
- Komponen **17 tes**, TypeScript, build klien/SSR dan Pint lulus. Build diulang hanya sesudah temuan UI yang mengubah sumber: pola HTML pada browser baru serta crypto.randomUUID yang tidak tersedia pada HTTP lokal. Popup kini memakai pola sah dan UUID server; komponen juga merender popup permintaan tanpa bergantung API crypto browser.
- Pemeriksa OpenAPI/YAML formal tidak tersedia; tidak menambah dependensi. Kontrak permintaan/hasil diuji PHP/Go, referensi skema dan dokumentasi diperiksa terarah. Pemeriksaan struktur dokumen/manifest/rahasia dicatat terpisah. check-report tetap diharapkan menahan laporan IN_PROGRESS.

## Penerimaan <!-- Acceptance -->

Windows 0.4.0 berhasil init/pair/identity/heartbeat ke Laravel aktual lewat HTTPS/CA Laragon tervalidasi. Profil uji baru dibuat agar profil lama tetap utuh. Diagnostik diminta lewat UI lalu diproses program. Percobaan verifikasi UI awal tidak lulus: alasan kosong ditolak; percobaan berikutnya menghasilkan UNKNOWN ketika sinyal usang. Sesudah diagnostik/sinyal baru, Action pusat berizin menghasilkan PASSED dan aktivasi ACTIVE. Bukti ini tidak disebut pembacaan router.

Admin Jaringan mendaftarkan router melalui popup 320 piksel dan meminta pemeriksaan dari UI. Referensi lokal sengaja tidak ada. Program Windows berhasil lease/ack/result, mencatat **FAILED/LOCAL_SECRET_UNAVAILABLE**, satu percobaan, pengamatan data null; kode berhenti sebelum membuka koneksi router. Rincian browser menjelaskan sebab, bukan pelanggan OFFLINE. Tidak ada kredensial/alamat router yang dimasukkan. Hasil baca positif masih dibuktikan oleh protokol sintetis, belum perangkat nyata.

Browser membuktikan Owner tanpa tombol perubahan, Admin/Kasir tanpa tautan router, Admin Jaringan sesuai izin, popup 304 piksel/fokus di dalam pada viewport 320, desktop 1440 dan tidak melebar. Panduan/gambar termuat. Konsol lima akun bersih setelah memuat build perbaikan. Peringatan pola dan kegagalan randomUUID awal dipertahankan sebagai temuan yang sudah diperbaiki; tidak diklaim konsol selalu bersih. Pendaftaran/permintaan/kegagalan tersimpan dibuktikan lewat browser; daftar positif PPP belum diklaim diterima pada perangkat nyata.

Unduhan berizin Windows/Linux 0.4.0 melalui HTTPS menghasilkan HTTP 200/lampiran/checksum cocok: Windows 7359488 bita, Linux 7164064 bita. Simpan lewat dialog unduhan browser belum diklaim.

Instalasi uji dicabut lewat Action Owner dan program lama ditolak HTTP 401/kode native 2. Profil uji baru dinonaktifkan. Akhir aplikasi: skema29/modul17/izin96, delapan akun/dua peran global, Super System satu peran/96 izin, empat kompatibilitas lulus. Lima instalasi semuanya REVOKED; profil berjumlah delapan tanpa ACTIVE. Dua router (satu contoh UNTESTED/satu uji UNREACHABLE), satu tugas baca FAILED dan satu pengamatan tanpa data perangkat. Sesi dukungan aktif nol. Sembilan kelompok data lama tetap; empat tagihan/empat pembayaran/lima langganan, sisa utama Rp50.000 dan pembanding Rp125.000.

Cadangan privat **sebelum migrasi** pada skema 28: **182634 bita**, SHA256 **7bb9664497c9810bcf4abf5525866361eb1e4d532b07f4f084fbe068ed933bc9**. Pemulihan belum diuji. Database aplikasi/testing diperiksa eksplisit. Pemeriksa sinkronisasi awal keliru mengharapkan dua contoh; hanya satu operator memiliki connector historis. Contoh tetap idempoten dan operator tanpa connector tidak diberi instalasi palsu. Riwayat penyimpangan cadangan VS-015 dipertahankan.

- [x] Sisi server, UI, Policy/izin, audit, contoh, panduan dan pengujian perangkat lunak tersedia.
- [x] Tidak ada penulisan router atau pemetaan otomatis; rahasia tetap lokal.
- [x] Pengujian terarah membuktikan isolasi, multi-router, pengulangan, hasil usang dan konflik.
- [x] Pembacaan RouterOS 6.49.24 nyata, versi/model/izin/TLS dan proyeksi sebelum/sesudah; akun/sesi kosong, baris berisi data tetap belum diterima.
- [x] Pembacaan RouterOS 7.25.3 nyata pada perangkat yang sama sesudah upgrade, versi/model/izin/TLS dan proyeksi sebelum/sesudah; akun/sesi kosong.
- [ ] DITUNDA PENGGUNA: pengujian sesi PPPoE; pembacaan baris akun/sesi nyata berisi data tetap NOT_VERIFIED sesuai CHANGE_REQUEST.
- [x] Penerimaan VS-019 untuk alur proyek dengan ACCEPTED_WITH_EXCEPTION; REPORT PASS, pengujian sesi ditunda pengguna dan bukti lama dipertahankan.

## Bukti <!-- Evidence -->

[Rencana](PLAN.md), [persetujuan](APPROVAL.md), [keputusan](DECISIONS.md), [PHP gagal awal](evidence/php-red.txt), [PHP awal](evidence/php-initial.txt), [pemulihan](evidence/php-recovery.txt), [batas](evidence/php-boundaries.txt), [regresi](evidence/integration-initial.txt), [dukungan/penerimaan](evidence/php-acceptance.txt), [hasil/props akhir](evidence/php-final.txt), [pendaftaran akhir](evidence/php-registration-final.txt), [Go gagal awal](evidence/go-red.txt), [Go klien](evidence/go-client.txt), [Go akhir](evidence/go-acceptance.txt), [komponen](evidence/components-final.txt), [TypeScript](evidence/typescript-acceptance.txt), [build UI](evidence/build-acceptance.txt), [Pint](evidence/pint-final.txt), [build program](evidence/build-connector-final.txt), [cadangan](evidence/backup-before.json), [migrasi testing](evidence/testing-migration.json), [pemeriksa contoh awal](evidence/application-sync-initial.json), [program aktual](evidence/program-runtime.json), [unduhan](evidence/download-http.json), [aktivasi jalur](evidence/profile-activation.json), [hasil aktual](evidence/router-program-result.json), [pencabutan](evidence/program-revoked.json), [keadaan aplikasi](evidence/runtime.json), [browser](evidence/browser.json), [desktop](evidence/router-desktop.png), [seluler](evidence/router-320.png), [popup](evidence/detail-320.png), [dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json), [manifest](evidence/manifest.json), [matriks lab](../../../docs/network/ROUTEROS_COMPATIBILITY.md).

## Serah terima <!-- Handoff -->

Arahan terbaru: VS-019 diterima COMPLETE/ACCEPTED_WITH_EXCEPTION melalui CHANGE_REQUEST pengguna; sesi tetap ditunda, tidak ada klaim lab akun/sesi berisi data. check-report laporan ini lulus. Rencana VS-020 sudah DRAFT/PENDING; jangan mengimplementasikannya sebelum disetujui. Perintah menahan tahap berikut pada catatan di bawah adalah riwayat sebelum pengecualian. Tidak ada otorisasi operasi perangkat atau push baru.

### Riwayat serah terima sebelum pengecualian

Pembaruan 22 Desember 2026: pengguna sudah melanjutkan pengujian dan mengonfirmasi satu router lab RB951Ui-2HnD. [Pemeriksaan awal](evidence/lab-preflight-20261222.json) membuktikan TCP API-SSL 8729 terjangkau, tetapi TLS belum berhasil dan belum menerima sertifikat server. Model dan versi RouterOS 6.42.3 (stable) berdasarkan keterangan pengguna, belum dibaca dari perangkat melalui API. Versi tersebut belum kompatibel dengan connector 0.4.0 saat pemeriksaan awal. Pengguna kemudian menyetujui [TASK-NN-CONN-001](../TASK-NN-CONN-001/PLAN.md), yang menambahkan dukungan login lama pada rilis 0.4.1 melalui tes sintetis terpisah. Dukungan protokol bukan hasil percobaan autentikasi pada router nyata. Menunggu nilai Certificate serta akun baca dan CA privat. Tidak ada login/perintah baca RouterOS, perubahan konfigurasi atau data cloud. Instruksi penundaan lab di bagian historis tidak lagi menghalangi pengujian sasaran ini, tetapi seluruh syarat keselamatan dan penerimaan tetap berlaku.

Jangan membuka VS-020. Lengkapi penerimaan lab VS-019 pada dua perangkat yang benar-benar diotorisasi; jangan memakai produksi atau mengarang bukti. Rahasia hanya dimasukkan lokal. Dokumentasikan versi/model/jalur/sertifikat/izin dan hasil baca sebelum/sesudah tanpa perubahan konfigurasi. Perangkat tanpa nomor seri belum dapat diadopsi secara unik; identitas alternatif memerlukan keputusan dan bukti lanjut. Status SUPPORTED belum memiliki jalur otomatis sampai hasil lab tersedia.

PLAN beku tetap DRAFT sebagai riwayat, APPROVAL mengikat hash dan instruksi pengguna, REPORT IN_PROGRESS mempunyai alasan konkret di atas. Jangan mengulang migrasi/cadangan 018/019 pada skema sekarang atau mengaktifkan kembali identitas uji. Sumber nusacore bersih. Penyimpanan identitas, kredensial akun, cadangan dan alat berada privat; jangan commit. Instruksi pengguna terbaru mengotorisasi penyimpanan/push kemajuan VS-019 dengan status belum selesai; pemeriksaan laporan tetap menahan penutupan modul dan pembukaan VS-020.
