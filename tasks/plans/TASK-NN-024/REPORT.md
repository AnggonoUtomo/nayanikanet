# Laporan - operasi, pemulihan dan kesiapan uji coba

Status: PASS
Task-ID: TASK-NN-024
VS: VS-024
Label: NUSANET-DOMAIN / NUSACORE-DELTA
Tanggal: 27 Desember 2026
Commit-Dasar: 8300bcff77107026c76524c45595de5b22a8e713
Penerimaan: ACCEPTED_WITH_EXCEPTION
Pemasangan-nyata: DISETUJUI_BERSYARAT
Penggunaan-rutin-di-lokasi: NOT_VERIFIED

Implementasi VS-024 disimpan pada commit b372f0df8545d28832d74e250e8b37b3bcd3293a dan sudah di-push ke origin/main sesuai perintah pengguna. Perubahan catatan penerimaan berikutnya belum di-push.

## Arahan dan hasil peninjauan penerimaan terbaru

27 Desember 2026: pengguna meminta penanganan temuan dependensi sementara ditunda dan menjelaskan bahwa aplikasi akan dilanjutkan ke lingkungan nyata. Penanganan dependensi DEFERRED_BY_USER; hasil audit historis tetap dicatat sebagai temuan, bukan PASS.

Peninjauan bukti teknis peran Owner/platform selesai dan dituangkan pada [paket penerimaan](OWNER_PLATFORM_ACCEPTANCE.md), termasuk pemetaan G01-G15 dan penjelasan server/gateway. Tidak menjalankan ulang atau mengarang bukti pengujian. Pengguna kemudian menyatakan berwenang mewakili Owner/platform dan menerima hasilnya secara bersyarat melalui jawaban "Saya berwenang dan menerima bersyarat".

[Tambahan penerimaan](ACCEPTANCE_ADDENDUM.md) mengajukan penerimaan aplikasi bersyarat sebelum pemasangan nyata terbatas. Pemeriksaan layanan pada server tujuan dan jalur yang dipilih dilaksanakan saat pemasangan, sebelum penggunaan rutin. Gateway tambahan hanya diperlukan untuk Secure Tunnel; Local Connector tidak memerlukannya. Perubahan batas penerimaan telah disetujui pengguna dan dicatat pada APPROVAL.md. PLAN asli tidak diubah. REPORT PASS dengan ACCEPTED_WITH_EXCEPTION untuk hasil aplikasi/lab; verifikasi lokasi menjadi bagian pemasangan nyata sebelum penggunaan rutin.

## Hasil pekerjaan <!-- Result -->

PLAN dengan hash e2971ec387ea411a39160001fe72ac92ccc2b2c9ae4d11a61a0c3c1d32e4e46f disetujui melalui jawaban pengguna "disetujui, langsung kerjakan bro". check-plan PASS. Status DRAFT pada PLAN adalah naskah yang dibekukan, bukan persetujuan yang masih tertunda.

Bagian aplikasi menyediakan Ringkasan operasi untuk operator dan Kesiapan operasi untuk platform. Angka berasal dari Query pemilik domain, dibatasi Policy, memakai rupiah bilangan bulat dan waktu pengamatan. Sinyal connector, profil koneksi, bukti router, tugas jaringan, antrean ekspor dan antrean jaringan tetap dibedakan. Memuat halaman tidak menjalankan perintah router. Data usang dan belum diketahui tidak dijadikan sehat.

Ekspor pelanggan/tagihan/pembayaran memakai TableExports privat yang ada: penyaring/kolom yang diizinkan, batas 10.000 baris, antrean untuk hasil besar, perlindungan rumus CSV, masa berlaku satu jam dan pemeriksaan ulang pelaku/operator/izin. Kasir/Admin Jaringan tidak menerima kontrol ekspor ini. Impersonasi tidak dapat mengekspor atau menandatangani penerimaan.

Popup keputusan menyimpan riwayat G01-G15, rujukan bukti, commit, alasan, penanggung jawab dan audit. Lanjut memerlukan dua akun sebenarnya pada cakupan operator/platform yang berbeda, operator/commit/bukti/generasi sama, seluruh pemeriksaan lulus serta pasangan yang masih berwenang dalam 24 jam. Super System tidak menggantikan Owner. Pengujian memakai identitas serta bukti sintetis; tidak ada keputusan penerimaan nyata yang dibuat atas nama pengguna.

