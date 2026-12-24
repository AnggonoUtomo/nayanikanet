# Otorisasi dan lingkungan lab VirtualBox

Tanggal: 24 Desember 2026
Task-ID: TASK-NN-021
Status: IN_PROGRESS

## Keputusan pengguna

Pengguna menyediakan VirtualBox beserta VM Windows dan Linux yang sudah ada untuk lab, mengizinkan penggunaannya, dan secara tegas meminta **tidak memasang image sistem operasi baru**. Pengguna kemudian memberikan akses masuk akun lab. Nilai kredensial tidak dicatat dalam dokumentasi atau bukti.

Otorisasi ini melengkapi APPROVAL yang sudah ada. Tidak perlu meminta persetujuan ulang untuk menggunakan VM tersebut atau memasang perangkat lunak gateway di dalam lab yang diizinkan. Tidak ada izin membeli VPS/lisensi, mengganti image, mengubah dependensi aplikasi, melakukan push, atau memperluas fitur. PLAN tetap dibekukan dengan hash semula.

Instruksi terbaru pengguna: **"fokus ke ubuntu saja bro"**. Pemeriksaan Windows dihentikan dan VM Windows disimpan. Percobaan penggantian kata sandi sebelumnya ditolak sistem; tidak ada perubahan kata sandi yang berhasil. Jangan melanjutkannya atau menunggu jawaban pertanyaan akun Windows lama.

Perubahan pada MikroTik fisik tetap mengikuti PLAN: identitas target, cadangan, daftar perubahan dan otorisasi penerapan khusus harus jelas. Penggunaan VM tidak otomatis mengizinkan reset, upgrade/downgrade atau penulisan akun PPP pada router fisik.

## Inventaris awal

| VM | Sistem yang teramati | Keadaan awal | Keterangan |
|---|---|---|---|
| DFIR-RTR2-01 | Ubuntu 12.04 LTS pada layar masuk | Mati | Kandidat host gateway; identitas VM `52eddbe9-81a1-4f84-9171-b33edc51f25c`. |
| WS-RTR2-01 | Windows 11 menurut konfigurasi VirtualBox | Mati | Akun pada layar masuk meminta penggantian kata sandi kedaluwarsa; belum diubah. |
| POS-QA-WS-RTR2-01-20261130T202448 | Windows 11 menurut konfigurasi VirtualBox | Mati | Tidak digunakan; seluruh adapter jaringannya nonaktif. |

VirtualBox versi `7.2.14r174565`. Host mempunyai RAM sekitar 8 GB. Ubuntu awalnya dialokasikan 5.303 MB/empat CPU; sesudah penghentian normal, alokasi dikurangi menjadi **2.048 MB/dua CPU** agar host tetap responsif. Hindari menjalankan kedua VM besar bersamaan.

## Cadangan dan batas jaringan

Snapshot Ubuntu **NN-VS021-before-lab-20261223**, UUID `ca2ec0f6-6ae9-46d8-882d-67d8eba7e959`, dibuat sebelum perubahan. Snapshot adalah cadangan keadaan awal; pemulihannya belum diuji.

Saat menjalankan kandidat gateway, kernel Ubuntu mencatat `soft lockup - CPU#1 stuck` pada proses vpncmd. Log VirtualBox menunjukkan mode NEM/Hyper-V. Ini temuan lingkungan, bukan bukti kompatibilitas tunnel. Snapshot kedua **NN-VS021-before-recovery-20261223**, UUID `3af29478-4e90-4882-8687-695dc33624bf`, menyimpan keadaan penuh sebelum pemulihan. Setelah ACPI tidak memulihkan respons, hanya VM Ubuntu dimatikan dan dijalankan ulang dengan **satu CPU**, tetap RAM 2.048 MB. Tidak mengubah Hyper-V atau fitur keamanan host.

Adapter pertama Ubuntu semula terhubung ke `VirtualBox Host-Only Ethernet Adapter #3`; alamat host `192.168.56.20/24`. Ada adapter host lain pada subnet yang sama. Untuk lab, adapter VM dialihkan ke **NAT**, guest `10.0.2.15/24`. Penerusan SSH `127.0.0.1:22221` dan SSTP `127.0.0.1:24443` hanya loopback host; tidak membuka Wi-Fi/LAN. Belum ditambahkan bridge ke LAN, penerusan ke pelanggan atau rute default melalui tunnel. Folder bersama lama `RTR2` tidak dipakai sebagai sumber data proyek.

Ubuntu 12.04/kernel 3.2.0-23-generic/x86_64, Python 2.7.3, SoftEther 4.44 build 9807 serta OpenSSH 5.9 teramati. [Laporan lab](LAB_REPORT.md) mencatat uji endpoint dan batasnya. SSTP masih kandidat, belum keputusan protokol final. Login VM atau snapshot bukan bukti tunnel berfungsi. Target RouterOS 6 terpisah belum tersedia; tidak memasang image CHR baru dan tidak menurunkan versi router untuk mengisi matriks.

## Bukti dan kelanjutan

Lanjutkan butir 2 pada [TODO](TODO.md): periksa host, pilih dan siapkan gateway, lalu catat konfigurasi serta hasil aktual. VS-021 tetap IN_PROGRESS sampai integrasi aplikasi dan penerimaan lab yang disyaratkan selesai. Hasil komponen Go yang sumbernya tidak berubah tetap dipakai kembali.
