# Keputusan pelaksanaan VS-016

## Batas pemasangan dan pembagian kewenangan

VS-016 mengikuti CT-027/BR-053/054. WS-P05/T12 mencakup gabungan pemasangan, sinyal berkala dan tugas sehingga sebagian workspace bertanda VS-017; tugas ini hanya menyelesaikan bagian pemasangan yang dirujuk spesifikasi VS-016. Profil disetujui pusat lebih dahulu. Owner/Admin Jaringan boleh meminta token untuk profil tersebut sesuai mockup; pusat juga boleh menerbitkan/mencabut token. Penerbitan tenant tidak mengganti persetujuan profil. Admin membaca, Kasir ditolak dan dukungan hanya membaca sesuai target.

Pemasangan tidak menulis tabel NetworkConnection. PairingProfiles adalah Query publik pemilik domain yang memeriksa operator/profil dan mengambil kunci dengan urutan operator lalu profil. Domain connector mengunci token/instalasi sesudahnya. Pencabutan tetap tersedia bagi pusat ketika operator/profil dinonaktifkan. Tidak ada pengaktifan profil, penulisan router atau perubahan pembayaran akibat pemasangan/pencabutan.

Status database OFFLINE dengan last_seen kosong ditampilkan sebagai **Terpasang; belum ada sinyal**. Ini tidak menyatakan keterputusan yang telah diamati. Endpoint identity memeriksa identitas dan tidak memperbarui last_seen. Pemeriksa VS-015 tetap UNKNOWN. Sinyal berkala/layanan sistem menjadi VS-017; tugas dan penyimpanan kata sandi router lokal menjadi VS-018.

## Pilihan program dan identitas

Go 1.27.4 tersedia pada lingkungan aktual, dengan pustaka standar TLS, Ed25519 dan sistem operasi; PHP sodium 1.0.20 juga tersedia. Dipilih program Go satu berkas Windows/Linux amd64 tanpa dependensi eksternal. Pair memakai bukti kepemilikan kunci publik melalui tanda tangan standar. Identity memakai kredensial acak yang disimpan sebagai hash di cloud, ditambah tanda tangan, waktu dan UUID sekali pakai. Protokol 1 saat ini hanya menerima versi 0.1.0. Kontrak dan pesan bertanda tangan dijelaskan pada CONNECTOR_PROTOCOL dan OpenAPI.

Windows melindungi kunci privat/kredensial memakai DPAPI akun berjalan, tanpa menyimpan kata sandi pembuka di cloud. Linux tahap ini memakai direktori 0700/berkas 0600. Penyimpanan rahasia router terenkripsi tetap keputusan VS-018. Berkas awal dibuat eksklusif agar dua proses tidak menimpa identitas. Program membaca token lewat stdin, menolak HTTP/pengalihan, memverifikasi CA/hostname dan membatasi waktu/respons. Tidak ada opsi lewati TLS. Waktu pesan memakai offset numerik agar format Go/PHP sama.

Pemasangan dan identity Windows dibuktikan terhadap aplikasi Laravel aktual melalui HTTPS dengan CA Laragon tervalidasi. Sidik publik Go dan PHP cocok. Pencabutan UI membuat program lama menerima HTTP 401. Build Linux lulus, tetapi pelaksanaan Linux/layanan Windows/systemd belum diuji dan tidak diklaim tersedia pada VS-016. Program serta manifest checksum tetap privat di server dan dapat dibangun ulang melalui connector/build.ps1; Git hanya menyimpan sumber. Checksum belum merupakan tanda tangan penerbit.

## Batas rahasia dan pengulangan

Respons token/kredensial mentah hanya sekali, no-store. Token UI berada pada state React di memori popup; tidak ada props Inertia, flash, old input atau penyimpanan browser. Token tersembunyi secara baku dan tidak dimasukkan ke tangkapan layar. Permintaan penerbitan dengan UUID sama tidak menampilkan ulang token; isi berbeda ditolak. Token baru mencabut token sebelumnya. Respons pair yang hilang tidak mengeluarkan ulang kredensial: periksa cloud, cabut instalasi yang sudah tercatat dan gunakan identitas/token baru.

Audit penerbitan, pemasangan dan pencabutan wajib berhasil dalam transaksi. Alasan berada pada riwayat domain; audit umum tidak menyimpan rahasia, kunci publik, tanda tangan atau kiriman mentah. Identitas tidak sah ditolak sebelum mengambil kunci profil, lalu kredensial/pencabutan diperiksa lagi saat terkunci. UUID identity disimpan untuk menolak pengulangan; pemeliharaan retensi berikutnya tidak termasuk penghapusan otomatis pada tahap ini.

## Migrasi dan bukti terarah

Cadangan privat **sebelum** migrasi berhasil pada skema 25, 138.390 bita, SHA-256 343fc896b97e5740ba0576af4556c47b79b5b7b075953582b31d490345563058. Nama database diperiksa sebelum migrasi aplikasi dan testing. Skema aplikasi menjadi 26 sesudah cadangan; pemulihan belum diuji. Kesalahan urutan cadangan VS-015 tetap tercatat sebagai riwayat dan tidak dianggap terselesaikan oleh cadangan baru.

Uji dua proses awal berhasil tetapi meninggalkan dua akun/keanggotaan pada database testing, sehingga empat tes integrasi lain gagal. Pembersihan dibatasi pada ID fixture dan nama database nayanikanet_testing; pelindung riwayat dinonaktifkan/diaktifkan kembali hanya dalam transaksi pembersihan fixture. Aplikasi tidak dihapus/reset. Pengujian ulang mencakup dua proses beserta empat kasus yang terpengaruh, semuanya lulus. Pemakaian postJson pada tes dukungan juga diganti post agar memakai jalur cookie pengujian yang sama dengan permintaan sesi sebelumnya.

Klik unduhan browser alat tercatat HTTP 204 tanpa bukti penyimpanan berkas; penyebab infrastruktur tidak diklaim pasti. Pemeriksaan HTTPS bersesi terpisah mendapatkan HTTP 200/lampiran untuk kedua program dan checksum cocok. Panduan/browser tidak diklaim membuktikan dialog simpan berkas pengguna. Gangguan jaringan popup diuji dengan emulasi Offline; pesan Indonesia tampil, bidang pulih dan tidak ada token dibuat. Sesudah jaringan dipulihkan dan muat ulang, konsol kembali bersih.
