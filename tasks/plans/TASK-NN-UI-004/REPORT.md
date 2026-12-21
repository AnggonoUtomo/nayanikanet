# Laporan — Rupiah dan tanggal yang mudah dibaca

Status: PASS
Task-ID: TASK-NN-UI-004
VS: VS-003
Tanggal: 21 Desember 2026
Base-Commit: c679fc68ba4efeffc91c2fe17084943726a82b77
Label: NUSACORE-DELTA; NUSANET-DOMAIN

## Hasil <!-- Result -->

Format penyajian dipusatkan pada `Support/DisplayFormat.ts`: **Rp150.000**, **21 Desember 2026**, **Desember 2026**, serta tanggal/jam dengan WIB/WITA/WIT. Tanggal kalender tidak digeser zona komputer; stempel waktu memakai zona eksplisit. Dasbor meneruskan zona operator; tampilan sistem atau data yang tidak menyertakan zona operator menyebut WIB. Nilai kosong/tidak sah tidak menghasilkan Invalid Date, NaN atau pembulatan angka secara diam-diam.

Pemformat digunakan pada tabel, rincian dan popup tagihan/pembayaran, paket, langganan, laporan/dasbor, koneksi, connector/router, akses pelanggan, profil/pengguna, notifikasi, token, log, linimasa, impersonasi, cadangan/pengaturan dan kesehatan sistem. Nama bulan lengkap juga digunakan pada kuitansi Web/cetak serta templat HTML unduhan.

`NusaRupiahInput` memisahkan isian bertitik ribuan dari digit rupiah pada data formulir. Harga paket dan nominal pembayaran memakai komponen ini; masukan pecahan/huruf tetap terlihat bersama pesan kesalahan, tidak diubah menjadi nominal lain. Penyuntingan di tengah angka mempertahankan kursor. Nominal melebihi sisa menonaktifkan konfirmasi; batas domain tetap 12 digit dan otorisasi/validasi server tetap berlaku.

Nilai formulir tanggal/bulan, atribut `dateTime`, data tersimpan, API/OpenAPI dan ekspor CSV mempertahankan kontrak teknisnya. Petunjuk pada formulir menjelaskan tanggal Indonesia. Tidak ada migrasi, dependensi, perubahan kewenangan, data bisnis, sumber nusacore atau operasi router. Perbaikan tautan sebelumnya tetap dipertahankan.

## Pengujian terarah <!-- Testing -->

| Bukti | Hasil |
|---|---|
| [Merah](evidence/format-red.txt) | Tes gagal dahulu karena modul pemformat belum tersedia. |
| [Fungsi awal](evidence/format-green.txt) | Lima kasus lulus: rupiah nol/batas/bukan integer, tanggal sah/tidak sah/kabisat, periode, tiga zona dan pergantian hari, serta proses dengan zona berbeda. |
| [Komponen terkait](evidence/components-initial.txt) | 47 tes lulus, mencakup enam kasus pemformat/isian, halaman domain, visibilitas izin dan linimasa. |
| [Rincian/kuitansi](evidence/receipt-components.txt) | Satu kasus tambahan lulus: nominal/tanggal/periode yang ditampilkan benar-benar memakai pemformat. |
| [Zona operator](evidence/operator-timezone.txt) | Satu kasus tambahan lulus: dasbor Asia/Makassar menampilkan 22 Desember 2026, 01.30.00 WITA untuk kejadian yang masih 21 Desember UTC. |
| [Pemulihan isian](evidence/input-recovery.txt) | Enam kasus pemformat/isian dijalankan ulang setelah perbaikan validasi masukan yang ditemukan browser; semuanya lulus. Hasil kasus lain tetap digunakan karena tidak terpengaruh. |
| [HTML kuitansi](evidence/receipt-php.txt) | Satu tes PHP/delapan pemeriksaan lulus: nama bulan, periode, rupiah, pengamanan HTML dan nilai sumber tetap. Basis data testing dipaksa oleh phpunit.xml; tes hanya merender templat. |
| [TypeScript akhir](evidence/typescript-input-final.txt), [build akhir](evidence/build-final.txt), [Pint](evidence/pint.txt) | Lulus. Build klien/SSR dan pemeriksaan tipe diulang karena ada perbaikan sumber isian setelah penerimaan awal, bukan sebagai ritual penutupan. |

