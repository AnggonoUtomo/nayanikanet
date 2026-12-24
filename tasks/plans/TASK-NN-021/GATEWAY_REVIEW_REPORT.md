# Laporan perbaikan gateway SSTP lab

Status: PASS_COMPONENT_ONLY
Task-ID: TASK-NN-021
Tanggal: 24 Desember 2026
Label: NUSANET-DOMAIN
Base-Commit: 90c6af1

## Hasil

Gerbang jaringan pada VM Ubuntu yang sama berhasil diganti dari SoftEther ke **Accel-PPP 1.15.0**. Rute publik `1.0.0.1/32` pada MikroTik sudah hilang. Negosiasi PPP sekarang memberikan alamat pengelola privat `10.203.21.1` dan alamat router `10.203.21.3`. Pembaca Linux yang sama berhasil menjalankan PPP_DISCOVER melalui SSTP/API-SSL sebelum dan sesudah satu boot Ubuntu, dengan identitas router cocok.

Ini hasil bagian lab, bukan penyelesaian seluruh VS-021. Router tetap LIMITED. Pengguna mengonfirmasi belum ada perangkat kedua; RouterOS 6 melalui tunnel dan isolasi dua router hidup belum dibuktikan. Penyimpanan/verifier pusat, integrasi pembacaan Laravel dan UI masih terbuka. SSTP belum ditetapkan sebagai protokol final.

## Persetujuan dan perubahan tepat

[Otorisasi lanjutan](GATEWAY_AUTHORIZATION.md) mengikuti pesan pengguna "ok, lakukan" serta izin penggunaan VM Ubuntu yang sudah ada. [Usulan kandidat](GATEWAY_CANDIDATE_PREVIEW.md) menjadi batas pelaksanaan. PLAN dan hash persetujuan awal tidak diubah.

- Sasaran tetap `DFIR-RTR2-01`, Ubuntu 12.04/kernel 3.2.0-23-generic, satu CPU/2.048 MB. Tidak ada image, kernel, compiler sistem atau dependensi aplikasi baru.
- Sumber dan alat build resmi ditempatkan di `/opt/nusanet-lab/vs021/candidate`. Sebanyak 392 berkas sumber serta 27 tautan internal Accel-PPP cocok dengan arsip resmi setelah build. Tidak menambal kode upstream atau binary SoftEther.
- Layanan aktif kini hanya memuat SSTP, autentikasi MSCHAPv2, pembatas koneksi dan pencatatan. Hanya satu akun peer lab ditetapkan. Tidak mengaktifkan PPPoE, RADIUS, PPTP, L2TP, NAT, DNS atau rute LAN/default kepada peer.
- Sertifikat/CA dan kredensial SSTP tetap sama dan disimpan privat. TLS hanya 1.2/1.3. Kredensial akun baca RouterOS tetap pada vault lokal dan dikirim ke pembaca hanya dalam memori/stdin, tanpa penyimpanan pada gateway.
- Lima aturan baru pada rantai firewall tugas membatasi antarmuka `nnstp+`: hanya API-SSL 8729 ke peer yang boleh dimulai gateway, masukan lain ditolak, serta penerusan dua arah ditolak. Aturan lama tetap ada; IPv4 forwarding tetap 0.
- Startup `/etc/init/nn-vs021-gateway.conf` kini memakai `candidate/active-start.py`. SoftEther berhenti; binary dan konfigurasi lamanya tetap tersedia untuk pemulihan. Alamat/port host dan aturan VirtualBox/Windows tidak diubah.
- Tidak ada perintah tulis RouterOS, reboot router, disable/enable klien tambahan, perubahan akun/profil PPPoE atau data aplikasi. Pergantian layanan dan satu boot VM menyebabkan dua pemulihan sambungan otomatis sisi server. Dua siklus klien yang disengaja pada pengujian profil sebelumnya tetap riwayat terpisah.

## Pengujian terarah

| Pemeriksaan | Hasil aktual |
|---|---|
| Diagnosis awal | Rute dinamis publik terkonfirmasi; sumber SoftEther yang diperiksa menetapkan alamat itu pada negosiasi PPP. Rute statis/default sebelum perubahan cocok dengan pengamatan sebelumnya. |
| Build dan sumber | Accel-PPP 1.15.0 Release berjalan pada VM aktual; 392 berkas/27 tautan sumber cocok. Hash daemon dan modul ada pada bukti. |
| TLS kandidat pada loopback | TLS 1.2 dan 1.3 berhasil dengan verifikasi CA/nama; nama salah ditolak dengan kode 62, CA tak dipercaya ditolak dengan kode 20. Tidak ada akun peer aktif selama uji ini. |
| Pembacaan sesudah pergantian | PPP_DISCOVER COMPLETED, exit 0, stderr kosong, identitas RB951Ui-2HnD/7.25.3 cocok; program pembaca Linux tetap memiliki SHA-256 `8cfbd7d059fe03da3e75c650a05f68b9e02c5ebb4e45abd70d38345a19565242`. |
| Perbandingan router | 13 syarat lulus sebelum/sesudah pergantian: rute publik hilang, rute privat aktif, rute statis/default, API-SSL, pengguna/izin, firewall, konfigurasi SSTP, profil, akun dan sesi PPP tetap sesuai. |
| Boot Ubuntu | Boot ID berubah, daemon dan hash startup tepat, forwarding mati dan API terjangkau. Tidak me-reboot MikroTik. |
| Pembacaan sesudah boot | PPP_DISCOVER kembali COMPLETED; 13 syarat router tetap lulus. Tanpa pemicu ping manual. |
| Isolasi sesudah boot | API `.3:8729` terjangkau; `.3:8291`, peer belum ditetapkan `.4:8729` dan LAN langsung `192.168.88.1:8729` ditolak. Ini bukan pengujian dua peer hidup. |

