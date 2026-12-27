# Hasil peninjauan penerimaan Owner dan platform

Status: ACCEPTED_WITH_EXCEPTION
Task-ID: TASK-NN-024
Tanggal: 27 Desember 2026
Commit aplikasi: b372f0df8545d28832d74e250e8b37b3bcd3293a
Tujuan: serah terima aplikasi untuk dilanjutkan ke pemasangan nyata terbatas.

## Hasil yang diserahkan

Peninjauan teknis berdasarkan bukti yang sudah lulus selesai. Seluruh 526 kasus PHP dan 86 tes JavaScript memiliki bukti lulus gabungan. Sebelas pemeriksaan browser, pengujian dua CHR, pemulihan database/media terisolasi, beban 100/400/800 pelanggan, build serta panduan sudah tersedia. Tidak menjalankan ulang tes yang sumber dan lingkungannya tetap berlaku.

Tidak ada cacat aplikasi yang masih terbuka dalam hasil regresi tersebut. Pernyataan ini terbatas pada cakupan bukti; pengujian tidak menjamin semua pemasangan bebas kendala. Audit dependensi masih memiliki temuan dan **penanganannya ditunda pengguna**, bukan dinyatakan bersih.

## Hasil sesuai peran

Semua baris di bawah berarti lulus peninjauan bukti teknis. Ini tidak menyatakan pemilik usaha sudah mencoba sendiri setiap tombol atau menandatangani melalui akun aplikasi.

| Peran | Alur yang ditinjau | Hasil teknis dan acuan |
|---|---|---|
| Owner | Memilih operator, membaca data sendiri dan menolak data operator lain | Lulus: pengujian konteks, izin UI/server dan isolasi pada [regresi](evidence/regression-summary.json). |
| Owner | Pelanggan, impor, paket dan langganan | Lulus: regresi modul, popup dan komponen; [laporan](REPORT.md). |
| Owner | Tagihan bulanan, pembayaran, kuitansi dan laporan | Lulus: transaksi, pengulangan, proses bersamaan, rupiah bilangan bulat dan batas kelebihan pembayaran. |
| Owner | Ringkasan operasi dan ekspor pelanggan/tagihan/pembayaran | Lulus: penyaring, snapshot, operator, kedaluwarsa, pencabutan izin, perlindungan rumus CSV; [browser](evidence/browser-acceptance.json). |
| Owner | Membatasi Kasir/Admin Jaringan sesuai kewenangannya | Lulus: kontrol tidak berwenang tidak dirender, permintaan langsung tetap ditolak. |
| Owner | Membaca/mencatat keputusan kesiapan | Lulus: popup, fokus, 320 piksel, 15 pemeriksaan dan penolakan bukti tidak cukup. Keputusan pemilik menerima aplikasi bersyarat telah dicatat melalui percakapan. |
| Platform | Operator, peran dan akses Super System | Lulus: konteks operator tetap wajib, hak Super System diperiksa dan data antaroperator tetap terpisah. |
| Platform | Dukungan/impersonasi | Lulus: akun efektif, batas baca/tindakan dan audit; ekspor serta penandatanganan dibatasi sesuai aturan. |
| Platform | Local Connector, Secure Tunnel dan Direct API-SSL | Lulus pada alur perangkat lunak dan cakupan lab yang dicatat. Endpoint publik sebenarnya tetap belum diverifikasi. |
| Platform | Henti/pulih satu pelanggan dan pembacaan ulang hasil | Lulus pada dua CHR, termasuk isolasi router lain; [VS-023](../TASK-NN-023/REPORT.md). Modem pelanggan fisik belum diterima. |
| Platform | Cadangan/pemulihan dan penolakan kepercayaan lama | Lulus pada target terisolasi; [bukti pemulihan](evidence/recovery-runtime.json). Tidak memulihkan data aktif. |
| Platform | Kondisi setiap lapisan dan keputusan dua pihak | Lulus: keadaan belum diketahui tetap terlihat, izin penandatangan yang dicabut ditolak. Layanan pada server tujuan diperiksa ketika dipasang. |

## Ringkasan G01 sampai G15

