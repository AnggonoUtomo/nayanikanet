# Keputusan pelaksanaan - Secure Tunnel

Tanggal: 23 Desember 2026
Task-ID: TASK-NN-021
Status: COMPLETE; ACCEPTED_WITH_EXCEPTION

Keputusan terbaru 24 Desember 2026: pengguna meminta commit/push terlebih dahulu, menunda uji RouterOS 6 serta dua router, dan memusatkan pekerjaan pada perangkat yang ada. [CHANGE_REQUEST](CHANGE_REQUEST.md) mencatat kedua uji sebagai DEFERRED_BY_USER/NOT_VERIFIED. Perbaikan gateway 34ae0d5 sudah dipush; pekerjaan berikutnya adalah butir 4-7 pada PLAN memakai RouterOS 7.25.3 dan Ubuntu, tanpa menunggu perangkat kedua. VS-021 tetap IN_PROGRESS/21 dari 25 dan router LIMITED. Butir bernomor berikut mempertahankan urutan keputusan sebelumnya.

1. PLAN dengan hash `cba2255276b71b8459585a843ac61433a472c6c42bf75f6f31b132326d940e71` disetujui pengguna melalui pesan "ok, setuju bro". Bita PLAN dibekukan; APPROVAL menjadi acuan status persetujuan.
2. Pengguna mengonfirmasi **"Belum ada server/VPS gateway"**. Penjajakan gateway dan bukti tunnel ROS6/7 belum dapat dilaksanakan. Tidak ada pembelian atau pemasangan infrastruktur yang diotorisasi secara tersirat.
3. Sesuai dependensi PLAN, bagian independen adapter/pembaca server dikerjakan dahulu. SSTP tetap kandidat, belum protokol final. Data penyiapan, verifier, integrasi Laravel dan UI mengikuti keputusan penjajakan pada urutan kerja.
4. Adapter lama dipisahkan secara mekanis; parser/perintah/login sama dengan dasar 3506ab4 selain nama tipe kredensial. CA dari memori ditambahkan untuk caller server. Protokol/rilis connector, paket yang dipublikasikan dan perangkat tidak diubah.
5. Kebijakan tujuan milik host tidak dianggap bukti firewall/rute aman; pembaca server belum dihubungkan ke aktivasi profil.
6. VS-021 tetap IN_PROGRESS. Jangan menulis REPORT PASS, menambah jumlah VS selesai atau membuka VS-022. Pengujian tunnel tidak mewarisi pengecualian pengujian sesi VS-019. Lanjutkan setelah infrastruktur dan izin penerapan khusus tersedia.

7. Pembaruan 23 Desember: pengguna menyediakan dan mengizinkan VM VirtualBox yang sudah ada, tanpa image baru, beserta akses masuk. Keputusan ini menggantikan hambatan ketiadaan host lab pada butir 2; bukan bukti gateway sudah siap. [Otorisasi lab](LAB_AUTHORIZATION.md) mencatat snapshot Ubuntu, inventaris dan batas jaringan. Target ROS6 terpisah serta hasil tunnel nyata masih belum tersedia. Tidak mengubah PLAN yang dibekukan atau mengulang tes komponen Go yang tidak terdampak.

8. Pembaruan 24 Desember: pengguna meminta fokus Ubuntu. Windows disimpan dan tidak dilanjutkan. SoftEther 4.44 build 9807 pada Ubuntu yang sama memberi endpoint SSTP dengan sertifikat terverifikasi; hasilnya hanya bukti gateway, bukan penerimaan protokol final. Program pembaca Linux juga berjalan untuk penolakan masukan tidak sah. [Laporan lab](LAB_REPORT.md) dan [usulan router](ROUTER_LAB_PREVIEW.md) memisahkan hasil aktual dari perubahan fisik yang masih menunggu persetujuan khusus. VS-021 dan integrasi Laravel tetap IN_PROGRESS; PLAN beku tidak diubah.

