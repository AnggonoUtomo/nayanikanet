# Rencana — Prasyarat API-SSL router lab

Status: APPROVED
Task-ID: TASK-NN-LAB-001
VS: VS-019
Base-Commit: 7754bcd
Label: NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Pengguna telah mengonfirmasi router lab RB951Ui-2HnD dengan RouterOS 6.42.3, terhubung melalui Winbox, dan menyatakan nilai Certificate layanan api-ssl adalah none serta Available From bernilai 0.0.0.0/0. Port 8729 terjangkau. Connector 0.4.1 sudah mendukung login lama, tetapi tetap memerlukan TLS yang memverifikasi identitas server. Siapkan sertifikat khusus lab dan akun integrasi baca agar pengujian VS-019 dapat dilanjutkan. Pengguna menyetujui penyiapan ini dan menambahkan instruksi eksplisit untuk mereset router lab ke pengaturan pabrik terlebih dahulu. Reset dilakukan satu kali sebelum penyiapan sertifikat/akun; persetujuan tidak berlaku untuk perangkat lain.

## Dependensi <!-- Dependencies -->

Persetujuan pengujian baca VS-019 dan laporan PASS TASK-NN-CONN-001 tetap berlaku. Persetujuan terbaru 22 Desember 2026 secara terpisah mengotorisasi penyiapan lab ini dan reset pabrik sebagai langkah pertama. Proses Winbox dijalankan pengguna. Alat saat ini tidak menyediakan kendali langsung Winbox; bila diperlukan, pengguna menjalankan langkah yang sudah ditinjau melalui Winbox. Available From 0.0.0.0/0 mencakup semua sumber IPv4 pada pembatasan layanan; firewall tetap memiliki aturan tersendiri. Kondisi awal dan cadangan harus diperiksa sebelum reset; waktu, sumber akses dan daftar sertifikat/akun diperiksa ulang setelah reset. Reset mengembalikan konfigurasi bawaan, bukan memperbarui versi RouterOS.

## Perubahan terencana <!-- Planned Changes -->

0. Cadangkan konfigurasi router lab melalui Files > Backup pada Winbox, gunakan kata sandi cadangan yang hanya diketahui pengguna, lalu unduh hasil ke storage/app/private/router-lab/TASK-NN-LAB-001/backups. Periksa berkas cadangan ada dan tidak kosong sebelum reset. Pastikan komputer berada pada port LAN 2-5 dan sasaran tetap router lab yang sudah dikonfirmasi. Jalankan reset konfigurasi pabrik dengan no-defaults=no, keep-users=no, skip-backup=no; jangan menyalin opsi khusus RouterOS 7. Reset menghapus konfigurasi/akun lama, termasuk konfigurasi PPP yang mungkin ada, lalu menyalakan ulang perangkat. Setelah reboot, masuk lagi melalui Neighbors/MAC Winbox dan pertahankan konfigurasi bawaan. Jangan mengulang reset hanya karena sesi terputus. Penutupan sesi saat reboot diharapkan, bukan bukti kegagalan reset.
1. Catat kondisi awal untuk penyiapan setelah reset: layanan api-ssl, waktu router dan keberadaan sertifikat/akun sasaran. Tetapkan kata sandi admin baru secara privat bila kredensial bawaan belum diganti sebelum melanjutkan. Simpan alamat, konfigurasi terperinci dan rahasia hanya pada penyimpanan privat lokal. Jangan menimpa sertifikat atau akun yang sudah ada.
2. Buat CA bernama nusanet-lab-ca-20261222 dan sertifikat server nusanet-lab-api-20261222 khusus router lab. CA berarti penerbit sertifikat yang dipercaya connector. Gunakan RSA 2048 bit dan masa berlaku 365 hari; batasi penggunaan CA untuk penandatanganan sertifikat dan sertifikat server untuk TLS server. Nama alternatif sertifikat server harus memuat alamat IP router yang sudah dikonfirmasi. Jika nama tersebut sudah digunakan, berhenti dan pilih nama baru sebelum menjalankan perubahan.
3. Kaitkan sertifikat server baru hanya ke layanan api-ssl port 8729. Setelah reset, periksa kembali keadaan layanan; aktifkan API-SSL dan batasi sumber layanan ke alamat komputer connector yang sudah diverifikasi. Nilai 0.0.0.0/0 adalah riwayat sebelum reset, bukan konfigurasi yang harus dipertahankan. Jangan mengubah layanan Winbox, konfigurasi PPP, firewall atau rute saat penyiapan sertifikat. Ekspor hanya sertifikat publik CA tanpa kunci privat ke komputer connector. Kunci privat tetap di router. Connector memakai berkas CA khusus tersebut, tanpa memasang CA ke penyimpanan kepercayaan global Windows atau melewati verifikasi TLS.
4. Buat akun baru nusanet-lab-read dalam kelompok khusus nusanet-lab-readonly dengan izin read,api saja dan pembatasan alamat sumber ke komputer connector yang sudah diperiksa. Jangan mengubah akun/kelompok lama. Buat kata sandi acak melalui berkas privat lokal; jangan menaruhnya pada chat, argumen proses, bukti atau Git.
5. Masukkan akses hanya ke penyimpanan privat connector, lalu lanjutkan uji baca melalui jalur VS-019 yang disetujui menggunakan identitas connector baru. Profil aplikasi, pemasangan dan pembacaan mengikuti Action/Policy serta audit yang ada. Jangan mengaktifkan kembali identitas yang dicabut. Tidak ada pembaruan RouterOS, pemasangan layanan OS otomatis, operasi tulis PPP atau pembukaan VS-020.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Verifikasi rantai CA, kecocokan alamat sertifikat, masa berlaku dan minimum TLS 1.2 sebelum login. Jika RouterOS 6.42.3 tidak dapat menegosiasikan TLS yang didukung, berhenti dan laporkan hasil; jangan mengaktifkan cipher lama atau menurunkan persyaratan TLS. Periksa login akun baca, versi/model/identitas, kemampuan dan data PPP sesuai daftar operasi. Pisahkan kondisi sebelum reset, sesudah reset dan sesudah penyiapan. Penghapusan konfigurasi oleh reset adalah tindakan yang diotorisasi pengguna; jangan menyebut seluruh konfigurasi tetap identik melintasi reset. Untuk uji baca berikutnya, gunakan keadaan sesudah penyiapan sebagai pembanding dan pastikan pembacaan tidak mengubah konfigurasi PPP. Tes Go/build yang sudah lulus tidak diulang tanpa perubahan sumber terkait.

