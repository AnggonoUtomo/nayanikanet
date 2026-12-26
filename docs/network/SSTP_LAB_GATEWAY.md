# Pemeliharaan gateway SSTP lab Ubuntu

**Pembaruan 26 Desember 2026:** dokumen ini merawat **lab asal** `DFIR-RTR2-01`, bukan gateway salinan `NN-LAB004-GATEWAY`. Lab asal terakhir dicatat dengan satu peer, sedangkan [lab virtual terbaru](../../tasks/plans/TASK-NN-LAB-004/REPORT.md) memakai satu salinan gateway dengan dua SSTP/dua CHR dan lulus pembacaan Laravel. Port SSH, alamat, konfigurasi serta status boot keduanya berbeda. VM asal tetap dipertahankan; jangan menghidupkan/mengubahnya dengan perintah salinan.

Jumlah satu/dua peer di lab **bukan batas jumlah server gateway** aplikasi. Pendaftaran beberapa server dan kapasitas per layanan dijelaskan pada [panduan pengelolaan gateway](GATEWAY_MANAGEMENT.md). Keterangan IN_PROGRESS/penundaan di akhir dokumen ini adalah riwayat 24 Desember, bukan status aplikasi terkini. VS-021 kini COMPLETE/ACCEPTED_WITH_EXCEPTION, router LIMITED dan Ubuntu tetap LAB_ONLY.

Dokumen ini khusus VM lab `DFIR-RTR2-01`, bukan petunjuk pemasangan produksi. Gateway adalah gerbang jaringan yang menerima sambungan keluar dari router. Peer adalah ujung sambungan tunnel. Keadaan terakhir diverifikasi 24 Desember 2026 melalui [laporan perbaikan](../../tasks/plans/TASK-NN-021/GATEWAY_REVIEW_REPORT.md).

## Konfigurasi yang sedang dipakai

| Bagian | Nilai |
|---|---|
| VM | Ubuntu 12.04, kernel 3.2.0-23-generic, satu CPU/2.048 MB; image lama tetap dipakai. |
| Layanan | Accel-PPP 1.15.0 Release pada `/opt/nusanet-lab/vs021/candidate/runtime`. |
| Alamat masuk router | `192.168.88.254:24443`, diteruskan VirtualBox ke port 443 VM. |
| Pengelolaan VM | SSH berkunci pada `127.0.0.1:22221`, kunci host dipastikan cocok. Forwarding SSH tetap dilarang. |
| Alamat PPP | Pengelola `10.203.21.1`, satu peer router `10.203.21.3`, antarmuka gateway `nnstp0`. |
| Akses router | API-SSL 8729; akun baca tetap read,api, tanpa hak tulis. |
| Startup | `/etc/init/nn-vs021-gateway.conf` menjalankan `candidate/active-start.py`. |
| Rahasia | Hanya direktori privat VM dan vault lokal. Jangan menampilkan isi `active.conf`, `trial.conf`, `chap-secrets` atau berkas kunci. |

SoftEther sudah berhenti. Berkasnya tetap ada untuk pemulihan. Rute publik `1.0.0.1/32` yang berasal dari negosiasi lama sudah tidak ada; route ke pengelola sekarang memakai alamat privat. Profil SSTP, sertifikat, firewall dan akun pada MikroTik tidak diubah pada perbaikan ini.

## Pemeriksaan aman

Masuk ke VM yang benar, kemudian gunakan perintah baca berikut:

```sh
hostname
ip -4 address show dev nnstp0
ip -4 route show
cat /proc/sys/net/ipv4/ip_forward
sudo iptables -S NN_VS021_IN
sudo iptables -S NN_VS021_OUT
sudo iptables -S NN_VS021_FWD
```

Alamat pada `nnstp0` harus menunjukkan pengelola `.1` dan peer `.3`; forwarding harus `0`. Hanya API-SSL ke peer yang boleh dimulai dari gateway. Port lain, akses LAN dan penerusan antarjaringan ditolak. Koneksi putus berarti hasil belum diketahui; jangan menganggap pelanggan terputus atau mengubah tagihan karena pemeriksaan gagal.

