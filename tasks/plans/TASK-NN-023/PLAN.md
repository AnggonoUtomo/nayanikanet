# Rencana - penghentian dan pemulihan layanan per pelanggan

Status: DRAFT
Task-ID: TASK-NN-023
VS: VS-023
Label: NUSANET-DOMAIN
Tanggal: 26 Desember 2026
Commit-Dasar: d7cb47f

## Tujuan dan batas pekerjaan <!-- Goal and Scope -->

Admin Jaringan dapat menghentikan atau memulihkan satu layanan pelanggan yang pemetaan PPPoE-nya sudah MANAGED, yaitu disetujui untuk dikelola aplikasi. Tindakan memerlukan alasan/konfirmasi, target tepat, keputusan terbaru dan pembacaan ulang hasil di router. Owner membaca riwayat sesuai rancangan; Super System mengikuti pengecualian hak yang disetujui dengan konteks operator dan keselamatan objek tetap wajib.

Hasil bagi pengguna: popup pada layanan/pelanggan/akun PPPoE, halaman tugas jaringan beserta status dan hasil sebelum/sesudah, pembatalan pekerjaan yang belum menulis, serta pemeriksaan hasil bila koneksi putus. Pemulihan berhasil berarti akun PPP secret aktif; pelanggan belum tentu terhubung.

Tiga jalur memakai aturan yang sama: Local Connector, Secure Tunnel dan Direct API-SSL. Endpoint publik nyata belum tersedia; bagian tersebut tetap DEFERRED_BY_USER/NOT_VERIFIED sesuai keputusan VS-022. Jangan memakai alamat privat lab sebagai endpoint publik atau mengendurkan TLS/batas IP.

Tidak mencakup tindakan otomatis/massal, pembuatan/penghapusan akun secret, perubahan kata sandi/profil PPP, firewall/antrean/skrip bebas, pengelolaan OLT/ONT, perubahan nominal/tagihan/pembayaran, penulisan ke pelanggan nyata, pemasangan image/dependensi baru atau penerapan produksi.

## Dependensi dan dasar aktual <!-- Dependencies -->

- VS-020 pemetaan terkelola dan VS-021 diterima. [REPORT VS-022](../TASK-NN-022/REPORT.md) PASS/check-report lulus pada d7cb47f dengan ACCEPTED_WITH_EXCEPTION. [Keputusan pengecualian](../TASK-NN-022/CHANGE_REQUEST.md) tidak mengizinkan penulisan PPP; rencana ini meminta persetujuannya secara terpisah.
- [VS-023](../../../docs/blueprint/vertical-slices/specifications/VS-023.md), [DOM-007](../../../docs/blueprint/domains/DOM-007.md), [CT-034/035/036](../../../docs/blueprint/contracts/ROUTER_CONTRACTS.md), BR-067 sampai BR-072, ADR-010/019 dan cetak biru bagian 13-14.
- WS-T03/T08/T14/T15, [penerimaan jaringan N07-N11](../../../docs/blueprint/acceptance/NETWORK_ACCEPTANCE.md) dan protokol connector/pembaca yang berlaku. Rancangan aplikasi sudah disetujui; tidak merancang ulang navigasi/tema.
- [Pemetaan kode](ASSESSMENT.md): pemetaan, identitas router, tiga transport baca, protokol lease/revisi dan BillingEligibility tersedia. Pelaksana penulisan, keputusan jaringan per pelanggan, penghentian darurat dan halaman tugas belum ada.
- Router tetap LIMITED. Verifikasi kemampuan tulis akan dicatat untuk versi/model/target lab tepat, bukan menaikkan seluruh keluarga RouterOS menjadi SUPPORTED. Ubuntu lama tetap LAB_ONLY.

## Perubahan terencana <!-- Planned Changes -->

### 1. Penghentian satu pelanggan dari popup sampai hasil terverifikasi