Pengaman pemulihan membandingkan generasi database dengan penanda privat bertanda tangan di luar arsip. Pemulihan dan pengembalian cadangan pengaman mencabut sesi/token, connector serta token pemasangan lama; profil memerlukan verifikasi ulang, router UNTESTED dan tugas terbuka SUPERSEDED. Riwayat terminal dan pembayaran tidak dihapus. Hasil/izin generasi lama ditolak. Penanda hilang/rusak/tidak cocok menahan operasi. Daftar migrasi arsip harus cocok; arsip lama tanpa daftar ditolak dan perlu kode asal pada lingkungan pemulihan terpisah.

Migrasi aditif 40/41 dipasang sesudah cadangan terenkripsi; 52 tabel lama database aktif tetap sama. Tidak menjalankan restore pada aplikasi aktif. Lima izin modul baru disinkronkan tanpa menghapus izin lama. Nomor skema fondasi tetap 30; nusanet.json memeriksa 41 migrasi aplikasi turunan. Repositori sumber NusaCore tidak diubah. Titik penyesuaian fondasi dijelaskan pada [catatan perubahan](../../../docs/operations/VS024_FOUNDATION_DELTA.md).

Pemeriksaan izin UI pada GET berkonteks memakai snapshot sementara dalam satu permintaan; pemeriksaan tindakan server tetap membaca hak terbaru. Pengukuran awal menemukan 3.082 kueri per tiga halaman, kemudian turun menjadi 304. Regresi juga menemukan rekursi lama ConnectorPolicy saat hak Super Admin dicabut; pemeriksaan langsung izin menggantikan pemanggilan Gate yang sama. Rute platform ditambahkan ke daftar Ziggy setelah pemeriksaan browser menemukan kekurangannya. Pemeriksaan terakhir juga memastikan izin keputusan platform dibaca ulang setelah dicabut, walaupun objek akun lama masih dimuat. Status pembayaran VOIDED diekspor sebagai Dibatalkan.

## Pengujian <!-- Testing -->

