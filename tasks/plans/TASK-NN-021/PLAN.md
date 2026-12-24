# Rencana - Jalur koneksi alternatif Secure Tunnel

Status: DRAFT
Task-ID: TASK-NN-021
VS: VS-021
Base-Commit: 3506ab4
Label: NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Menyelesaikan alur Secure Tunnel dari pengajuan profil, penyiapan jalur privat, verifikasi hanya baca, aktivasi, pendaftaran router sampai pembacaan kemampuan/data PPP dari aplikasi. MikroTik operator membuka sambungan keluar; operator tidak memerlukan IP publik atau komputer Local Connector. Gateway adalah gerbang jaringan di sisi pusat. Kredensial router untuk mode ini disimpan terenkripsi di sisi pusat sesuai matriks koneksi, berbeda dari Local Connector yang tetap menyimpannya lokal.

Tugas dimulai dengan penjajakan kompatibilitas. SSTP adalah kandidat awal, belum keputusan protokol final. Kandidat gateway lab adalah RouterOS/CHR yang disediakan untuk pengujian, dengan host pembaca aplikasi pada segmen manajemen yang terisolasi. CHR adalah RouterOS untuk mesin virtual. Sistem operasi, versi, ketersediaan gateway dan cara akses privat host pembaca harus dicatat pada keputusan penjajakan sebelum penerapan jaringan. Tidak membeli VPS/lisensi, mengunduh atau memasang perangkat lunak baru tanpa persetujuan tersendiri.

Pemilihan ulang mode router yang sudah terdaftar adalah VS-022. Penghentian/pemulihan pelanggan dan seluruh penulisan PPP adalah VS-023; keduanya tidak masuk tugas ini. Tidak ada pengelolaan OLT/ONT, terminal RouterOS bebas atau perombakan rancangan UI.

## Dependensi dan pemetaan kondisi aktual <!-- Dependencies -->

- VS-020 COMPLETE, laporan lulus. VS-019 COMPLETE/ACCEPTED_WITH_EXCEPTION; pengujian akun/sesi fisik berisi data masih ditunda dan router nyata tetap LIMITED. Pengecualian itu tidak menggantikan pengujian tunnel baru.
- Otorisasi push dari pengguna sudah dipenuhi: origin/main terverifikasi pada `3506ab428c160f7f45fbe0ed36bcb6b35fa6479d`. Permintaan melanjutkan membuka penyusunan rencana; persetujuan PLAN konkret ini belum tercatat.
- Acuan: ADR-011/015/016/017; CT-025/031/032; BR-049/050/061/062/063/064; DOM-005/007; WS-P04/T11/T13; matriks mode koneksi dan cetak biru bagian 12-14.

| Bagian yang tersedia | Kekurangan yang perlu dikerjakan |
|---|---|
| NetworkConnection menyediakan mode secure_tunnel, identitas peer, revisi, pemeriksaan pusat, audit dan pembatasan aktivasi. | Penyiapan baru berupa daftar periksa. Verifier untuk tunnel masih mengembalikan UNKNOWN; belum ada pembuktian peer/rute/firewall dari gateway. |
| ConnectionVerifier/ConnectionTarget/VerificationResult menjadi batas pemeriksaan jalur. | Tambahkan pemeriksa khusus tunnel dengan bukti terikat operator/profil/revisi/peer yang tepat. Checkbox atau masukan browser tidak boleh menjadi bukti PASSED. |
| ManageRouters, RouterTransport dan router_read_jobs menyediakan pendaftaran serta pekerjaan baca. | Pendaftaran dan pelaksanaan masih mewajibkan connector_id; perlu batas transport yang menerima jalur tunnel tanpa connector palsu. |
| Adapter API asli RouterOS di connector/routeros.go membaca hasil dengan batas ukuran dan penyamaran. | Pisahkan adapter baca menjadi paket internal bersama dan sediakan program pembaca di server; jangan membuat parser/API login tandingan. |
| RouterPayload, riwayat pengamatan, revisi, Policy dan pemetaan VS-020 tersedia. | Gunakan hasil normalisasi dan aturan identitas yang sama untuk tunnel. Hasil lama/hasil dari peer lain tidak boleh mengubah kondisi terbaru. |

### Kebutuhan lingkungan sebelum pengujian jaringan