- Tambah keputusan per akun jaringan, tugas operasi dan percobaan/pengamatan sebelum/sesudah di modul RouterOperations. Gunakan ULID, operator_id, target router/nama pengguna, identitas pemetaan/langganan, revisi, binding transport, pelaku asli/efektif, alasan, kunci idempotensi dan waktu. Riwayat yang telah tercatat tidak ditulis ulang.
- Tambah Action/Query dan Policy dengan izin `tenant.network-jobs.*`. Admin Jaringan meminta tindakan; Owner hanya membaca sesuai WS-T15. Super System mendapat seluruh izin dengan konteks operator yang sah, tanpa melewati status data. Sesi impersonasi tidak mendapat hak tulis jaringan tambahan.
- Status minimal PENDING, VALIDATING, RUNNING, VERIFYING, SUCCEEDED, PENDING_CONNECTION, FAILED, CANCELLED dan SUPERSEDED. Cegah tugas aktif ganda per target dengan penguncian/revisi dan kendala database. Permintaan ulang identik tidak membuat tindakan baru; kunci sama dengan isi berbeda ditolak.
- Sebelum setiap tahap mutasi: periksa pelaku/izin, operator, MANAGED dan kolom disabled yang dikelola, status pelanggan/langganan, seluruh penahanan, profil/akses aktif, identitas versi/model/router, revisi keputusan/pemetaan/binding dan penghentian darurat. Jangan memanggil router di dalam transaksi database.
- Baca akun PPPoE tepat berdasarkan router dan nama pengguna, cocokkan fingerprint/profil/service serta ambil `.id` terkini. Nama ganda, akun hilang, profil/service berubah atau identitas meragukan menahan penulisan. `.id` lama dari database tidak dipakai sebagai target langsung.
- Nonaktifkan hanya kolom disabled akun tersebut melalui `/ppp/secret/set`. Jika ada sesi PPPoE dengan nama yang sama pada router yang sama, baca ID terkini dan akhiri hanya sesi tepat melalui `/ppp/active/remove`. Jangan menyentuh sesi SSTP, akun lain atau router lain.
- Baca ulang akun dan sesi. Hanya hasil yang membuktikan keadaan sesuai target menjadi SUCCEEDED. Jika akun sudah nonaktif, jangan menulis ulang tanpa perlu; tetap periksa sesi dan hasil akhir.

### 2. Pemulihan dan penyelarasan yang aman

- Pemulihan adalah permintaan manual baru, bukan akibat otomatis pembayaran. Tampilkan indikator kelayakan dari domain Billing tanpa memberikan hak mengubah nominal kepada Admin Jaringan.
- Aturan awal yang diajukan untuk persetujuan: CLEAR dapat dipulihkan setelah seluruh penahanan lain lulus; CHECK atau HAS_BALANCE menahan pemulihan. NO_INVOICE dapat dipulihkan dengan alasan/konfirmasi otorisasi manual untuk layanan yang belum memiliki tagihan. Tidak menambah alur penghapusan tunggakan atau persetujuan bisnis baru di luar ini.
- Aktifkan hanya disabled pada akun tepat dan baca ulang hasilnya; jangan membuat sesi atau memaksa modem terhubung. Status akun aktif dipisahkan dari sesi pelanggan ONLINE/OFFLINE/UNKNOWN.
- Pisahkan identitas stabil pemetaan dari nilai disabled yang memang dikelola. Perubahan oleh tugas sah dicatat sebagai hasil/keadaan baru, tanpa mengharuskan lepas/persetujuan ulang pemetaan untuk setiap penghentian. Perubahan manual di luar keputusan terdeteksi sebagai perbedaan, bukan diam-diam dianggap hasil aplikasi. Profil/service/target berubah tetap konflik.
- Batas waktu setelah penulisan menghasilkan VERIFYING/PENDING_CONNECTION. Penyelarasan berikutnya hanya membaca untuk mengetahui hasil sebelumnya. Dilarang meminjamkan ulang penulisan yang telah dikonfirmasi hanya karena worker berhenti atau lease habis. Percobaan baru membutuhkan hasil baca dan keputusan/revisi terbaru yang sah.

### 3. Pembayaran, keputusan baru dan penghentian darurat

- Pembayaran terkonfirmasi tetap sah ketika router gagal. Domain Billing menyediakan perubahan keadaan/revisi melalui kontrak internal, tanpa menulis tabel jaringan langsung atau memulihkan layanan otomatis.
- Pembayaran atau keputusan baru selama penghentian memaksa evaluasi ulang. Tugas lama yang belum menulis menjadi SUPERSEDED; hasil lama tidak menggantikan keputusan terbaru. Jika penulisan sudah mungkin terjadi, lakukan pembacaan ulang dan tampilkan perbedaannya. Tidak mengarang bahwa tindakan fisik yang sudah terjadi dapat dibatalkan hanya dengan status database.
- Super System/Super Admin berizin dapat mengaktifkan penghentian darurat terpusat dan diaudit. Tahan permintaan penghentian baru serta tahap penghentian yang belum menulis. Pembacaan dan pemulihan yang memenuhi seluruh penahanan tetap boleh. Tidak memulihkan seluruh pelanggan otomatis.
- Tolak perpindahan binding/release pemetaan yang akan menyebabkan pekerjaan tulis aktif kehilangan konteks tanpa penanganan eksplisit. Keputusan pembatalan/revisi tetap dicatat; hasil dari binding/lease lama tidak boleh diterapkan. Jangan mengubah ID atau riwayat tugas lama untuk menyamarkannya sebagai tugas baru.

