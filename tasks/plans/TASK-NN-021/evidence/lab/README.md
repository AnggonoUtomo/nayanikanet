# Bukti gateway Ubuntu

Tanggal: 24 Desember 2026
Task-ID: TASK-NN-021

Hasil komponen **PASS**, sedangkan seluruh VS-021 tetap **IN_PROGRESS**. Berkas ini membuktikan gateway Ubuntu dan proses pembaca; belum ada peer RouterOS yang terhubung atau integrasi Laravel baru.

| Berkas | Arti bukti |
|---|---|
| `summary.json` | Ringkasan penerimaan komponen dan batas yang belum diverifikasi. |
| `build.log` | Penautan paket SoftEther resmi serta pemeriksaan lingkungan. |
| `gateway-configuration.json` | Konfigurasi aktual, hasil perintah yang disamarkan dan `Flush` berhasil. CA/sertifikat di dalamnya hanya bagian publik. |
| `startup-installed.json` | Metadata pemasangan layanan **sebelum** boot pengujian; nilai boot_verified false pada berkas ini adalah keadaan saat pemasangan. |
| `boot-verification.json` | Pembacaan aktual sesudah boot: identitas boot, TAP, rute, firewall, penerusan mati dan log layanan awal. Log memuat kegagalan percobaan awal serta pesan berhasil terbaru. |
| `postboot-readback.json` | Pembacaan layanan, listener, hub, NAT/DHCP dan pengguna setelah boot; tidak ada perintah perubahan router. |
| `tls-verification.json` | TLS 1.3, verifikasi CA/nama/sidik, HTTP 200 endpoint SSTP serta penolakan nama/CA yang salah **sesudah boot final**. |
| `linux-reader-process.json` | Binary Linux dengan hash build lama berjalan, mengembalikan INVALID_REQUEST/exit 2/stderr kosong untuk input tidak sah, tanpa jaringan router. |
| `secret-boundary.json` | Pemindaian dokumen/bukti terhadap nilai rahasia gateway aktif dilakukan di VM tanpa mengeluarkan nilainya; tidak ditemukan kebocoran dan hak berkas privat dibatasi. |
| `manifest.json` | SHA-256 berkas bukti untuk mendeteksi perubahan berkas, bukan tanda tangan penerbit paket. |

Jangan menambahkan konfigurasi SoftEther mentah, kunci privat, password, vault atau skrip impor berkredensial ke direktori ini. Nilai `NNLabOff1` pada perintah IPsec adalah pengisi publik untuk layanan yang dinonaktifkan, bukan kredensial tunnel yang aktif. Semua kata sandi gateway aktif disamarkan pada hasil CLI.

Paket SoftEther berasal dari [rilis resmi 4.44 build 9807](https://github.com/SoftEtherVPN/SoftEtherVPN_Stable/releases/tag/v4.44-9807-rtm). SHA-256 arsip Linux yang sama pada host dan guest adalah `e423e7f94a9f1f97a77b6dd425ba54505f69978964ff97843c90cc619fb70599`. Kecocokan transfer ini tidak diklaim sebagai verifikasi tanda tangan penerbit; metadata digest GitHub untuk arsip lama tidak tersedia.
