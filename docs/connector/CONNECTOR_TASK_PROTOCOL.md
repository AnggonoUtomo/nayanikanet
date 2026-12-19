# Protokol tugas connector - VS-018

Acuan VS-019: program terkini 0.4.0, pembacaan router terpisah tanpa penulisan. Lihat [protokol baca router](ROUTER_READ_PROTOCOL.md). Bagian VS-016/017/018 di bawah tetap menjelaskan cakupan tahapnya.
Tugas lokal DOM-006 disimpan pada connector_jobs dan connector_job_attempts. Jenis yang tersedia hanya CONNECTOR_DIAGNOSTIC, tanpa router/account/perintah bebas. Keputusan dan network_jobs DOM-007 tidak dibuat pada tahap ini. Adapter RouterOS serta makna penemuan mengikuti VS-019 dan operasi pelanggan VS-023. Tidak ada panggilan router dalam transaksi database.

## Ikatan dan tanda tangan

Endpoint aktif:

- POST /api/connector/v1/jobs/lease
- POST /api/connector/v1/jobs/{id}/ack
- POST /api/connector/v1/jobs/{id}/result

Semua memakai TLS tervalidasi, Authorization Bearer kredensial instalasi, kolom dasar identity ditambah payload. HTTP 200 selalu membawa ID operator/profil/connector/instalasi, request_id yang sama, protocol_version 1, minimum_job_version 0.3.0 dan server_time. Program hanya menerima seri 0.3.x untuk tugas. Heartbeat tetap menerima seri 0.2.x/0.3.x, minimum 0.2.0. Pair/identity juga mempertahankan 0.1.0.

Pesan tanda tangan menggunakan susunan identity: baris pertama menjadi jobs/lease, jobs/ack atau jobs/result; baris terakhir awal tetap SHA-256 kredensial. Tambahkan LF dan SHA-256 dari JSON payload yang dinormalisasi. Tidak ada LF di akhir. Gunakan Ed25519 pustaka standar; kunci privat tetap lokal. Waktu detik ber-offset numerik, paling lama lima menit lampau/30 detik mendatang. UUID request_id mengikat operasi serta seluruh isi. UUID sama dengan isi berbeda ditolak. Hasil respons tidak membawa kredensial atau tanda tangan.

Urutan JSON payload, tanpa spasi dan tanpa pelolosan garis miring:

1. lease: objek kosong {}.
2. ack: job_id, lease_id.
3. result: job_id, lease_id, code, observation.
4. observation, bila ada: version, platform, protocol_version, private_store.

Tidak ada kolom tambahan. Nilai platform/versi/kode/referensi bersifat terbatas; angka protokol ditulis sebagai bilangan bulat. EXECUTION_UNKNOWN memakai observation null. COMPLETED memerlukan private_store READY; LOCAL_STORAGE_UNAVAILABLE memerlukan UNAVAILABLE. Versi/platform pengamatan wajib sama dengan permintaan terotentikasi. Tidak menerima pesan mentah, kata sandi, alamat router, nama pengguna atau jalur berkas.

Ukuran maksimal 16.384 bita. Tiga endpoint berbagi batas 60 permintaan per menit per IP. Kesalahan bentuk/kolom HTTP 422, kredensial/tanda tangan/waktu/ikatan tidak sah 401, TLS/modul 403, tugas tidak berada dalam lingkup 404, konflik/hasil lama/isi berbeda 409, ukuran 413, media 415, versi tugas lama 426 dan batas laju 429. Keadaan profil/operator tidak sesuai juga dapat 422. Kesalahan tidak memantulkan kiriman rahasia.

## Pengiriman yang tersimpan

Pembuatan tugas web menyimpan kunci permintaan/hash/revisi/alasan dan audit dalam transaksi. Kunci sama/isi sama mengembalikan tugas yang sama; isi berbeda ditolak. Tugas baru menggantikan tugas belum selesai pada instalasi itu. Satu tugas aktif per connector ditegakkan indeks database. Contoh terminal memakai connector_id null dan tidak pernah masuk antrean.

Peminjaman mengunci operator, profil, connector lalu tugas. Kredensial, pelaku asli, revisi keputusan dan kondisi program diperiksa ulang. Lease disimpan sebelum respons; dua proses mendapat satu ID peminjaman/peristiwa/percobaan. HTTP 200 dengan job null berarti tidak ada tugas yang layak. Respons berulang request_id sama dapat dipakai hanya selama ikatan dan masa peminjaman masih sah.

