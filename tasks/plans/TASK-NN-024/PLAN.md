# Rencana - laporan, pemulihan cadangan, dan kesiapan uji coba

Status: DRAFT
Task-ID: TASK-NN-024
VS: VS-024
Label: NUSANET-DOMAIN
Tanggal: 27 Desember 2026
Commit-Dasar: 8300bcff77107026c76524c45595de5b22a8e713

## Tujuan dan batas pekerjaan <!-- Goal and Scope -->

Menyediakan laporan dan ekspor sesuai peran, kondisi sistem yang dapat dipercaya, serta pemulihan cadangan yang mewajibkan pemeriksaan ulang jaringan. Hasil akhir dilengkapi bukti beban, pemulihan, panduan dan keputusan lanjut/tunda uji coba. Tenant berarti operator pengguna aplikasi; data setiap operator tetap terpisah.

Pengguna meminta "ok, kerjakan VS-024" setelah hasil VS-022/023 dikirim ke origin/main. Rencana ini memperbarui draf 26 Desember sesuai kode dan penerimaan terbaru. Persetujuan rincian rencana dicatat terpisah; perintah memulai tugas tidak mengisi persetujuan secara otomatis.

Dependensi VS-022 dan VS-023 sekarang COMPLETE / ACCEPTED_WITH_EXCEPTION sesuai REPORT/check-report masing-masing. Kemajuan yang diterima 24/25. Usulan perubahan urutan lama pada [CHANGE_REQUEST](CHANGE_REQUEST.md) tetap SUPERSEDED_BY_USER dan tidak diperlukan lagi. Pengecualian endpoint publik tetap DEFERRED_BY_USER/NOT_VERIFIED; perangkat/modem pelanggan fisik belum diuji pada alur tulis. Batas tersebut tetap terlihat pada pemeriksaan kesiapan VS-024.

Tidak mencakup perubahan MikroTik/VM/gateway, pengujian tulis perangkat, pembukaan port publik, pembelian infrastruktur, pemasangan dependensi, pembayaran otomatis, fitur OLT/ONT, atau penerapan produksi. Tidak menjalankan pemulihan yang menimpa database/media aktif. Alur VS-023 yang sudah ada diintegrasikan dengan pengaman pemulihan, bukan diimplementasikan ulang.

## Dependensi dan dasar yang tersedia <!-- Dependencies -->

- [Spesifikasi VS-024](../../../docs/blueprint/vertical-slices/specifications/VS-024.md), [DOM-008](../../../docs/blueprint/domains/DOM-008.md), BR-015/016 dan BR-073 sampai BR-080.
- [CT-008](../../../docs/blueprint/contracts/FOUNDATION_CONTRACTS.md), [CT-037 sampai CT-040](../../../docs/blueprint/contracts/REPORTING_CONTRACTS.md), ADR-016/020/021/022.
- Ruang kerja WS-P01/P09/P10/P11 dan WS-T01/T10/T18 pada rancangan yang sudah disetujui. Gunakan komponen dan navigasi yang sama; tidak perlu merancang ulang aplikasi.
- [Penerimaan G01-G15](../../../docs/blueprint/acceptance/ACCEPTANCE_GATES.md), katalog T-025 sampai T-027 dan T-104 sampai T-114, serta panduan operasi pencadangan, penerapan dan keamanan.
- [Pemetaan kode aktual](ASSESSMENT.md) membedakan fasilitas yang diwarisi dan kekurangan yang perlu ditutup. Ketersediaan kode tidak sama dengan bukti pemulihan atau produksi.
- Bukti virtual LAB-004 tetap dibedakan dari perangkat pelanggan fisik. Router tetap LIMITED dan Ubuntu lama LAB_ONLY. Tidak menambah label SUPPORTED melalui tugas laporan.
- [REPORT VS-023](../TASK-NN-023/REPORT.md) dan [matriks virtual-produksi](../../../docs/network/PRODUCTION_COMPATIBILITY.md) menjadi dasar pengamanan tugas tulis. Hasil 27 tes/292 pemeriksaan, 12 pemeriksaan browser dan dua CHR adalah bukti sebelumnya; ulangi hanya bagian yang terdampak perubahan VS-024 serta regresi akhir yang diwajibkan.

## Perubahan terencana <!-- Planned Changes -->

### 1. Pelaporan dan ekspor yang dapat digunakan