Reset dan perubahan sertifikat/akun adalah penyiapan lab yang dicatat terpisah dari pembacaan router. Satu perangkat RouterOS 6 tidak membuktikan RouterOS 7; penerimaan penuh VS-019 tetap menunggu seluruh matriks yang diwajibkan. Rilis connector tidak dinyatakan berhasil pada perangkat nyata hanya berdasarkan pemasangan sertifikat.

## Risiko dan pemulihan <!-- Risks -->

Pembuatan sertifikat pada router lama dapat memerlukan waktu. Jam router yang salah dapat membuat sertifikat belum/sudah tidak berlaku; perubahan jam tidak dilakukan diam-diam. Pengaitan sertifikat dapat memutus sesi API-SSL yang sedang berjalan, sehingga kondisi awal dan pemakai layanan harus diperiksa dahulu. Winbox tetap menjadi jalur pengelolaan pengguna. Akun baru tidak memiliki izin tulis.

Jika penyiapan atau TLS gagal, hentikan pengujian dan pertahankan catatan kondisi; jangan mengulang operasi tulis tanpa mengetahui hasil. Jangan menghapus CA otomatis karena dapat ikut menghapus sertifikat yang diterbitkannya. Pemulihan konfigurasi dibahas berdasarkan kondisi nyata sebelum dilaksanakan. Reset pabrik satu router lab yang dikonfirmasi adalah pengecualian eksplisit berdasarkan instruksi pengguna terbaru. Tidak ada reset aplikasi/basis data, penghapusan berkas cadangan, perubahan router produksi atau push.

## Acuan

- [Reset konfigurasi MikroTik](https://manual.mikrotik.com/docs/cli-reference/system/reset-configuration/) menjelaskan penerapan konfigurasi bawaan, penghapusan akun, reboot dan cadangan otomatis.
- [Panduan RB951](https://help.mikrotik.com/docs/spaces/UM/pages/16351546/RB951-series) menjelaskan port LAN 2-5 dan akses Winbox dari sisi LAN.

- [API MikroTik](https://manual.mikrotik.com/docs/developer-guides/api/) menjelaskan API-SSL dengan sertifikat dan login lama/modern.
- [Sertifikat MikroTik](https://manual.mikrotik.com/docs/authentication-authorization-accounting/certificates/) menjelaskan CA, penggunaan sertifikat, nama alternatif, pengaitan layanan dan ekspor sertifikat publik. Dokumentasi terkini memuat fitur RouterOS 7; hanya perintah yang tersedia pada RouterOS 6.42.3 boleh dipakai setelah diperiksa, tanpa menyalin opsi khusus RouterOS 7.
