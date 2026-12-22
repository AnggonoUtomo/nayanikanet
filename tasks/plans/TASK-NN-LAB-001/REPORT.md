# Laporan - Penyiapan dan pembacaan API-SSL router lab

Status: PASS
Task-ID: TASK-NN-LAB-001
VS: VS-019
Base-Commit: 7754bcd
Label: NUSANET-DOMAIN

## Hasil <!-- Result -->

22 Desember 2026: pengguna berhasil mengimpor skrip akun baca melalui Winbox. Login dan pembacaan nyata kemudian lulus pada RB951Ui-2HnD, arsitektur mipsbe, RouterOS 6.49.24 long-term. Izin efektif akun tepat read,api. TLS 1.2 memverifikasi CA, nama, masa berlaku dan sidik server; tidak ada pengecualian sertifikat atau penurunan keamanan. Pembaruan dari 6.42.3 diotorisasi terpisah melalui TASK-NN-LAB-002.

Connector Windows 0.4.1 dipasangkan sebagai identitas baru pada operator contoh DEMO-NUSANET melalui Action/Policy aplikasi. Diagnostik bertanda tangan lulus, verifikasi pusat PASSED dan profil ACTIVE. Semua lima identitas lama tetap REVOKED. Profil baru bernama Lab RB951 nyata - 22 Desember 2026; router bernama RB951 lab nyata - 22 Desember 2026. Kredensial/alamat/CA router tetap lokal, memakai vault Windows DPAPI milik akun Windows interaktif. Tidak ada pemasangan layanan Windows otomatis.

Program rilis aktual berhasil menjalankan ROUTER_INSPECT dan PPP_DISCOVER lewat HTTPS aplikasi, lease/ack/hasil dan API-SSL router. Ketiga tugas akhir SUCCEEDED/COMPLETED, masing-masing satu percobaan: satu pemeriksaan perangkat dan dua penemuan PPP, yang terakhir khusus memverifikasi perbaikan waktu. Dua profil ditemukan, akun PPPoE nol dan sesi aktif nol. Tiga pengamatan serta audit tersimpan. Status router LIMITED sesuai batas penerimaan; hasil ini tidak menaikkan dukungan menjadi SUPPORTED.

## Pengujian <!-- Testing -->

- Login/pembacaan awal memakai salinan fungsi produksi tanpa perubahan: PASS, akun minimum read,api, identitas/versi/model dan seluruh kemampuan baca ditemukan. Ini dipisahkan dari pembuktian program rilis melalui aplikasi.
- Alur aplikasi dengan program rilis Windows 0.4.1: PASS. Pembuatan profil/connector/router dan permintaan memakai Action/Policy peran yang sah; penemuan tidak membuat pemetaan pelanggan.
- Proyeksi profil/akun PPP dan sidik perangkat sebelum/sesudah alur awal sama; dua profil, nol akun/sesi. Perbandingan bukan seluruh konfigurasi router. Pengamatan PPP terakhir sesudah perbaikan waktu tetap dua profil/nol akun/nol sesi.
- Tiga belas tabel bisnis tetap identik berdasarkan jumlah/hash baris: operator, membership, pengaturan, pelanggan/lokasi/paket/langganan, tagihan/rincian/urutan, pembayaran/urutan kuitansi dan customer_accounts.
- Data untuk halaman diperiksa melalui Query asli: Admin Jaringan menerima dua profil serta izin permintaan; Owner menerima hasil perangkat tanpa daftar PPP atau tombol permintaan. Browser baru tidak dijalankan; bukti browser historis tidak diklaim sebagai sesi baru.
- Tidak ada perintah perubahan RouterOS. Reset fisik, sertifikat dan pembuatan akun adalah penyiapan oleh pengguna yang dicatat terpisah dari pembacaan. Kredensial tidak dicetak, dikirim dalam argumen proses, props atau bukti publik.

## Temuan dan perbaikan

