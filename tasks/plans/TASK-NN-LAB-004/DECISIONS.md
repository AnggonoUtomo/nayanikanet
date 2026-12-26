# Keputusan pelaksanaan - Lab virtual dua router

Task-ID: TASK-NN-LAB-004
Tanggal: 26 Desember 2026

## Persetujuan yang berlaku

Pengguna membuka kembali uji dua router dan sesi PPPoE melalui [persetujuan](APPROVAL.md). Dua image CHR resmi diizinkan khusus tugas ini. Penundaan lama tetap berlaku bagi sesi pelanggan pada MikroTik fisik; pengujian virtual tidak mengubah status dukungan menjadi SUPPORTED dan tidak menyetujui VS-022.

## Identitas CHR harus berasal dari RouterOS

Pembaca lama meminta nomor seri RouterBOARD. CHR tidak mempunyai nomor seri tersebut sehingga alur aplikasi tidak dapat menerima perangkat virtual secara sah. Adapter bersama ditambah pembacaan tetap `/system/license/print` dengan hanya `system-id` untuk model CHR. Sidik memakai ruang nama `routeros-chr:` yang terpisah dari `routeros:` perangkat fisik. Pengenal tunggal tervalidasi wajib tersedia; IP, nama, data contoh atau nomor seri buatan tidak diterima sebagai pengganti.

Ini penyesuaian minimum untuk menjalankan pembacaan CHR yang sudah disetujui, tanpa mengubah JSON, skema database, izin atau transport. Tes gagal sebelum perbaikan disimpan. Nilai mentah dan kunci lisensi dibuang, perubahan sidik tetap ditolak. Sumber adapter bersama diperbarui; hanya pembaca server privat yang dibangun/dipasang pada gateway salinan. Paket connector publik 0.4.1 tetap seperti sebelumnya.

## Jalur lab dan temuan saat penyiapan

Gateway memakai salinan penuh Ubuntu milik pengguna dengan port administrasi baru. Tidak menggunakan VM Windows. Dua CHR memakai jaringan internal berpasangan untuk PPPoE dan NAT untuk SSTP, tanpa bridge ke Ethernet pengguna. CA/sertifikat dan empat sandi per CHR dibuat acak/privat. Akun API hanya `read,api` dari alamat gateway tunnel.

Konfigurasi gateway lama membatasi `max-sessions=1`. Batas pada salinan diubah menjadi dua setelah penolakan peer kedua diamati. `client-ip-range` merupakan sumber TCP NAT `10.0.2.2/32`, bukan rentang alamat PPP. Rantai sertifikat server memuat leaf dan CA; TLS minimal 1.2 dan verifikasi sertifikat tetap aktif. Diagnosis HTTPS terpisah membuktikan CHR6 mampu TLS 1.2; jangan menyimpulkan bahwa kegagalan peer kedua disebabkan TLS.

RouterOS 6 pada lab ini memakai `connect-to=10.0.2.2` dengan port standar 443, diarahkan ke gateway salinan melalui loopback host. RouterOS 7 memakai port 25443. Opsi terpisah `port=` SSTP dan `idle-timeout` fetch tidak tersedia pada ROS6 yang diuji; skrip disesuaikan tanpa menurunkan keamanan. Jam dikoreksi setelah zona waktu dipasang terlebih dahulu.

Konsol serial VirtualBox sempat gagal akibat saluran pipa, kemudian penyiapan memakai SSH loopback dengan kunci host yang dicatat. Beberapa siklus daya awal hanya mengenai dua VM baru sebelum sesi uji dibuat. Prototipe serial tidak disertakan sebagai alat pemeliharaan. Login SSH ROS6 memakai opsi kompatibilitas khusus proses/port lab; opsi sistem host tidak diubah.

## Batas bukti dan pemulihan

Putus/sambung dilakukan dengan mengubah satu **klien PPPoE uji** di CHR7; akun server tidak dinonaktifkan dan tidak ada perintah `/ppp active remove`. Ini membuktikan pengamatan sesi nyata serta pemisahan operator, bukan fitur penghentian/pemulihan layanan VS-023.

Rute /32 antarpeer hanya dipasang selama probe isolasi dan dihapus melalui `finally`. LAN fisik tidak dipindai/dihubungi; pembatasannya dibuktikan melalui forwarding mati dan aturan tolak tunnel dua arah. Tidak ada uji beban, MIPS, serat/OLT/ONT, boot konfigurasi baru atau peluncuran produksi. Gateway Ubuntu 12.04 tetap LAB_ONLY dan konfigurasi daemon baru belum dijadikan layanan boot. VM/disk asal dan database produksi tidak diubah.
