# Laporan lab Ubuntu untuk gerbang tunnel

## Keadaan terbaru setelah perbaikan gateway

24 Desember 2026: perbaikan gateway Ubuntu lulus. Accel-PPP 1.15.0 menggantikan SoftEther pada VM yang sama; rute publik `1.0.0.1/32` hilang dan pengelola PPP kini `10.203.21.1`. TLS 1.2/1.3 serta penolakan CA/nama salah, pembacaan RouterOS 7, 13 perbandingan router, satu boot Ubuntu dan isolasi tujuan lulus. Tidak ada image baru, perintah tulis/reboot MikroTik atau perubahan data aplikasi. Lihat [laporan perbaikan](GATEWAY_REVIEW_REPORT.md). Isi sebelumnya pada dokumen ini merekam tahap SoftEther sebelum pergantian; jangan menjalankan startup lamanya pada keadaan sekarang.

Bagian berikut adalah riwayat sebelum perbaikan gateway ini.

Status: PASS
Task-ID: TASK-NN-021
Tanggal: 24 Desember 2026

Catatan perkembangan berikutnya: laporan ini merekam penyiapan gateway sebelum router diterapkan. [Laporan perangkat terbaru](ROUTER_LAB_REPORT.md) dan [laporan profil khusus](ROUTER_LAB_PROFILE_REPORT.md) kini membuktikan pembacaan RouterOS 7 melalui tunnel, satu sambung ulang manual serta satu memakai pemicu awal otomatis. Penerimaan seluruh VS tetap terbuka. Hasil historis pada laporan ini tidak ditulis ulang menjadi pengujian perangkat.

## Hasil yang sudah dibuktikan

Penyiapan gateway Ubuntu selesai pada tingkat komponen lab. Status PASS pada dokumen ini **bukan penutupan VS-021** atau bukti kompatibilitas tunnel RouterOS.

Gateway adalah gerbang penghubung jaringan. SSTP membentuk jalur privat terenkripsi melalui TLS, yaitu pengamanan koneksi dan pemeriksaan sertifikat. SSH menyediakan akses terminal jarak jauh dengan kunci pengelola.

Pengguna meminta fokus ke Ubuntu. VM yang dipakai adalah **DFIR-RTR2-01**, UUID `52eddbe9-81a1-4f84-9171-b33edc51f25c`, Ubuntu 12.04/kernel `3.2.0-23-generic`, RAM 2.048 MB dan satu CPU. Windows tidak dilanjutkan. Tidak memasang image baru, mengubah MikroTik fisik, dependensi aplikasi, atau data penagihan.

SoftEther 4.44 build 9807 berhasil dibangun dan dijalankan. Pengelolaan SSH memakai kunci publik, kata sandi SSH dinonaktifkan, dan identitas host dicocokkan dengan konsol VM. Paket SSH diperoleh dari arsip resmi Ubuntu dengan verifikasi tanda tangan APT tetap aktif. Kendala DNS diatasi dengan pemetaan arsip sementara yang kemudian dihapus; DNS komputer utama tidak diubah.

Uji dari host ke `127.0.0.1:24443` membuktikan sertifikat CA, nama `nn-gateway.lab.test`, dan sidik sertifikat sesuai. TLS 1.3 digunakan, endpoint SSTP menjawab HTTP 200, nama salah dan CA tidak dipercaya ditolak. Ini **bukti endpoint**, belum login PPP/SSTP dari RouterOS.

Program pembaca Linux dengan hash build yang sudah tercatat berhasil dijalankan di kernel VM: masukan tidak sah menghasilkan `INVALID_REQUEST`, exit 2, stderr kosong. Pengujian ini tidak menghubungi router. Tes Go 26 tes utama/64 kasus sebelumnya dipakai kembali karena sumber tidak berubah.

## Batas jaringan lab

| Bagian | Pengaturan |
|---|---|
| Antarmuka luar VM | NAT VirtualBox; `10.0.2.15/24` |
| SSH dari host | `127.0.0.1:22221` ke guest port 22 |
| SSTP dari host | `127.0.0.1:24443` ke guest port 443 |
| Hub privat | `NN_LAB001`, satu calon peer `lab-router7` |
| TAP Ubuntu | `tap_nn001`, `10.203.21.1/29` |
| DHCP virtual | `10.203.21.2`, membagikan hanya `10.203.21.3` |
| Rute/DNS untuk peer | Tanpa default gateway, DNS atau rute tambahan dari DHCP |
| NAT dan penerusan | NAT virtual mati; kernel `ip_forward=0`; penerusan lewat TAP ditolak |
| Akses pembaca | Hanya tujuan peer `10.203.21.3:8729` dari TAP |
| Jalur LAN pelanggan | Tidak dibuat bridge ke eth0/LAN |

Aturan dipasang pada chain khusus `NN_VS021_IN`, `NN_VS021_OUT`, `NN_VS021_FWD`. Pengaturan ini baru dibaca ulang pada gateway; uji negatif dari peer RouterOS dan lintas operator belum dilakukan. Semua penerusan port masih terikat loopback host, sehingga router fisik belum dapat menyambung ke endpoint ini.

