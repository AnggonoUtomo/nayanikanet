# Laporan hasil - operasi jaringan satu pelanggan

Status: PASS
Task-ID: TASK-NN-023
VS: VS-023
Label: NUSANET-DOMAIN; NUSACORE-DELTA
Tanggal: 26 Desember 2026
Penerimaan: COMPLETE / ACCEPTED_WITH_EXCEPTION
Commit-Dasar: d7cb47f
Plan-SHA256: 9b22a4a4b79c6cc5b7ea8452418efa723a535360ba95263f5fd1ae73b4460d39

## Hasil <!-- Result -->

VS-023 selesai pada batas PLAN dan CHANGE_REQUEST yang disetujui pengguna. Admin Jaringan dapat meminta penghentian, pemulihan atau pemeriksaan hasil satu pemetaan MANAGED melalui popup; Owner membaca riwayat. Super System mengikuti konteks operator yang sah. Pembayaran tidak otomatis memulihkan router.

- Keputusan, revisi, tugas, percobaan, lease/izin singkat, sebelum/sesudah dan peristiwa audit tersimpan. Permintaan identik tidak membuat pekerjaan ganda. Riwayat keputusan/hasil akhir tidak ditimpa.
- Adapter Go memakai TLS terverifikasi, fingerprint, profil/service dan ID target yang dibaca ulang. Hanya disabled akun tepat dan sesi PPPoE yang cocok yang dapat diubah. PREPARE/VERIFY hanya membaca; tidak menerima perintah bebas.
- Local Connector 0.5.x menjalankan protokol bertanda tangan dan jurnal privat dengan akun tulis lokal terpisah. Akun baca tetap ada. Pemeriksaan versi pemasangan/sinyal/baca/pemetaan/tulis diselaraskan; paket Windows/Linux privat beserta manifest tersedia.
- Secure Tunnel dan Direct API-SSL memakai pelaksana `network-job/1`, registry program/target milik host dan akses tulis terenkripsi. Pembaca server tetap hanya membaca. Kredensial tidak menjadi bagian antrean, props atau hasil.
- Keputusan terbaru, pelaku, pemetaan, langganan/pelanggan, binding, registry akses, sidik penagihan dan penahanan pusat diperiksa ulang. Owner tidak mendapat kontrol tulis; impersonasi tidak boleh menulis.
- Tugas yang mungkin sudah menulis tidak dipinjamkan ulang. Periksa hasil membuat keputusan baca baru dan menunggu izin lama berakhir. Lease yang belum pernah mendapat izin dapat ditutup aman setelah crash; ACK terlambat ditolak.
- Perpindahan koneksi/pelepasan pemetaan ditahan saat tugas masih aktif. Penahanan pusat menolak penghentian baru/tahap yang belum mendapat izin; tidak memulihkan pelanggan massal.
- Halaman Operasi Pelanggan memakai tabel/paginasi/penyaring/tampilan tersimpan bersama, popup, waktu manusiawi, Sonner dan panduan. Tautan dari pelanggan, langganan, tagihan dan akun PPPoE memilih target sesuai operator. Kontrol tanpa hak tidak dirender.
- Data contoh non-operasional, enam izin, panduan aplikasi, tujuh PDF peran dan PDF instalasi diperbarui. Perubahan NUSACORE-DELTA hanya registrasi tabel dan label izin, tanpa mengubah domain fondasi lain.

## Pengujian <!-- Testing -->

