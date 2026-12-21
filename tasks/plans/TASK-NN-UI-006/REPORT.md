# Laporan — Akses penuh Super System dan izin tautan

Status: PASS
Task-ID: TASK-NN-UI-006
VS: VS-008
Tanggal: 21 Desember 2026
Base-Commit: f00212b
Label: NUSACORE-DELTA; NUSANET-DOMAIN

## Hasil <!-- Result -->

Instruksi terbaru dan klarifikasi **Super System — akun developer** diterapkan sesuai [permintaan perubahan](CHANGE_REQUEST.md). Super System aktif/terverifikasi mempunyai seluruh 98 izin dan seluruh menu modul aktif. Izin tampilan tidak lagi dipotong karena belum memilih operator; klik halaman tenant meminta pilihan operator dan melanjutkan halaman semula. Tidak ada membership atau empat peran tenant yang ditambahkan pada akun pusat.

Resolver menghasilkan konteks khusus Super System dari identitas server yang diperiksa ulang. `OperatorContext::allowsRoles` menyatukan pengecualian pada Policy/kueri domain, sehingga hak Owner, Admin, Kasir dan Admin Jaringan tersedia bersama untuk operator yang dipilih. Pemilihan dicatat dengan pelaku asli/efektif melalui RecordOperatorAudit. Nama rute dan parameter tujuan berasal dari server; tidak menerima URL pengalihan bebas. POST tanpa konteks tetap ditolak.

Bagi akun lain, `NusaNetUiAuthorization` memeriksa Policy aktual tenant/platform selain Gate. Izin yang tersimpan tidak dapat mempertahankan tautan jika Policy masih menolak. Sidebar, palet, tautan dan tombol memakai sumber izin efektif yang sama. Pemeriksaan tambahan navigasi dikecualikan hanya untuk Super System di luar impersonasi, agar Pengaturan Operator juga tersedia sebelum konteks dipilih. Super Admin dan empat peran tenant mempertahankan matriks aksesnya; dukungan mengikuti akun efektif.

Tidak ada bypass Gate universal, peran/membership/skema baru, pengubahan identitas pelanggan/API, sumber nusacore atau dependensi. Isolasi operator, validasi data/status transaksi, Owner terakhir, audit serta keselamatan jaringan tetap berlaku. Kontrol yang sah tetap dapat nonaktif karena sedang memproses atau syarat data belum terpenuhi.

## Pengujian terarah <!-- Testing -->

| Bukti | Hasil |
|---|---|
| [Akses merah](evidence/access-red.txt) | Enam kasus gagal dahulu: menu lengkap belum dikirim, pemilihan/konteks langsung belum tersedia, Policy menolak Super System, dan izin umum masih mempertahankan tautan terlarang. |
| [Akses awal](evidence/access-initial.txt) | Lima dari enam kasus lulus. Satu pengecekan role khusus Admin Jaringan pada ConnectorJobPolicy masih perlu mengikuti pengecualian bersama; diperbaiki. |
| [Akses/konteks/dukungan](evidence/access-green.txt) | 28 kasus/520 pemeriksaan lulus: Super System, UiAuthorization, OperatorContext dan TenantSupport. Termasuk gabungan kewenangan 12 Policy, HTTP 200 pada 13 halaman tenant, perubahan pelanggan tersimpan hanya di basis data testing, konteks palsu/pencabutan role, batas operator dan dukungan. |
| [Regresi peran domain](evidence/domain-roles.txt) | 12 dari 13 kasus lulus. Satu kasus router mengungkap regex reference lama dengan baris baru literal; bukan penolakan hak baru. |
| [Menu merah](evidence/navigation-red.txt), [pemulihan menu/router](evidence/navigation-router-recovery.txt) | Pemeriksaan tambahan menemukan Pengaturan Operator belum terlihat sebelum memilih konteks. Pengecualian navigasi Super System dituntaskan. Dua kasus lulus/25 pemeriksaan; regex dipulihkan, termasuk lima referensi tidak sah yang wajib ditolak. |
| [Seluruh navigasi](evidence/navigation-complete.txt) | Satu kasus/39 pemeriksaan lulus, mencakup semua 26 rute navigasi modul aktif dari manifest. |
| [Policy efektif akhir](evidence/effective-policy-final.txt) | Sembilan kasus/201 pemeriksaan lulus setelah pemusatan Policy tenant/platform. Kasir yang sengaja diberi izin umum tetap tanpa tautan terlarang; URL tenant dan tiga halaman platform tetap ditolak. Super Admin tetap tanpa tenant langsung; audit pemilihan Super System lulus. |
| [Komponen](evidence/components.txt), [TypeScript](evidence/typescript.txt), [build](evidence/build.txt), [Pint akhir](evidence/pint-final.txt) | 32 kasus komponen izin/tautan lulus; tipe, build klien/SSR dan format PHP lulus. SSR workspace dimuat ulang setelah build. |