Nol akun/sesi PPPoE yang ditemukan tidak membuktikan pengujian pelanggan berisi data selesai. Bukti 26 tes utama/64 kasus Go, penolakan input dan regresi connector dipakai kembali karena sumber produknya tidak berubah. Tes PHP, browser, build aplikasi dan PDF tidak diulang.

## Kegagalan yang ditemukan dan penyelesaiannya

Ekstraksi awal melewati tautan arsip, termasuk tautan header internal yang sah. Tautan dipulihkan hanya bila tujuannya tetap dalam direktori sumber, lalu seluruh sumber dibandingkan kembali dengan arsip. Compiler GCC 4.6 bawaan tidak menyediakan atomik yang diperlukan; compiler privat Clang 16.0.6 melalui Zig 0.11.0 dengan target glibc 2.15 dipakai tanpa mengganti compiler sistem.

Driver compiler privat disesuaikan agar opsi penautan `-rdynamic` tidak diteruskan ke tahap kompilasi objek. Pustaka statis OpenSSL 3.0.9 dari paket SoftEther yang sama ditautkan dengan `-Bsymbolic` pada modul. Binary Debug berhenti SIGILL pada inisialisasi daftar; build Release lulus bantuan program, TLS, sesi PPP dan pembacaan nyata. Build masih mengeluarkan peringatan atribut `gnu_printf`; tidak diklaim bebas peringatan atau siap produksi.

Modul pendukung `connlimit` dan daftar sumber lokal dilengkapi sebelum penerapan. Percobaan uji dari laptop ditolak oleh larangan forwarding SSH; larangan tersebut dipertahankan dan uji TLS dipindahkan ke loopback VM menggunakan API OpenSSL standar. Percobaan CA keempat sempat ditutup pembatas laju sebelum handshake; hanya kasus itu yang diulang setelah jeda, dengan pembatas tetap aktif. Hasil awal dan hasil akhir disimpan terpisah, tanpa menganggap kegagalan sebelum handshake sebagai keberhasilan penolakan CA.

## Cadangan, pemeliharaan dan batas

Sebelum pergantian, konfigurasi SoftEther, skrip startup lama, pekerjaan startup dan aturan firewall dicadangkan pada `candidate/private/before-switch`; ukuran/hash ada pada bukti. Tidak menguji pemulihan cadangan penuh. Kata sandi, kunci privat, konfigurasi mentah dan binary berada di penyimpanan privat, bukan repositori.

Gunakan [catatan pemeliharaan gateway](../../../docs/network/SSTP_LAB_GATEWAY.md). **Jangan menjalankan ulang `configure-gateway.py start` atau helper penyiapan SoftEther lama pada keadaan aktif ini**: perintah tersebut milik rancangan sebelumnya dan dapat mengganti aturan tugas. Pemulihan harus terarah, memakai cadangan dan identitas proses yang tepat.

Ubuntu lama serta build khusus ini tetap lingkungan lab. Belum ada bukti penerapan pada server produksi, dua peer hidup, RouterOS 6, pengelolaan gateway dari aplikasi atau dukungan final protokol. Tidak ada perubahan status dukungan router atau kenaikan jumlah VS selesai.

## Bukti dan kelanjutan

[Daftar bukti](evidence/gateway-review/README.md) memisahkan diagnosis, percobaan awal, build, pergantian, boot, pembacaan dan isolasi. Pemeriksaan sumber/PLAN serta dokumen dilakukan kembali hanya pada bagian yang berubah; laporan keseluruhan tetap IN_PROGRESS dan check-report tetap menolak penutupan VS.

Sumber startup dan probe TLS yang telah dieksekusi disimpan pada `agent/scripts/lab`, dengan hash pada `repository-sources.json`. Bita startup sama dengan sumber yang lulus boot; tidak ada perubahan kode setelah bukti runtime tersebut sehingga boot tidak diulang hanya untuk menyalin sumber ke repositori.

Lanjutkan penyiapan/verifier pusat dan integrasi sesuai dependensi PLAN, memakai hasil gateway ini tanpa mengarang penerimaan ROS6/dua peer. Pengujian perangkat yang belum tersedia tetap terbuka. Kemajuan **21/25**; tidak membuka VS-022 dan tidak ada otorisasi push baru.