Masa tugas sepuluh menit, peminjaman 60 detik atau sisa masa tugas yang lebih singkat. Penawaran membawa acknowledged, yaitu apakah cloud sudah menerima konfirmasi. Sebelum konfirmasi, lease kedaluwarsa boleh diganti dengan ID baru dan percobaan baru. Setelah konfirmasi, kedaluwarsa berubah VERIFYING/EXECUTION_UNKNOWN; tidak dipinjamkan ulang. Tugas kedaluwarsa sebelum konfirmasi menjadi FAILED/JOB_EXPIRED. API dapat mengembalikan accepted false untuk penutupan karena masa berlaku tanpa menerima hasil terlambat.

Konfirmasi idempoten pada lease yang sama, mencatat RUNNING dan waktu. Hasil hanya diterima sesudah konfirmasi dengan ikatan/TTL/izin yang masih sah. Hasil sama pada tugas/lease yang sama tidak menambah pengamatan atau audit, termasuk dengan request_id baru. Hasil berbeda sesudah hasil tersimpan ditolak. Hasil COMPLETED menjadi SUCCEEDED; gangguan penyimpanan FAILED; pelaksanaan tidak diketahui VERIFYING. Status terminal dan identitas tugas/percobaan tidak dapat diubah/dihapus melalui penjaga database.

Pencabutan instalasi membatalkan tugas terbuka secara atomik dan kredensial lama ditolak. Perubahan profil atau kewenangan pelaku membuat tugas lama tidak layak; permintaan baru tidak dapat dikalahkan hasil lama. Tidak ada perubahan tagihan, pembayaran atau status layanan pelanggan.

## Jurnal program

Satu kunci proses OS melindungi identitas dari dua program. Program menyimpan LEASED sebelum ack, STARTED sebelum pelaksanaan lokal, DONE sebelum pengiriman hasil, lalu CLOSED setelah konfirmasi hasil/penolakan lease lama. Jurnal tersimpan privat/terenkripsi melalui pelindung OS atau AES-GCM standar pada Linux. Hasil tertunda dicoba kembali sebelum meminjam tugas baru.

Proses yang kembali menemukan STARTED mengirim EXECUTION_UNKNOWN dan tidak mengeksekusi ulang. Penawaran acknowledged true juga menghasilkan belum diketahui jika catatan lokal hilang. Jadi hilangnya jurnal tidak mengubah konfirmasi lama menjadi izin pelaksanaan baru. Tugas dengan jenis asing, ikatan salah atau waktu habis tidak dieksekusi.

Jurnal rusak/izin tidak aman menghentikan pemrosesan dengan kode aman. Maksimal 500 catatan; hanya CLOSED yang lewat 24 jam sesudah batas tugas dibersihkan. Jangan menghapus catatan yang belum selesai untuk mengatasi batas kapasitas. Sinkronisasi berkas dan tes proses bukan bukti ketahanan mati listrik; pengujian tersebut belum dijalankan.

Diagnostik lokal boleh pada profil penyiapan yang disetujui karena tidak mengakses router. Penjaga ConnectorCondition::requireWritable untuk penulisan router tetap menuntut transaksi, modul/profil ACTIVE, instalasi sesuai, sinyal ONLINE/READY serta versi kompatibel. Tidak ada endpoint penulisan router pada VS-018.

## Penyimpanan lokal

secret-put menerima kredensial hanya dari stdin dan referensi lokal terbatas. Windows memakai DPAPI akun layanan. Linux memakai crypto/aes dan crypto/cipher.NewGCMWithRandomNonce dengan kunci 32 bita dari crypto/rand, berkas 0600/direktori 0700. Ini penggunaan API enkripsi standar; tidak membuat algoritme sendiri. Referensi terikat pada data lokal, dan hasil pembacaan tidak dikirim ke cloud. [Dokumentasi resmi Go](https://pkg.go.dev/crypto/cipher@go1.27.4#NewGCMWithRandomNonce) menjadi acuan API.

Diagnostik/ekspor hanya mengeluarkan daftar kolom yang diizinkan. Izin, tenant dan audit ekspor diperiksa ulang. Kredensial, respons RouterOS, alamat, nama pengguna, jalur lokal serta alasan bebas tidak dimasukkan ekspor. Akun administrator perangkat tetap dapat menguasai data/kunci lokal; pembatasan OS merupakan bagian perlindungan, bukan klaim perlindungan dari administrator.