1. Gateway uji yang dapat dijangkau keluar dari MikroTik, alamat IP/FQDN, sistem operasi/versi serta jalur host pembaca ke segmen tunnel. Belum ada server/VPS yang dikonfirmasi dalam sesi ini; pertanyaan kesiapan sudah dikirim ke pengguna.
2. Sertifikat server tunnel dan CA yang dipercaya; nama/IP sesuai sertifikat dan waktu benar. Referensi penyimpanan privat saja dicatat, tanpa isi kredensial.
3. Target RouterOS 6 dan RouterOS 7 yang terpisah atau mesin virtual lab. Jangan menurunkan versi atau mereset RB951 yang sekarang hanya untuk mengisi matriks pengujian.
4. Identitas peer dan alamat manajemen yang tidak berbenturan dengan LAN/WAN/pool pelanggan; akun baca API-SSL dan akses privat minimum. Pengujian kedua operator memakai lab/fixture yang jelas, tidak meminjam tenant nyata.

Jika lingkungan belum tersedia, bagian aplikasi dan tes lokal dapat dikerjakan setelah PLAN disetujui, tetapi VS-021 tetap belum selesai sampai bukti lab wajib tersedia atau pengguna menyetujui perubahan cakupan baru. Jangan menaikkan dukungan berdasarkan fixture saja.

## Perubahan terencana dan urutan kerja <!-- Planned Changes -->

### 1. Penjajakan kompatibilitas dan batas gateway

Periksa kandidat SSTP pada RouterOS 6/7 memakai sertifikat yang diverifikasi dan identitas peer unik. Dokumentasikan versi tepat, jalur NAT, sambungan pertama/ulang, pemetaan alamat dan pemeriksaan aturan gateway. Tidak memasang default route, rute LAN atau bridge ke jaringan pelanggan. API-SSL tetap wajib pada rancangan ini; tidak menggunakan cadangan API tanpa TLS. Protokol final hanya ditetapkan setelah bukti kedua keluarga versi lulus. Jika gagal, laporkan hasil dan tinjau kandidat berikutnya tanpa mengubah ADR atau menurunkan verifikasi sertifikat.

Keluaran: keputusan penjajakan, matriks kompatibilitas dan petunjuk penyiapan/pemulihan terarah. Perubahan router/gateway nyata hanya setelah identitas lab, konfigurasi yang akan diubah, cadangan dan otorisasi penerapan spesifik diketahui. Persetujuan rencana aplikasi tidak otomatis menjadi izin mengubah router yang sedang digunakan.

### 2. Data penyiapan dan verifikasi profil

Tambahkan data penyiapan pada modul koneksi: operator/profil, referensi gateway tepercaya, identitas peer, alamat manajemen yang ditetapkan, port API-SSL, identitas sertifikat/CA, versi dan hasil pemeriksaan terakhir. Kredensial serta bahan privat memakai penyimpanan terenkripsi; data serialisasi, props Inertia, old input, audit dan log tidak memuatnya. Jangan menaruh kata sandi di requirements metadata.

Alamat target berasal dari pemetaan peer yang ditetapkan pusat, bukan URL/host bebas dari browser. Batasi port, keluarga alamat, tujuan dan sumber akses; cegah akses ke host metadata/cloud lain, LAN operator dan tenant berbeda. Bukti verifikasi wajib menyertakan peer yang terautentikasi, isolasi rute/firewall, koneksi API-SSL yang valid dan pembacaan identitas router. Pengubahan peer/sertifikat/target mencabut bukti lama. Aktivasi tetap melalui CT-025, hanya dengan bukti baru yang belum kedaluwarsa dan operator aktif.

### 3. Adapter pembaca bersama dan gerbang domain

Pisahkan bagian adapter baca dari program connector ke paket internal Go yang dipakai kembali oleh connector serta program pembaca server. Distribusi pembaca server menggunakan dependensi pustaka standar yang sudah ada, bukan mewajibkan instalasi Local Connector pada operator. Laravel menjalankan pekerjaan baca melalui antrean di host yang mempunyai jalur privat ke gateway; proses jaringan tidak berada dalam transaksi basis data.

Rancangan program pembaca server: satu permintaan terstruktur melalui stdin (aliran masukan privat proses), keluaran JSON yang sudah disamarkan, daftar operasi tetap ROUTER_INSPECT/PPP_DISCOVER, batas waktu/ukuran dan kode kegagalan terbatas. Rahasia tidak ditempatkan pada argumen proses, keluaran, log atau berkas sementara. Jangan menerima kalimat/perintah RouterOS dari pengguna. Eksekusi program menggunakan jalur tetap yang dikonfigurasi pusat tanpa shell.

