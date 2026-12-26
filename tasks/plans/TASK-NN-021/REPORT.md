# Laporan - Integrasi Secure Tunnel

Status: PASS
Task-ID: TASK-NN-021
VS: VS-021
Label: NUSANET-DOMAIN
Tanggal: 26 Desember 2026
Penerimaan: ACCEPTED_WITH_EXCEPTION

Tambahan 26 Desember 2026 setelah laporan ini: pengguna membuka kembali uji virtual melalui [TASK-NN-LAB-004](../TASK-NN-LAB-004/REPORT.md), yang lulus dengan dua CHR 6.49.24/7.25.3, dua tunnel bersamaan, PPPoE berisi data, isolasi dua arah serta pembacaan Laravel dan perubahan sesi 1→0→1. Penundaan di bawah dipertahankan sebagai riwayat; hasil terbaru tersebut menyelesaikan jalur **virtual**, sementara sesi fisik tetap NOT_VERIFIED, router LIMITED dan Ubuntu LAB_ONLY. Tidak ada promosi produksi, penulisan PPP fisik atau pembukaan VS-022.

## Hasil <!-- Result -->

Alur yang disetujui sudah tersedia: Owner/Admin Jaringan mengajukan profil, pusat meninjau dan menyiapkan akses lewat popup, pekerja memverifikasi jalur nyata, pusat mengaktifkan profil, lalu Admin Jaringan mendaftarkan router dan meminta pembacaan. Secure Tunnel tidak membutuhkan connector palsu. Local Connector tetap memakai protokol sewa dan penyimpanan kredensial lokalnya.

Penyimpanan penyiapan mengikat operator/profil/gateway/peer/revisi. Nama akun dan kata sandi terenkripsi dan tersembunyi dari serialisasi. Target, port, CA, nama TLS dan sidik perangkat berasal dari registry privat pengelola server, bukan masukan host bebas di browser. Perubahan penyiapan membatalkan bukti sebelumnya. Aktivasi memerlukan hasil baru dengan masa berlaku lima menit.

`RouterAccessGateway` menjadi kontrak pemilih transport pada modul RouterOperations. Adapter Go yang sama membaca melalui kedua jalur; normalisasi RouterPayload, aturan identitas, pengamatan tetap dan audit digunakan bersama. Pekerja memeriksa izin, status dan revisi sebelum/sesudah proses. Tugas lama atau profil yang dinonaktifkan tidak mengalahkan keputusan baru. Pembacaan tidak berada dalam transaksi jaringan yang lama.

Verifikasi dan pembacaan tunnel secara eksplisit memakai antrean database, termasuk pada lingkungan lokal yang masih memakai sync. Halaman menampilkan proses tertunda dan tombol Perbarui hasil. Pekerja hanya membawa ID/revisi, bukan kredensial; batas waktu 85 detik, satu percobaan. Operator tetap perlu menjalankan pekerja database sesuai panduan.

Popup, pilihan jalur pada halaman Router, kontrol sesuai izin, bantuan mengambang, contoh berlabel belum terverifikasi serta panduan Bahasa Indonesia diperbarui. Super System mengikuti hak lengkap yang sudah disetujui; aturan operator, target, data dan impersonasi tetap berlaku.

## Pengujian terarah <!-- Testing -->

Pengujian perangkat lunak menggunakan PostgreSQL nayanikanet_testing dan data sintetis. Tidak ada reset database atau penulisan PPP pelanggan.

