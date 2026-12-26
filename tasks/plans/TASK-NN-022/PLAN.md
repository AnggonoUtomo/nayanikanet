# Rencana - Direct API-SSL dan perpindahan mode koneksi

Status: DRAFT
Task-ID: TASK-NN-022
VS: VS-022
Label: NUSANET-DOMAIN
Tanggal: 26 Desember 2026

## Tujuan dan batas pekerjaan <!-- Goal and Scope -->

Melengkapi koneksi API-SSL langsung ke endpoint publik yang telah ditetapkan pusat, kemudian menyediakan perpindahan satu router ke profil baru yang sudah diverifikasi. Endpoint adalah alamat dan port tujuan koneksi. TLS adalah perlindungan koneksi yang memeriksa identitas sertifikat server; pemeriksaannya selalu wajib.

Hasil bagi pengguna: pusat menyiapkan akses terenkripsi melalui popup, memverifikasi tanpa perubahan dan mengaktifkan profil; Admin Jaringan membaca router lewat jalur tersebut. Owner/Admin Jaringan dapat mengajukan perpindahan, pusat memeriksa kesetaraan identitas/hasil dan menyelesaikan perpindahan. Koneksi lama dipertahankan sebagai pilihan pemulihan sampai koneksi baru benar-benar terbukti.

Hanya pembacaan ROUTER_INSPECT/PPP_DISCOVER. Tidak ada penulisan MikroTik, penghentian/pemulihan pelanggan, perpindahan otomatis/massal, perubahan penagihan, pembukaan API ke seluruh internet, pemasangan image atau pembelian server. Tidak mengubah protokol final Secure Tunnel atau menutup pengujian perangkat yang ditunda.

## Dependensi dan pemetaan dasar aktual <!-- Dependencies -->

- [VS-019](../../../docs/blueprint/vertical-slices/specifications/VS-019.md), [VS-021](../../../docs/blueprint/vertical-slices/specifications/VS-021.md) dan [REPORT VS-021](../TASK-NN-021/REPORT.md). Pengecualian perangkat tetap terlihat; router LIMITED dan Ubuntu LAB_ONLY.
- [ADR-018](../../../docs/blueprint/architecture/ADR-018.md), ADR-011/015, [CT-025/026](../../../docs/blueprint/contracts/CONNECTION_CONTRACTS.md), [matriks mode](../../../docs/blueprint/matrices/CONNECTION_MODE_MATRIX.md), WS-P04/T11/T13 serta BR-049 sampai BR-052.
- NetworkConnection sudah menerima metadata `direct_api_ssl` dengan host/port/daftar sumber publik. Verifier langsung masih UNKNOWN; belum ada penyimpanan akses atau pembaca langsung yang bisa mengaktifkan mode ini.
- RouterAccessGateway, pembaca Go bersama, proses stdin privat, antrean database, RouterPayload dan penerimaan pengamatan tersedia. Kebijakan pembaca sekarang khusus peer privat tunnel; perlu cabang tujuan publik yang tegas, bukan melonggarkan aturan tunnel.
- Router/job menyimpan keterikatan transport dan riwayat tetap. Pemindahan belum ada. Pemicu database melarang perubahan binding; perlu migrasi aditif dan transisi yang diaudit, tanpa menghapus pelindung pekerjaan/pengamatan historis.
- Policy, konteks operator, audit, popup NusaCore dan sumber tunggal panduan tersedia. Semua kontrol baru harus mengikuti izin dan konteks aktif.

### Lingkungan pengujian nyata

Belum ada endpoint API-SSL publik dan alamat keluar server yang dikonfirmasi untuk pengujian langsung. Informasi yang diperlukan: target lab yang sah, port, nama sertifikat/CA, alamat keluar pembaca yang dapat dimasukkan ke daftar sumber dan referensi kredensial privat. Jangan meminta kata sandi di chat atau membuka port secara otomatis. Lab LAN/SSTP terdahulu bukan bukti endpoint publik.

