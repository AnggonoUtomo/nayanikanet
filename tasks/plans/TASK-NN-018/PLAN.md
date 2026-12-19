# PLAN — Tugas connector dan batas rahasia lokal

Status: DRAFT
Task-ID: TASK-NN-018
VS: VS-018
Base-Commit: 21c2151
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Tujuan dan cakupan <!-- Goal and Scope -->

Laksanakan instruksi pengguna 19 Desember 2026, "ok, lanjut berikutnya", setelah VS-018 disebut sebagai tahap berikutnya. Selesaikan CT-029 dan fondasi pengiriman CT-034 sesuai DOM-006, ADR-013/014, BR-057/058 dan bagian relevan WS-P05/T15. Alur nyata berupa permintaan diagnostik program connector, peminjaman, konfirmasi, hasil aman, riwayat dan unduhan diagnostik. Tidak mendaftarkan/menemukan router (VS-019), mencocokkan PPPoE (VS-020) atau menghentikan/memulihkan akun (VS-023). Tidak ada push atau layanan OS yang dipasang otomatis.

## Dependensi <!-- Dependencies -->

Gunakan LocalConnector, PairingProfiles publik, identitas/tanda tangan/TLS/nonce VS-016/017, konteks/Policy, audit, tabel bersama, popup, Sonner dan panduan. Tidak menambah dependensi atau mengubah sumber nusacore. Tugas lokal adalah amplop pengiriman milik DOM-006 pada connector_jobs; bukan network_jobs/keputusan router milik DOM-007. Jenis yang diizinkan hanya CONNECTOR_DIAGNOSTIC, tanpa target/perintah router. Operasi router belum tersedia dan tidak boleh disimulasikan berhasil.

## Perubahan terencana <!-- Planned Changes -->