9. Pengguna kemudian menyetujui penerapan SSTP uji secara eksplisit. Firewall host dan penerusan VirtualBox khusus router dipasang serta dibaca ulang. Pemeriksaan API-SSL cocok dengan router lab sebelumnya; akun yang tersedia tetap hanya read,api. Agen tidak meningkatkan hak akun itu atau menebak kata sandi admin. Winbox dibuka dan akses admin diminta untuk membuat cadangan baru serta mengimpor konfigurasi. [Laporan penerapan](ROUTER_LAB_REPORT.md) IN_PROGRESS karena akses, bukan persetujuan; perintah tulis MikroTik tetap nol.


10. Pengguna menyiapkan login Winbox lalu menjawab "sudah". Agen menghubungkan sesi admin yang telah diisikan, membuat/mengunduh cadangan baru dan menerapkan SSTP satu kali setelah dry-run salinan tanpa rahasia lulus. RouterOS 7.25.3 berhasil dibaca lewat Ubuntu/SSTP/API-SSL; satu putus/sambung manual lulus. Akun baca tetap read,api, DNS/default route dan objek lama tetap sama. Empat aturan tugas dibaca ulang; dua aturan input ditukar isinya setelah move ditolak cannot move builtin.

11. SoftEther lab membutuhkan paket IP awal dari router; satu ping manual cukup dan tetap ditolak firewall gateway. Alamat lawan semu 1.0.0.1 juga menghasilkan rute dinamis /32. Hasil ini belum membuktikan sambung ulang otomatis atau kesiapan produksi. Penambahan profil PPP khusus dengan on-up ditolak peninjauan izin otomatis sebelum dijalankan; usulan terpisah PENDING_APPROVAL dan pertanyaan sudah dikirim. Jangan mengakali penolakan atau menganggapnya sebagai hambatan akses admin. Pengujian manual yang telah diizinkan diselesaikan tanpa profil tambahan.

12. Pengguna kemudian mengizinkan secara eksplisit "ok, tambahkan profil khusus SSTP diijinkan". Sesudah cadangan terbaru dan dry-run lulus, satu profil `nn-vs021-lab` dibuat serta dibaca ulang, lalu diikat hanya ke SSTP lab. Satu siklus disable/enable tambahan membuktikan pembacaan API tanpa ping manual; satu paket awal on-up teramati dan 23 pemeriksaan lulus. Dua profil lama, akun/sesi pelanggan serta aturan akses tetap sama. Penolakan sebelumnya kini terselesaikan melalui izin baru, bukan diakali. Tidak menutup VS-021 atau memperluas target/operasi.

13. Pembaruan 24 Desember: pengguna menyetujui kelanjutan melalui "ok, lakukan" dan mengonfirmasi belum ada perangkat kedua. Kandidat Accel-PPP 1.15.0 dibangun privat pada Ubuntu yang sama, diuji TLS, lalu menggantikan SoftEther dengan sertifikat/identitas peer tetap. Rute publik hilang; pembacaan, isolasi dan satu boot VM lulus tanpa perintah tulis router atau image baru. [Laporan komponen](GATEWAY_REVIEW_REPORT.md) memisahkan hasil ini dari penerimaan VS. Penentuan protokol final, ROS6/dua peer serta integrasi aplikasi masih terbuka.

## Keputusan pelaksanaan 26 Desember 2026

Integrasi dan penerimaan alur aplikasi diselesaikan sesuai PLAN serta CHANGE_REQUEST, dengan bukti perangkat 25 Desember dipakai kembali dan bukti antrean/browser 26 Desember terpisah. REPORT/check-report PASS. Status COMPLETE pada cakupan ini, ACCEPTED_WITH_EXCEPTION; penundaan saja bukan dasar penutupan. Tidak menetapkan protokol final lintas versi, hasil ROS6/dua router atau produksi. Catatan pembatas penutupan sebelumnya merujuk keadaan integrasi yang saat itu belum selesai. Push baru tetap belum diotorisasi.