| Pemeriksaan | Hasil dan batas |
|---|---|
| Persetujuan | check-plan PASS; hash cocok. |
| Migrasi | PASS; 52 tabel lama tetap sama, cadangan terenkripsi memiliki hash dalam bukti. Ini bukan restore database aktif. |
| Pemulihan nyata terisolasi | PASS pada nusanet_vs024_restore_20261226_180946_d349371c: database/media, invariant pelanggan/langganan/tagihan/pembayaran, token lama, tugas/lease lama, riwayat, arsip rusak/skema salah dan pengembalian pengaman. Cadangan 1,513 detik; pemulihan 14,552 detik. Data kecil sintetis, bukan seluruh produksi. |
| Kapasitas | PASS pada target khusus lain yang tercantum dalam bukti; dua operator, 100/400/800 pelanggan per operator, lima pengguna/proses, 150 permintaan HTTP Kernel per skenario. p95 789,281 / 769,944 / 836,049 ms; nol kesalahan, tagihan tidak ganda dan nominal cocok. Ekspor 800 baris 0,353 detik, operator lain tidak masuk. SSR dimatikan; tidak menguji jaringan HTTP, server Web/VPS atau throughput worker produksi. |
| Browser | PASS 11 pemeriksaan: Owner, Kasir, Admin Jaringan, Super System, popup/fokus, G01-G15, 320 piksel, ekspor tersembunyi dan lapisan platform; nol kesalahan konsol pada putaran final. Data/akun sintetis pada database khusus; tidak mengirim keputusan atau menghubungi router. |
| TypeScript / build | PASS `node node_modules/typescript/bin/tsc --noEmit` dan `npm run build` yang membangun klien serta SSR. Bundel berhasil tidak membuktikan proses SSR hidup. |
| Go | Pengujian seluruh paket dan go vet PASS pada kode connector yang tidak berubah. Cache pengujian ditempatkan di workspace. |
| Dokumen/PDF | PASS delapan PDF edisi 27 Desember: tujuh bacaan pengguna/peran, 317 halaman; instalasi 85 halaman. Total 402 halaman dibuka, dirender dan tidak kosong. Bab baru serta gambar diperiksa visual. Sumber pengguna 40 bab/18 gambar; instalasi 78 bab/9 screenshot, 8 diagram, 12 ilustrasi isian. |
| Regresi PHP | PASS pada cakupan gabungan **526/526 kasus unik**. Bukti 112 lulus sebelum jeda digunakan kembali; bagian tersisa dan semua kegagalan/perubahan diperiksa terarah. Termasuk audit, ekspor keuangan/CSV, Policy, isolasi, pemulihan, ketiga transport dan pencabutan izin terbaru. Ini bukan klaim satu proses penuh tanpa interupsi. Tes pemasangan pertama memakai database baru yang kosong. Rincian putaran serta hash sumber/log ada pada regression-summary.json. |
| JavaScript | PASS pada cakupan gabungan **86/86 tes unik**; acuan publikasi dan pemuat komponen tes diselaraskan dengan fitur yang tersedia. Komponen asli dirender melalui React SSR; bukan bukti layanan SSR produksi hidup. |
| Keselamatan pengujian | Salah sasaran database ditolak sebelum penyiapan data, 0 pemeriksaan data. Perbandingan ulang 49 tabel lama database aktif persis sama dengan cadangan sebelum migrasi; tiga perbedaan hanya sinkronisasi lima izin, penetapan peran dan satu auditnya. Tabel sementara tidak termasuk pembandingan ini. |
| Mutu sumber | Pint pada seluruh PHP yang berubah lulus; pemeriksaan format final dan diff lulus. Peninjauan mencakup ketepatan, keterbacaan, batas modul, izin/rahasia dan biaya kueri. |
| Audit dependensi | npm PASS, 0 peringatan. Composer FAIL: 39 catatan pada 11 paket, termasuk tingkat tinggi; ini laporan registry, belum penilaian keterjangkauan setiap catatan. Alat Composer juga memperingatkan pembaruan keamanan. Tidak ada paket/berkas lock yang diubah. |
| Kondisi instalasi lokal | Manifest, PHP/Node dan skema cocok. SSR, dua antrean, penjadwal, konfigurasi keamanan dan bukti restore instalasi aktif masih berstatus peringatan. Bukti restore database lab tidak dipasang sebagai bukti pemulihan aplikasi aktif. |

## Pemeriksaan penerimaan <!-- Acceptance -->

Pengguna berwenang mewakili Owner/platform telah menerima hasil aplikasi b372f0d secara bersyarat dan menyetujui ACCEPTANCE_ADDENDUM.md. VS-024 **COMPLETE/ACCEPTED_WITH_EXCEPTION**; kemajuan penerimaan aplikasi **25/25** setelah check-report lulus. Ini serah terima aplikasi/lab untuk pemasangan nyata terbatas; penggunaan rutin di lokasi tetap NOT_VERIFIED. Status PASS berdasarkan persetujuan yang benar-benar diterima, bukan dengan menghapus pengecualian atau meluluskan hasil yang belum diuji.

- G01-G06/G10/G14: bukti aplikasi dan regresi gabungan sudah dirangkum, seluruh 526 kasus PHP dan 86 tes JavaScript memiliki bukti lulus. Penerimaan sebelumnya tetap mengikuti REPORT masing-masing.
- G07-G09/G11-G12: bukti dua CHR/adapter produksi sebelumnya tetap berlaku pada cakupan lab. Endpoint Direct API-SSL publik DEFERRED_BY_USER/NOT_VERIFIED; modem pelanggan fisik pada jalur tulis belum diverifikasi. Router LIMITED.
- G13: pemulihan terisolasi dan fitur kondisi/ekspor lulus. Salinan di luar server utama, retensi, worker/penjadwal/SSR serta latihan pemulihan pada server tujuan belum diterima. RPO 24 jam/RTO 60 menit tetap usulan kebijakan.
- G15: beban sintetis dan peninjauan bukti teknis Owner/platform selesai. Pengguna menerima hasil aplikasi serta tambahan penerimaan secara bersyarat. Penerimaan manual dicatat dari jawaban sebenarnya; tidak ada tanda tangan atau keputusan popup yang direkayasa.
- Penanganan dependensi DEFERRED_BY_USER sesuai arahan terbaru. Audit historis belum lulus; temuan tidak dihapus atau dijadikan PASS. Tidak ada pembaruan paket.
- Gateway Ubuntu lama LAB_ONLY, konfigurasi dua peer belum terbukti otomatis pulih setelah reboot. Target pemasangan berikutnya sedang ditentukan pengguna; belum ada bukti pemeriksaan lokasi. Gateway hanya disyaratkan untuk Secure Tunnel dan endpoint publik untuk Direct API-SSL; tidak ada perubahan VM/gateway/router fisik pada penerimaan ini.