| Area | Bukti dan hasil |
|---|---|
| Aplikasi/pemetaan akhir | **27/27 tes, 292 pemeriksaan**, [hasil](evidence/application-tests.json). Mencakup lintas operator/nama PPP sama, peran, pembatalan, target, replay, hasil terlambat, penahanan, pembayaran, profil dicabut, crash sebelum/sesudah izin, zona waktu UTC/Asia/Jakarta dan validasi rahasia HTML/JSON. |
| Regresi terkait sebelumnya | Rangkaian 51 tes/459 pemeriksaan lulus sebelum penyempurnaan akhir. Hasil modul yang tidak berubah dipakai kembali; pengujian akhir di atas mengulang domain VS-023 dan pemetaan yang terdampak. Angka tersebut tidak dijumlahkan sebagai tes unik. |
| Go/Windows | `go test ./...` dan `go vet ./...` PASS; termasuk adapter TLS, baca ulang, ID segar, target/izin salah, putus setelah mutasi, jurnal serta izin kedaluwarsa. Tidak mengulang paket yang sumbernya tetap sama. |
| Go/Linux aktual | [Tiga kelompok, enam kasus](evidence/linux-runtime.json) dijalankan pada gateway salinan: vault terenkripsi, pemulihan jurnal dan penolakan izin/target. Tidak menulis router. Binary uji SHA256 3f81a6574d5ec211b52e2f1347116988ba790b90dfee54a37cd978747562b62f. |
| Tiga transport aplikasi | Local Connector diuji melalui tanda tangan/lease/ACK/hasil; Secure Tunnel/Direct diuji melalui state machine aplikasi dengan respons sintetis dan akses terpisah terenkripsi. Ini bukti perangkat lunak; bukan endpoint publik hidup. |
| Dua CHR aktual | [Uji penulisan](evidence/virtual-write-acceptance.json) PASS pada 6.49.24 dan 7.25.3: PREPARE, target salah ditolak tanpa menulis, DISABLE, DISCONNECT, ENABLE dan sesi tersambung kembali. Router lain tetap bersesi; lima proyeksi konfigurasi tiap router kembali sama. |
| Binary perangkat | SHA256 **9feeebfc87c2d5155038007d2cff545923dbfd41fb253a304a637d0c67de6970**, sama dengan [manifest pelaksana Linux](evidence/writer-build.json). Akun/router fisik tidak ditulis. |
| Akun lab | [Akun terpisah/rotasi](evidence/writer-accounts.json) dan [pemeriksaan sesudah rotasi](evidence/post-rotation-verification.json) PASS; kedua akun PPP aktif dan masing-masing satu sesi, VERIFY tidak menulis. |
| Browser | [12 pemeriksaan](evidence/browser-acceptance.json) PASS; popup/fokus, 320 piksel, konfirmasi, status menunggu, pembatalan, rincian, Owner hanya baca dan menu Admin/Kasir tersembunyi. Kesalahan konsol 0. Pemeriksaan status yang keliru membaca label filter dikoreksi; hanya bagian itu diulang, bukti UI lain dipakai kembali. |
| Gaya/build | Pint PASS, TypeScript PASS, build klien/SSR PASS. Ini bukan penerimaan layanan SSR di VPS. |
| Migrasi | Migrasi aditif 39 dipasang setelah cadangan terenkripsi di [testing](evidence/schema-testing.json) dan [aplikasi lokal](evidence/schema-local.json); **46 tabel lama tidak berubah**. Cadangan berhasil dibuat; restore penuh belum diuji. |
| Dokumen/PDF | Tujuh panduan **289 halaman** dan buku instalasi **82 halaman** berhasil dirender/tidak kosong; hash cocok. [Rincian panduan](evidence/pdf-user-pages.json), [instalasi](evidence/pdf-installation-pages.json), [tinjauan halaman panduan baru](evidence/pdf-lengkap-last-pages.png), [instalasi baru](evidence/pdf-installation-last-pages.png). |
| Artefak/rahasia | [Pemeriksaan](evidence/artifact-verification.json) PASS; nilai rahasia privat lab tidak ditemukan pada calon perubahan Git. Program, CA/kredensial dan jurnal privat tidak ikut commit. |

## Temuan dan koreksi

1. Tautan layanan belum memilih pelanggan karena lokasi Ziggy tidak menyertakan query. Pilihan kini diselesaikan server dari query yang divalidasi dan terikat operator; tes HTTP/browser lulus.
2. Perubahan disabled oleh tugas sah sempat dianggap konflik pemetaan. Hasil tugas terverifikasi kini menjelaskan perubahan itu; perubahan profil/fingerprint tetap ditolak.
3. Query waktu PostgreSQL sempat kehilangan offset. Perbandingan/penyimpanan memakai ISO 8601 dengan offset; sidik penagihan memakai revisi. Percobaan dengan detik yang sama tetap diperlakukan konservatif. Tes UTC dan Asia/Jakarta lulus.
4. Percobaan yang telah SUPERSEDED masih dapat memiliki izin berjalan. Pemeriksaan keputusan baru kini mencari percobaan belum selesai, tidak hanya status tugas aktif.
5. Crash sebelum ACK dapat membuat jurnal tertahan. Cloud kini menutup lease yang tidak pernah diberi izin, menolak ACK terlambat dan memberi lease baru tanpa mengulang mutasi berizin.
6. Pembersihan input akses tulis kini mencakup permintaan HTML dan JSON sebelum penanganan validasi membuat old input. Tes memastikan rahasia tidak kembali pada respons/old input.
7. Helper penyiapan awal sempat mengirim sandi akun API lab melalui argumen SSH lokal. Penyiapan diganti menjadi berkas privat/SFTP, kedua sandi dirotasi, berkas sementara dihapus dan akses baru diverifikasi. Tidak ada sandi dicatat pada bukti/Git; ini akun lab, bukan pelanggan produksi.
8. Setelah boot, gateway salinan memuat konfigurasi lama. Konfigurasi dua peer yang sudah diizinkan dipulihkan; forwarding tetap mati dan hash aturan sempit tetap sama. Persistensi boot **belum diverifikasi**, sehingga Ubuntu tetap LAB_ONLY.

