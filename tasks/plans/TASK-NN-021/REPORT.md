# Laporan sementara - Secure Tunnel

Status: IN_PROGRESS
Task-ID: TASK-NN-021
VS: VS-021
Tanggal: 24 Desember 2026
Base-Commit: 3506ab4
Label: NUSANET-DOMAIN

## Keputusan terbaru - pengujian perangkat ditunda

24 Desember 2026: pengguna meminta commit/push terlebih dahulu dan menunda uji Secure Tunnel RouterOS 6 serta isolasi dua router hidup. [CHANGE_REQUEST](CHANGE_REQUEST.md) dan [APPROVAL](APPROVAL.md) mencatat keputusan secara eksplisit: DEFERRED_BY_USER, hasil perangkat NOT_VERIFIED. Fokus berikutnya pada satu RouterOS 7.25.3 dan gateway Ubuntu yang tersedia; butir 4-7 tidak menunggu perangkat kedua. Commit gateway 34ae0d5 sudah dipush dan HEAD remote diperiksa. Tidak ada pengujian perangkat baru, perubahan aplikasi/database atau kenaikan status dukungan dalam pencatatan keputusan ini. PLAN tetap dibekukan; bukti lama dipertahankan. VS-021 tetap IN_PROGRESS, 21/25 dan router LIMITED.

Bagian berikut mencatat hasil dan keadaan sebelum keputusan penundaan ini. Kebutuhan RouterOS 6/dua peer yang disebut terbuka kini ditunda pengguna; hasilnya tidak berubah menjadi lulus.

Pemeriksaan pencatatan keputusan: `check-plan`, `validate-blueprint` dan `git diff --check` lulus. Hash PLAN tetap `cba2255276b71b8459585a843ac61433a472c6c42bf75f6f31b132326d940e71`. `check-report` tetap mengembalikan `BLOCKED: REPORT status not PASS` sebagaimana semestinya karena laporan keseluruhan masih IN_PROGRESS. Tidak ada klaim penutupan VS; pengujian aplikasi/perangkat tidak diulang untuk perubahan dokumen ini.

## Pembaruan sebelumnya - perbaikan gateway lab

24 Desember 2026: perbaikan gateway Ubuntu lulus. Accel-PPP 1.15.0 menggantikan SoftEther pada VM yang sama; rute publik `1.0.0.1/32` hilang dan pengelola PPP kini `10.203.21.1`. TLS 1.2/1.3 serta penolakan CA/nama salah, pembacaan RouterOS 7, 13 perbandingan router, satu boot Ubuntu dan isolasi tujuan lulus. Tidak ada image baru, perintah tulis/reboot MikroTik atau perubahan data aplikasi. [Laporan komponen](GATEWAY_REVIEW_REPORT.md) PASS_COMPONENT_ONLY; bukti baru terpisah di evidence/gateway-review. Rute lawan semu SoftEther yang disebut terbuka pada riwayat berikut sudah diselesaikan. Target ROS6/dua peer dan butir 4-7 tetap terbuka. Sumber Go dan PLAN tidak berubah.

## Hasil saat ini <!-- Result -->

Pengguna menyetujui PLAN konkret; APPROVAL cocok dengan hash dokumen yang dibekukan dan check-plan lulus. Setelah semula belum ada VPS, pengguna mengizinkan VM lab yang sudah ada tanpa image baru, lalu meminta **fokus ke Ubuntu saja**. Gateway SoftEther pada Ubuntu berhasil dikonfigurasi. Sesudah persetujuan perangkat khusus dan akses Winbox pengguna tersedia, SSTP diterapkan pada RB951Ui-2HnD RouterOS 7.25.3. Pembaca Linux berhasil memeriksa identitas serta data PPP melalui tunnel/API-SSL; sidik cocok. **VS-021 belum selesai** dan belum ada perubahan data/alur UI Laravel.

Pembaruan penerapan 24 Desember: [laporan perangkat](ROUTER_LAB_REPORT.md) mencatat penerapan SSTP dan uji manual. Pengguna kemudian menyetujui [profil khusus](ROUTER_LAB_PROFILE_PREVIEW.md), yang kini [selesai diuji](ROUTER_LAB_PROFILE_REPORT.md): satu profil tambahan, satu paket on-up otomatis teramati dan pembacaan API berhasil setelah satu putus/sambung tambahan tanpa ping manual. Cadangan terbaru diunduh/hash dicatat. Dua profil PPP lama, akun/sesi pelanggan serta batas akses tetap sama. Penolakan izin sebelumnya diselesaikan melalui persetujuan eksplisit. Efek alamat lawan semu `1.0.0.1/32` pada tahap tersebut kini diselesaikan melalui perbaikan gateway; penerimaan keseluruhan masih terbuka.

Bagian adapter/pembaca server tersedia:

