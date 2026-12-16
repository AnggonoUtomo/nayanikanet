# PLAN — Mockup statis seluruh ruang kerja NusaNet

Status: APPROVED
Task-ID: TASK-NN-MOCKUP-001
VS: VS-003
Base-Commit: 8ab4b2919008d3f48c0d80d5b639941e1d027ded
Label: NUSANET-DOMAIN

## Tujuan dan Cakupan <!-- Goal and Scope -->

Pengguna meminta: "buatkan mockup statis ui/ux fitur nusanetnya dulu bro... biar saya bisa cek gambaran hasil akhirnya." Buat pratinjau lokal yang dapat diklik dengan data contoh untuk 29 ruang kerja dalam katalog: 11 pusat dan 18 tenant. Perintah ini mengizinkan pembuatan mockup lebih dahulu; tidak menyelesaikan dependensi VS-001/VS-002 atau menyetujui rancangan visual akhirnya.

## Dependensi <!-- Dependencies -->

Gunakan cetak biru aktif, katalog ruang kerja, DESIGN_SYSTEM, ADR-007/022 dan kontrak domain yang relevan. Dependensi terkunci sudah tersedia. Gunakan komponen/tokens CSS NusaCore yang ada di workspace tujuan; folder NusaCore sumber tetap tidak disentuh. Tidak ada pemasangan dependensi baru.

## Rencana Perubahan <!-- Planned Changes -->

- Simpan sumber mockup React/TypeScript di `mockups/nusanet`; hasil build statis di `public/mockups/nusanet`, terpisah dari aplikasi Laravel dan bundelnya.
- Gunakan komponen NusaCore untuk judul, statistik, status, paginasi, formulir, konfirmasi, keadaan kosong, dan palet perintah. Tabel contoh mengikuti bentuk tabel bersama dengan penyaringan/pengurutan/paginasi lokal; tidak memanggil rute server tabel produksi.
- Tampilkan navigasi untuk enam peran, operator contoh, terang/gelap dan 11 aksen, pencarian perintah, panduan mengambang, serta keadaan memuat/kosong/gagal/usang/akses ditolak.
- Buat alur pelanggan/lokasi/langganan, tagihan bulanan tetap, pembayaran manual/sebagian dan kuitansi, laporan, koneksi/connector/router/PPPoE/tugas jaringan, pengaturan operator/anggota, serta pengelolaan pusat. Semua tindakan hanya simulasi di memori.
- Tindakan jaringan manual per pelanggan, hanya pemetaan MANAGED exact, status koneksi tidak diketahui/tertunda, dan pembacaan ulang hasil harus tampak jelas. Pembayaran tidak menjalankan pemulihan otomatis.
- Pertahankan sumber aplikasi, basis data, migrasi, konfigurasi rahasia, dan folder sumber NusaCore. Tidak ada koneksi router, pengiriman email, deployment, atau push.
- Catat peta halaman, cara membuka, batas simulasi dan hasil pemeriksaan. Persetujuan visual tetap PENDING sampai pengguna meninjau hasil konkret.

## Kontrak desain <!-- Design contract -->

Acuan visual adalah kode NusaCore aktual: ApplicationLayout, Dashboard, Settings/Index, NusaDataTable, serta tokens/shell/components CSS. Pertahankan bilah samping, bilah atas, ritme judul, tabel, radius, fokus dan kendali 44 px. Warna awal memakai aksen clean-default; hindari redesign kerangka. Dasbor mengutamakan pekerjaan yang perlu ditindaklanjuti; tabel mengutamakan pencarian dan tindakan satu baris. Formulir panjang memakai halaman, transaksi singkat memakai formulir/dialog yang mudah diakses. Pada layar kecil navigasi menjadi panel dengan fokus terjaga, tabel menggulir hanya di dalam wadah, dan tombol/formulir tetap terbaca.

## Pengujian dan Penerimaan <!-- Testing and Acceptance -->

Lulus check-plan sebelum implementasi, typecheck/build mockup, pemeriksaan browser aktual untuk navigasi/peran, pelanggan/tagihan/pembayaran, jaringan, tema, palet/panduan, fokus/keyboard dan ukuran 320/768/1024/1440 px. Periksa tidak ada kesalahan konsol atau permintaan API/router, dan data keuangan tetap integer rupiah. Jangan mengulang rangkaian pengujian backend yang tidak berubah. REPORT dan check-report mencakup hasil nyata; mockup siap ditinjau bukan persetujuan visual final. Update status/handoff dan manifest; commit lokal setelah selesai, tanpa push baru.

## Risiko <!-- Risks -->

Tampilan simulasi dapat dianggap sudah berfungsi penuh; tampilkan penanda data contoh dan jelaskan bahwa perubahan kembali setelah muat ulang. Navigasi peran hanya contoh UI, bukan otorisasi produksi. Jangan menyatakan operasi router berhasil sebelum tampilan hasil pembacaan ulang. Pisahkan pengaturan platform dari operator dan jangan tampilkan fitur di luar cakupan.
