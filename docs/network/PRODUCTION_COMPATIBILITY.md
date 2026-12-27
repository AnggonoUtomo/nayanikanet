# Kesesuaian lab virtual dengan pemasangan produksi

## Penerimaan aplikasi 27 Desember 2026

**25/25 VS aplikasi diterima. VS-024 COMPLETE/ACCEPTED_WITH_EXCEPTION; REPORT/check-report PASS.** Pengguna berwenang mewakili Owner/platform menjawab "Saya berwenang dan menerima bersyarat" atas hasil b372f0d dan tambahan penerimaan. Penanganan dependensi DEFERRED_BY_USER; audit tetap memiliki temuan.

Ini serah terima aplikasi/lab untuk pemasangan nyata terbatas, bukan hasil lulus penggunaan rutin di lokasi. Layanan server, startup/reboot, cadangan dan satu pelanggan uji diperiksa ketika dipasang. Gateway tambahan hanya untuk Secure Tunnel; endpoint publik untuk Direct API-SSL. Router LIMITED dan Ubuntu lama LAB_ONLY tetap berlaku. [Penerimaan dan batas](../../tasks/plans/TASK-NN-024/OWNER_PLATFORM_ACCEPTANCE.md). Bagian berikut mencatat riwayat sebelum keputusan ini.

Tanggal pemeriksaan: 26 Desember 2026. Cakupan: pekerjaan yang telah diterima sampai VS-022 dan VS-023 yang diterima dengan pengecualian endpoint publik. Dokumen ini membedakan hasil pengujian, syarat pemasangan dan hal yang belum terbukti.

**Keputusan produksi tetap TUNDA.** Lab membantu menemukan ketidakcocokan sebelum pemasangan. Hasil lab tidak dapat menjamin seluruh jaringan pelanggan bebas kendala. VS-024, pemulihan cadangan penuh dan pemeriksaan lingkungan tujuan belum selesai. Router tetap LIMITED; gateway Ubuntu lama tetap LAB_ONLY.

## Bagian yang harus sama

| Lapisan | Yang dipakai pada lab | Syarat pada pemasangan nyata |
|---|---|---|
| Aplikasi | Kode Laravel, Policy, pemetaan MANAGED, keputusan/revisi, antrean dan pembacaan hasil yang sama | Gunakan commit dan berkas lock yang diterima. Jalankan migrasi aditif dengan cadangan, sinkronisasi izin dan build klien/SSR. Jangan menyalin database atau akun lab ke produksi. |
| Database | PostgreSQL, ULID, operator_id, kendala unik dan riwayat | Gunakan PostgreSQL sesuai kebutuhan aplikasi; jangan mengganti dengan SQLite/MySQL. Periksa pemulihan di database terpisah sebelum produksi. |
| Pelaksana router | Paket Go yang dibangun dari kode connector yang sama | Cocokkan SHA256 manifest hasil build. Gunakan Windows/Linux amd64 sesuai mesin pelaksana. Program server bukan paket MIPS yang dipasang di dalam MikroTik. |
| Connector | Seri 0.5.x untuk tugas tulis; versi baca lama tetap dibatasi | Simpan identitas dan akun tulis secara privat pada komputer connector. Perbarui program secara terencana; jangan membuat identitas ganda atau menjalankan dua salinan dengan identitas sama. |
| RouterOS | Dua CHR resmi 6.49.24 dan 7.25.3 | Untuk versi/model berbeda, ulangi pemeriksaan kemampuan, sertifikat, identitas dan satu akun uji. Pengujian CHR tidak menguji CPU, penyimpanan, port fisik atau seluruh versi RouterOS. |
| API | API-SSL, TLS terverifikasi, identitas router, operasi tetap `/ppp/secret` dan `/ppp/active` | Aktifkan sertifikat yang sah, CA tepercaya, nama/IP sertifikat sesuai target, jam benar dan izin API minimum. Jangan menonaktifkan verifikasi TLS agar tersambung. |
| Akun PPPoE | Akun lokal `/ppp/secret`, service `pppoe`, profil tepat | Nama akun harus persis dan tidak ganda pada router tersebut. Pengelolaan Hotspot/RADIUS bukan cakupan. `.id` dibaca ulang; jangan menyimpan nomor sementara sebagai identitas bisnis. |
| Jalur server | Gateway salinan dan dua alamat privat yang diizinkan | Sediakan sistem operasi terpelihara, layanan persisten, aturan sumber/tujuan sempit, pemantauan dan uji reboot. Ubuntu lab tidak menjadi contoh siap produksi. |
| Pelanggan | Sesi PPPoE hidup dari klien virtual | Uji satu ONT/modem pelanggan nyata pada VLAN/port/topologi tujuan. Periksa mode bridge/router, kredensial, profil, alamat, DNS, MTU dan sambungan ulang. Jangan mengubah seluruh pelanggan sekaligus. |