Bagian aplikasi dapat dikerjakan setelah persetujuan rencana. Pengujian endpoint nyata tetap belum terverifikasi sampai lingkungan dan izin khusus tersedia; jangan menyatakan VS selesai atau produksi siap hanya berdasarkan fixture.

## Perubahan terencana <!-- Planned Changes -->

1. **Penyiapan langsung.** Tambah penyimpanan akses terenkripsi dan konfigurasi target tepercaya milik pengelola server. Ikat operator/profil/revisi, host yang disetujui, port, CA/nama TLS, identitas perangkat serta daftar sumber yang diizinkan. Popup pusat tidak memberikan perintah atau jalur program bebas. Rahasia tidak masuk props, old input, audit, log, antrean atau argumen proses.
2. **Batas tujuan publik.** Perluas kebijakan pembaca bersama secara eksplisit untuk mode langsung. Resolusi DNS hanya menerima tujuan publik yang disetujui, ditetapkan tepat pada koneksi dan diperiksa ulang saat IP berubah. Tolak metadata/cloud, loopback, link-local, privat, hasil DNS campuran dan pengalihan ke alamat lain. Jangan memakai perubahan ini untuk mengizinkan LAN pada tunnel. Verifikasi nama/CA/waktu TLS tetap wajib; tidak ada pilihan mematikan pemeriksaan.
3. **Verifikasi nyata.** Pekerja database memeriksa target/sumber yang ditetapkan, TLS, hak minimum `read,api` dan identitas router. Bukti harus terikat profil/revisi serta segar; perubahan DNS, target, CA, sumber atau akses membatalkan bukti lama. Checkbox/masukan browser tidak membuktikan firewall. Bila pembatasan sumber tidak dapat dibuktikan dengan akses baca yang disetujui atau bukti host tepercaya, hasil tetap UNKNOWN dan aktivasi ditolak; jangan memperluas hak akun secara otomatis.
4. **Pendaftaran dan pembacaan.** Tambah transport langsung pada kontrak gerbang, pendaftaran dan pekerjaan tanpa connector palsu. Pakai normalisasi, pemeriksaan identitas, kunci operator/router/revisi, batas waktu dan pengamatan yang sama. Penolakan/putus koneksi tidak mengubah status pelanggan atau pembayaran. Satu percobaan; tidak ada akses jaringan di dalam transaksi panjang.
5. **Permintaan perpindahan.** Tambah catatan perpindahan yang menyimpan router/operator, binding lama/baru, revisi, alasan, pelaksana dan bukti pemeriksaan. Owner/Admin Jaringan mengajukan sesuai CT-026, pusat meninjau. Tujuan harus profil operator yang sama, ACTIVE dan mempunyai pembacaan baru dengan identitas perangkat serta data PPP yang setara. Jangan mendaftarkan router duplikat atau memindahkan pemetaan akun ke perangkat lain.
6. **Penerapan dan pemulihan perpindahan.** Setelah bukti sah, tukar binding aktif dalam transaksi pendek dengan penguncian dan revisi baru; simpan riwayat binding sebelumnya. Kendala database hanya mengizinkan transisi yang mempunyai catatan perpindahan sah. Identitas pekerjaan dan pengamatan lama tidak diedit. Hasil dari binding lama menjadi usang dan tidak dapat menimpa keputusan baru. Profil lama dipertahankan sebagai pemulihan sampai jalur baru terbukti; penonaktifan lama tidak boleh memutus router lain yang masih memakainya. Pemulihan juga beralasan/diaudit dan memeriksa jalur sebelumnya kembali.
7. **UI dan panduan.** Lengkapi halaman Koneksi/Router serta rincian perpindahan melalui popup sesuai rancangan yang disetujui. Tampilkan tahap menunggu/verifikasi/gagal/selesai dan pemulihan dengan Bahasa Indonesia, rupiah/tanggal manusiawi bila relevan. Kontrol tanpa izin tidak dirender. Tambah contoh belum terverifikasi, bantuan kontekstual dan panduan/PDF peran yang terdampak.
8. **Penerimaan.** Pemeriksaan terarah, tinjauan perubahan, REPORT/check-report, status/serah terima dan commit lokal. Push memerlukan instruksi tersendiri. Jangan membuka implementasi VS-023 sebelum penerimaan VS-022 selesai.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