## Bukti <!-- Evidence -->

- [Gerbang rencana](evidence/plan-gate.txt), [migrasi aditif](evidence/schema-additive.json), [pemulihan](evidence/recovery-runtime.json), [kapasitas](evidence/capacity-runtime.json).
- [Browser](evidence/browser-acceptance.json), [platform](evidence/operations-platform.png), [ponsel](evidence/operations-mobile.png), [popup ponsel](evidence/review-mobile.png), [ekspor](evidence/customers-export.png).
- [Regresi gabungan](evidence/regression-summary.json), [pembandingan ulang data aktif](evidence/active-data-recheck.json), [pemeriksaan mutu](evidence/quality-review.json) dan [hasil pemeriksa laporan](evidence/report-gate.txt).
- [Kecocokan publikasi dengan Git](evidence/publication-portability.json): sumber LF, HTML dan delapan PDF diperiksa terhadap bita yang disimpan Git. Ini pemeriksaan checksum dokumen, bukan bukti instalasi produksi Linux.
- [Audit dependensi](evidence/dependency-audit.json); rincian asli dan keluaran proses tetap privat dalam storage/app/private/vs024, tanpa rahasia pada bukti Git.
- [Panduan operasi](../../../docs/operations/PILOT_READINESS.md), [panduan pengguna](../../../docs/user-guides/USER_GUIDE.md), [manifest tujuh PDF](../../../output/pdf/user-guide/manifest.json), [PDF instalasi](../../../output/pdf/panduan-instalasi-lengkap-nusanet.pdf).
- Arsip terenkripsi, database tambahan dan data browser tetap privat; tidak dimasukkan ke Git. Target uji tidak dibersihkan dengan perintah penghapusan massal.

## Serah terima <!-- Handoff -->

Bagian aplikasi/dokumen serta regresi selesai diverifikasi pada b372f0d yang sudah di-push. Peninjauan teknis dan penerimaan manual Owner/platform selesai sesuai jawaban pengguna dan tambahan yang disetujui. Perubahan dokumentasi terbaru belum diotorisasi untuk push. Pemeriksaan laporan dijalankan ulang setelah persetujuan, dengan seluruh batas hasil lokasi tetap terlihat.

Catatan pelaksana regresi: putaran awal mewarisi lingkungan proses induk sehingga tidak digunakan sebagai bukti. Perbaikannya memaksakan seluruh variabel pengujian ke proses anak dan menolak lingkungan/database yang tidak cocok sebelum penyiapan data. Seluruh kelas pada putaran tersebut memakai transaksi; pembandingan ulang data tersimpan hanya menemukan penambahan izin/audit yang telah diotorisasi, seperti dirinci dalam bukti. Target uji baru dan log awal tetap privat, tanpa reset/penghapusan data.

Penerimaan hasil aplikasi selesai secara bersyarat. Langkah berikutnya adalah menyusun pemasangan nyata pada target/jalur yang dipilih pengguna. Penanganan dependensi ditunda pengguna. Pada tahap pemasangan berikutnya, buktikan layanan server, startup/reboot, cadangan terpisah/pemulihan dan satu pelanggan uji. Gateway hanya untuk Secure Tunnel; endpoint publik hanya untuk pemasangan Direct API-SSL. Penggunaan rutin tetap memerlukan hasil pemeriksaan lokasi. Gunakan bukti lulus yang masih berlaku; ulangi hanya ketika kode/lingkungan terkait berubah atau ada kegagalan/temuan baru.