Pembantu uji mula-mula meminta diagnostik sebagai Owner; Policy menolak sebelum tugas dibuat. Peran pembantu diperbaiki menjadi Admin Jaringan. HTTP 409 berikutnya terjadi pada dua heartbeat dengan stempel waktu detik yang sama. Log HTTP membuktikan penolakan sebelum lease router, attempts masih nol. Jeda pembantu uji diperbaiki; aturan server tetap. Tugas awal dipakai kembali karena belum dipinjam dan belum kedaluwarsa, bukan menjalankan ulang tugas yang sudah dilaksanakan.

Ditemukan finished_at dua tugas awal tersimpan selisih tujuh jam karena RouterReadJob belum mengubah nilai itu menjadi tipe tanggal. Perbaikan terbatas dalam PLAN VS-019 menambah immutable_datetime untuk finished_at. Tes baru gagal tepat 25.200 detik sebelum perbaikan; tiga tes terkait kemudian PASS/26 pemeriksaan pada nayanikanet_testing. Satu tugas PPP nyata sesudah perubahan lulus: konfirmasi 19.09.49 WIB dan selesai 19.09.50 WIB. Dua catatan waktu historis yang salah tidak diubah atau disamarkan. Pint menyesuaikan format; sumber Go dan paket connector tidak berubah, sehingga tes Go/build/UI yang tidak terdampak tidak diulang.

## Penerimaan <!-- Acceptance -->

Penyiapan akses dan pembacaan nyata perangkat RouterOS 6 sasaran lulus. PASS tugas lab ini terbatas pada hasil tersebut. Reset dilakukan pengguna sebelum pengujian awal menurut klarifikasinya; agen tidak mereset perangkat. Keadaan bawaan, cadangan sebelum reset dan pergantian kata sandi admin belum diverifikasi. Cadangan sebelum pembaruan tersedia, tetapi pemulihan belum diuji. Log pemasangan kemudian diterima dari pengguna; TASK-NN-LAB-002 kini PASS.

Tidak ada akun/sesi PPPoE untuk membuktikan baris berisi data nyata. RouterOS 7 belum diuji. VS-019 tetap IN_PROGRESS/NOT_VERIFIED untuk penerimaan penuh, selesai 19/25 dan VS-020 belum dibuka. Tampilan LIMITED adalah hasil yang diharapkan pada tahap ini.

## Bukti <!-- Evidence -->

- [Rencana](PLAN.md), [persetujuan](APPROVAL.md), [panduan akun](READ_ACCOUNT_GUIDE.md), [perbaikan akses Windows](evidence/local-access-fix.json).
- [Login/pembacaan awal](evidence/native-account-read-20261222.json), [pembacaan pembanding](evidence/native-account-after-20261222.json), [alur aplikasi dan data akhir](evidence/cloud-read-20261222.json).
- [TLS sesudah pembaruan](../TASK-NN-LAB-002/evidence/tls-after-upgrade-20261222.json), [tes waktu gagal](../TASK-NN-019/evidence/timezone-red-20261222.txt), [tes waktu lulus](../TASK-NN-019/evidence/timezone-green-20261222.txt).
- Bukti reset/jam/layanan/sertifikat, kegagalan TLS awal dan ekspor tetap dipertahankan dalam folder evidence. Pengamatan mentah, skrip dengan rahasia, vault dan state uji disimpan privat di storage/app/private/router-lab/TASK-NN-LAB-001, diabaikan Git.

## Serah terima <!-- Handoff -->

Jangan mengimpor ulang skrip, merotasi kata sandi, mereset, membuat ulang sertifikat atau mengaktifkan identitas REVOKED. Jalankan connector menggunakan akun Windows interaktif pemilik DPAPI, bukan akun sandbox berbeda. Profil/connector/router lab baru dipertahankan untuk pemeriksaan pengguna, tanpa daemon heartbeat; sinyal dapat menjadi usang setelah program berhenti dan bukan bukti router mati.

Gunakan state cloud-run-state.json privat untuk melanjutkan, bukan skrip lama berskema 29. Skema aplikasi kini 30. Log pemasangan sudah dicatat pada TASK-NN-LAB-002. Berikutnya lengkapi perangkat RouterOS 7 serta penerimaan baris PPP nyata sesuai otorisasi. Menambah akun PPP uji, penulisan router dan VS-020 tidak diotorisasi oleh hasil baca ini. Perubahan tetap lokal tanpa push.