### 4. Pelaksana dan akses setiap transport

- Pertahankan pembaca dan akun read,api yang ada. Tambah adapter penulisan dengan daftar operasi sempit serta pembacaan sebelum/sesudah; tidak menambah kemampuan tulis pada endpoint penemuan data atau menerima perintah RouterOS bebas.
- Local Connector menyimpan akses penulisan hanya pada penyimpanan privat lokal yang sudah ada. Tambah endpoint tugas jaringan connector yang terversi, bertanda tangan dan terikat operator/profil/instalasi/target/revisi/lease. Payload tidak membawa kata sandi. Simpan tanda pengiriman lokal secara andal sebelum mutasi; setelah crash, minta keputusan terbaru dan baca hasil dahulu.
- Usulan paket connector 0.5.0 mengiklankan kemampuan tugas jaringan baru. Server menolak penulisan dari 0.4.1 atau versi yang tidak mendukungnya. Pembacaan/diagnostik lama tetap kompatibel sesuai matriks eksplisit; jangan melonggarkan pemeriksaan menjadi menerima seluruh versi mendatang. Perbarui seluruh titik gerbang versi yang terdampak secara konsisten.
- Secure Tunnel/Direct API-SSL memakai registry program/target tepercaya dan akses tulis terpisah yang terenkripsi pada server. Popup tidak menerima executable, host tambahan atau perintah bebas. Tetap terikat sertifikat, sumber, identitas dan revisi. Rahasia tidak masuk antrean, props, old input, audit, log, argumen proses, screenshot atau Git.
- Gunakan proses dengan batas waktu/keluaran dan satu percobaan mutasi; panggilan jaringan di luar transaksi. Seragamkan hasil tiga transport tanpa membuat connector palsu untuk mode server.

### 5. UI, data contoh dan panduan

- Lengkapi WS-T03/T08/T14/T15 menggunakan komponen NusaCore, tabel/paginasi, Sonner dan popup yang mudah dipakai melalui keyboard. Tampilkan pelanggan, target, alasan, kelayakan, status tugas, hasil sebelum/sesudah dan waktu manusiawi.
- Tombol/link tanpa izin tidak dirender; server tetap menolak URL langsung. Admin/Kasir tidak melihat tindakan jaringan tanpa hak. Owner melihat riwayat tanpa kontrol tulis yang dilarang. Jangan menampilkan hasil tertunda sebagai sudah berhasil.
- Tambah data contoh non-operasional, izin/seeder, audit setiap tahap dan bantuan mengambang. Perbarui sumber tunggal panduan, screenshot tanpa rahasia serta PDF peran yang terdampak.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

| Area | Syarat yang dibuktikan |
|---|---|
| Target/kewenangan | Dua operator dan nama PPP sama pada router berbeda; MANAGED saja; peran, akun nonaktif, izin dicabut, impersonasi; target hilang/ganda dan `.id` berubah. |
| Keputusan/tugas | Permintaan ganda, pekerja ganda, revisi/lease/binding lama, pembatalan, release/perpindahan bersamaan, hasil diulang dan keputusan lebih baru. |
| Hasil ambigu | Waktu habis sebelum/sesudah mutasi, worker crash sesudah konfirmasi, putus/sambung; baca ulang dahulu, tidak mengulang mutasi buta. |
| Bisnis | Pembayaran saat penghentian, saldo CLEAR/HAS_BALANCE/CHECK/NO_INVOICE, penahanan dan penghentian darurat; tidak ada pemulihan otomatis atau perubahan uang karena router. |
| Tiga transport | Daftar operasi, versi/kemampuan, penolakan target/rahasia/CA/nama/sumber salah, hasil identik; public endpoint nyata tetap NOT_VERIFIED. |
| Lab aktual | Dua CHR LAB-004, akun pelanggan lab tepat; hentikan, periksa akun/sesi, pulihkan dan periksa ulang; akun/router operator lain tetap sama. Bukan pelanggan fisik atau uji endpoint publik. |
| UI/panduan | Browser desktop/320 piksel, dialog/fokus, kontrol tersembunyi, status tertunda/gagal/usang/berhasil dan konsol; TypeScript/build/Pint, pemeriksaan tampilan PDF. |
| Regresi | Tes domain yang dipengaruhi pemetaan, billing, koneksi dan connector; Go adapter/protokol. Pakai ulang bukti lain yang masih berlaku, ulangi hanya perubahan/kegagalan yang relevan. |

Penerimaan: Admin Jaringan memproses satu pelanggan dari popup sampai hasil router yang dibaca ulang, kegagalan aman, keputusan terbaru berlaku dan seluruh audit tersedia. Alur aplikasi tiga transport harus diperiksa. Cakupan lab nyata, hasil sintetis dan bagian publik yang ditunda dicatat terpisah. Tidak memberi label produksi/SUPPORTED hanya karena tes lab lulus.