| Pemeriksaan | Hasil aplikasi/lab | Yang dilakukan saat pemasangan nyata atau oleh pemilik |
|---|---|---|
| G01 Fondasi | Lulus pada build, skema dan regresi | Memastikan layanan SSR dan konfigurasi tujuan hidup. |
| G02 Arsitektur | Lulus peninjauan sumber | Menjaga kode/berkas lock sesuai versi yang diserahkan. |
| G03 Banyak operator | Lulus isolasi | Memastikan identitas/operator tujuan benar. |
| G04 Akses | Lulus peran/izin/dukungan | Menetapkan akun nyata yang berwenang. |
| G05 Pelanggan | Lulus modul/UI/impor | Memasukkan data awal yang telah diperiksa pemilik. |
| G06 Penagihan | Lulus transaksi dan integritas | Memeriksa satu siklus contoh dengan aturan usaha yang dipilih. |
| G07 Koneksi | Lulus alur tiga mode sesuai bukti | Menyiapkan dan memverifikasi mode yang benar-benar dipakai. |
| G08 Connector | Lulus protokol dan pengujian | Memasang layanan connector bila memilih Local Connector. |
| G09 Pembacaan router | Diterima sesuai laporan lab/VS-019 | Membaca identitas router dan akun pada lokasi sebenarnya. |
| G10 Pemetaan | Lulus izin, konflik dan target tepat | Menyetujui pemetaan pelanggan nyata melalui alur aplikasi. |
| G11 Penulisan jaringan | Lulus dua CHR | Henti/pulih satu pelanggan uji nyata setelah izin target jelas. |
| G12 Mode alternatif | Diterima dengan pengecualian publik VS-022/023 | Membuktikan jalur yang dipakai; endpoint publik hanya diperlukan bila memilih Direct API-SSL. |
| G13 Operasi | Lulus pemulihan terisolasi, kondisi dan ekspor | Menjalankan layanan otomatis, salinan cadangan terpisah dan latihan pemulihan pada tujuan. |
| G14 Pengalaman pengguna | Lulus browser/komponen/panduan | Pemilik meninjau kecocokan alur dengan penggunaan usahanya. |
| G15 Uji coba | Beban sintetis lulus; paket penerimaan tersedia | Penerimaan aplikasi bersyarat sudah disetujui pengguna; uji lapangan dilakukan pada tahap pemasangan. |

Temuan dependensi: **DEFERRED_BY_USER** berdasarkan arahan "temuan keamanan dependensi sementara abaikan dulu". Hasil audit historis tetap FAIL; tidak ada paket yang diubah atau hasil yang dihapus.

## Arti server dan gateway

- **Server aplikasi** adalah komputer lokal atau VPS yang menjalankan Laravel, PostgreSQL, penyimpanan privat, HTTPS, antrean, penjadwal dan SSR. Pemeriksaannya dilakukan pada mesin tujuan ketika aplikasi dipasang.
- **Gateway Secure Tunnel** adalah perantara sambungan ke MikroTik. Ini diperlukan hanya bila memilih mode Secure Tunnel. Jumlah gateway mengikuti kebutuhan/registry, bukan batas satu atau dua.
- **Local Connector** menghubungkan aplikasi dengan program connector di jaringan MikroTik; tidak memerlukan gateway Secure Tunnel.
- **Direct API-SSL** menghubungkan server langsung ke API-SSL MikroTik yang sah dengan TLS dan pembatasan sumber; tidak memerlukan gateway Secure Tunnel.

Ubuntu 12.04 yang sudah diuji tetap LAB_ONLY. Ketentuan itu tidak menghalangi pemilihan Local Connector untuk pemasangan nyata.

## Penyelesaian penerimaan hasil aplikasi

Persetujuan implementasi PLAN sudah ada. Keputusan pemilik atas hasil akhir dan batas penerimaan sebelum masuk tahap nyata telah dicatat melalui jawaban pengguna di bawah. Agen dapat menyelesaikan peninjauan teknis dan menyiapkan bukti, tetapi tidak membuat persetujuan bisnis, akun penandatangan atau hasil uji lapangan atas nama pemilik.

PLAN yang disetujui masih menyatakan VS-024 tidak COMPLETE sebelum uji coba operator/lingkungan dan keputusan nyata tersedia. Agar urutan menjadi **terima hasil aplikasi → pasang nyata terbatas → verifikasi lokasi → buka penggunaan**, perubahan batas itu disetujui pengguna melalui [tambahan penerimaan](ACCEPTANCE_ADDENDUM.md). PLAN beku dan hash persetujuannya tetap dipertahankan.

## Ruang lingkup keputusan yang disetujui pemilik

> Saya sebagai pemilik proyek/pihak yang berwenang atas penerimaan Owner dan platform menerima hasil aplikasi serta bukti laboratorium pada commit b372f0d secara bersyarat untuk dilanjutkan ke pemasangan nyata terbatas. Penanganan dependensi ditunda. Pemeriksaan server, koneksi yang dipilih, cadangan dan satu pelanggan uji diselesaikan saat pemasangan sebelum penggunaan rutin. Saya memahami bahwa hasil lab tidak menyatakan seluruh pemasangan nyata sudah diuji.

Status keputusan: **DITERIMA BERSYARAT**. Teks di atas merangkum ruang lingkup yang dimintakan persetujuan, bukan kutipan jawaban pengguna. Jawaban pengguna persis pada 27 Desember 2026 adalah **"Saya berwenang dan menerima bersyarat"**. Pengguna menyatakan berwenang mewakili penerimaan Owner/platform. [APPROVAL.md](APPROVAL.md) mencatat persetujuannya.

Persetujuan melalui percakapan dicatat sebagai penerimaan manual proyek. VS-024 COMPLETE/ACCEPTED_WITH_EXCEPTION; penggunaan rutin pada lokasi tetap harus diverifikasi saat pemasangan. Riwayat popup aplikasi tetap memakai akun nyata dan aturan dua akun; tidak dibuatkan catatan seolah pengguna telah masuk atau menandatangani dengan akun lain.