## Temuan yang diperbaiki dan keterbatasan

- Dua CPU pada guest lama sempat memicu soft lockup; satu CPU dipakai. Hyper-V dan keamanan host tidak diubah.
- CLI asli memerlukan terminal privat. Skrip tidak mengirim kata sandi sebagai argumen proses; hasil menyamarkan rahasia. SIGHUP diabaikan pada pengendali agar penutupan terminal anak tidak menghentikan tahap induk. Antarsesi diberi jeda setelah ditemukan penolakan protokol saat banyak koneksi beruntun.
- Perintah VPN Azure dijawab `Unsupported` pada platform ini; hasil itu tidak dianggap lulus. Layanan tidak dipakai dan koneksi keluar root dibatasi firewall.
- Boot pertama menemukan hub/TAP belum kembali. Langkah `Flush` ditambahkan untuk menyimpan perubahan ke disk, serta penantian TAP pada layanan awal. Boot ulang sesudah perbaikan lulus: TAP `10.203.21.1/29`, firewall dan `ip_forward=0` kembali otomatis, lalu seluruh pengaturan layanan/hub dibaca ulang. Uji TLS/SSTP sesudah boot juga lulus. [Bukti boot](evidence/lab/boot-verification.json) menyertakan log Upstart yang masih memuat kegagalan lama, diikuti keberhasilan terbaru; jangan menafsirkan baris lama sebagai hasil boot final.
- Ubuntu ini dipakai sebagai lab yang disediakan pengguna; hasil ini bukan penetapan server produksi atau kompatibilitas RouterOS 6/7.

## Operasional dan pemulihan

Program pengendali VM berada di `/opt/nusanet-lab/vs021/configure-gateway.py`; mode `start` mengaktifkan firewall, layanan dan TAP yang sudah disiapkan. Layanan awal memakai `/etc/init/nn-vs021-gateway.conf`. Konfigurasi dan kunci privat tetap pada VM dengan akses root. Jangan menyalin `vpn_server.config`, `gateway-secrets.json`, kunci SSH atau private key CA/server ke Git, screenshot atau log.

Sambungan pengelola menggunakan kunci host yang telah dicocokkan; lokasi kunci host/klien privat pada host adalah `storage/app/private/secure-tunnel/TASK-NN-021/lab`. Skrip bantu sesi berada di `storage/framework/testing/secure-tunnel-lab`. Untuk penghentian normal gunakan `vpnserver stop` pada folder program; jangan menghentikan proses secara paksa. Jangan menjalankan ulang penyiapan penuh untuk sekadar menyalakan gateway.

Snapshot awal dan snapshot pemulihan tercatat pada [otorisasi lab](LAB_AUTHORIZATION.md). Pemulihan snapshot belum diuji. Sebelum perubahan perangkat berikutnya, buat cadangan baru serta simpan konfigurasi gateway secara privat; jangan mengembalikan seluruh snapshot tanpa menilai pekerjaan lab lain.

## Kelanjutan dan penerimaan

Ringkasan, hasil CLI yang sudah disamarkan, bukti boot, TLS dan pembaca Linux tersedia di [daftar bukti lab](evidence/lab/README.md). Boot final memiliki identitas `161bdf29-ccb9-4703-947f-1414022a28aa`; pemeriksaan dilakukan saat uptime sekitar 37 detik. Kunci host SSH yang sama berhasil dipakai setelah reboot.

VS-021 tetap **IN_PROGRESS**, kemajuan 21/25. Belum ada tunnel RouterOS, pembacaan API-SSL melalui peer, uji sambungan ulang/lintas peer, integrasi Laravel/verifier/UI, atau penerimaan alur aplikasi. Target RouterOS 6 terpisah belum tersedia. Penundaan sesi VS-019 tidak menggantikan syarat ini.

Pembaruan berikutnya: [penerapan router lab](ROUTER_LAB_REPORT.md) sudah disetujui pengguna. Firewall host dan penerusan VirtualBox khusus router selesai dipasang; endpoint fisik kini disiapkan di `192.168.88.254:24443` dengan sumber dibatasi `192.168.88.1`, sementara SSH tetap loopback. Tabel batas jaringan di atas mencatat keadaan saat penerimaan komponen Ubuntu, sebelum penerapan host ini. MikroTik belum diubah karena akses admin belum tersedia; jangan meminta ulang persetujuan yang sama. Tidak ada push baru.

## Acuan resmi

- [Mode proses SoftEther](https://www.softether.org/4-docs/1-manual/3/3.2).
- [Perintah administrasi dan Flush](https://www.softether.org/4-docs/1-manual/6/6.3).
- [NAT dan DHCP virtual yang terpisah](https://www.softether.org/4-docs/1-manual/3/3.7).
- [Jaringan NAT dan penerusan port VirtualBox](https://docs.oracle.com/en/virtualization/virtualbox/7.2/user/networkingdetails.html).
