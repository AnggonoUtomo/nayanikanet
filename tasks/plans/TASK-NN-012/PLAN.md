# PLAN — Pengaturan penagihan dan tagihan bulanan

Status: DRAFT
Task-ID: TASK-NN-012
VS: VS-012
Base-Commit: 8539115eea6a614ebfdc622a6c80f23e7cf8d605
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Tujuan dan cakupan <!-- Goal and Scope -->

Selesaikan CT-013/019/020, BR-025/026/037–040 dan WS-T07/08/16: pengaturan operator yang sudah ada dipakai untuk simulasi bulanan, pembuatan draf atau penerbitan langsung, rincian tetap, penerbitan draf dan pembatalan beralasan. Acuan VS-012, DOM-004, ADR-008/009/010, BILLING_RULES dan mockup tenant-billing yang disetujui. Instruksi pengguna "lanjut ke step berikutnya" setelah push VS-011 mengotorisasi satu tahap berikut pada NEXT_TASK. Pembayaran/kuitansi/ekspor laporan dan jaringan tetap tahap lain.

## Dependensi <!-- Dependencies -->

VS-011 selesai dan sudah dikirim pada 8539115; Git bersih, main, origin privat nayanikanet. Gunakan konteks operator segar, pengaturan bertipe VS-004, kunci operator bersama, salinan harga langganan, tabel NusaCore, popup dan audit wajib. Sumber nusacore asal tidak diedit. Tanpa dependensi baru, reset atau penghapusan fisik data aplikasi.

## Perubahan terencana <!-- Planned Changes -->

1. Tambah modul Billing dan migrasi aditif skema 23 untuk invoices/invoice_items serta urutan nomor per operator/periode. ULID dan operator_id; relasi gabungan memastikan langganan/pelanggan tepat. Kewajiban unik operator/langganan/periode dan nomor unik operator. Nominal integer rupiah, satu item biaya bulanan penuh per layanan. Cadangan privat sebelum migrasi aplikasi, tanpa klaim pemulihan teruji.
2. Kontrak baca lintas domain menyediakan layanan layak tagih serta konfigurasi penagihan terbatas. Sesuai mockup, hanya layanan ACTIVE dengan pelanggan ACTIVE dan billing_start_at tidak melewati periode yang dipilih yang ditagih. PENDING/SUSPENDED/TERMINATED dilewati; pilihan bulan bukan rekonstruksi sejarah status. Tidak ada prorata. Tanggal terbit/jatuh tempo 1–28 mengikuti pengaturan operator; masa tenggang adalah tanggal turunan, OVERDUE dihitung sesudah jatuh tempo dalam zona waktu operator, bukan status tersimpan.
3. Owner/Admin/Kasir membaca, simulasi dan membuat draf/terbit langsung; Owner/Admin menerbitkan draf dan membatalkan. Admin Jaringan belum mendapat nominal/akses halaman; kelayakan jaringan VS-014. Dukungan pusat hanya membaca sesuai target, tanpa mutasi. Super System satu peran dengan seluruh izin. Kontrol tanpa izin tidak dirender, Policy tetap memeriksa server.
4. Simulasi tanpa penulisan menampilkan rencana/sudah ada. Generator memeriksa ulang masukan/kelayakan di dalam transaksi, mengunci operator, membuat hanya kewajiban yang belum ada dan mengalokasikan nomor berseri. Pengulangan/proses bersamaan tidak menggandakan kewajiban, nomor atau audit. Tagihan VOID tetap memegang kewajiban dan tidak dibuat ulang diam-diam. Penerbitan ulang tidak mengubah hasil; versi lama ditolak untuk perubahan lain. Penerbitan draf mempertahankan rincian draf yang diperiksa, sesuai mockup. Draf tidak dapat diedit pada tahap ini.
5. Salin pelanggan, lokasi, layanan/paket/harga, periode, operator/kontak, zona waktu, tanggal dan catatan bawah saat membuat draf; pertahankan saat terbit. Batas DB melindungi salinan dari perubahan dan invoice/item dari hapus, termasuk lewat Query langsung. Status DRAFT/UNPAID/PARTIAL/PAID/VOID; tagihan bernilai nol langsung PAID saat terbit tanpa pembayaran palsu. Pembatalan DRAFT/UNPAID hanya jika belum ada pembayaran terkonfirmasi, tidak pernah untuk PARTIAL/PAID/VOID; alasan dan audit wajib. Tidak ada rute edit/hapus nominal.
6. Menu Tagihan menyediakan tabel, pencarian/penyaring/paginasi/tampilan pribadi. Popup periode dan pilihan Draf/Terbitkan dengan simulasi, lalu konfirmasi pembuatan; rincian menyajikan identitas/item/total/sisa/tanggal/status dan popup terbit/batal. Tautan pengaturan hanya Owner/Admin. Metode pembayaran/kuitansi tidak diaktifkan. Panduan mengambang, panduan tertulis, contoh idempoten dua operator dan label audit/izin tersedia.
7. Perbarui status, NEXT_TASK, indeks, spesifikasi dan serah terima; tulis REPORT/check-report, manifest/pemindaian rahasia lalu commit lokal. Catat push VS-011 yang sudah terverifikasi; jangan push hasil baru atau membuka VS-013 otomatis.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes gagal dahulu untuk simulasi tanpa tulis, kelayakan, tanggal/zona waktu, salinan, nomor/kewajiban, penerbitan dua kali, pembatalan dan rollback audit. Buktikan dua proses sungguhan pada DB pengujian menghasilkan satu tagihan/item/audit untuk kewajiban yang sama. Uji referensi lintas tenant dan batas DB/salinan/hapus, empat peran, dukungan serta pencabutan konteks. Jalankan integrasi registri/modul/peran dan komponen terdampak, Pint/TypeScript/build klien/SSR. Browser Owner membuktikan simulasi, draf, terbit, batal dan muat ulang; Kasir membaca/membuat tanpa tombol batal/terbit draf; Admin Jaringan tanpa menu; desktop 1440/320 piksel, panduan dan konsol. Jangan mengulang bukti VS-011 yang tidak terdampak. Tanpa HTTP/antrean/router/pembayaran dalam proses penagihan.

## Risiko <!-- Risks -->

Simulasi dapat menjadi usang: generator membaca ulang keadaan terbaru dan menampilkan hasil sesungguhnya, bukan menjanjikan simulasi terkunci. Tagihan bulan lampau memakai kelayakan saat proses, bukan sejarah status yang belum direkam. Salinan draf dibekukan untuk menghindari harga berubah saat diterbitkan. Nomor dibatasi operator/periode dan dialokasikan di bawah kunci yang sama dengan perubahan pengaturan/langganan. VOID tidak menghapus kewajiban sehingga tidak ada tagihan pengganti tersirat. Penagihan belum dijadwalkan otomatis. Pembayaran dan pembalikan transaksi mengikuti VS-013.
