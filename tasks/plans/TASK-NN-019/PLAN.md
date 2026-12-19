# PLAN — Router dan penemuan PPP hanya baca

Status: DRAFT
Task-ID: TASK-NN-019
VS: VS-019
Base-Commit: e0c36af
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Tujuan dan cakupan <!-- Goal and Scope -->

Laksanakan instruksi pengguna 19 Desember 2026, "push dulu bro, kemudian lanjut ke proses berikutnya." Dua commit VS-017/018 telah dikirim dan origin/main sama e0c36af. Tahap berikutnya VS-019 mengikuti CT-030/031/032, ADR-015/016, BR-059–064 dan WS-T13/T14 yang disetujui. Sediakan daftar router, tugas pemeriksaan kemampuan dan penemuan profil/akun/sesi PPP melalui Local Connector. Tidak menulis router, membuat pemetaan MANAGED atau mengerjakan VS-020. Push hasil baru tidak otomatis diotorisasi.

## Dependensi <!-- Dependencies -->

Gunakan autentikasi/tanda tangan/nonce/TTL connector yang ada, penyimpanan rahasia lokal, jurnal privat, Policy/konteks, tabel bersama, popup dan panduan. DOM-007 memiliki router, tugas baca, hasil pengamatan dan audit; DOM-006 menyediakan transport publik tanpa menulis tabel domain lain. Tidak menambah dependensi dan tidak mengubah nusacore. Tunnel/Direct baru tersedia pada VS-021/022.

## Perubahan terencana <!-- Planned Changes -->

1. Migrasi aditif skema 29 untuk router, tugas baca dan pengamatan. Ikatan operator/profil/connector, revisi, kunci permintaan, lease dan hasil tetap dibatasi database. Cadangkan aplikasi skema 28 sebelum migrasi; pilih dan periksa database testing secara eksplisit. Tanpa reset/penghapusan data.
2. Admin Jaringan mendaftarkan router pada profil Local Connector ACTIVE dan connector versi baru yang belum dicabut; Owner membaca, Admin/Kasir tanpa akses. Dukungan hanya membaca. Cloud menyimpan nama dan referensi lokal; alamat, akun dan kata sandi router tetap lokal. Referensi yang sama pada connector sama tidak boleh didaftarkan dua kali. Sidik identitas perangkat yang ditemukan dikunci global agar satu router tidak dimiliki dua operator; konflik tidak mengadopsi hasil baru.
3. Tambahkan verifikator profil Local Connector yang memakai bukti diagnostik bertanda tangan mutakhir dan sinyal instalasi sehat. Pemeriksaan ini hanya memverifikasi jalur program/penyimpanan/daftar operasi, bukan kesehatan router. Aktivasi tetap tindakan pusat terpisah dengan pemeriksaan bukti/revisi yang ada. Mode lain tetap UNKNOWN.
4. Tugas ROUTER_INSPECT dan PPP_DISCOVER melalui transport bertipe terpisah. Lease/ack/hasil terikat operator/profil/connector/router/revisi, pelaku segar, batas sepuluh menit/60 detik, hasil sama idempoten. Hasil lama, perubahan profil/izin dan pencabutan ditolak. Tidak ada panggilan jaringan di dalam transaksi. Hasil sesudah kemungkinan pelaksanaan tidak diulang otomatis; UNKNOWN tidak menjadi pelanggan OFFLINE.
5. Go 0.4.0 memakai klien API asli internal dari pustaka standar, API-SSL dengan validasi sertifikat/CA lokal, tanpa pilihan melewati TLS. Autentikasi modern RouterOS sejak 6.43; autentikasi lama ditolak sebagai belum didukung. Daftar perintah tetap: login, identity/resource/routerboard, user/group untuk izin akun integrasi, ppp/profile, ppp/secret, ppp/active dengan proplist minimum. Tidak ada terminal/perintah bebas atau operasi perubahan. Batas ukuran/baris/waktu serta penguraian ketat; kata sandi PPP tidak diminta dan kolom asing dibuang.
6. Jurnal tugas router disimpan terenkripsi sebelum konfirmasi/pelaksanaan/hasil. Ketidakpastian atau jurnal rusak menghentikan pengulangan. Rahasia lokal memuat CA/nama TLS opsional; tidak dikirim ke cloud. Beberapa router memakai satu connector dengan antrean berurutan dan referensi lokal berbeda.
7. UI daftar/router/detail memakai tabel, popup, alasan/konfirmasi dan kode kondisi Indonesia. Tampilkan versi/model/kemampuan serta waktu pengamatan; bedakan hasil lama dan kegagalan baru. Penemuan berupa daftar baca/paginasi profil/akun/sesi, tidak membuat pemetaan. Rahasia tidak masuk props, audit atau ekspor. Contoh diberi label belum diuji/tanpa hasil perangkat nyata.
8. Panduan, protokol, matriks versi tepat dan REPORT/status/serah terima diperbarui. Bukti simulasi protokol dipisahkan tegas dari perangkat nyata. Jika lab ROS6/7 belum tersedia, penerimaan perangkat tetap NOT_VERIFIED dan VS-019 tidak dinyatakan selesai penuh; selesaikan semua pekerjaan mandiri yang dapat diverifikasi.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Mulai tes gagal untuk isolasi operator/izin, pendaftaran ulang, lease/hasil, konflik identitas, data rahasia dan pengamatan usang. Tes Go memakai server TLS protokol sintetis: respons ROS6/7, trap/autentikasi, kata sandi/kolom asing, batas hasil, parser rusak, TLS tidak terpercaya, multi-router dan jurnal. Simulasi bukan bukti matriks perangkat. Jalankan regresi yang terdampak, TypeScript/build/Pint serta penerimaan browser Owner/Admin Jaringan/Admin/Kasir, popup/1440/320/panduan/konsol. Pertahankan bukti lama yang masih berlaku. Jalankan router lab nyata hanya bila pengguna memberikan sasaran/otorisasi; jangan hubungi produksi atau mengubah pengaturan perangkat. Periksa data bisnis lama, seluruh izin Super System, contoh idempoten, manifest dan rahasia sebelum commit lokal. Tidak membuka VS berikutnya sebelum pemeriksaan laporan terpenuhi.

## Risiko <!-- Risks -->

Identitas berubah atau ambigu memerlukan konflik eksplisit, bukan pemindahan kepemilikan otomatis. Data PPP pribadi dibatasi tenant dan daftar kolom; kata sandi tidak dibaca. Hasil parsial/tidak terjangkau tidak menyimpulkan sesi pelanggan. Permintaan proplist tetap dianggap tidak tepercaya: nilai asing tidak diteruskan. Tidak ada klaim dukungan umum ROS6/7 atau izin menulis berdasarkan pembacaan berhasil. Bukti laboratorium, layanan OS, Linux aktual dan pemulihan cadangan tetap belum terverifikasi sampai dijalankan.