Tambahkan kontrak RouterAccessGateway beserta pemilih transport; jalur Local Connector tetap menggunakan protokol sewa/tugas dan penyimpanan lokalnya. SecureTunnelGateway memakai pembaca server pada target peer yang telah diverifikasi. Gunakan pemeriksaan revisi, identitas perangkat dan pengamatan yang sama; larang peminjaman hasil antaroperator/profil/target. Hanya dukungan pembacaan; tidak menambahkan operasi tulis.

### 4. Pendaftaran router, pekerjaan baca dan pemulihan sambungan

Migrasi aditif setelah cadangan membuat keterikatan transport eksplisit pada router dan pekerjaan baca. Connector tetap wajib pada mode local_connector; mode secure_tunnel mengikat penyiapan peer yang sah dan tidak mengarang identitas connector. Kendala unik/operator, riwayat pengamatan tetap serta perlindungan hasil akhir pekerjaan dipertahankan; migrasi tidak menulis ulang pengamatan historis atau identitas pekerjaan lama.

Pendaftaran router tunnel menggunakan profil aktif terverifikasi dengan target tepat. Hindari kebuntuan aktivasi/pendaftaran: pemeriksaan awal CT-025 memakai target penyiapan, sedangkan pendaftaran/pembacaan router mengikuti setelah profil aktif. Jalur baca memperbarui hasil melalui normalisasi RouterPayload; pembacaan perintah yang sama menghasilkan arti domain yang setara pada Local Connector dan tunnel. Putus koneksi menghasilkan UNKNOWN/UNREACHABLE atau PENDING_CONNECTION sesuai konteks, tanpa menyimpulkan pelanggan OFFLINE. Koneksi ulang memerlukan pembacaan baru; hasil tugas lama tidak mengalahkan revisi baru atau profil yang sudah dinonaktifkan.

### 5. UI, izin, audit dan panduan

Lengkapi halaman Koneksi pusat/operator serta Router sesuai WS-P04/T11/T13 yang sudah disetujui. Tampilkan tahap penyiapan, identitas peer nonrahasia, hasil pemeriksaan nyata, waktu dengan zona dan alasan kegagalan yang mudah dibaca. Formulir memakai popup. Menu/tombol/pintasan tanpa izin atau konteks yang sah tidak dirender, dengan Policy server tetap wajib. Super System memiliki hak lengkap sesuai pengecualian yang ada; impersonasi dan aturan target tetap berlaku.

Owner/Admin Jaringan mengajukan profil, pusat meninjau/menyiapkan/verifikasi/aktivasi. Owner membaca router; Admin Jaringan melakukan pembacaan sesuai Policy yang ada. Catat audit hanya metadata aman. Tambahkan contoh berlabel belum terverifikasi, panduan dalam bantuan/halaman dan pembaruan PDF peran bila alur berubah; tidak memalsukan koneksi atau hasil perangkat pada seeder/screenshot.

### 6. Pemeriksaan penerimaan dan penutupan

Ikuti [daftar kerja](TODO.md). Simpan bukti terarah, pemeriksaan keamanan batas proses/rahasia, hasil browser dan lab nyata. Susun REPORT hanya setelah hasil aktual tersedia, jalankan check-report, perbarui status/serah terima dan buat commit lokal. Push implementasi memerlukan instruksi baru; instruksi push pada awal sesi ini telah dipenuhi sebelum pekerjaan VS-021.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

| Area | Bukti yang harus tersedia |
|---|---|
| Adapter bersama | Tes Go pada paket adapter dan caller yang berubah: hasil normalisasi, daftar perintah, batas waktu/ukuran, TLS, penyamaran; regresi Local Connector yang terdampak pemisahan. Tidak mengembangkan atau menilai kelemahan matematika kriptografi. |
| Penyiapan dan aktivasi | Tes Laravel untuk target/peer/operator salah, bukti palsu/usang, perubahan revisi, identitas sertifikat, akses ke alamat yang tidak diizinkan, kegagalan jaringan dan pembatalan aktivasi. |
| Keandalan baca | Hasil ulang tidak menggandakan pengamatan; pekerjaan usang/dinonaktifkan tidak diterima; data antartransport mempunyai arti sama; Local Connector tetap berfungsi dengan kredensial lokal. |
| Hak dan kerahasiaan | Owner/Admin Jaringan/pusat/Super System/impersonasi serta Admin/Kasir tanpa tautan atau tombol. URL langsung tetap ditolak. Rahasia tidak masuk props, old input, stdout/log, audit, tangkapan layar atau repositori. |
| UI | Chrome DevTools pada desktop dan 320 px; popup, fokus, status tertunda/gagal/hasil baca nyata, navigasi serta konsol. Pemeriksaan tipe/build/Pint hanya untuk sumber yang berubah. |
| Lab RouterOS 6/7 | Versi/model/protokol tepat, koneksi awal/ulang, API-SSL, daftar perintah baca dan pengujian negatif akses lintas peer, LAN serta default route. Bukti fixture dan bukti lab dipisahkan. |
| Penerimaan akhir | Profil tunnel diajukan → diperiksa → disiapkan → diverifikasi dari gateway → aktif → router terdaftar → kemampuan/data PPP dibaca. Tidak ada akses LAN/default route, penulisan PPP, perpindahan mode atau perubahan penagihan. |

