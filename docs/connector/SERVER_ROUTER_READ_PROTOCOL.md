# Kontrak pembaca router di server

Status: IMPLEMENTED_COMPONENT_ONLY
Task-ID: TASK-NN-021
Protokol: `server-read/1`

Komponen ini adalah program baca di server pusat untuk persiapan Secure Tunnel. **Belum terhubung ke alur Laravel, belum mengaktifkan profil tunnel aplikasi, dan bukan server VPN.** Pada 24 Desember 2026, program Linux dijalankan pada gateway Ubuntu pengguna dan berhasil membaca RouterOS 7.25.3 melalui SSTP/API-SSL. Setelah tahap manual, satu sambung ulang tambahan lulus tanpa pemicu manual menggunakan profil khusus SSTP yang disetujui; target ROS6, isolasi dua peer hidup serta alur aplikasi tetap terbuka. [Laporan perangkat](../../tasks/plans/TASK-NN-021/ROUTER_LAB_REPORT.md) memisahkan bukti nyata dan keterbatasannya.

## Batas tanggung jawab

- `internal/routeros` adalah adapter API asli bersama. Local Connector dan program pembaca server memakai fungsi `Inspect` yang sama. Perintah, login, batas penguraian dan hasil `native-read/1` mengikuti [kontrak baca router](ROUTER_READ_PROTOCOL.md).
- `internal/routerreader` memeriksa satu permintaan proses, memilih tujuan dari kebijakan milik host server, menjalankan adapter sekali dan mengeluarkan satu JSON. Tidak membuka port atau menerima perintah RouterOS bebas.
- Laravel yang kelak menjadi pemanggil wajib memeriksa aktor/izin, operator, profil aktif, bukti gateway, revisi terkini, identitas perangkat dan masa berlaku sebelum menyimpan pengamatan. Validasi program tidak menggantikan aturan domain.
- Berkas kebijakan adalah daftar tujuan tepercaya, **bukan bukti tunnel, firewall atau rute sudah aman**. Jangan mengaktifkan profil hanya karena berkas dapat dibaca atau program mengembalikan hasil.

## Membuat dan menjalankan program

