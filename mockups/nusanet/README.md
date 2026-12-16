# Pratinjau statis NusaNet

Buka **[mockup NusaNet](http://nayanikabillingnet.test/mockups/nusanet/)** saat Laragon berjalan. Halaman ini langsung membaca berkas statis; basis data dan akun aplikasi belum diperlukan.

Mockup adalah rancangan tampilan yang dapat diklik dengan data contoh. Ada 29 ruang kerja: 18 untuk operator pengguna aplikasi (tenant) dan 11 untuk pusat. Rancangan diterima melalui [VS-003](../../tasks/plans/TASK-NN-003/REPORT.md), dengan penegasan satu peran Super System memiliki seluruh izin sistem dan akses sebagai pengguna operator melalui impersonasi. Contoh dukungan pada mockup tetap hanya baca; implementasi akun/peran tenant lengkap mengikuti VS-008.

## Cara meninjau

1. Pilih **Tinjau sebagai** pada bilah atas: Owner, Admin, Kasir, Admin Jaringan, Super Admin, atau Super System. Navigasi mengikuti peran contoh tersebut.
2. Buka **29 ruang kerja** untuk melihat seluruh peta halaman. Memilih halaman dapat mengganti peran pratinjau agar halaman bisa dibuka.
3. Pada bilah samping, ganti NayanikaNet atau BumiNet untuk melihat contoh data operator yang berbeda.
4. Coba pencarian, penyaring, pengurutan, paginasi, formulir, konfirmasi, dan notifikasi. Pilihan **Keadaan halaman** menampilkan contoh sedang memuat, kosong, gagal, usang, atau akses ditolak.
5. Tombol **Atur tampilan** menyediakan mode terang/gelap dan 11 aksen NusaCore. `Ctrl/Cmd+K` membuka palet perintah; `?` membuka panduan halaman; `Esc` menutup panel/dialog.

Tanggal data contoh dibekukan pada **15 Desember 2026**. Muat ulang tab untuk mengembalikan transaksi dan isian awal. Hanya pilihan peran, tema, dan aksen yang disimpan di browser dengan kunci `nusanet.mockup.preferences`.

## Contoh alur utama

- Sebagai Owner/Kasir, buka tagihan Budi Santoso `INV/NN/202612/0001` sebesar Rp150.000. Coba membayar Rp200.000: nominal ditolak. Bayar Rp50.000, lalu periksa kuitansi dan sisa Rp100.000. Bayar sisanya untuk melihat status lunas.
- Ganti ke Admin Jaringan, buka rincian pelanggan Budi dan tab Jaringan. Pelunasan tidak mengaktifkan akun otomatis. Ajukan pemulihan manual dengan alasan dan nama pengguna tepat `budi.1`.
- Pada tugas jaringan, coba hasil pembacaan ulang router, termasuk batas waktu habis setelah penulisan. Hasil tidak diketahui tetap menunggu koneksi; pembayaran tidak dibatalkan.
- Sebagai Super System/Super Admin, tinjau operator, aktivasi Owner, koneksi, daftar connector, dan akses dukungan dengan alasan. Mode dukungan hanya dapat dibaca. Pengaturan global terpisah dari pengaturan operator.

## Batas pratinjau

Semua perubahan hanya berada di memori tab. Tidak ada permintaan API, basis data, migrasi, pengiriman email, pencadangan sebenarnya, atau koneksi/perintah ke router. Berkas ekspor/kuitansi berisi contoh. Jangan mengisi data pelanggan atau kredensial asli. Pembatasan peran di sini hanya menunjukkan rancangan; Policy/Gate dan isolasi tenant produksi belum dibuat.

Kode Laravel, konfigurasi aplikasi, dependensi terkunci, dan folder sumber NusaCore tidak diubah untuk mockup ini. VS-001/VS-002 sudah menerima fondasi lokal dan VS-003 menerima rancangan. Domain, transaksi persisten dan keselamatan router nyata tetap memerlukan implementasi/pengujian pada VS masing-masing.

## Sumber dan hasil build

- Sumber: folder ini; komponen dan CSS NusaCore digunakan dari `resources` pada workspace tujuan.
- Hasil siap dibuka: `public/mockups/nusanet` dari root proyek.
- [Peta halaman dan daftar tinjauan](../../docs/ui-ux/mockups/INDEX.md).
- [Laporan dan bukti pemeriksaan](../../tasks/plans/TASK-NN-MOCKUP-001/REPORT.md).

Dari root proyek, gunakan dependensi yang sudah terpasang:

```powershell
node_modules/.bin/tsc.cmd --project mockups/nusanet/tsconfig.json --noEmit
node_modules/.bin/vite.cmd build --config mockups/nusanet/vite.config.ts
```

Untuk penyuntingan dengan pembaruan langsung:

```powershell
node_modules/.bin/vite.cmd --config mockups/nusanet/vite.config.ts
```

Alamat penyuntingan: `http://127.0.0.1:5186`. Build ini terpisah dari bundel aplikasi Laravel. Jika membersihkan hasil build lama, pastikan target mutlak tetap `public/mockups/nusanet` di workspace tujuan sebelum menggunakan `--emptyOutDir`.