Pengujian profil/secret/sesi yang berisi data dapat memakai fixture sintetis untuk kesetaraan perangkat lunak. Tanpa izin dan bukti sesi nyata, jangan mengklaim pengujian PPPoE fisik yang ditunda selesai. Penutupan VS-021 tetap membutuhkan koneksi tunnel nyata pada kedua keluarga RouterOS; jangan mewarisi pengecualian VS-019 secara diam-diam. Gunakan kembali bukti penagihan/API Android yang tidak terdampak, bukan mengulang seluruh suite.

## Risiko, migrasi dan pemulihan <!-- Risks -->

- **Infrastruktur belum diketahui:** tidak memasang, menyewa atau menerbitkan gateway sebelum lingkungannya jelas. Ketersediaan server dan lab ROS6/7 adalah dependensi penerimaan, bukan alasan memalsukan status COMPLETE.
- **Akses lintas tenant/LAN:** peer diikat pada operator/profil dan alamat tepat; firewall pusat menolak antarpeer serta tujuan lain. Tidak menerima rute LAN/default route; tidak menyamakan checkbox dengan bukti aturan aktual.
- **Perubahan fondasi pembacaan:** batasi pemisahan adapter pada perilaku yang diperlukan, jaga format hasil dan jalur connector; buktikan regresi terarah sebelum menambahkan caller tunnel.
- **Rahasia pusat:** kredensial terenkripsi, hanya didekripsi pada proses server yang berwenang; tidak ada perintah proses berisi kata sandi, unduhan konfigurasi terbuka atau akun baca dengan hak tulis.
- **Skema:** cadangkan dan catat jumlah/hash tabel penting sebelum migrasi aditif; pastikan data lama tetap sama. Tidak reset/seed ulang atau menghapus riwayat. Pemasangan skema baru hanya setelah persetujuan PLAN; pemulihan data memerlukan prosedur tersendiri, bukan rollback yang merusak.
- **Gangguan tunnel:** hentikan penerimaan pekerjaan baru pada jalur tersebut, tandai kondisi belum diketahui dan tunggu pengamatan baru; jangan mengalihkan mode otomatis atau memutus pelanggan. Penonaktifan fitur tidak menghapus hasil lama/akun/data billing.
- **Perangkat nyata:** tidak reset, upgrade/downgrade atau menjalankan ulang lab lama. Perubahan tunnel di perangkat/gateway nyata memerlukan target, daftar perubahan dan izin penerapan khusus; rancangan pemulihan hanya melepas objek tunnel baru yang teridentifikasi tepat, mempertahankan jalur admin dan koneksi yang ada.
- **Batas tahap:** VS-022/023/024 belum dibuka; tidak ada pembelian, dependensi baru, perubahan sumber nusacore atau push baru yang tersirat.

## Sumber dan keputusan yang belum dikunci

- [ADR-017](../../../docs/blueprint/architecture/ADR-017.md), [matriks mode](../../../docs/blueprint/matrices/CONNECTION_MODE_MATRIX.md), [kontrak koneksi](../../../docs/blueprint/contracts/CONNECTION_CONTRACTS.md), [kontrak router](../../../docs/blueprint/contracts/ROUTER_CONTRACTS.md).
- [Dokumentasi resmi MikroTik SSTP](https://help.mikrotik.com/docs/spaces/ROS/pages/2031645/SSTP?src=contextnavpagetreemode), diperiksa 23 Desember 2026: acuan awal tersedia untuk sertifikat dan pengaturan client. Dokumentasi lama kini dibekukan; kebenaran kompatibilitas tetap harus dibuktikan pada versi lab tepat, bukan diasumsikan dari dokumen.
- Masih memerlukan informasi gateway/server dan target lab ROS6/7. Data ini tidak diminta sebagai kata sandi di chat; detail rahasia tetap melalui lokasi berkas privat yang disepakati.