| Area | Bukti dan hasil |
|---|---|
| Koneksi, Super System dan verifikasi awal | [application-final-tests.xml](evidence/application-final-tests.xml): 19 tes/301 pemeriksaan lulus. Enam tes tunnel pada tahap ini kemudian dilengkapi menjadi delapan. |
| Jalur router dan pemetaan | [transport-final-tests.xml](evidence/transport-final-tests.xml): 29 tes/299 pemeriksaan lulus, mencakup kontrak transport dan regresi Local Connector. |
| Antrean dan panduan | [queue-guide-final-tests.xml](evidence/queue-guide-final-tests.xml): 13 tes/155 pemeriksaan lulus, termasuk penetapan koneksi database secara eksplisit meskipun lingkungan testing sync. |
| Waktu dan tabel router | [time-table-final-tests.xml](evidence/time-table-final-tests.xml): 19 tes/161 pemeriksaan lulus setelah koreksi zona waktu penyiapan dan pencarian/pengurutan nama jalur tunnel. [Tes merah](evidence/provision-time-red.txt) sebelumnya menunjukkan selisih 25.200 detik. |
| Browser aktual, data sintetis | [browser-acceptance.json](evidence/browser-acceptance.json): popup desktop dan 320 piksel, fokus, penyimpanan, tidak ada rahasia pada DOM/history, antrean database hingga hasil, aktivasi tersembunyi dan Owner hanya membaca; konsol tanpa galat. |
| Tipe dan build | TypeScript lulus; [build klien/SSR](evidence/application-build.txt) lulus. Pint berkas PHP berubah lulus setelah perapian. |
| Go dan gateway | Bukti [26 tes utama/64 kasus terdahulu](evidence/go-summary.json) dipakai kembali untuk adapter/connector yang tidak berubah. Paket routerreader juga lulus setelah regresi ULID Laravel huruf kecil ditambahkan pada implementasi ini. Tes pemeriksa Python mencakup tujuh variasi sesi/rute/forwarding/firewall. Tidak ada parser/TLS atau dependensi baru. |
| PDF | [Pembuatan](evidence/guide-build.txt), [render](evidence/guide-render.txt), [halaman](evidence/guide-pages.json) dan [manifest](../../../output/pdf/user-guide/manifest.json): tujuh PDF, 256 halaman total, semua terbuka/dirender/tidak kosong. Seluruh panduan lengkap dan halaman terkait edisi peran ditinjau melalui lembar kontak. |

Kelompok di atas saling tumpang tindih; bukan jumlah tes yang boleh dijumlahkan. Gabungan enam kelas memuat 47 metode unik. [application-tests.xml](evidence/application-tests.xml) adalah hasil awal historis 44/45: tes Super System menganggap hanya satu operator aktif, sementara fixture browser tersimpan. Tes diperbaiki agar memeriksa jumlah aktual dan keberadaan operator yang dibuat; enam tes kelas itu lulus pada bukti akhir. Tidak menghapus fixture atau melonggarkan batas kewenangan.

## Penerimaan <!-- Acceptance -->

[Bukti alur perangkat nyata](evidence/application-lab.json), 25 Desember 2026 pukul 12.00.42 UTC, mencakup Laravel sampai gateway dan RB951Ui-2HnD RouterOS 7.25.3: profil ACTIVE, connector_id kosong, pemeriksaan/penemuan SUCCEEDED, router LIMITED, tiga profil dan nol akun/sesi. Bukti gateway dibaca langsung, TLS dan akun read,api diperiksa. Seluruh transaksi data penerimaan testing dibatalkan setelah pembacaan. Ini bukan profil produksi yang diaktifkan untuk operator pengguna.

Bukti jaringan tersebut dipakai kembali karena perubahan terakhir menyangkut antrean, kontrak pemilih transport, format waktu dan tampilan; aturan/proses pembacaan yang telah lulus tidak diubah. Antrean terbaru dibuktikan tersendiri melalui pekerja database dan browser aktual, sedangkan pengikatan transport serta revisi diuji di Laravel. Tidak mengklaim jaringan diuji ulang 26 Desember.

Diterima pada cakupan aplikasi dan lab yang tersedia dengan pengecualian [CHANGE_REQUEST](CHANGE_REQUEST.md):