- Adapter API asli dipisahkan ke `connector/internal/routeros`. Local Connector memakai pembungkus tipis yang tetap mengambil kredensial dari penyimpanan lokal. Parser, perintah dan login sama dengan kode dasar; tersedia masukan CA dari memori untuk pemanggil server.
- `connector/cmd/router-read` dan `internal/routerreader` menyediakan satu proses baca, masukan privat stdin serta satu JSON hasil. Hanya ROUTER_INSPECT/PPP_DISCOVER yang diizinkan; tidak ada server VPN, listener, perintah bebas, penulisan atau pengulangan otomatis.
- Tujuan dari kebijakan host terpisah diikat pada operator/profil/peer. Host/port/CA tidak dapat diberikan request. Alamat publik, metadata/link-local, loopback, DNS sebagai tujuan, IPv6 dan pemetaan alamat/peer ganda ditolak. TLS tetap diverifikasi. Pemeriksaan awal profil tidak boleh meminta daftar PPP tanpa konteks pekerjaan router.
- Data hasil tidak menyematkan request yang berisi kredensial. Konflik sidik membuang pengamatan. JSON cacat, kolom asing/berulang termasuk perbedaan huruf dan masukan berlebihan ditolak sebelum adapter.
- [Kontrak proses](../../../docs/connector/SERVER_ROUTER_READ_PROTOCOL.md) dan skrip build pembaca tersedia. Program Windows/Linux disimpan privat; paket unduhan connector 0.4.1 yang dipublikasikan tidak ditimpa.

## Pengujian terarah <!-- Testing -->

- [Hasil Go](evidence/go-tests.jsonl), [ringkasan](evidence/go-summary.json): **26 tes utama, 64 kasus termasuk subtes, nol kegagalan** pada tiga paket pengujian. Program CLI tidak mempunyai berkas tes terpisah; logika proses berada di paket routerreader dan program Windows diperiksa langsung. Seluruh tes memakai server TLS/proses/data sintetis, bukan perangkat nyata.
- [Tes merah decoder](evidence/reader-red.txt) membuktikan kunci JSON yang berbeda kapitalisasi dapat mencapai adapter. Decoder diperbaiki sebelum hasil akhir; kasus itu dan penolakan masukan lainnya kini lulus.
- [Kesetaraan adapter](evidence/adapter-equivalence.txt) memeriksa parser/perintah/login terhadap kode dasar 3506ab4. Tes lama dipindahkan bersama adapter, bukan dihapus; pemanggil connector/jurnal/penyimpanan lokal tetap diuji karena terdampak pemisahan.
- CA dari berkas dan dari memori, nama sertifikat salah dan CA tidak sah diperiksa pada server TLS sintetis. Keluaran tidak memuat kata sandi, kredensial login, tujuan koneksi atau data rahasia yang disisipkan fixture.
- `go vet ./...` lulus. Build pembaca Windows/Linux serta regresi connector Linux lulus; [manifest build](evidence/build-manifest.json) menyimpan hash pembaca. Pada 24 Desember, binary Linux yang sama juga dijalankan di Ubuntu lab: INVALID_REQUEST/exit 2/stderr kosong untuk masukan tidak sah, tanpa koneksi router; lihat [bukti Linux](evidence/lab/linux-reader-process.json).
- [Proses Windows nyata](evidence/windows-process.json) menerima masukan sengaja tidak lengkap melalui stdin dan menghasilkan satu JSON INVALID_REQUEST/exit 2, stderr kosong dan tanpa rahasia. Tidak ada koneksi jaringan pada pemeriksaan ini.

Kegagalan awal mengakses cache Go dalam sandbox diselesaikan dengan eksekusi terotorisasi menggunakan cache terpasang. Tidak memasang dependensi aplikasi atau mengubah Go module. Pemasangan SoftEther/OpenSSH hanya pada VM yang diizinkan. Tes Go yang masih sah dipakai kembali; tes PHP/browser/PDF tidak diulang karena sumber aplikasi/UI/PDF tidak berubah.

Uji gateway awal 24 Desember: [TLS dan endpoint SSTP](evidence/lab/tls-verification.json) lulus dengan verifikasi CA/nama/sertifikat, TLS 1.3, HTTP 200 serta penolakan nama/CA salah. [Konfigurasi gateway](evidence/lab/gateway-configuration.json) dan boot adalah bukti historis sebelum router login. [Bukti perangkat](evidence/router-lab/README.md) pada tahap manual menambahkan SSTP TLS 1.2 nyata, sesi/IP RouterOS 7, pembacaan API-SSL, penolakan nama/CA salah pada API, isolasi tujuan gateway serta 25 perbandingan keadaan. Uji saat tunnel terputus menghasilkan UNREACHABLE tanpa keadaan pelanggan direkayasa. Sambung ulang tahap ini memakai paket awal manual; bukti otomatis dari pengujian tambahan dicatat terpisah di bawah.

[Pemeriksaan kerahasiaan](evidence/lab/secret-boundary.json) tidak menemukan nilai rahasia gateway aktif pada dokumen/bukti yang diperiksa; izin berkas rahasia pada VM juga terbatas. Nilai rahasia tidak dikeluarkan untuk melakukan pemeriksaan ini.