Karena endpoint publik belum tersedia, rencana ini juga mengajukan [batas penerimaan virtual VS-023](CHANGE_REQUEST.md): alur perangkat lunak tiga transport diuji, adapter penulisan yang sama diuji pada dua CHR nyata di jaringan privat lab, sedangkan jalur Direct API-SSL publik yang sebenarnya tetap NOT_VERIFIED sampai tersedia. Penerimaan dengan pengecualian ini hanya berlaku jika pengguna menyetujui rencana beserta batas tersebut; bukan perluasan otomatis pengecualian VS-022. Jika bukti di luar bagian yang dikecualikan belum terpenuhi, REPORT tetap IN_PROGRESS.

## Target uji perangkat yang diminta dalam persetujuan

Hanya VM CHR yang telah tersedia pada LAB-004 dan gateway salinannya:

- CHR6 UUID fe3a4109-33d6-468e-b796-172c92e83dfa, RouterOS 6.49.24, akun PPP lab `lab004-customer-6`.
- CHR7 UUID 5ec2a5b7-4d9d-4ee6-bd86-98e861a06f7a, RouterOS 7.25.3, akun PPP lab `lab004-customer-7`.
- Gateway UUID e79a7d15-5965-4f41-b83c-7b0bf3da179a. Tidak mengubah VM Ubuntu asal atau MikroTik fisik.

Persetujuan mencakup pembuatan akun API tulis khusus lab dengan hak minimum read,write,api, penyimpanan akses secara privat, serta perubahan disabled/pengakhiran sesi hanya pada dua akun PPP lab di atas. Akun baca lama tidak dinaikkan haknya. Catat konfigurasi sebelum/sesudah; pulihkan akun PPP ke keadaan awal aktif setelah uji. Jangan menonaktifkan antarmuka, mengubah firewall/router, membuat akun PPP baru atau mengubah sandi PPP.

Target aplikasi memakai operator/data lab terisolasi di database testing; pemetaan harus dibentuk melalui alur persetujuan normal hingga MANAGED. Tidak menanam bukti persetujuan langsung ke tabel untuk menghindari validasi. Tidak menggunakan data pelanggan produksi.

## Risiko dan pemulihan perubahan <!-- Risks -->

- Penulisan dapat memutus sesi. Uji otomatis hanya memakai target CHR tetap yang telah diverifikasi UUID/identitasnya; gagal tertutup jika perangkat/akun berbeda. Penulisan fisik memerlukan otorisasi dan rencana terpisah.
- Hak read,write,api tetap dapat memberi kemampuan RouterOS lebih luas daripada kebutuhan aplikasi; batas perintah dan target pada pelaksana wajib, kredensial tidak boleh diberikan kepada browser. Tidak memberi policy/sensitive/reboot.
- Hasil ambigu tidak dipaksa sukses atau diulang otomatis. Jika hasil tak dapat dibaca, pertahankan UNKNOWN/PENDING_CONNECTION dan catat langkah pemeriksaan.
- Migrasi bersifat aditif dengan cadangan terenkripsi serta pembandingan data lama sebelum pemasangan. Jangan menjalankan reset/migrate:fresh/migrasi balik yang menghapus riwayat pada database aktif.
- Pemulihan schema/data melalui cadangan bukan pengujian tugas ini. Perubahan kode tidak boleh menjalankan ulang tugas penulisan lama. Pemulihan operasional memakai keputusan baru setelah hasil sebelumnya diketahui, bukan membalik kolom database agar seolah-olah router kembali aktif.
- Gateway Ubuntu lama dan endpoint publik yang belum tersedia tetap membatasi bukti. Keamanan setelah pemulihan cadangan penuh, kapasitas dan penerimaan produksi tetap menjadi VS-024.

## Persetujuan dan urutan

Rencana ini baru disusun setelah check-report VS-022 lulus. Permintaan pengguna untuk menyelesaikan VS-023 dicatat, tetapi rincian rencana, cakupan penulisan dua CHR dan CHANGE_REQUEST penerimaan virtual baru diajukan pada dokumen ini. Sesuai AGENTS.md, implementasi menunggu persetujuan eksplisit PLAN beserta batasnya, APPROVAL dengan hash yang cocok dan check-plan lulus.

Setelah implementasi: pengujian/penerimaan, REPORT/check-report, status/serah terima dan commit lokal. Push hasil baru memerlukan otorisasi. Rencana ini tidak mengizinkan penerapan produksi atau menghapus syarat endpoint nyata yang masih ditunda.
