# Usulan perbaikan gateway SSTP pada Ubuntu yang sama

Status: APPROVED
Task-ID: TASK-NN-021
Tanggal: 24 Desember 2026
Label: NUSANET-DOMAIN

## Dasar dan tujuan

Pengguna meminta kelanjutan VS-021, kemudian menyetujui urutan perbaikan gateway, pengujian yang belum terbukti dan integrasi aplikasi melalui pesan "ok, lakukan". Otorisasi penggunaan serta pemasangan perangkat lunak pada VM Ubuntu yang sudah ada tetap mengacu pada [catatan lab](LAB_AUTHORIZATION.md). Tidak memasang image baru atau mengubah PLAN yang dibekukan.

Pembacaan terbaru menemukan rute dinamis `1.0.0.1/32` melalui `nn-vs021-lab`. Sumber SoftEther menetapkan alamat tersebut langsung pada negosiasi PPP. Gateway dan router masih mempunyai rute pengelolaan privat yang terpisah. Mengubah DHCP saja tidak mengubah konstanta PPP tersebut. [Laporan resmi masalah](https://github.com/SoftEtherVPN/SoftEtherVPN/issues/114) dan [perubahan pada cabang pengembangan](https://github.com/SoftEtherVPN/SoftEtherVPN/pull/524) tidak membuktikan paket Stable yang terpasang sudah diperbaiki.

Kandidat pengganti adalah Accel-PPP 1.15.0, dengan alamat PPP pengelola yang dapat ditentukan melalui konfigurasi. Rujukan: [rilis resmi](https://github.com/accel-ppp/accel-ppp/releases/tag/1.15.0), [konfigurasi resmi](https://github.com/accel-ppp/accel-ppp/blob/1.15.0/accel-pppd/accel-ppp.conf), dan [pengaturan alamat](https://docs.accel-ppp.org/configuration/ip-pool.html). Kandidat belum dianggap kompatibel sampai build dan pengujian aktual lulus.

## Sasaran dan batas penerapan

- Hanya VM Ubuntu `DFIR-RTR2-01`, satu CPU/2.048 MB, akses SSH berkunci dan kunci host yang sudah dipercaya pada loopback 22221.
- Penyiapan kandidat di direktori terpisah `/opt/nusanet-lab/vs021/candidate`; tanpa penggantian pustaka sistem, kernel, dependensi aplikasi atau image VM.
- Gunakan sumber resmi, periksa SHA-256 saat pemindahan dan periksa isi arsip sebelum ekstraksi. Jangan membuat fork protokol atau menambal binary SoftEther.
- Build percobaan berjalan satu pekerjaan pada satu waktu. SoftEther tetap aktif selama penyiapan. Uji awal hanya listener loopback; belum menerima router atau mengubah firewall aktif.
- Sertifikat/CA dan identitas peer lab dipertahankan secara privat. TLS minimum 1.2, autentikasi melalui implementasi pustaka yang sudah ada; tidak melonggarkan verifikasi sertifikat router.

## Syarat sebelum pergantian layanan aktif

1. Kandidat dapat dibangun dan dijalankan pada Ubuntu aktual. Keterbatasan toolchain lama dicatat sesuai hasil, bukan diatasi dengan perubahan sistem di luar batas di atas.
2. Konfigurasi hanya memuat SSTP dan autentikasi akun lab. Jangan mengaktifkan PPPoE, PPTP, L2TP, RADIUS, NAT, akses LAN, DNS atau rute default bagi peer.
3. Alamat pengelola PPP `10.203.21.1`, peer tunggal `10.203.21.3`, API-SSL hanya 8729 dari pengelola. Filter penerusan tetap menolak akses antarsisi.
4. Cadangan privat konfigurasi, identitas layanan dan aturan awal tersedia; rencana pemulihan hanya mengembalikan layanan/aturan milik tugas.
5. Uji TLS pada listener loopback lulus dengan sertifikat lama, serta protokol yang dilarang ditolak. Setelah itu, pergantian port aktif dan penyesuaian aturan antarmuka harus memakai daftar perubahan tepat, penjagaan identitas dan pembacaan ulang.

## Penerimaan dan pemulihan

Sesudah pergantian yang memenuhi syarat, baca ulang rute router dan gateway, identitas peer, API-SSL serta profil/objek lama. Rute publik `1.0.0.1/32` tidak boleh tersisa akibat tunnel. Gunakan pengujian ulang hanya untuk jalur yang berubah; bukti Go dan aplikasi yang tidak terdampak tetap berlaku.

Jika build atau TLS gagal, hentikan kandidat saja dan pertahankan SoftEther. Jika pergantian aktif gagal, baca ulang keadaan sebelum pemulihan, lalu kembalikan konfigurasi/aturan layanan tugas yang dicadangkan. Jangan reset router, menurunkan versinya, mengubah akun/profil PPPoE, memperluas izin akun baca atau memulihkan cadangan penuh.

Target RouterOS 6 terpisah dan dua peer hidup tetap belum tersedia. Keberhasilan kandidat tidak otomatis menyelesaikan pengujian tersebut, menetapkan protokol final atau menutup VS-021. Tidak ada otorisasi push baru.

## Hasil penerapan

Kandidat sudah diterapkan sesuai [otorisasi lanjutan](GATEWAY_AUTHORIZATION.md). [Laporan komponen](GATEWAY_REVIEW_REPORT.md) mencatat TLS, penghilangan rute publik, pembacaan nyata, isolasi dan pemulihan boot lulus. Tidak ada image baru, perubahan compiler sistem atau perintah tulis RouterOS. Batas ROS6/dua peer dan penerimaan keseluruhan tetap berlaku.