- Tambah modul DOM-008 `app/Modules/NusaNet/ReportingOperations` sesuai penemuan modul NusaCore, dengan Action/Query, Policy, rute Web, pengisi izin dan data contoh yang aman. Controller hanya meneruskan permintaan; modul menggunakan kontrak/Query pemilik domain, bukan menulis tabel domain lain.
- Lengkapi dasbor platform dan operator yang sudah ada: jumlah operator/pelanggan, ringkasan tagihan/pembayaran, jalur koneksi, router dan tugas. Tampilkan waktu pengamatan, masa berlaku serta keadaan kosong/usang/tidak diketahui. Gunakan agregasi dan paginasi; tidak memuat seluruh daftar layanan untuk kartu angka.
- Lengkapi ekspor pelanggan, tagihan dan pembayaran dengan kolom/penyaring yang diizinkan. Gunakan layanan ekspor privat yang ada, pemeriksaan operator/pelaku saat permintaan, pengerjaan dan unduhan, batas 10.000 baris, masa berlaku serta perlindungan rumus CSV. Jangan mengekspor kredensial, token, data operator lain atau cadangan penuh. Jangan menambahkan rute REST di luar daftar yang disetujui.
- Pertahankan laporan penagihan VS-014 dan perhitungan uang bilangan bulat; metrik tidak menjadi sumber kebenaran transaksi. Rupiah dan tanggal memakai format manusiawi yang sudah tersedia.

### 2. Kondisi setiap lapisan dan keputusan uji coba

- Gabungkan kondisi aplikasi/database/SSR/antrean/penjadwal dengan ringkasan connector, profil koneksi, router dan tugas melalui Query pemilik domain. Status connector ONLINE tidak membuktikan router dapat dijangkau; hasil lama tidak berubah menjadi sehat hanya karena halaman dimuat ulang.
- Batasi rincian platform dan operator sesuai Policy. Jangan membocorkan host privat, kredensial atau keluaran proses. Pemeriksaan Web tidak menjalankan perintah atau sambungan RouterOS bebas.
- Sediakan daftar penerimaan G01-G15, referensi bukti, versi/commit, penanggung jawab, risiko dan keputusan lanjut/tunda. Simpan riwayat keputusan yang diaudit. Bukti hilang/kedaluwarsa/dependensi belum diterima menghasilkan tunda/bersyarat; tidak ada persetujuan produksi otomatis atau tanda tangan yang direkayasa.
- Super System/Super Admin melihat kondisi sesuai haknya; Owner meninjau cakupan operatornya. Persetujuan pemilik produk/operator diperlukan pada penerimaan nyata. Akun developer tidak menggantikan persetujuan pemilik operator dengan sendirinya.

### 3. Pemulihan aman dan pemeriksaan ulang jaringan

- Pertahankan pencadangan terenkripsi NusaCore, autentikasi ulang Super System, kompatibilitas arsip, mode pemeliharaan, penguncian data, cadangan pengaman dan pemulihan kegagalan. Perubahan fondasi diberi label NUSACORE-DELTA; aturan domain tetap NUSANET-DOMAIN.
- Tambahkan titik integrasi pemulihan untuk domain jaringan, tanpa menonaktifkan pelindung riwayat/binding database. Simpan penanda generasi pemulihan secara tahan lama di luar isi arsip yang dipulihkan, sehingga mengembalikan cadangan lama tidak menghidupkan kepercayaan lama.
- Setelah pemulihan berhasil maupun pemulihan balik setelah kegagalan: batalkan keabsahan sesi/token yang semestinya, termasuk akses pelanggan, bukti profil/router dan pekerjaan/lease lama; tahan operasi jaringan sampai pemeriksaan baru selesai. Jangan menghapus atau mengubah pengamatan historis yang tidak dapat diedit; gunakan penanda validasi/generasi terpisah.
- Connector harus membuktikan akses yang masih sah dan mengirim sinyal baru; bukti aktivasi/verifikasi Direct API-SSL/Secure Tunnel harus diperbarui; pemeriksaan router wajib membaca identitas/kemampuan kembali. Paket yang terlambat, pekerjaan yang sudah dipinjam dan keputusan sebelum pemulihan tidak boleh diterima sebagai bukti baru.
- Integrasikan penanda generasi dengan permintaan, peminjaman, izin pelaksanaan (ACK), hasil, jurnal/pemulihan connector dan proses antrean server. Generasi atau penanda privat hilang/tidak cocok berarti tahan operasi sampai rekonsiliasi; token/identitas dari arsip tidak cukup untuk kembali dipercaya. Jika protokol/paket berubah, gunakan negosiasi versi dan perbarui dokumentasi serta paket Windows/Linux; paket lama tidak memperoleh izin tulis dengan melewati pemeriksaan.
- Hentikan pemberian izin baru sebelum penggantian data. Tunggu izin singkat yang telah diterbitkan berakhir dan proses aktif keluar dari bagian yang dikunci. Setelah pemulihan, keputusan/pekerjaan lama tetap riwayat; hasilnya tidak dianggap keadaan router terkini. Status akhirnya tidak diubah dengan melonggarkan trigger pelindung riwayat.
- Cakup jalur berhasil, kegagalan dengan cadangan pengaman dan proses mati di antara pemulihan database dengan pemasangan pengaman domain. Aplikasi tetap dalam pemeliharaan atau menahan operasi jika pemulihan belum lengkap. Jangan membuka aplikasi lebih dahulu lalu mencoba membatalkan tugas lama sesudahnya.
- Inventarisasikan hal yang tidak berada dalam cadangan database/media: kunci aplikasi, registry/CA privat, konfigurasi layanan serta kredensial lokal connector. Dokumentasikan penyimpanan terpisah yang aman dan pemeriksaan kecocokannya. Jangan menyalin rahasia ke Git atau arsip ekspor tenant.