Total 49 kasus JavaScript unik lulus melalui beberapa pelaksanaan terarah, bukan satu suite gabungan. Bukti [TypeScript awal](evidence/typescript.txt), [sesudah zona operator](evidence/typescript-final.txt) dan [build sebelumnya](evidence/build.txt) tetap disimpan. Suite domain/API yang tidak berubah tidak diulang.

## Penerimaan browser <!-- Acceptance -->

[Bukti browser](evidence/browser.json) dan [tabel desktop](evidence/invoices-desktop.png) menunjukkan tanggal panjang/periode/rupiah yang benar, tanpa tanggal ISO mentah pada teks tabel tagihan. Owner melihat total Rp150.000/sisa Rp50.000 serta tanggal seperti 10 Februari 2027. Tampilan 1440 px tidak meluap horizontal.

[Popup seluler](evidence/rupiah-input-320.png) pada 320 px mempunyai lebar 304 px, nominal 25.000 dan petunjuk 21 Desember 2026. Pengujian papan ketik membuktikan penyuntingan tengah angka mempertahankan posisi kursor 2 pada 215.000 dan konfirmasi nonaktif karena melebihi sisa. Isian `25,5` tetap terlihat, menghasilkan galat dan konfirmasi nonaktif. Isian dibuang melalui konfirmasi Buang perubahan; tidak menekan Konfirmasi pembayaran.

Kuitansi Web menampilkan 17 Desember 2026, Februari 2027 dan Rp75.000. Unduhan HTML aktual melalui HTTPS menghasilkan HTTP 200 dengan konsol bersih. DevTools tidak menyediakan isi badan unduhan; isi templat dibuktikan oleh tes PHP, bukan diklaim sebagai pemeriksaan berkas unduhan dari disk. Percobaan awal melalui HTTP lokal menghasilkan peringatan unduhan tidak aman; pengujian diulang melalui HTTPS tanpa melewati verifikasi sertifikat. Pencetakan/PDF fisik tidak diuji.

Admin Jaringan pada 320 px tetap melihat periode langganan yang mudah dibaca tanpa nominal sensitif. Halaman akhir Owner bersih dari error/peringatan konsol. Pemeriksaan hanya mewakili halaman/akun yang relevan, bukan seluruh kombinasi peran dan halaman.

## Temuan dan bukti penutupan <!-- Evidence -->

Browser sempat menemukan isian koma menjadi 255 ketika diketik sebagai `25,5`. Komponen diperbaiki agar mempertahankan teks tidak sah, memasang validasi native/ARIA, mengosongkan nilai nominal untuk pengiriman dan menampilkan pesan galat. Pemeriksaan awal setelah build sempat memakai bundle browser lama; pemuatan ulang eksplisit tanpa cache memastikan bundle akhir, lalu kasus yang sama lulus. Dialog beforeunload hanya membuang draf pemeriksaan lokal. Klik rincian tagihan sempat ditahan peninjauan otomatis; snapshot baru membuktikan target tautan GET, kemudian klik diizinkan tanpa mutasi transaksi.

[Pemeriksaan data](evidence/data-unchanged.json) membuktikan 12 tabel bisnis/jaringan lama identik, empat tagihan/empat pembayaran tetap, skema tetap 30 dan akun pelanggan contoh tetap nonaktif. [Pemeriksaan dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json) serta [manifest](evidence/manifest.json) melengkapi penutupan. PLAN/hash persetujuan tetap utuh. Penggunaan pemformat dijelaskan pada [sistem desain](../../../docs/ui-ux/DESIGN_SYSTEM.md).

## Serah terima <!-- Handoff -->

Perbaikan selesai sebagai penerimaan lanjutan VS-003; jumlah bagian fitur tetap 19/25. Hasil disimpan commit lokal setelah gerbang penutupan lulus. API 028bfe3 sudah dipush sebelumnya; perbaikan tautan c679fc6 dan format ini belum mendapat otorisasi push baru. Mockup Android/lab VS-019 tetap ditunda pengguna; VS-019 IN_PROGRESS/NOT_VERIFIED dan VS-020–024 tidak dibuka.
