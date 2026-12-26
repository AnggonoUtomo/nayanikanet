# Pemeriksaan perubahan VS-022

Status: ACCEPTED_WITH_EXCEPTION_REVIEWED
Tanggal: 26 Desember 2026
Label: NUSANET-DOMAIN

## Ketepatan dan keselamatan

- Mode publik terpisah dari peer privat tunnel. Resolusi DNS harus seluruhnya cocok dengan IP publik yang disetujui; koneksi memakai IP literal tersebut, bukan resolusi kedua. Target luar/port yang berbeda tidak dapat diisi melalui permintaan proses.
- Layanan API-SSL dibaca tanpa perubahan untuk membuktikan sumber, port internal dan pemakaian sertifikat. Tidak ada pembukaan layanan atau penambahan hak otomatis. Jika tidak terbukti, hasil tetap UNKNOWN.
- CA khusus kini menjadi himpunan kepercayaan khusus sambungan, tanpa menerima CA sistem sebagai cadangan. TLS, nama dan masa berlaku tetap diperiksa.
- Penyiapan/rotasi membatalkan bukti; aktivasi dan pekerjaan memeriksa hash konfigurasi saat ini. Pekerjaan lama ditolak, sedangkan permintaan baru dapat memakai revisi kredensial terbaru tanpa mengubah riwayat binding awal router.
- Perpindahan memakai tugas calon jalur, bukan mendaftarkan router duplikat atau meminjam tugas yang masih aktif. Penerapan memeriksa ulang identitas/data, masa bukti, izin, status dan revisi dalam transaksi singkat.
- Pengiriman ulang hasil Local Connector yang sama hanya mengembalikan keputusan historis setelah otentikasi dan pencocokan hash/lease. Tidak menyimpan ulang pengamatan, termasuk sesudah perpindahan diterapkan.
- Pelindung database menjaga binding, urutan status dan hasil baca tujuan. Tugas dan pengamatan lama tetap. Pengujian binding tanpa persetujuan mengubah referensi yang tetap sah terhadap FK, sehingga menguji trigger sebenarnya, bukan sekadar kegagalan foreign key.

## Keterbacaan dan batas modul

Proses aman berbagi RunsRouterProcess; pembacaan server berbagi RunServerRead. RunTunnelRead dan RunDirectRead mempertahankan titik masuk yang jelas. Registry/runtime tiap transport tetap terpisah agar batas publik tidak melonggarkan tunnel. Controller hanya meneruskan permintaan ke Action; pemeriksaan peran/objek tetap pada server.

Ringkasan perpindahan menampilkan nama profil, model/versi, potongan sidik perangkat, jumlah profil/akun/sesi dan waktu kedua pengamatan. Data rahasia atau daftar akun PPP tidak disertakan dalam ringkasan. Kontrol tanpa izin tidak dirender.

## Kinerja yang terdampak

Riwayat rincian dibatasi 30 permintaan; nama profil/router dan ringkasan pengamatan dibaca berkelompok untuk menghindari kueri per baris. Akses jaringan berjalan di luar transaksi, satu percobaan dengan batas proses/keluaran; penguncian transaksi hanya untuk validasi dan penerimaan. Ini pemeriksaan struktur kode, bukan bukti beban produksi 100-800 pelanggan yang tetap menjadi VS-024.

## Privasi dan pemulihan

Kredensial dienkripsi, disembunyikan pada model, dibersihkan dari old input pada semua jalur dan diteruskan melalui stdin. Audit/antrean/props tidak membawa kata sandi. Target/program hanya berasal dari berkas privat milik pengelola server. Tidak ada dependensi baru.

Migrasi aditif memakai cadangan terenkripsi; data lama dibandingkan. Pemulihan koneksi memakai permintaan baru ke jalur sebelumnya yang masih aktif, dengan pembacaan dan persetujuan baru. Ini berbeda dari pemulihan seluruh database, yang belum diuji pada tugas ini.

## Batas kesimpulan

Pengujian aplikasi/browser adalah sintetis, tanpa sambungan endpoint publik atau penulisan router. LAB-004 tidak dipakai sebagai pengganti bukti publik. Penerimaan VS-022 tetap menunggu endpoint yang sah; tidak ada persetujuan otomatis atau pembukaan VS-023. Hasil ini belum menyatakan siap produksi.

## Penerimaan tambahan setelah instruksi pengguna

Pemeriksaan akhir mengonfirmasi adapter tetap memverifikasi TLS sebelum membaca sumber layanan; tidak menganggap kolom nama sertifikat yang hilang sebagai bukti TLS. Baris dinamis RouterOS 7 dipilah secara eksplisit dan layanan statis tetap harus tunggal. Tes regresi dibuat dari respons aktual, gagal sebelum perbaikan dan lulus sesudahnya. Dua CHR nyata membaca data yang setara, menolak sumber/nama/CA salah dan proyeksi konfigurasi tidak berubah.

Helper uji dibatasi UUID/nama VM LAB-004, host privat tetap, akses baca dan program yang dibangun dari sumber yang sama. Rahasia hanya pada penyimpanan privat/stdin SSH; konfigurasi sementara dihapus. Pengujian langsung tidak menyentuh PHP/UI/database, sehingga bukti aplikasi yang masih berlaku dipakai kembali. Proses gateway dipulihkan ke konfigurasi lab terdahulu setelah reboot; tidak mengubah router fisik atau memperluas daftar tujuan.

Pengecualian publik APPROVED pada CHANGE_REQUEST: hasil publik tetap NOT_VERIFIED/DEFERRED_BY_USER, bukan lulus. Penerimaan aplikasi/virtual dapat ditutup dengan pengecualian; klaim produksi tetap dilarang. Tidak ada temuan penghambat tersisa untuk batas penerimaan yang disesuaikan.