### 4. Pengujian pemulihan dan kapasitas terisolasi

- Sediakan pelaksana uji yang menolak database/media aktif. Gunakan database dan direktori privat khusus berawalan tugas ini; tidak memakai ulang database browser saat tes fitur berjalan. Pengisian data sintetis hanya pada tempat uji tersebut.
- Target yang diajukan: database baru berawalan `nusanet_vs024_` pada PostgreSQL lokal dan berkas kerja di `storage/app/private/vs024/`. Pelaksana memeriksa konfigurasi aktif, nama database, server/port, identitas penanda tugas dan jalur absolut yang telah diselesaikan sebelum setiap operasi berisiko. Jika target yang bernama sama sudah ada tanpa penanda yang cocok, hentikan operasi; jangan menimpa atau menghapusnya. Cadangan/media/penanda generasi/berkas pemeliharaan/cache/pengunci uji dipisahkan dari aplikasi aktif. Pembersihan target uji memerlukan pemeriksaan ulang target.
- Jalankan pencadangan nyata, perubahan data uji, pemulihan dan pembandingan invariant pelanggan/langganan/tagihan/pembayaran/media; periksa login/token, kondisi jaringan dan pekerjaan sebelum/sesudah. Uji arsip rusak/tidak cocok serta kegagalan yang dikendalikan dan pemulihan pengaman. Operasi `pg_restore --clean` hanya boleh menyasar database uji yang identitasnya telah diperiksa, tidak pernah database aktif. Jika penciptaan target uji belum diizinkan lingkungan, laporkan kebutuhan tersebut sebelum menjalankan pemulihan.
- Ukur skenario 100, 400 dan 800 pelanggan per operator serta paling sedikit dua operator sintetis. Catat perangkat, jumlah permintaan, waktu respons persentil 50/95, kesalahan, kueri dan memori pada dasbor, daftar, laporan/ekspor dan pembuatan tagihan aman diulang. Mulai dengan 5 pengguna bersamaan; pengukuran lebih besar harus dinyatakan terpisah dari kapasitas nyata produksi.
- Batas penerimaan aplikasi yang diusulkan: tidak ada kebocoran/efek ganda/selisih rupiah; nol kesalahan tak terduga; persentil 95 halaman baca maksimal 2 detik pada lingkungan uji yang dicatat; ekspor 800 pelanggan selesai maksimal 60 detik. Angka ini target uji, bukan janji kapasitas server produksi.
- Ukur durasi pencadangan/pemulihan aktual. Usulan RPO 24 jam (batas kehilangan data) dan RTO 60 menit (target waktu pemulihan) harus disetujui pemilik sebelum digunakan sebagai kebijakan produksi. Salinan di luar server utama, retensi dan pemantauan belum dianggap ada hanya karena prosedur ditulis.

### 5. UI, panduan dan penyerahan

- Gunakan halaman/tabel/dialog NusaCore, 11 tema dan bantuan mengambang; semua kontrol tanpa izin tidak dirender. Izin server, konteks operator, akun aktif/terverifikasi dan batas impersonasi tetap wajib. Super System melihat menu sesuai pengecualian yang disetujui, tanpa melewati keselamatan objek/data.
- Perbarui panduan sumber tunggal beserta PDF peran yang terdampak, screenshot tanpa rahasia, panduan operator awam untuk ekspor, membaca kondisi, pemulihan terisolasi dan keputusan uji coba.
- Catat REPORT sesuai hasil sebenarnya, periksa dengan check-report dan perbarui status/serah terima. Buat commit setelah bagian selesai; push hasil baru memerlukan otorisasi tersendiri. Instruksi push pada awal sesi sudah dipenuhi untuk kemajuan sebelum VS-024.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

