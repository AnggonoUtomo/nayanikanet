# Meninjau dan menjalankan ulang lab virtual

Lab ini sudah disiapkan pada komputer pengguna. Skrip pengujian mengacu pada nama, IP, port dan kunci host khusus lab; tidak menjadi pemasang umum untuk VPS. Gunakan PowerShell dari root workspace dan jangan menjalankan seluruh skrip penyiapan lama secara berurutan.

| VM | Peran | RAM | Pengelolaan dari host |
|---|---|---|---|
| NN-LAB004-ROS6 | CHR 6.49.24, server akun 6 dan klien akun 7 | 512 MB | SSH 127.0.0.1:22236 |
| NN-LAB004-ROS7 | CHR 7.25.3, server akun 7 dan klien akun 6 | 512 MB | SSH 127.0.0.1:22237 |
| NN-LAB004-GATEWAY | Salinan Ubuntu, dua SSTP dan pembaca API-SSL | 768 MB | SSH 127.0.0.1:22224 |

Semua VM memakai satu CPU. Disk, kunci, sertifikat dan kredensial berada dalam `storage/app/private/virtual-router-lab/TASK-NN-LAB-004`, tidak masuk Git. Gateway meminjam kunci SSH privat lab lama; kunci host salinan dicatat pada `gateway-known-hosts`. Jangan menampilkan isi berkas kredensial atau menjalankan `askpass.exe` secara langsung, karena keluarannya ditujukan hanya untuk saluran privat OpenSSH.

## Susunan jaringan

```mermaid
flowchart LR
  APP[Laravel pada host] -->|SSH loopback 22224| GW[Gateway Ubuntu salinan]
  GW -->|SSTP / API-SSL terverifikasi| R6[CHR6 - 10.203.24.6]
  GW -->|SSTP / API-SSL terverifikasi| R7[CHR7 - 10.203.24.7]
  R6 -->|Klien PPPoE - jaringan internal B| R7
  R7 -->|Klien PPPoE - jaringan internal A| R6
```

Garis PPPoE menghubungkan antarmuka virtual terpisah, bukan mengizinkan API antarpeer tunnel. CHR6 melayani `lab004-customer-6`, alamat pelanggan `10.226.6.2`; CHR7 melayani akun 7 pada `10.226.7.2`. Akun/sandi uji tersimpan privat. Keduanya tidak menerima default route/DNS dari PPPoE. Ether1 memakai NAT VirtualBox; tidak ada bridge LAN. Port SSTP host 443 khusus CHR6 dan 25443 untuk CHR7 hanya mendengarkan loopback; server di guest memakai 443.

Gateway memberi alamat lokal `10.203.24.1`, menolak penerusan seluruh trafik tunnel, dan hanya mengizinkan pembaca lokal menuju dua IP/port 8729 yang tepat. Sumber API pada CHR dibatasi `.1/32`, sertifikat wajib diverifikasi, akun API hanya `read,api`. Dua operator/profil/peer mempunyai pengikatan tersendiri.

## Pemeriksaan yang aman

Periksa dahulu ketiga VM baru hidup. VM asal `DFIR-RTR2-01` tetap mati. Perintah berikut membaca keadaan lab, tanpa mengubah akun/profil/router fisik:

```powershell
python agent/scripts/lab/virtual-router-lab.py check-tunnels
python agent/scripts/lab/virtual-router-lab.py live-summary
python agent/scripts/lab/virtual-router-lab.py reader-live
```

Hasil ringkas ditulis ulang pada folder bukti tugas. `reader-live` memakai kebijakan privat yang sudah tersedia. Data operator sementara penerimaan telah dibatalkan sehingga tidak muncul sebagai operator produksi pada web.

Jika perlu memverifikasi ulang kode yang berubah, `app-test` membuat operator/profil/router pada **nayanikanet_testing**, menjalankan verifikasi dan pembacaan nyata, menguji penolakan lintas operator, lalu memutus/menyambung **klien uji CHR7** untuk melihat sesi di server CHR6. Transaksi testing dibatalkan pada akhir proses. Ini memerlukan database testing dengan migrasi proyek yang sudah tersedia; tidak menjalankan migrasi/reset otomatis.

```powershell
python agent/scripts/lab/virtual-router-lab.py app-test
```

`virtual-router-proof.py negative-reader` menguji 12 penolakan pada target hidup. `isolation` memasang dua rute /32 sementara, menangkap header ICMP/TCP SYN tanpa muatan, lalu membersihkan rute. `destinations` menguji port 8291 dan membaca default route. Jangan menjalankan dua pengujian mutasi sesi/rute bersamaan. Pembanding `snapshot` menolak menimpa bukti awal; `compare` membandingkan lima proyeksi konfigurasi per CHR tanpa membaca sandi.

Skrip gateway merupakan catatan pemasangan sekali pada salinan baru; direktori yang sudah ada ditolak. Jangan menjalankannya pada VM asal. Aksi unduh/buat VM/sertifikat pada helper utama hanya bagian penyiapan awal; bukan urutan pemasangan lengkap dan tidak perlu diulang pada lab yang sudah aktif. Berkas `.rsc` penyiapan awal yang berisi rahasia tetap privat, disalin melalui SFTP dan telah dihapus dari CHR setelah dipakai.

## Berhenti dan melanjutkan

Ketiga VM baru dibiarkan hidup setelah pengujian agar dapat ditinjau. Tutup sesi konsol setelah melihat hasil. Untuk menghemat RAM, gunakan menu **System → Shutdown** pada kedua CHR dan `shutdown -h now` pada gateway salinan melalui sesi lab yang benar. Jangan memilih VM asal atau MikroTik fisik.

Konfigurasi daemon lab baru **belum diaktifkan saat boot Ubuntu**. Jika gateway salinan direboot, jangan menganggap layanan yang menyala otomatis sudah benar: layanan salinan lama harus dihentikan dengan pemeriksaan identitas proses, lalu konfigurasi `/opt/nusanet-lab/lab004/gateway.conf` dijalankan kembali. Pemeriksaan sesudah boot merupakan pekerjaan terpisah; jangan memakai lab ini sebagai gateway produksi. Sertifikat uji hanya berlaku 14 hari sejak dibuat pada 26 Desember 2026 dan perlu diganti bila kedaluwarsa.

## Sumber resmi

Image dan checksum berasal dari domain resmi MikroTik, dengan URL/hash pada [bukti unduhan](evidence/downloads.json). Acuan penyiapan: [CHR pada VirtualBox](https://manual.mikrotik.com/docs/getting-started/installation-and-upgrade/install/chr-installation/virtualbox/), [lisensi CHR](https://manual.mikrotik.com/docs/getting-started/routeros-licensing/chr/chr-licensing/) dan [PPPoE](https://manual.mikrotik.com/docs/virtual-private-networks/pppoe/). Lisensi gratis cukup untuk pengujian fungsi ini; tidak menjadi hasil pengujian kapasitas internet pelanggan.
