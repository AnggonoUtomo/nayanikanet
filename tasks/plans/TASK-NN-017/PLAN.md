# PLAN — Sinyal berkala dan kondisi Local Connector

Status: DRAFT
Task-ID: TASK-NN-017
VS: VS-017
Base-Commit: a4689b4
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Tujuan dan cakupan <!-- Goal and Scope -->

Laksanakan instruksi pengguna 19 Desember 2026, "push dulu bro, setelah itu lanjut ke proses berikutnya". VS-016 sudah di-push dan lokal/remote cocok pada a4689b4. Tahap berikutnya adalah VS-017 sesuai NEXT_TASK: CT-028, bagian kondisi connector CT-039, BR-055/056/077/078, DOM-006, ADR-013 dan WS-P05/T12. Selesaikan sinyal berkala, versi minimum, kondisi dan proses latar. Eksekusi tugas/router VS-018 dan tampilan kondisi seluruh lapisan VS-024 tidak dibuka.

## Dependensi <!-- Dependencies -->

Gunakan identitas, kredensial, tanda tangan standar Ed25519, TLS tervalidasi, konteks/Policy/tabel/popup dan audit VS-016. Tidak menambah dependensi. Profil dibaca/dikunci melalui PairingProfiles; connector tidak menulis tabel domain profil atau keuangan. Pertahankan API pair/identity program 0.1.0, tambahkan program 0.2.0/protokol 1 untuk sinyal. Sinyal tidak mengaktifkan profil dan bukan bukti router sehat.

## Perubahan terencana <!-- Planned Changes -->

1. Migrasi aditif skema 27 untuk waktu laporan dan kondisi minimum bertipe pada instalasi. Cadangan privat dan verifikasi current_database() aplikasi nayanikanet dilakukan sebelum migrasi; testing nayanikanet_testing dipilih eksplisit. Tidak memakai --env=testing sebagai pengaman. Tanpa penghapusan data; pemulihan cadangan belum diklaim teruji.
2. POST /api/connector/v1/heartbeat memakai kredensial instalasi, ikatan tenant/profil/perangkat/platform, tanda tangan mencakup health dan waktu, nonce, batas waktu/ukuran/permintaan serta daftar kolom ketat. Health hanya READY/DEGRADED tanpa pesan bebas atau rahasia. Waktu laporan harus meningkat; hasil lama/pengulangan tidak memperbarui sinyal. Kunci operator/profil/connector dan pencabutan segar menjadi acuan transaksi.
3. last_seen memakai waktu penerimaan cloud. ONLINE bila sinyal paling lama 90 detik, STALE setelah 90 sampai 300 detik, OFFLINE setelah 300 detik atau belum pernah bersinyal; REVOKED didahulukan. Kondisi dihitung saat baca/penyaringan, tanpa bergantung penjadwal. Versi tidak kompatibel ditandai INCOMPATIBLE_VERSION sesudah autentikasi; respons menyebut minimum 0.2.0/protokol 1 dan larangan penulisan. Versi yang diterima terbatas 0.2.x/protokol 1. Sediakan pemeriksa publik kesiapan penulisan yang menolak versi/kondisi/akses tidak sah; belum ada endpoint eksekusi tugas.
4. Audit wajib hanya saat pergantian kondisi/versi/kondisi minimum, bukan tiap sinyal normal. Simpan waktu laporan terakhir untuk urutan; nonce lama boleh dibersihkan hanya setelah sepuluh menit, lebih panjang dari toleransi tanda waktu lima menit. Revisi keputusan pencabutan tidak berubah karena sinyal rutin. Riwayat tetap, keluaran tanpa kredensial/tanda tangan/pesan mentah.
5. Program Go menyediakan heartbeat sekali dan run berulang 30 detik, batas waktu, percobaan ulang dengan jeda terbatas dan variasi acak, penghentian rapi, penolakan akses/versi permanen menghentikan proses. Tidak mencetak respons mentah. Tambahkan dukungan layanan Windows SCM dan contoh systemd Linux beserta panduan akun/izin dan mulai/henti/mulai ulang/hapus pemasangan. Jangan memasang layanan komputer pengguna atau meminta rahasia akun OS secara otomatis. Pengujian proses Windows aktual dan build Linux dilakukan; pelaksanaan SCM/systemd hanya diklaim bila benar-benar dijalankan.
6. UI tenant/pusat menampilkan sinyal/waktu pengamatan, versi minimum, kondisi program dan router terpisah, peringatan aman, muat ulang kondisi, penyaring yang sesuai status aktual. Gunakan izin yang ada; kontrol tanpa izin tidak dirender. Contoh idempoten dua operator tetap tanpa kredensial aktif buatan. Panduan tertulis/mengambang dan kontrak API diperbarui. Build privat 0.2.0, REPORT/status/serah terima/manifest dan commit lokal; tanpa push hasil baru atau membuka VS-018.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes gagal lalu lulus untuk sinyal sah, batas ONLINE/STALE/OFFLINE, penyaring, laporan terlambat/duplikat/masa depan, manipulasi health/tanda tangan, lintas tenant/profil, profil/operator/modul nonaktif, kredensial dicabut, protokol/versi lama/tidak cocok, audit gagal/rollback, bebas rahasia dan pemeriksa penulisan. Uji HTTP transport/throttle, akses tenant/pusat/dukungan sesuai risiko. Pertahankan bukti lama yang masih berlaku. Go menguji TLS/wire, loop/retry/berhenti, respons salah/akses dicabut, penyimpanan dan kompatibilitas lama. Buktikan Go ke Laravel aktual lewat HTTPS CA terpercaya, putus/sambung dan pencabutan tanpa router.

Jalankan komponen/TypeScript/build/Pint yang terdampak, browser tenant/pusat/akun baca pada 1440/320, rincian, penyaring, panduan dan konsol. Verifikasi data bisnis lama, peran/izin/kompatibilitas, tanpa aktivasi profil. check-report, validasi dokumen, manifest dan pemindaian rahasia sebelum commit. Jangan mengulang seluruh suite tanpa sebab.

## Risiko <!-- Risks -->

Waktu perangkat yang salah menyebabkan penolakan; UI memberi petunjuk waktu/DNS/TLS tanpa data mentah. Sinyal ONLINE hanya membuktikan program dapat mengirim ke cloud. Putus lama menghasilkan OFFLINE, bukan kesimpulan router mati. DPAPI terikat akun Windows; layanan harus memakai akun pemasangan yang sama. Linux wajib izin privat. Layanan OS belum diuji bila tidak tersedia; nyatakan batas bukti. Tidak ada dependensi baru, bypass TLS, perubahan nusacore, reset, penghapusan data aplikasi, atau penulisan router produksi.