| Area | Bukti yang harus tersedia |
|---|---|
| Dasbor/keadaan | Angka cocok sumber domain, cakupan platform/operator, peran, observed_at dan hasil usang/UNKNOWN; kueri tidak bertambah per baris. |
| Ekspor | Operator/pelaku/izin berubah, unduhan kedaluwarsa, manipulasi kolom/ID, antrean gagal, 800 baris, rumus CSV dan data rahasia. |
| Pemulihan | Arsip benar/rusak/skema salah, pemulihan pengaman, sesi/token lama ditolak, generasi lama ditolak, riwayat tetap, semua transport wajib verifikasi ulang. |
| Jaringan | Connector hidup/router tak terjangkau, autentikasi gagal, tunnel putus dan pekerjaan terlambat tetap dibedakan; tanpa menulis router nyata. |
| Keamanan | Policy/isolasi dua operator, impersonasi, permintaan palsu, audit pelaku asli/efektif, rahasia pada props/old input/log/unduhan. Tinjau dependensi tanpa pembaruan otomatis. |
| Kapasitas | Data sintetis 100/400/800, lingkungan/hasil kueri/waktu/memori dicatat, transaksi tetap benar; bukan bukti pelanggan nyata. |
| Regresi | Spesifikasi VS-024 mewajibkan regresi penuh: satu pelaksanaan akhir suite aplikasi/Go setelah integrasi stabil, build/SSR dan TypeScript. Ulangi hanya kegagalan atau bagian yang berubah, bukan ritual tiap tahap. |
| Browser/panduan | Desktop/320 piksel, keyboard/fokus, kontrol tersembunyi per peran, keadaan kosong/usang/gagal dan konsol; PDF diperiksa tampilan dan isinya. |
| Uji coba | Pemilik operator memeriksa alur global/per peran; referensi bukti, risiko dan keputusan lanjut/tunda ditandatangani oleh pihak sebenarnya. |

Bagian aplikasi dan pemulihan lab dapat dikerjakan setelah rencana disetujui. **VS-024 tidak berstatus COMPLETE/PASS produksi sebelum matriks jaringan yang dijanjikan terpenuhi, uji coba operator dilaksanakan dan keputusan nyata tersedia.** Dependensi VS-022/023 telah diterima dengan batasnya sendiri; pengecualian itu tidak otomatis menghapus syarat penerimaan VS-024. Jika syarat akhir belum terpenuhi, REPORT tetap IN_PROGRESS dan kesiapan produksi TUNDA. Jumlah pelanggan sintetis tidak menggantikan penerimaan operator. Keputusan TUNDA boleh dicatat dengan alasan sebenarnya; tidak dibuat menjadi persetujuan produksi atas nama pengguna.

## Risiko dan pemulihan perubahan <!-- Risks -->

- Pemulihan adalah operasi berisiko. Pelaksana uji memeriksa nama/identitas database, lingkungan, direktori dan konfirmasi tepat sebelum operasi; tanpa target terisolasi yang terbukti tidak menjalankan restore.
- Pemulihan dapat mengembalikan token/bukti lama. Tahan penerimaan pekerjaan sampai penanda generasi baru dan pembatalan bukti selesai; jangan hanya mengandalkan waktu kedaluwarsa atau menyetel ulang cap waktu.
- Perubahan fondasi harus berupa titik integrasi kecil dengan pengujian dan label NUSACORE-DELTA; tidak mengedit repositori sumber nusacore. Penyesuaian jaringan melalui Action domain dan migrasi aditif, dengan cadangan sebelum migrasi.
- Kegagalan migrasi/fitur mempertahankan cadangan dan status pemeliharaan bila integritas meragukan. Jangan menjalankan down/reset/migrate:fresh pada database aktif. Penanda pengamanan tidak boleh dihapus dengan mengembalikan kode lama tanpa prosedur pemulihan yang ditinjau.
- Beban pada server lokal tidak membuktikan kapasitas VPS. Parameter, ambang dan hasil aktual harus tercatat, termasuk hasil yang tidak lulus.
- Endpoint publik dan uji coba lapangan belum tersedia. Alur tulis VS-023 lulus pada dua CHR; modem fisik dan lingkungan tujuan tetap belum terbukti. Gateway Ubuntu lama belum memulihkan konfigurasi dua peer secara otomatis setelah reboot. VS-024 ini tidak mengubah gateway tersebut; kekurangan itu tetap tercatat pada keputusan kesiapan.

## Persetujuan yang diminta

Setujui rencana versi 27 Desember ini untuk implementasi laporan/ekspor, kondisi berlapis, keputusan uji coba, pengaman setelah pemulihan, migrasi aditif setelah cadangan, serta pembuatan/pemulihan database dan direktori uji khusus yang telah diperiksa. Usulan perubahan urutan lama tidak diajukan kembali. Target RPO/RTO di atas tetap usulan sampai kebijakan operasional produksi disetujui. Persetujuan tidak mencakup penimpaan database aktif, operasi perangkat, perubahan VM/gateway, penerapan produksi atau push hasil VS-024.

Sesuai AGENTS.md dan ADR-022, implementasi dimulai setelah persetujuan eksplisit terhadap rencana konkret ini dicatat pada APPROVAL.md dan check-plan lulus. Tidak ada persetujuan yang dicatat atas nama pengguna.