Total **41 kasus PHP unik** lulus melalui pelaksanaan terarah dan pemulihan di atas, bukan satu pelaksanaan akhir seluruh suite. Kasus yang berubah atau gagal saja diperiksa ulang; bukti lain tetap digunakan. Tes memakai transaksi/basis data `nayanikanet_testing` yang dipaksa phpunit.xml. Pengujian protokol router menggunakan fixture sintetis, bukan perangkat nyata.

## Penerimaan browser <!-- Acceptance -->

[Bukti browser](evidence/browser.json) memakai sesi developer dan Admin Jaringan yang terpisah. Dari dasbor developer, klik Langganan membuka pemilih operator; memilih Operator Contoh mengembalikan Langganan, bukan 403. [Tampilan desktop](evidence/developer-subscriptions.png) menunjukkan menu Platform/Operator/Sistem/Akun, tautan Tambah langganan dan nominal yang sah. Palet menemukan Langganan. Tiga belas menu tenant, termasuk Pengaturan Operator, juga tersedia pada navigasi seluler.

[Pemilih operator 320 px](evidence/operator-select-mobile.png) menampilkan dua operator aktif, petunjuk akses Super System dan tombol selebar 218 px tanpa luapan horizontal. Halaman tagihan menampilkan Buat tagihan bulanan; halaman router menampilkan Daftarkan router. Tombol router nonaktif karena profil/connector belum memenuhi syarat data; tidak ditekan. Ini tidak mengurangi hak role/permission.

Admin Jaringan tetap dapat membaca Langganan tanpa tautan pelanggan, tombol Tambah langganan atau nominal sensitif. Konsol kedua sesi akhir bersih. Browser tidak menyimpan pelanggan, tagihan, pembayaran atau operasi perangkat; satu perubahan sesi pemilihan operator dicatat pada audit. Empat peran dan dukungan dibuktikan lewat tes; tidak diklaim semua kombinasi halaman/peran diperiksa secara visual.

## Bukti dan tinjauan <!-- Evidence -->

[Pemeriksaan data](evidence/data-unchanged.json) membuktikan 12 tabel bisnis/jaringan identik dengan dasar sebelumnya; tagihan/pembayaran tetap 4/4 dan skema 30. Super System tetap satu akun/satu peran, 98 izin, membership nol; satu audit pilihan operator memiliki label Indonesia. Akun pelanggan contoh tetap nonaktif. Sumber nusacore diperiksa baca-saja: HEAD 5a0f6f2, status bersih.

[Tinjauan izin](evidence/permission-review.txt) memeriksa komponen bersama, pemisahan identitas, pengecualian tunggal, konteks terverifikasi, kueri operator, batas impersonasi dan perbaikan referensi. Penyesuaian satu baris regex diperlukan untuk menjalankan penerimaan hak pendaftaran router; tidak menerima baris baru/karakter tambahan dan tidak menutup lab VS-019. [Gerbang dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json) dan [manifest](evidence/manifest.json) melengkapi penutupan. PLAN/hash persetujuan tetap beku.

## Serah terima <!-- Handoff -->

Perbaikan VS-008 selesai mengikuti keputusan terbaru yang mengganti perilaku developer pada TASK-NN-UI-005. Cetak biru/AGENTS/ADR-005 dan panduan diperbarui agar batas lama tidak diterapkan kembali pada Super System. Muat ulang halaman untuk menerima navigasi terbaru. Commit lokal mengikuti AGENTS; tidak ada otorisasi push baru. Origin/main tetap 028bfe3; tiga perbaikan sebelumnya juga masih lokal. Jumlah selesai 19/25; mockup Android/lab VS-019 tetap ditunda, VS-019 IN_PROGRESS/NOT_VERIFIED dan VS-020–024 tidak dibuka.