- Secure Tunnel RouterOS 6: DEFERRED_BY_USER, hasil perangkat NOT_VERIFIED.
- Isolasi dua router hidup: DEFERRED_BY_USER, hasil perangkat NOT_VERIFIED. Penolakan target semu dan fixture lintas operator bukan pengganti uji ini.
- Sesi/akun PPPoE nyata berisi data tetap ditunda terpisah melalui keputusan VS-019; nol baris tidak membuktikan sesi pelanggan berisi data.
- SSTP tetap kandidat yang diuji pada versi tepat 7.25.3, bukan protokol final lintas versi. Router tetap LIMITED, tidak dipromosikan menjadi SUPPORTED.
- Gateway Ubuntu 12.04 tetap LAB_ONLY. Belum ada klaim produksi, uji pemulihan cadangan atau server gateway produksi yang diterima.

Penundaan sendiri tidak menutup VS. Penutupan cakupan ini didasarkan pada selesainya integrasi dan penerimaan alur aplikasi di atas, dengan batas pengujian yang tetap terbuka dan terlihat. Keputusan produksi tetap terpisah pada VS-024.

## Bukti, migrasi dan tinjauan <!-- Evidence -->

Migrasi aditif 32-34 menambah penyiapan dan keterikatan transport. Cadangan terenkripsi dibuat sebelum pemasangan; proyeksi seluruh kolom lama dibandingkan. [Database utama](evidence/schema-main.json) dan [testing](evidence/schema-testing.json) masing-masing mempertahankan 44 tabel lama pada migrasi terakhir. Pada migrasi awal 32-33, 43 tabel lama tetap sama. Tabel sementara layanan dan migrations dikecualikan dari pembandingan. Kolom/riwayat lama tidak ditulis ulang. Cadangan privat dan APP_KEY tidak masuk repositori; restore_tested tetap false.

[Tinjauan integrasi](evidence/application-review.md) mencakup kebenaran, keterbacaan, arsitektur, keamanan dan kinerja. [Ringkasan pemeriksaan dan hash](evidence/application-verification.json) mengikat hasil dengan sumber. Bukti komponen lama, [laporan gateway](GATEWAY_REVIEW_REPORT.md), [laporan profil otomatis](ROUTER_LAB_PROFILE_REPORT.md) serta [keputusan](DECISIONS.md) tetap dipertahankan sebagai riwayat terpisah.

Gambar baru: [popup desktop](evidence/tunnel-popup-desktop.png), [popup layar kecil](evidence/tunnel-popup-mobile.png), [hasil belum diketahui](evidence/tunnel-verification-unknown.png). Semuanya data sintetis; tidak berisi kredensial nyata.

## Serah terima <!-- Handoff -->

VS-021 COMPLETE pada cakupan yang diterima, ACCEPTED_WITH_EXCEPTION; kemajuan 22/25. Pengujian yang ditunda tetap NOT_VERIFIED dan harus dibuka kembali sebelum memperluas klaim dukungan. PLAN asli dan hash tidak berubah.

[Panduan konfigurasi aplikasi](../../../docs/network/SECURE_TUNNEL_SETUP.md) menjelaskan registry privat, kebijakan target, program pembaca, pekerja database, popup, aktivasi dan pemulihan. Registry bawaan kosong; pemasangan server harus menetapkan gateway tepercaya terlebih dahulu. [Panduan pengguna](../../../docs/user-guides/USER_GUIDE.md) dan tujuh PDF berasal dari sumber yang sama.

Tidak ada perubahan folder nusacore, dependensi baru, penulisan PPP, perluasan izin router atau pengujian perangkat yang diulang tanpa kebutuhan. Tambahan pada gateway hanya program/kebijakan privat khusus penerimaan yang diotorisasi; aturan jaringan dan layanan yang telah lulus tidak diubah. Data contoh tersimpan hanya di database testing.

Simpan hasil sebagai commit lokal setelah check-report lulus; belum ada otorisasi push baru. Langkah fitur berikutnya VS-022 Direct API-SSL/perpindahan mode memerlukan PLAN dan persetujuan tersendiri. VS-023 operasi manual serta VS-024 penerimaan produksi tetap belum dikerjakan. Jangan menganggap aplikasi sudah siap produksi penuh.