| Area | Syarat yang dibuktikan |
|---|---|
| Target/TLS | CA/nama/masa berlaku salah ditolak; alamat terlarang/DNS campuran/perubahan IP ditolak sebelum koneksi yang tidak sah. Tidak ada cadangan tanpa TLS. |
| Izin/rahasia | Pengelola pusat berizin, Owner/Admin Jaringan, Admin/Kasir dan impersonasi; server tetap menolak URL langsung. Rahasia tidak muncul pada payload/old input/log/audit/proses/PDF. |
| Antrean/hasil | Batas waktu, kredensial dirotasi, profil dinonaktifkan, pekerjaan ganda/usang dan hasil lintas operator; pengamatan tidak ganda. |
| Perpindahan | Identitas/data tidak setara, operator berbeda, tugas lama, perubahan keputusan bersamaan, aktivasi berhasil dan pemulihan gagal/berhasil. Riwayat dan identitas router/pemetaan tetap. |
| Regresi | Ulangi hanya jalur Local Connector/Secure Tunnel, pembacaan/pemetaan dan aktivasi yang terdampak perubahan. Pakai kembali bukti lain yang tetap berlaku. |
| UI | Browser desktop dan 320 piksel, popup/fokus, status hasil, kontrol tersembunyi, konsol; TypeScript/build/Pint serta pemeriksaan PDF bila diperbarui. |
| Endpoint nyata | Versi/model/target tepat, sumber dibatasi, TLS/akun baca benar, inspect/discover dan alur perpindahan dengan pembacaan ulang. Belum tersedia bukan lulus. |

Penerimaan akhir: pusat menyiapkan profil langsung, verifikasi nyata lulus, profil aktif dan router terbaca; perpindahan satu router mempertahankan identitas serta hasil yang setara dan dapat dipulihkan tanpa menulis PPP atau mengubah penagihan. Dukungan tetap sesuai versi/model yang benar-benar diuji. Tidak memakai pengecualian ROS6/dua router VS-021 untuk mengabaikan bukti mode langsung.

## Risiko dan pemulihan <!-- Risks -->

- **Akses internet:** jangan mengaktifkan endpoint tanpa daftar sumber server yang tepat dan TLS. Pembukaan layanan router memerlukan target, cadangan, daftar perubahan serta persetujuan operasi perangkat tersendiri.
- **Perubahan binding:** jangan menonaktifkan seluruh trigger atau menulis ulang tugas/pengamatan lama. Migrasi aditif menambah riwayat/transisi terjaga setelah cadangan terenkripsi dan pembandingan data lama.
- **Putus saat berpindah:** pilihan lama tetap tersedia sampai tujuan terverifikasi. Kegagalan tidak memicu pengalihan otomatis atau pemutusan pelanggan. Pembacaan baru diperlukan sebelum tindakan berikutnya.
- **Keterbatasan lab:** belum ada endpoint publik yang disetujui. Jangan membuat aturan internet, menyewa VPS, memakai layanan pihak lain atau menganggap LAN sebagai bukti publik tanpa otorisasi.
- **Batas produksi:** restore, beban 100-800 pelanggan, pemantauan dan keputusan uji coba tetap bagian VS-024; tidak diklaim selesai pada tugas ini.

## Persetujuan yang diperlukan

Rencana ini belum disetujui. Persetujuan mencakup implementasi aplikasi, migrasi aditif setelah cadangan, pengujian terarah dan commit lokal. Tidak otomatis mengizinkan perubahan router/firewall/gateway, penggunaan endpoint baru, pemasangan dependensi atau push. Alur ini mengikuti AGENTS.md: PLAN satu VS, APPROVAL eksplisit, lalu check-plan sebelum implementasi.
