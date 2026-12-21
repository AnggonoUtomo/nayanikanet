# Rencana — Rupiah dan tanggal yang mudah dibaca

Status: DRAFT
Task-ID: TASK-NN-UI-004
VS: VS-003
Base-Commit: c679fc68ba4efeffc91c2fe17084943726a82b77
Label: NUSACORE-DELTA; NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Tindak lanjuti instruksi langsung pengguna agar nominal rupiah dan tanggal pada aplikasi dapat dibaca manusia. Ini perbaikan penyajian pada fitur yang sudah tersedia; tidak membuka VS baru atau pekerjaan Android/router.

## Dependensi <!-- Dependencies -->

Gunakan Intl bawaan, komponen NusaCore dan izin efektif yang sudah ada. Acuan AGENTS, sistem desain, domain penagihan serta pengaturan zona waktu operator. Keadaan awal bersih pada c679fc6; perbaikan tautan sebelumnya sudah commit lokal. Nilai uang tetap integer rupiah dan waktu aplikasi tersimpan UTC. Tanggal kalender seperti jatuh tempo berbeda dari stempel waktu kejadian.

## Perubahan terencana <!-- Planned Changes -->

1. Satukan fungsi penyajian rupiah, tanggal kalender, periode bulan dan waktu kejadian. Contoh Rp150.000, 21 Desember 2026, Desember 2026, serta tanggal/jam dengan WIB/WITA/WIT. Zona waktu kejadian wajib eksplisit sehingga browser dan SSR konsisten. Nilai kosong/tidak sah mendapat keterangan yang aman, bukan Invalid Date atau NaN.
2. Terapkan pada tabel/rincian/popup penagihan, langganan, paket, dasbor/laporan, koneksi, connector/router dan tanggal sistem/akun. Periode/tanggal formulir tetap dikirim dalam bentuk teknis. Izin nominal sensitif dan penyembunyian tautan tetap berlaku.
3. Format isian harga paket dan pembayaran dengan pemisah ribuan; nilai yang dikirim tetap digit rupiah bulat. Pertahankan papan ketik numerik, label/galat, penyuntingan posisi kursor dan validasi server. Jangan membuat pembayaran atau mengubah harga contoh untuk pengujian tampilan.
4. Selaraskan tanggal/periode pada kuitansi Web/cetak dan HTML unduhan. API/OpenAPI, penyimpanan, ekspor CSV serta penghitungan/penomoran transaksi tetap kontrak teknis yang sama. Dokumentasikan aturan format dan hasil pemeriksaan.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Mulai dari tes merah untuk pemformat bersama. Uji rupiah nol/angka besar/bukan bilangan bulat, tanggal kalender tanpa pergeseran hari, bulan/tahun, nilai kosong/tidak sah, peralihan hari dan tiga zona Indonesia, serta hasil konsisten saat zona proses berbeda. Uji isian rupiah dan render halaman termasuk izin sensitif. Jalankan regresi komponen yang terpengaruh, TypeScript dan build klien/SSR; untuk HTML unduhan periksa render aktual. Browser memeriksa tabel/rincian/kuitansi dan popup tanpa menyimpan, posisi kursor, format tanggal/jam, desktop/320 px dan konsol. Pertahankan bukti domain/API yang tidak berubah. Sebelum commit jalankan check-report, validate-blueprint, pemindaian rahasia dan manifest.

## Risiko dan pemulihan <!-- Risks -->

Jangan menggeser tanggal kalender karena zona waktu, membulatkan pecahan/angka tidak aman, atau mengirim string rupiah/tanggal Indonesia ke API/server. Waktu tanpa offset dari sumber aplikasi mengikuti UTC; tanggal kejadian ditampilkan sesuai zona yang dinyatakan, dengan zona operator bila tersedia dan WIB untuk tampilan sistem. Tidak ada migrasi, dependensi, perubahan kewenangan, data bisnis, sumber nusacore atau operasi router. Commit lokal setelah selesai; push hanya setelah otorisasi baru. Pemulihan berupa pembatalan patch penyajian tanpa perubahan data.
