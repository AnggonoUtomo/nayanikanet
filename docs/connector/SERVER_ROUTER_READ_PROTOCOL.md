# Kontrak pembaca router di server

Status: IMPLEMENTED_WITH_LAB_LIMITS
Task-ID: TASK-NN-021
Protokol: `server-read/1`

Program pembaca server ini sudah diintegrasikan dengan Laravel pada [VS-021](../../tasks/plans/TASK-NN-021/REPORT.md); program tersebut bukan server VPN. Bukti fisik RouterOS 7 tetap terpisah dari [dua CHR 6.49.24/7.25.3](../../tasks/plans/TASK-NN-LAB-004/REPORT.md) yang lulus dengan PPPoE berisi data dan isolasi dua arah pada satu gateway salinan. Router tetap LIMITED, Ubuntu LAB_ONLY; beberapa gateway hidup, sesi pelanggan fisik dan kapasitas produksi belum dibuktikan. [Panduan beberapa gateway](../network/GATEWAY_MANAGEMENT.md) menjelaskan pendaftaran server dan batasnya.

## Batas tanggung jawab

- `internal/routeros` adalah adapter API asli bersama. Local Connector dan program pembaca server memakai fungsi `Inspect` yang sama. Perintah, login, batas penguraian dan hasil `native-read/1` mengikuti [kontrak baca router](ROUTER_READ_PROTOCOL.md).
- `internal/routerreader` memeriksa satu permintaan proses, memilih tujuan dari kebijakan milik host server, menjalankan adapter sekali dan mengeluarkan satu JSON. Tidak membuka port atau menerima perintah RouterOS bebas.
- Laravel sebagai pemanggil memeriksa aktor/izin, operator, profil aktif, bukti gateway, revisi terkini, identitas perangkat dan masa berlaku sebelum menyimpan pengamatan. Validasi program tidak menggantikan aturan domain.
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

Kredensial pusat berasal dari penyimpanan terenkripsi aplikasi setelah otorisasi dan didekripsi hanya di proses server. VS-021 menyediakan popup penyiapan tunnel; VS-022 menambahkan popup akses langsung. Kredensial Local Connector tetap lokal dan tidak dipindahkan ke cloud.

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

Pengujian perangkat nyata mencakup RouterOS 7.25.3 melalui SSTP/API-SSL, satu putus/sambung manual dan satu memakai profil khusus dengan pemicu otomatis, UNREACHABLE saat putus, penolakan CA/nama sertifikat salah, serta pembatasan tujuan gateway. Kredensial uji dari vault lokal diteruskan hanya di memori/stdin melalui SSH dengan kunci host dipercaya dan tidak disimpan pada gateway; metadata ULID pengikat hanyalah fixture lab. Bukti tersebut kemudian dilengkapi integrasi Laravel VS-021 dan dua CHR/PPPoE pada LAB-004. Keduanya tetap terpisah dari endpoint publik VS-022 yang belum diverifikasi; tidak membuktikan produksi.

Rujukan pustaka resmi: [JSON Go](https://pkg.go.dev/encoding/json), [alamat IP Go](https://pkg.go.dev/net/netip), [TLS Go](https://pkg.go.dev/crypto/tls). Tidak menambah implementasi kriptografi sendiri.

## Perbaikan gateway lab 24 Desember 2026

Gateway Ubuntu kini memakai Accel-PPP 1.15.0 dengan pasangan alamat PPP privat; SoftEther sudah berhenti dan rute publik lawan semu tidak ada lagi. Pembaca Linux dengan hash yang sama lulus sebelum/sesudah satu boot VM; sumber/protokol pembaca dan Local Connector tidak berubah. [Laporan komponen](../../tasks/plans/TASK-NN-021/GATEWAY_REVIEW_REPORT.md) tetap membedakan lab satu RouterOS 7 dari ROS6/dua peer yang belum tersedia dan integrasi Laravel yang belum selesai.

## Tambahan Direct API-SSL pada VS-022

Mode langsung memakai `transport: direct_api_ssl` pada kebijakan dan permintaan. Mode tunnel lama tetap menghilangkan kolom tersebut dan hanya menerima IPv4 privat. Kebijakan langsung menambahkan `host`, `source_cidrs` dan `service_port`; `address` harus IP publik yang disetujui, `fingerprint` wajib. Host, port luar dan sumber harus cocok dengan profil Laravel. Dua target dengan IP sama hanya dapat memakai port luar yang berbeda; endpoint yang sama tidak boleh dipinjam target lain.

Pembaca memeriksa seluruh jawaban DNS dan hanya menyambung ke IP literal yang sesuai kebijakan. Alamat berubah/campuran/kategori terlarang ditolak dengan `TARGET_CHANGED`. TLS selalu memeriksa nama, waktu dan CA. CA khusus menggantikan himpunan CA sistem untuk sambungan itu, bukan melonggarkannya.

Setelah autentikasi, operasi tambahan hanya membaca `/ip/service/print` untuk `api-ssl`, dengan daftar kolom `name,disabled,port,address,available-from,certificate`. Daftar sumber harus sama persis, layanan aktif, port internal benar dan sertifikat tersedia. `SOURCE_RESTRICTION_FAILED` berarti pembatas belum terbukti dan pengamatan dibuang. Hasil mode langsung membawa `transport` dan `source_restricted`; rincian layanan tidak diterbitkan. Laravel tetap memeriksa pengikatan, masa bukti, izin read,api dan bentuk pengamatan. Hasil yang meragukan menjadi UNKNOWN, bukan izin aktivasi.

Build VS-022 disimpan terpisah melalui parameter `-OutputDirectory`, misalnya di `storage/app/private/direct-api-ssl/TASK-NN-022/build`. Jangan menimpa binary bukti LAB-004 atau memasang paket connector lama seolah sudah diperbarui. Build baru Windows/Linux adalah bukti kompilasi, bukan pembacaan publik nyata. [Panduan pengelola dan pengguna](../network/DIRECT_API_SSL_SETUP.md) menjelaskan berkas privat, penyiapan, aktivasi dan perpindahan dengan pembacaan tujuan terpisah.
