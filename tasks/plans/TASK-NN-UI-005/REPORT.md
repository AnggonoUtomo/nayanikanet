# Laporan — Menu sesuai konteks operator

Status: PASS
Task-ID: TASK-NN-UI-005
VS: VS-008
Tanggal: 21 Desember 2026
Base-Commit: 455751a6a3e3a37fca7ba73ffa0562a960633682
Label: NUSACORE-DELTA; NUSANET-DOMAIN

## Hasil <!-- Result -->

Laporan pengguna terbukti: izin fitur umum Super System diterima Gate, sehingga sidebar sebelumnya menampilkan Langganan meskipun middleware halaman menolak akun platform tanpa konteks operator. TASK-NN-UI-003 baru menjaga komponen tautan; sumber izin efektif masih belum memperhitungkan kondisi ini.

`UiAuthorization` sekarang mensyaratkan konteks operator yang disahkan `ResolveOperatorContext` sebelum mengirim izin `tenant.*`. Konteks kosong, milik pelaku lain, keanggotaan dicabut atau operator nonaktif ditolak. Pemeriksaan Gate/Policy dan batas dukungan yang sudah ada tetap berlaku. `ModuleNavigation` memakai hasil izin efektif yang sama dengan tombol, tautan dan palet, sambil mempertahankan pemeriksaan rute, modul aktif serta Policy tambahan.

Developer tidak lagi memperoleh menu/tautan/tindakan tenant di luar konteks operator. Satu peran Super System dan seluruh izin tersimpan tetap utuh; tidak ditambahkan keanggotaan atau hak tenant. Penggunaan dukungan tetap melalui Impersonasi yang sah. Tidak ada perubahan Policy, middleware, skema, pengisi data, kontrak API atau kode tampilan/format.

## Pengujian terarah <!-- Testing -->

| Bukti | Hasil |
|---|---|
| [Merah](evidence/authorization-red.txt) | Dua regresi gagal dahulu: Super System masih menerima izin tenant dan izin langsung masih lolos tanpa konteks. |
| [Pelaksanaan awal](evidence/authorization-initial.txt) | 16 dari 17 kasus UiAuthorization/TenantSupport lulus, termasuk developer, akses langsung dan batas impersonasi. Satu galat berasal dari fixture tes memakai status INACTIVE yang tidak ada pada enum keanggotaan. |
| [Pemulihan terarah](evidence/authorization-recovery.txt) | Status fixture diganti SUSPENDED sesuai skema. Dua kasus yang berubah lulus/116 pemeriksaan: konteks kosong/pelaku lain/keanggotaan dicabut/operator nonaktif serta empat peran dengan menu dan HTTP Langganan yang sesuai. |
| [Pint akhir](evidence/pint.txt) | Lulus sesudah perapian impor/spasi. [Pemeriksaan awal](evidence/pint-initial.txt) disimpan sebagai riwayat. |

Total 17 kasus unik telah lulus melalui pelaksanaan terarah, bukan satu pelaksanaan akhir seluruh suite. Owner/Admin/Admin Jaringan tetap mendapat Langganan dan HTTP 200; Kasir tidak mendapat izin/menu dan HTTP 403. Tes juga membuktikan peran/izin tersimpan Super System tidak berubah. Pengujian memakai transaksi pada basis data `nayanikanet_testing` yang dipaksa phpunit.xml. Hasil lama yang masih sah dipertahankan; build/TypeScript dan tes pemformat tidak diulang karena tidak ada sumber JavaScript yang berubah.

## Penerimaan browser <!-- Acceptance -->

[Bukti browser](evidence/browser.json) memakai akun developer contoh yang sudah tersedia, pada sesi browser terpisah. Dasbor 1440 px tidak memiliki tautan `/tenant` atau kelompok Operator. Pencarian Langganan di palet menghasilkan tidak ada perintah yang cocok. [Navigasi seluler 320 px](evidence/developer-mobile.png) hanya menampilkan kelompok yang sah, tanpa menu operator atau luapan horizontal.

GET langsung `/tenant/subscriptions` tetap HTTP 403/Akses tidak diizinkan. Ini bukti penolakan server, bukan cara menampilkan kontrol terlarang. Setelah kembali ke dasbor konsol bersih. Sesi Owner yang sah tetap membuka Langganan dengan judul dan tautan sidebar tersedia. Empat peran serta alur dukungan diuji melalui tes PHP; tidak diklaim seluruh kombinasi peran/halaman diperiksa secara visual.

## Bukti dan pemeriksaan <!-- Evidence -->

[Pemeriksaan data](evidence/data-unchanged.json) membuktikan 12 tabel bisnis/jaringan identik dengan bukti dasar sebelumnya; empat tagihan, empat pembayaran, skema 30 dan akun pelanggan contoh nonaktif tetap. Browser hanya login dan membaca halaman. Tidak ada operasi router atau perubahan data bisnis. Sumber nusacore diperiksa baca-saja: HEAD 5a0f6f2, status bersih.

Tinjauan perubahan memeriksa penggunaan aturan konteks yang sama dengan middleware, pemisahan izin tersimpan/izin tampilan, tidak ada pemberian hak, tidak ada penggantian Policy serta tidak ada siklus dependensi kueri navigasi. [Gerbang dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json) dan [manifest](evidence/manifest.json) melengkapi penutupan; PLAN/hash persetujuan tetap utuh.

## Serah terima <!-- Handoff -->

Perbaikan penerimaan VS-008 selesai. Muat ulang halaman untuk menerima izin dan navigasi terbaru. Jumlah selesai tetap 19/25. Commit lokal mengikuti AGENTS; tidak ada otorisasi push baru. Origin/main tetap 028bfe3; perbaikan UI-003/UI-004 sebelumnya juga masih lokal. Mockup Android dan lab VS-019 tetap ditunda; VS-019 IN_PROGRESS/NOT_VERIFIED dan VS-020–024 tidak dibuka.
