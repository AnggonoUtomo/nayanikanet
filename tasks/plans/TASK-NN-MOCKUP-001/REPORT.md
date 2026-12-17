# REPORT — Pratinjau statis seluruh ruang kerja NusaNet

> Catatan riwayat: PENDING di bawah adalah kondisi saat mockup pertama diserahkan. Persetujuan visual kemudian selesai melalui [APPROVAL TASK-NN-003](../TASK-NN-003/APPROVAL.md) dan [laporan penutupan](../TASK-NN-003/REPORT.md). Tidak ada persetujuan visual yang masih menunggu untuk rancangan tersebut.

Status: PASS
Task-ID: TASK-NN-MOCKUP-001
VS: VS-003
Label: NUSANET-DOMAIN
Tanggal: 16 Desember 2026
Persetujuan-Visual: PENDING

## Hasil <!-- Result -->

Mockup statis siap ditinjau di [alamat lokal](http://nayanikabillingnet.test/mockups/nusanet/). Sumber berada di `mockups/nusanet`, hasil build di `public/mockups/nusanet`. Seluruh 29 ruang kerja tersedia: 18 tenant dan 11 pusat, dengan enam peran, dua operator contoh yang dapat dipilih, pencarian/perintah, panduan mengambang, notifikasi Sonner, mode terang/gelap, dan 11 aksen NusaCore.

Alur contoh mencakup pelanggan/lokasi/langganan/impor, tagihan bulanan, pembayaran manual/sebagian/kuitansi, laporan, tiga jalur koneksi, pemasangan connector, RouterOS 6/7, pencocokan PPPoE, tugas jaringan manual, pengaturan operator/anggota, serta pengelolaan pusat. Local Connector dijelaskan sebagai jalur uji coba pertama. Pengaturan global dan pengaturan operator dipisahkan. Halaman memakai komponen/CSS NusaCore aktual dari workspace tujuan; tabel mengolah data lokal dengan bentuk bersama tanpa memanggil rute server.

Tidak ada kode domain Laravel, migrasi, dependensi, atau konfigurasi rahasia yang diubah. Tidak ada basis data, akun, email, router, atau layanan produksi yang digunakan. Folder sumber `C:\laragon\www\nusacore` tidak disunting. Semua transaksi adalah contoh di memori tab dan kembali ke awal setelah muat ulang; tanggal contoh tetap 15 Desember 2026.

## Pengujian terarah <!-- Testing -->

| Pemeriksaan | Hasil |
|---|---|
| `check-plan` sebelum implementasi | Lulus; persetujuan terbatas mengikuti permintaan eksplisit pembuatan mockup |
| TypeScript mockup, `tsc --project mockups/nusanet/tsconfig.json --noEmit` | Lulus |
| Build statis dengan konfigurasi Vite khusus | Lulus; tanpa peringatan ukuran bundel |
| Struktur data contoh melalui Node | 29 ID/rute unik, enam peran, 11 aksen, 44 tagihan, 29 pembayaran; integer rupiah dan referensi operator benar; tanpa kewajiban ganda atau sisa negatif |
| Browser nyata, 29 halaman pada 1440 dan 320 px | 58 pemeriksaan lulus: halaman terbuka, satu judul utama, tidak ada luapan horizontal halaman atau rancangan yang belum diisi |
| Tablet 768 dan 1024 px | Sepuluh pemeriksaan lulus pada dasbor, operator, pengaturan, akses, dan cadangan |
| Navigasi enam peran | Lulus; Admin membaca kuitansi tanpa memperoleh formulir/daftar penerimaan pembayaran |
| Tema | 22 kombinasi terang/gelap × 11 aksen lulus; pilihan ruby/gelap bertahan setelah muat ulang |
| Formulir/keyboard | Tambah pelanggan, penahan perubahan belum disimpan, impor tiga contoh, pencarian kosong, `Ctrl+K`, `?`, dan `Esc` berfungsi |
| Navigasi seluler | Tombol tutup 44 × 44 px; fokus masuk panel dan kembali ke pemicu setelah `Esc` |
| Pembayaran dan jaringan | Kelebihan pembayaran ditolak; Rp50.000 + Rp100.000 melunasi Rp150.000; tidak ada pemulihan otomatis; tugas manual tertunda dan batas waktu setelah penulisan tetap menunggu koneksi; pembayaran tetap lunas |
| Operator/keadaan halaman | ID pelanggan NayanikaNet tidak ditemukan saat operator BumiNet aktif; contoh memuat/kosong/gagal/usang/ditolak ditampilkan |
| Konsol dan jaringan browser pada pemeriksaan akhir | Tidak ada error, warning, issue, atau permintaan fetch/XHR |

Bukti TypeScript/build yang sudah lulus dipertahankan setelah interupsi; pemeriksaan backend dan 38 pengujian fondasi tidak diulang karena sumbernya tidak berubah. Pemeriksaan browser dilakukan pada hasil build akhir. Ini membuktikan perilaku simulasi UI, bukan transaksi persisten, otorisasi server, RouterOS nyata, atau kesiapan aplikasi penuh.

## Pemeriksaan penerimaan <!-- Acceptance -->

- [x] Semua ruang kerja aktif mempunyai rancangan yang bisa dibuka dan ditinjau.
- [x] Komponen fondasi, navigasi peran, tema, panduan, perangkat kecil, dan keadaan alternatif tersedia.
- [x] Penagihan/pembayaran dan kondisi jaringan tampak terpisah; tindakan jaringan tetap manual per pelanggan, dengan target MANAGED tepat dan pembacaan ulang hasil.
- [x] Pratinjau berdiri sendiri dan tidak menulis ke sumber NusaCore, basis data, email, atau router.
- [x] Peta halaman, cara membuka, batas simulasi, dan bukti tersedia.
- [ ] Pengguna menyetujui rancangan visual akhir. **Masih PENDING**; VS-003 belum dinyatakan selesai seluruhnya.

## Bukti <!-- Evidence -->

- [Panduan pratinjau](../../../mockups/nusanet/README.md) dan [peta 29 ruang kerja/tangkapan layar](../../../docs/ui-ux/mockups/INDEX.md).
- [Ringkasan pemeriksaan](evidence/VERIFICATION.json), [alur yang diuji](evidence/flows.json), [tema](evidence/themes.json), [peran/tablet](evidence/roles-and-tablet.json), [keadaan halaman](evidence/page-states.json).
- Hasil desktop: [Owner](evidence/screens-1440-owner.json), [Admin Jaringan](evidence/screens-1440-admin-jaringan.json), [pusat](evidence/screens-1440-super-system.json).
- Hasil 320 px: [Owner](evidence/screens-320-owner.json), [Admin Jaringan](evidence/screens-320-admin-jaringan.json), [pusat](evidence/screens-320-super-system.json).
- Integritas sumber dan hasil akhir mengikuti `MANIFEST.sha256` pada commit tugas ini.

## Serah terima <!-- Handoff -->

Pengguna dapat langsung meninjau alamat lokal tanpa menyiapkan PostgreSQL atau login. Gunakan pilihan peran/peta halaman untuk memberi masukan atas tampilan dan alurnya. Setelah persetujuan visual dicatat, lanjutkan rencana penerimaan fondasi VS-001/VS-002 sebelum kode domain. Rencana penuh TASK-NN-001 tetap draf; permintaan mockup tidak mengotorisasi migrasi atau operasi jaringan.

Simpan pekerjaan ini sebagai commit lokal setelah pemeriksaan dokumen/manifest selesai. Tidak ada push baru pada cakupan tugas ini. Push impor sebelumnya telah selesai pada commit `8ab4b29` sesuai perintah pengguna.