Dari root proyek pada Windows:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File connector/build-router-read.ps1
```

Go dan pustaka standar yang sudah tersedia digunakan tanpa dependensi baru. Program Windows/Linux amd64 serta manifest hash berada di `storage/app/private/secure-tunnel/TASK-NN-021/build`. Proses Windows diuji untuk penolakan masukan; program Linux juga telah dijalankan pada Ubuntu lab untuk penolakan masukan serta pembacaan perangkat nyata melalui tunnel. Paket connector 0.4.1 dan manifest unduhannya tidak ditimpa.

```text
nusanet-router-read --policy <jalur-absolut-kebijakan-server.json>
```

Nama program Windows berakhiran `.exe`. Pemanggil menjalankan executable dan argumen tetap secara langsung, tanpa shell. Lokasi program/kebijakan ditentukan pengelola server, bukan browser. Kata sandi tidak diterima melalui argumen atau variabel lingkungan. Pemanggil menulis JSON ke stdin (aliran masukan privat proses), menutup stdin, lalu membaca stdout (keluaran proses) serta kode keluar. Jangan mencatat stdin ke log.

Program membatasi konteks utama 30 detik; adapter membatasi pembacaan 25 detik dan koneksi awal 5 detik. Pemanggil tetap menetapkan batas waktu proses dan batas keluaran sendiri. Tidak ada percobaan ulang otomatis atau keputusan penghentian/pemulihan jaringan.

## Kebijakan tujuan milik server

Contoh aman yang menolak semua tujuan:

```json
{"version":1,"peers":[]}
```

Setiap anggota `peers` memuat kolom berikut:

| Kolom | Makna |
|---|---|
| `operator_id`, `connection_id` | ULID operator dan profil yang ditetapkan pusat |
| `peer_id` | Identitas peer pusat, maksimal 100 karakter |
| `address` | Satu IPv4 privat peer yang ditetapkan; bukan host/prefix/rute LAN |
| `port` | Port API-SSL tepat yang disetujui, 1024-65535; umumnya 8729 |
| `server_name` | Nama/IP yang harus cocok dengan sertifikat router |
| `ca_pem` | CA publik format PEM, maksimal 65.536 bita; kosong memakai CA sistem |
| `fingerprint` | Sidik perangkat 64 heksadesimal huruf kecil; kosong hanya untuk pengamatan identitas awal |

Alamat publik, loopback, link-local/metadata, IPv6 dan DNS sebagai tujuan ditolak. Alamat serta identitas peer harus unik dalam kebijakan. Tidak ada kata sandi, private key atau kredensial gateway dalam berkas ini. Pemetaan wajib berasal dari penyiapan pusat yang telah diverifikasi, bukan menyalin isian pengguna begitu saja.

Berkas dibatasi 128 KiB/128 peer, berupa berkas biasa pada jalur absolut lokal; symlink dan UNC ditolak. Pada Unix, izin tulis grup/pengguna lain ditolak. Pengelola menjaga berkas serta direktori induknya tidak dapat diubah akun tanpa kewenangan; di Windows tetapkan ACL yang sesuai. Lokasi kebijakan tidak dikirim pada request pengguna.

## Masukan proses

Objek JSON versi 1 dibatasi 4.096 bita, UTF-8 sah, tanpa kolom asing/berulang termasuk perbedaan huruf besar-kecil. Dokumen tambahan setelah JSON pertama ditolak.

| Kolom | Syarat |
|---|---|
| `version` | Bilangan bulat 1 |
| `operator_id`, `connection_id`, `peer_id` | Cocok dengan satu pemetaan kebijakan |
| `profile_revision` | Bilangan bulat positif; pemanggil memeriksa masih berlaku |
| `operation` | Hanya `ROUTER_INSPECT` atau `PPP_DISCOVER` |
| `username`, `password` | Rahasia hanya di memori, maksimal 128/512 bita, tanpa karakter kontrol |
| `router_id`, `job_id`, `router_revision` | Dua ULID dan revisi positif; hadir bersama untuk pekerjaan router |

Pemeriksaan awal profil boleh tanpa tiga kolom pekerjaan router, tetapi hanya memakai `ROUTER_INSPECT`. `PPP_DISCOVER` tanpa pekerjaan router ditolak. Masukan tidak menerima host, port, CA, nama sertifikat, skrip atau perintah bebas; tujuan diambil dari kebijakan server.

Kredensial pusat kelak berasal dari penyimpanan terenkripsi aplikasi setelah otorisasi dan didekripsi hanya di proses server. Komponen ini belum menyediakan penyimpanan terenkripsi/endpoint pengisian rahasia. Kredensial Local Connector tetap lokal dan tidak dipindahkan ke cloud.

## Hasil dan kode keluar

Hasil memuat `protocol`, `code`, `observed_at`, `observation` dan metadata operator/profil/peer/pekerjaan yang sah. Metadata pengikatan disertakan setelah permintaan lolos validasi. Akun login API, kata sandi, alamat tujuan, jalur kebijakan dan CA tidak masuk hasil. Daftar pelanggan dalam pengamatan tetap merupakan data privat yang memerlukan pembatasan akses aplikasi.

Pengamatan mengikuti `native-read/1`; kata sandi PPP tidak diminta/diteruskan. Jika sidik berbeda dari kebijakan, hasil `IDENTITY_CONFLICT` dan pengamatan dibuang. Tidak terjangkau tetap `UNREACHABLE`, bukan kesimpulan pelanggan terputus.

Tambahan TASK-NN-LAB-004: RouterBOARD tetap memakai SHA-256 atas `routeros:` dan nomor seri. Khusus model `CHR` atau `CHR ...`, pembaca meminta hanya `system-id` melalui `/system/license/print`, lalu membentuk SHA-256 atas `routeros-chr:` dan System ID tersebut. System ID adalah pengenal instalasi CHR dari RouterOS; bentuk aslinya dan kunci lisensi tidak diteruskan. Nilai wajib tunggal, panjang 6-64 karakter, hanya huruf ASCII, angka, `+`, `/`, `=`, `_`, `-`. Nilai hilang/ganda/tidak sah menghasilkan `IDENTITY_UNAVAILABLE`; tidak menebak dari IP/nama. Jika instalasi berubah dan sidik berganti, pengikatan lama tetap ditolak. Bukti nyata dua CHR tercatat pada [laporan lab](../../tasks/plans/TASK-NN-LAB-004/REPORT.md). Bentuk JSON/protokol tetap sama; paket connector publik 0.4.1 belum diganti.

| Kode keluar | Arti |
|---|---|
| 0 | `COMPLETED` dengan pengamatan |
| 1 | Pembacaan gagal/identitas berbeda; baca JSON, jangan mengulang otomatis |
| 2 | Masukan/kebijakan ditolak atau konteks dibatalkan |
| 3 | Keluaran tidak dapat ditulis |

Kode sebelum adapter: `INVALID_REQUEST`, `POLICY_UNAVAILABLE`, `TARGET_NOT_ALLOWED`, `EXECUTION_UNKNOWN`. Kode lain mengikuti adapter bersama. stderr tidak mencetak rincian kesalahan/rahasia. Exit 0 bukan izin aktivasi; bukti gateway dan otorisasi domain tetap wajib.

## Pemeriksaan dan batas bukti

Tes sintetis meliputi binding operator/profil/peer, operasi tulis/kolom host/JSON ambigu ditolak sebelum adapter, tujuan aman, penyamaran, konflik sidik, pembatalan, kegagalan jaringan tanpa pengulangan serta Local Connector lama. Server API-SSL sintetis menguji CA berkas dan CA dari memori. Program Windows diuji dengan masukan yang sengaja ditolak sebelum jaringan.

Pengujian perangkat nyata mencakup RouterOS 7.25.3 melalui SSTP/API-SSL, satu putus/sambung manual dan satu memakai profil khusus dengan pemicu otomatis, UNREACHABLE saat putus, penolakan CA/nama sertifikat salah, serta pembatasan tujuan gateway. Kredensial uji dari vault lokal diteruskan hanya di memori/stdin melalui SSH dengan kunci host dipercaya dan tidak disimpan pada gateway; metadata ULID pengikat hanyalah fixture lab. Satu pengujian tanpa pemicu manual sudah lulus; target ROS6, dua peer hidup dan UI/alur Laravel baru belum tersedia. [Laporan sementara](../../tasks/plans/TASK-NN-021/REPORT.md) tidak menutup VS-021.

Rujukan pustaka resmi: [JSON Go](https://pkg.go.dev/encoding/json), [alamat IP Go](https://pkg.go.dev/net/netip), [TLS Go](https://pkg.go.dev/crypto/tls). Tidak menambah implementasi kriptografi sendiri.

## Perbaikan gateway lab 24 Desember 2026

Gateway Ubuntu kini memakai Accel-PPP 1.15.0 dengan pasangan alamat PPP privat; SoftEther sudah berhenti dan rute publik lawan semu tidak ada lagi. Pembaca Linux dengan hash yang sama lulus sebelum/sesudah satu boot VM; sumber/protokol pembaca dan Local Connector tidak berubah. [Laporan komponen](../../tasks/plans/TASK-NN-021/GATEWAY_REVIEW_REPORT.md) tetap membedakan lab satu RouterOS 7 dari ROS6/dua peer yang belum tersedia dan integrasi Laravel yang belum selesai.