## Penerimaan dan batas <!-- Acceptance -->

**ACCEPTED_WITH_EXCEPTION** sesuai persetujuan PLAN/CHANGE_REQUEST 26 Desember 2026: alur aplikasi tiga transport dan adapter produksi pada kedua CHR diuji; endpoint Direct API-SSL publik nyata tetap **DEFERRED_BY_USER / NOT_VERIFIED** karena belum tersedia. Alamat privat CHR tidak disebut sebagai endpoint publik.

PPPoE hidup yang diuji adalah klien virtual LAB-004; modem/ONT, pelanggan fisik dan seluruh model/versi RouterOS lain tidak otomatis terverifikasi. Router tetap LIMITED. Hasil tidak menjamin semua pemasangan nyata bebas kendala. Tidak ada perubahan MikroTik fisik, VM asal, firewall yang diperluas, dependensi/image baru atau transaksi keuangan produksi.

Pemeriksaan kode menilai target dan transisi, keterbacaan, batas modul, rahasia/otorisasi dan biaya query. Riwayat dipaginasi di database; hitungan izin percobaan dimuat per halaman. Kesalahan sebelum izin menghentikan tugas; ketidakpastian setelah izin mengarah ke pemeriksaan baca. Tidak ada temuan terbuka pada cakupan penerimaan ini. Batas operasional di bawah tetap berlaku.

**Produksi TUNDA.** VS-024, pemulihan cadangan penuh, beban, pemantauan, layanan boot/reboot, target server/endpoint publik serta uji satu pelanggan fisik dengan otorisasi belum diterima. Tidak membuka/mengimplementasikan VS-024 melalui laporan ini.

## Bukti dan panduan <!-- Evidence -->

- [Rencana beku](PLAN.md), [persetujuan](APPROVAL.md), [pengecualian](CHANGE_REQUEST.md), [daftar kerja](TODO.md).
- [Matriks kesesuaian virtual-produksi](../../../docs/network/PRODUCTION_COMPATIBILITY.md).
- [Penyiapan operasi satu pelanggan](../../../docs/network/NETWORK_JOBS_SETUP.md), [protokol connector](../../../docs/connector/NETWORK_JOB_PROTOCOL.md).
- [PDF panduan lengkap](../../../output/pdf/user-guide/panduan-lengkap.pdf), [PDF instalasi 82 halaman](../../../output/pdf/panduan-instalasi-lengkap-nusanet.pdf), panduan mengambang `/account/guide`.
- Helper uji perangkat: `agent/scripts/lab/network-job-virtual.py`; hanya UUID/dua akun PPP lab yang disetujui. Kredensial dan binary tetap privat. Jangan menjalankan kembali penyiapan/uji tulis hanya untuk membaca hasil historis.

## Serah terima <!-- Handoff -->

Kemajuan diterima menjadi **24/25** setelah check-report lulus. Langkah berikutnya adalah rencana/persetujuan VS-024 yang diperbarui sesuai keadaan terkini. Draf lama VS-024 tidak diterapkan dan tidak dimasukkan sebagai pekerjaan selesai.

Tiga salinan VM lab dibiarkan hidup untuk ditinjau; VM asal dan router fisik tidak diubah. Gateway lama bukan pemasangan produksi. Akses baca/tulis lab tetap terpisah; lokasi privat mengikuti helper dan tidak ditulis pada lembar pengguna sebagai rahasia.

Migrasi tidak dibalik secara merusak. Untuk memasang fitur, gunakan commit/rilis dan manifest yang sama, siapkan akun/registry milik lingkungan tujuan, lakukan pembacaan sebelum perubahan, lalu penerimaan satu target yang diotorisasi. Jangan menyalakan kembali antrean tulis lama sesudah pemulihan cadangan.

Perubahan disimpan dalam commit lokal setelah gerbang laporan/status. **Push belum diotorisasi pada tugas ini.**