Tambahan terbaru: [profil otomatis](evidence/router-lab/profile-auto-reconnect.json) lulus 23 pemeriksaan, [satu paket awal](evidence/router-lab/profile-auto-icmp.json) teramati tanpa payload, dan [pembaca Linux](evidence/router-lab/tunnel-final.json) menghasilkan COMPLETED/exit 0/stderr kosong tanpa ping manual. Bukti komponen Go, penolakan TLS dan isolasi yang tidak berubah dipakai kembali.

[Audit terbaru secara lokal](evidence/router-lab/secret-boundary.json) dan [audit akun baca/cadangan](evidence/router-lab/local-secret-boundary.json) juga lulus. Dokumen dan data turunannya tidak dikirim ke VM; nilai rahasia hanya dipakai di memori, tanpa dicetak atau disimpan untuk audit.

## Penerimaan sementara <!-- Acceptance -->

Komponen pembaca independen memenuhi batas proses dan regresi lokal yang diperlukan untuk melanjutkan pekerjaan. Komponen ini belum dihubungkan ke pemanggil Laravel, penyimpanan kredensial pusat, verifier gateway, pendaftaran/pekerjaan router tunnel, UI/izin/audit/panduan aplikasi baru. Tidak ada klaim profil tunnel sudah dapat dipakai.

**Diterima pada tingkat lab terbatas:** pembacaan RouterOS 7 melalui tunnel, satu sambung ulang manual dan satu memakai profil khusus tanpa pemicu manual, API-SSL terverifikasi serta penolakan tujuan gateway yang tidak diizinkan. **Belum diterima:** target ROS6, dua peer hidup, integrasi dan alur aplikasi lengkap. Efek alamat lawan semu sudah diselesaikan melalui perbaikan gateway terbaru. Pengujian pelanggan berisi data tetap belum dibuktikan. SSTP masih kandidat, bukan protokol final; tambahan profil yang diminta sudah selesai dan tidak menunggu persetujuan lagi.

## Bukti dan tinjauan <!-- Evidence -->

[Keputusan pelaksanaan](DECISIONS.md) mencatat persetujuan dan jawaban infrastruktur pengguna. [Gerbang dokumen](evidence/document-checks.txt) mencatat check-plan, validasi cetak biru dan pemeriksaan diff; check-report tetap diharapkan menolak penutupan karena laporan belum PASS. [Tinjauan komponen](evidence/review.md) mencatat batas kepercayaan dan keterbatasan bukti.

Tidak ada migrasi, reset/seed ulang, perubahan rekening/tagihan/pelanggan, publikasi binary aktif, dependensi aplikasi baru atau perubahan folder nusacore. Perubahan MikroTik terbatas pada cakupan SSTP lab yang diotorisasi; tidak reset/upgrade/downgrade atau menulis PPP pelanggan. Satu profil persisten khusus SSTP telah ditambahkan berdasarkan persetujuan terbaru; profil bawaan/pelanggan lama tidak diubah. Bukti memuat hasil perangkat/VM serta data sintetis komponen secara terpisah; kredensial nyata tidak disertakan. Perubahan sumber aplikasi lain hanya dokumen status/perencanaan.

## Serah terima <!-- Handoff -->

VS-021 **IN_PROGRESS**, kemajuan tetap **21/25**. Bagian 1 persetujuan dan bagian 3 adapter/pembaca pada [daftar kerja](TODO.md) selesai; bagian 2 mempunyai gateway Ubuntu serta bukti RouterOS 7 melalui tunnel dan sambung ulang memakai profil dengan pemicu otomatis. Uji Secure Tunnel ROS6 serta dua router hidup DEFERRED_BY_USER/NOT_VERIFIED sesuai CHANGE_REQUEST. Bagian 4-7 masih terbuka dan dilanjutkan memakai perangkat yang tersedia. Jangan menaikkan laporan menjadi PASS atau membuka VS-022 hanya karena tes komponen/perangkat terbatas hijau. Pengecualian VS-019 tetap terpisah dan router nyata LIMITED.

Langkah berikut: lanjutkan penyiapan/verifier pusat serta integrasi sesuai PLAN dengan satu RouterOS 7.25.3 dan Ubuntu. Perbaikan rute gateway dan boot sudah lulus; uji ROS6/dua router DEFERRED_BY_USER sesuai CHANGE_REQUEST, tanpa menunggu perangkat tambahan. Profil khusus dan uji otomatis sudah selesai; tidak perlu meminta persetujuan yang sama atau mengulang pengujian lulus. Jangan memasang image/downgrade atau membuka VS-022. VM Windows tidak dilanjutkan. Push kemajuan saat ini diotorisasi; push implementasi berikutnya memerlukan instruksi baru.

Commit panduan 3506ab4 adalah dasar pekerjaan ini. Pada 24 Desember 2026 pengguna meminta "commit/push dulu bro", sehingga kemajuan adapter, pembaca server, dokumentasi dan bukti lab disimpan sebagai commit bertahap lalu dipush. Ini bukan penerimaan atau commit penutupan VS-021. Pemeriksaan hasil push dilakukan setelah pengiriman; status keseluruhan tetap IN_PROGRESS dan check-report tetap menolak penutupan yang belum memenuhi penerimaan.