1. Migrasi aditif skema 28: connector_jobs, connector_job_attempts dan metadata pengulangan permintaan pada connector_requests. ULID, ikatan/FK operator/profil/connector, kunci permintaan unik, revisi dan riwayat tetap. Cadangkan aplikasi pada skema 27 sebelum migrasi dan periksa current_database(). Testing dipilih eksplisit; jangan mengandalkan --env=testing. Tanpa reset/penghapusan data; pemulihan cadangan belum diklaim teruji.
2. Admin Jaringan meminta/membatalkan tugas diagnostik melalui popup. Owner membaca/mengekspor hasil; Admin/Kasir tidak mendapat akses tugas. Pusat memakai izin diagnostik terpisah. Kebijakan/keanggotaan diperiksa ulang pada setiap perubahan dan saat program menerima/mengonfirmasi/mengirim hasil. Sesi dukungan hanya membaca sesuai target tanpa ekspor/mutasi. Kontrol tanpa izin tidak dirender. Super System tetap satu peran dengan seluruh izin.
3. Permintaan web beralasan memakai UUID/revisi/hash agar percobaan ulang tidak menggandakan tugas. Tugas baru menggantikan tugas lokal lama yang belum selesai pada connector yang sama. Simpan revisi profil dan instalasi; profil berubah, kredensial dicabut atau keputusan terbaru membuat tugas lama tidak dapat mengubah hasil terkini. Pembatalan hanya sebelum berjalan. Masa tugas sepuluh menit dan masa peminjaman 60 detik; keduanya diperiksa server dan program.
4. API jobs/lease, jobs/{id}/ack dan jobs/{id}/result memakai HTTPS, kredensial/tanda tangan, ikatan operator/profil/instalasi, waktu/nonce, hash isi, batas ukuran/laju serta daftar kolom ketat. Peminjaman disimpan sebelum respons. Percobaan ulang dengan kunci/isi sama menghasilkan respons yang sama selama masih sah; isi berbeda ditolak. Hasil sama tidak menggandakan pengamatan/audit; hasil lama/salah peminjaman/digantikan/kehilangan izin ditolak. Panggilan eksternal tidak berada dalam transaksi database.
5. Peminjaman belum dikonfirmasi boleh ditawarkan kembali setelah batas waktu, memakai ID peminjaman baru. Setelah konfirmasi/kemungkinan pelaksanaan, batas waktu menghasilkan VERIFYING/EXECUTION_UNKNOWN, bukan menjalankan ulang tanpa mengetahui hasil. Jurnal lokal ditulis sebelum pelaksanaan; proses yang kembali dengan STARTED mengirim hasil belum diketahui tanpa mengulang operasi. Kunci proses lokal mencegah dua program memakai jurnal identitas yang sama. Diagnostik hanya membaca kondisi program/penyimpanan, tanpa menyentuh router.
6. Program Go 0.3.0/protokol 1 menambahkan peminjaman/konfirmasi/hasil dalam proses latar dan perintah jobs sekali. Pair/identity/sinyal versi lama tetap kompatibel; pengiriman tugas mensyaratkan seri 0.3.x. Diagnostik lokal boleh pada profil penyiapan yang disetujui (PAIRING), karena tidak mengoperasikan router. Penjaga requireWritable untuk penulisan router tetap memerlukan ACTIVE/ONLINE/READY dan tidak dilonggarkan.
7. Tambahkan penyimpanan kredensial router lokal melalui stdin dengan referensi lokal, tanpa kata sandi pada argumen/keluaran/cloud. Windows memakai DPAPI akun layanan; Linux AES-256-GCM dari pustaka standar dengan kunci acak pada berkas 0600/direktori 0700. Tolak jalur/izin tidak aman dan berkas rusak. Kunci Linux tetap lokal; perlindungan bergantung pembatasan akun/berkas OS. Jurnal disimpan privat dan atomik. Tidak ada algoritme kriptografi buatan, akses router atau pengiriman isi penyimpanan ke cloud.
8. UI tugas memakai tabel/paginasi/tampilan pribadi, rincian/popup, keadaan kosong/usang/menunggu/berjalan/verifikasi/selesai/gagal/dibatalkan/digantikan, jumlah percobaan dan waktu pengamatan. Hasil/ekspor memakai kolom dan kode baku, tanpa pesan mentah, alamat, nama pengguna, jalur berkas, token atau rahasia. Contoh dua operator berupa tugas terminal bertanda contoh/tidak dieksekusi, dibuat melalui Action lokal yang tidak memasukkan antrean. Panduan mengambang/tertulis, protokol/API, REPORT/status/serah terima/manifest dan commit lokal diselesaikan; VS-019 belum dibuka.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes gagal lalu lulus: permintaan berulang/isi berbeda, dua peminjaman bersamaan, batas TTL, konfirmasi/hasil ganda, salah lease/tenant/profil/connector/tanda tangan, izin/keanggotaan dicabut, profil berubah, versi lama, pembatalan/penggantian, audit gagal dan keluaran bebas rahasia. Tes Go: penyimpanan privat/enkripsi standar, jurnal sebelum pelaksanaan, kembali setelah STARTED tanpa eksekusi ulang, hasil tertunda dikirim lagi, batas waktu/operasi asing dan kunci dua proses. Data rahasia pengujian memakai nilai sintetis; tidak ada router produksi.

Buktikan program Windows ke Laravel aktual melalui HTTPS CA tervalidasi: minta tugas pada UI, pinjam/konfirmasi/hasil tersimpan, unduh diagnostik aman dan cabut akses. Build Windows/Linux; pelaksanaan Linux/SCM/systemd hanya diklaim bila dijalankan. Pengujian komponen/TypeScript/build/Pint, browser peran/dukungan yang terdampak dan 1440/320/popup/panduan/konsol. Periksa data bisnis lama, Super System/izin, kompatibilitas serta contoh dua kali idempoten. Pertahankan bukti yang masih sah; jalankan check-report, validasi dokumen, manifest/pemindaian rahasia lalu commit tanpa push.

## Risiko <!-- Risks -->

Jurnal hilang/rusak tidak boleh membuat operasi yang mungkin sudah dilakukan dijalankan ulang; hentikan pemrosesan dan tampilkan kode aman. TTL sesudah konfirmasi dapat menghasilkan belum diketahui, bukan sukses palsu. Diagnostik tidak membuktikan router sehat dan tidak mengaktifkan profil. Kunci/enkripsi Linux memakai API standar dan izin akun OS, bukan perlindungan dari administrator yang menguasai perangkat. Akun DPAPI harus sama dengan akun layanan. Reboot/layanan OS dan router tetap batas bukti bila belum diuji. Tidak menambah dependensi, mengubah keuangan, melakukan migrasi merusak, memasang layanan otomatis, atau mengirim rahasia ke cloud.
