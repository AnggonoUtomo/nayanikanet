# Rencana - Panduan instalasi seluruh sistem

Status: APPROVED
Task-ID: TASK-NN-DOC-004
VS: VS-021
Base-Commit: edda442
Label: NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Memenuhi permintaan langsung pengguna untuk panduan mendetail bagi pengguna awam, dari server lokal/VPS, Laravel, connector, MikroTik, sampai modem pelanggan, disertai gambar. Hasil berupa panduan HTML yang dapat dibaca di browser, PDF siap cetak dan sumber yang dapat diperbarui. Ini dokumentasi pendamping, bukan implementasi atau penerimaan VS-021.

## Dependensi <!-- Dependencies -->

Acuan: kode dan konfigurasi aktual, panduan pengguna/jaringan yang ada, laporan VS-019/020/021 serta keputusan penundaan RouterOS 6/dua router. Periksa dokumentasi resmi Laravel, Inertia, PHP/PostgreSQL, penyedia alat dan MikroTik/produsen CPE yang relevan. Topologi pengguna: ISP DHCP ke MikroTik, OLT dan ONT berbagai merek. Merek OLT, VLAN dan modem nyata belum dipastikan; semua nilai latihan ditandai sebagai contoh.

## Perubahan terencana <!-- Planned Changes -->

1. Satu sumber panduan sederhana: istilah dasar, pilihan arsitektur, daftar kebutuhan, lembar isian, langkah Windows/Laragon dan Linux/VPS, PostgreSQL, konfigurasi web/HTTPS, pembuatan admin, layanan latar, cadangan dan pembaruan.
2. Langkah connector Windows/Linux, pemasangan identitas, token privat, layanan, API-SSL MikroTik, akun baca, pendaftaran router, PPPoE, sambungan OLT dan CPE router/bridge, Wi-Fi serta penanganan masalah. Bedakan petunjuk pemasangan dari bukti yang sudah diuji; Secure Tunnel masih dalam pengerjaan dan Direct API belum menjadi jalur pemasangan yang diterima.
3. Gambar topologi, peta port, ilustrasi isian yang dilabeli jelas, dan tangkapan layar aplikasi yang sudah tersedia dengan data contoh. Jangan mengarang tangkapan layar modem/perangkat yang tidak tersedia. Tidak menyertakan rahasia, serial perangkat atau konfigurasi privat.
4. Pembuat/pemeriksa dokumen memakai Chrome serta perender PDF Windows yang sudah terpasang; tidak menambah dependensi aplikasi. Perbarui tautan dokumentasi, status dan serah terima. Commit lokal setelah pemeriksaan; tidak ada push baru.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Cocokkan perintah, versi, jalur dan konfigurasi dengan kode aktual serta acuan resmi. Periksa semua halaman, tautan lokal, gambar, nomor halaman, teks yang dapat dipilih, batas area cetak dan hash sumber/hasil. Render seluruh PDF, tinjau lembar kontak serta halaman rinci, lalu perbaiki kesalahan tata letak. Jalankan check-plan, check-report dan validate-blueprint. Pengujian aplikasi/perangkat yang tidak terdampak dipakai kembali; tidak menjalankan perintah pemasangan atau router dalam panduan.

## Risiko dan pemulihan <!-- Risks -->

Pemasangan VPS memerlukan pilihan paket PHP yang memenuhi composer.lock; jangan menebak paket bawaan OS. Akun pertama tidak memiliki kata sandi bawaan; jelaskan prosedur yang tersedia tanpa melewati larangan setup produksi. Rahasia tidak diletakkan pada argumen/riwayat perintah/gambar. Jangan memberi resep reset, migrasi destruktif, firewall terbuka, TLS tanpa verifikasi atau penyalinan jaringan lab ke produksi. Pembaca wajib mencocokkan port, IP/VLAN serta perangkat sebelum penerapan. Tidak mengubah aplikasi, database, perangkat, VM, image, dependensi, sumber nusacore, status dukungan atau penundaan pengujian. Pemulihan cukup memperbaiki artefak dokumentasi.