Protokol API yang dipakai memang mengikuti antarmuka RouterOS, termasuk query pembacaan dan ID internal untuk operasi berikutnya. Dasar ini diperiksa terhadap [dokumentasi API resmi MikroTik](https://manual.mikrotik.com/docs/developer-guides/api/). Kesesuaian protokol tidak membuktikan kondisi ISP, firewall, sertifikat atau perangkat setiap lokasi.

## Bukti yang tersedia dan batasnya

| Pemeriksaan | Hasil | Batas kesimpulan |
|---|---|---|
| Dua CHR hidup, identitas/TLS, isolasi dan sesi PPPoE | LAB-004 PASS/VIRTUAL_LAB_VERIFIED | Bukti sesi nyata dalam lingkungan virtual; bukan modem/OLT atau pelanggan fisik. |
| Pembacaan adapter produksi ROS6/ROS7 | VS-022 PASS pada kedua CHR | Ketidakcocokan atribut API ROS6 dan baris dinamis ROS7 sudah diperbaiki serta diuji. Endpoint publik tetap belum diuji. |
| Penghentian/pemulihan satu akun tepat | VS-023: kedua CHR PASS; [bukti](../../tasks/plans/TASK-NN-023/evidence/virtual-write-acceptance.json) | Binary Linux yang sama membaca, menonaktifkan, memutus sesi tepat dan mengaktifkan kembali. Sesi router lain tetap hidup; lima proyeksi konfigurasi kembali sama. |
| Target salah | Ditolak sebelum penulisan pada kedua CHR | Membuktikan pengaman nama target lab pada router yang diuji; tidak memberi otorisasi target produksi. |
| Tugas ganda, koneksi putus, proses mati, hasil terlambat | Tes perangkat lunak terarah; vault/jurnal juga dijalankan native Windows dan Linux lab | Gangguan disimulasikan pada adapter/protokol. Ini tidak sama dengan semua kemungkinan gangguan listrik/jaringan produksi. |
| Alur Local Connector, Secure Tunnel, Direct API-SSL | Tes aplikasi/protokol memakai respons sintetis; adapter nyata diuji terpisah pada CHR | Ketiga lapisan dibedakan. Respons sintetis bukan bukti bahwa endpoint publik hidup. |
| Migrasi aditif | Cadangan terenkripsi dan 46 tabel lama tetap sama pada pemasangan migrasi 39 | Cadangan berhasil dibuat; pemulihan penuh dan pengamanan tugas sesudah restore belum diterima. |
| VPS, DNS/HTTPS publik, email tujuan, layanan boot, beban dan pemantauan | NOT_VERIFIED pada lingkungan produksi | Harus diperiksa setelah mesin/alamat tujuan tersedia. Tidak disimpulkan dari Laragon atau Ubuntu lab. |

## Temuan pemeriksaan ulang

1. **Versi connector harus seragam.** Seri 0.4.x tetap membaca; tugas tulis hanya menerima 0.5.x. Pemeriksaan versi pada pemasangan, sinyal, tugas baca, bukti pemetaan dan tugas tulis diselaraskan. Paket lama bukan paket tulis.
2. **Akun baca tidak boleh dinaikkan haknya.** Akses tulis terpisah; adapter hanya menerima hak positif read,write,api, operasi tetap dan target yang terikat keputusan. Tidak menerima perintah bebas.
3. **Perubahan sah disabled berbeda dari perubahan identitas.** Hasil tugas yang terverifikasi dapat menjelaskan perubahan aktif/nonaktif tanpa melepas pemetaan. Profil, service, fingerprint atau target berubah tetap menahan operasi.
4. **Perpindahan koneksi/pelepasan pemetaan ditahan saat ada tugas aktif.** Selesaikan, batalkan sebelum pelaksanaan, atau periksa hasilnya dahulu.
5. **Hasil tidak pasti tidak diulang sebagai penulisan.** Izin singkat, jurnal privat, revisi dan pembacaan ulang melindungi proses ulang. Keputusan baru tidak boleh menganggap status database telah membalik perubahan fisik.
6. **Pemulihan sebelum ACK juga diperiksa.** Lease yang belum pernah mendapat izin ditutup ketika jurnal pulih, sehingga ACK terlambat ditolak. Izin yang sudah diberikan tetap mewajibkan pembacaan hasil, bukan pengulangan mutasi.
7. **Reboot gateway lab membutuhkan pemulihan manual.** Saat dinyalakan ulang, salinan Ubuntu memuat konfigurasi lama. Uji ini memulihkan konfigurasi dua peer yang telah disetujui; persistensi boot tetap belum terbukti. Konfigurasi lab tersebut tidak boleh disalin menjadi layanan produksi.
8. **Zona waktu database harus tetap benar.** Pemeriksaan ulang menemukan perbandingan waktu percobaan yang kehilangan offset pada query PostgreSQL. Penyimpanan/perbandingan memakai ISO 8601 dengan offset; sidik penagihan memakai revisi, bukan tampilan waktu. Tes rekonsiliasi memeriksa percobaan lama yang sudah digantikan.
9. **Jam, sertifikat dan daftar alamat harus milik lokasi tujuan.** Sertifikat/akun/UUID/alamat lab tidak untuk digunakan pada pelanggan nyata. Sertifikat lab memiliki masa berlaku terbatas.

## Urutan penerimaan pada lokasi nyata

1. Tetapkan mesin, versi/commit, operator, petugas, router dan satu akun pelanggan uji yang diizinkan. Siapkan cadangan dan akses Winbox pemulihan. Jangan memilih pelanggan aktif tanpa persetujuan.
2. Verifikasi PHP sesuai `composer.json` (saat ini ^8.4), PostgreSQL, ekstensi PHP, lock dependensi, HTTPS, jam, email, izin direktori privat, layanan antrean/penjadwal dan SSR bila diaktifkan. Jangan memasang ulang dependensi dengan versi bebas.
3. Periksa checksum program dan registry privat sesuai [panduan tugas jaringan](NETWORK_JOBS_SETUP.md). Registry kosong berarti belum siap, bukan alasan melewati pemeriksaan.
4. Uji pembacaan tanpa perubahan: identitas, model/versi, profil, satu akun, sesi dan sumber API. Untuk Direct API-SSL, buktikan DNS/IP publik dan sumber server yang sebenarnya; alamat privat CHR tidak menggantikannya.
5. Jalankan pencocokan → persetujuan Owner → pengelolaan. Periksa pelanggan, langganan dan alasan; jangan mengisi MANAGED langsung melalui database.
6. Dengan otorisasi target uji, hentikan satu akun, baca hasil akun/sesi, pastikan pelanggan lain tetap hidup, lalu pulihkan manual dan baca ulang. Periksa bahwa modem nyata menyambung kembali.
7. Uji putus/sambung serta reboot layanan pada jadwal uji yang disetujui. Pastikan tugas lama tidak menulis ulang dan hasil tidak diketahui tetap ditampilkan jujur.
8. Gunakan penerimaan aplikasi VS-024 yang sudah disetujui bersyarat sebagai dasar. Selesaikan pemeriksaan cadangan/pemulihan tujuan, pemantauan, prosedur insiden dan satu pelanggan uji sebelum penggunaan rutin; catat hasil lokasi dan kekurangan yang tersisa.

Dokumen ini tidak mengotorisasi penulisan perangkat produksi. Tujuannya memastikan perbedaan lingkungan terlihat sebelum pelaksanaan dan tidak ditutupi oleh hasil lab yang lulus.
# Tambahan VS-024 - 27 Desember 2026

Pengaman pemulihan dan pelaporan telah diuji pada aplikasi lokal dengan PostgreSQL terisolasi. Token, tugas serta izin jaringan dari cadangan lama ditolak; kegagalan pemulihan mengembalikan cadangan pengaman tanpa menimpa aplikasi aktif. Kapasitas diuji melalui HTTP Kernel Laravel dengan SSR dimatikan: lima pengguna, dua operator, 100/400/800 pelanggan sintetis. Hasil tersebut tidak membuktikan Nginx/Apache, TLS publik, SSR berjalan, kapasitas VPS atau modem pelanggan fisik.

Keputusan produksi tetap TUNDA. Selain penerimaan lingkungan nyata sebelumnya, audit Composer 27 Desember melaporkan peringatan dependensi yang perlu dinilai dan ditangani. Hasil rinci: [laporan VS-024](../../tasks/plans/TASK-NN-024/REPORT.md), [bukti beban](../../tasks/plans/TASK-NN-024/evidence/capacity-runtime.json), [bukti pemulihan](../../tasks/plans/TASK-NN-024/evidence/recovery-runtime.json), dan [audit dependensi](../../tasks/plans/TASK-NN-024/evidence/dependency-audit.json).
