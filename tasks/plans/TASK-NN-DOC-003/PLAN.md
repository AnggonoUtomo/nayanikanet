# Rencana - Panduan konfigurasi MikroTik sampai modem pelanggan

Status: APPROVED
Task-ID: TASK-NN-DOC-003
VS: VS-020
Base-Commit: 3a100b4
Label: NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Memenuhi permintaan langsung pengguna: setelah push, buat satu panduan khusus berbentuk PDF untuk konfigurasi MikroTik hingga modem pelanggan. Topologi yang dikonfirmasi pengguna adalah modem ISP dengan DHCP menuju MikroTik, lalu OLT dan ONT pelanggan berbagai merek. Ini pekerjaan dokumentasi pendamping VS-020, bukan fitur pengelolaan OLT/ONT atau implementasi VS berikutnya.

## Dependensi <!-- Dependencies -->

Push main sampai 3a100b4 telah berhasil dan referensi remote terverifikasi sebelum tugas ini. Acuan: AGENTS, indeks cetak biru, laporan VS-019/020, panduan jaringan yang ada, dokumentasi resmi MikroTik dan contoh manual resmi produsen ONT/OLT. Merek/tipe OLT, jenis PON dan VLAN sebenarnya belum diketahui; VLAN 100 serta alamat jaringan diberi label contoh, tanpa menebak CLI produsen. Riwayat RouterOS bukan pemeriksaan perangkat baru.

## Perubahan terencana <!-- Planned Changes -->

1. Satu naskah HTML berbahasa Indonesia sederhana dengan ilustrasi topologi, peta port, tabel VLAN, petunjuk Winbox, PPPoE, NAT, firewall, ONT mode router/bridge, Wi-Fi, pemeriksaan, pemecahan masalah dan lembar kerja tanpa rahasia.
2. Satu PDF terpisah dan skrip pembuat/pemeriksa memakai Chrome dan renderer PDF Windows yang sudah terpasang; tanpa dependensi baru. Panduan utama aplikasi dan tujuh PDF lamanya tidak diubah.
3. Catat sumber resmi, batas contoh/konfigurasi aktual, batas router LIMITED dan pengujian PPPoE yang ditunda. Perbarui indeks, status, laporan dan serah terima. Commit lokal setelah pemeriksaan; push sebelumnya tidak dianggap otorisasi push hasil baru.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Periksa seluruh halaman dapat dibuka, jumlah halaman sesuai naskah, tidak kosong, nomor/daftar isi cocok dan tidak ada isi terpotong. Render semua halaman serta tinjau lembar kontak dan halaman rinci. Verifikasi hash naskah/PDF, sumber/tautan lokal, tidak ada kredensial dan diff hanya dokumentasi/peralatan publikasi. Jalankan check-plan, check-report dan validate-blueprint. Tes aplikasi/perangkat tidak diulang karena tidak ada perubahan perilaku atau perangkat.

## Risiko dan pemulihan <!-- Risks -->

Hindari menganggap VLAN/IP contoh sebagai kondisi nyata, mencampur DHCP ISP dengan PPPoE pelanggan, memutus jalur administrasi saat memisahkan port OLT, salah daya PoE atau melewati pembatasan bandwidth lewat FastTrack. Instruksi penerapan bersifat manual dan memerlukan pencocokan konfigurasi aktual serta cadangan; tidak menjalankan perintah perangkat. Tidak ada reset, upgrade, migrasi, perubahan data/izin, dependensi atau perubahan sumber nusacore. Pemulihan cukup membatalkan artefak dokumentasi. Tidak mengubah status dukungan atau mengklaim pengujian pelanggan nyata sudah lulus.