Startup otomatis sudah lulus satu boot Ubuntu. Skrip aktif memeriksa proses dan memasang aturan tugas secara idempoten, yaitu tidak menggandakan aturan ketika dijalankan kembali. Jangan menjalankan skrip pemasangan lama atau memulai SoftEther bersamaan dengan layanan baru.

Sumber yang sama persis tersedia di [skrip startup lab](../../agent/scripts/lab/secure-tunnel-start.py); hash-nya cocok dengan skrip yang lulus boot. [Probe TLS](../../agent/scripts/lab/secure-tunnel-tls-probe.c) adalah program pemeriksaan kandidat pada loopback 24445 dengan API OpenSSL standar, bukan layanan jaringan atau implementasi kriptografi sendiri. Sumber ini untuk peninjauan/pemeliharaan lab; jangan menjalankannya pada host lain atau menganggap probe kandidat masih mendengarkan setelah pergantian layanan.

## Pemulihan terarah

Cadangan sebelum pergantian ada pada `/opt/nusanet-lab/vs021/candidate/private/before-switch`. Cadangan berisi konfigurasi dan startup lama; binary SoftEther aslinya tidak diubah. Periksa nama VM, hash cadangan dan keadaan saat ini sebelum memulihkan.

Jika memang perlu kembali ke SoftEther, hentikan hanya proses Accel-PPP yang cocok dengan binary, konfigurasi dan PID milik tugas. Kembalikan pekerjaan startup serta konfigurasi SoftEther dari cadangan. Hapus hanya lima aturan tambahan untuk `nnstp+`, pertahankan seluruh aturan lama, lalu jalankan startup lama dalam rangka pemulihan yang terkontrol. Baca ulang firewall, alamat, rute serta akses admin/API. Jangan reset VM/router atau memulihkan seluruh cadangan perangkat.

Pemulihan itu belum dijalankan dan akan mengembalikan keterbatasan rute SoftEther lama. Karena itu, catat hasil aktual dan perbarui status bila pemulihan benar-benar dilakukan.

## Pembangunan program dan keterbatasan

Sumber Accel-PPP 1.15.0 berasal dari [rilis resmi](https://github.com/accel-ppp/accel-ppp/releases/tag/1.15.0). Alat build disimpan privat di direktori kandidat: CMake 3.10.3 dan Clang 16.0.6 melalui Zig 0.11.0, target glibc 2.15. Pustaka OpenSSL yang dipakai tetap versi 3.0.9 dari paket gateway lama; PCRE2 10.47 dibangun privat. Compiler/pustaka sistem serta dependensi Laravel tidak diganti. [Manifest](../../tasks/plans/TASK-NN-021/evidence/gateway-review/build-runtime.json) mencatat sumber, ukuran/hash artefak dan batas verifikasinya.

Checksum resmi CMake dan Zig diperiksa. Hash arsip lain membuktikan kesamaan unduhan/pemindahan, bukan klaim verifikasi tanda tangan penerbit. Sumber Accel-PPP tidak ditambal; 392 berkas dan 27 tautan internal cocok dengan arsip. Gunakan build Release dan modul SSTP beserta dependensi yang tercatat; jangan mengaktifkan protokol lain dari artefak percobaan.

Saat ini bukti hanya mencakup RouterOS 7.25.3 pada satu perangkat. Pengguna menunda uji Secure Tunnel RouterOS 6 dan isolasi dua peer hidup melalui [CHANGE_REQUEST](../../tasks/plans/TASK-NN-021/CHANGE_REQUEST.md): DEFERRED_BY_USER, hasil perangkat NOT_VERIFIED. Fokus berikutnya penyiapan/verifier pusat, jalur baca dan UI memakai satu router serta Ubuntu yang tersedia, tanpa menunggu perangkat kedua. VS-021 masih IN_PROGRESS dan router LIMITED.
