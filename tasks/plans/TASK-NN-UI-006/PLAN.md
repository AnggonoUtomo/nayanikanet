# Rencana — Izin tampilan dan akses penuh Super System

Status: DRAFT
Task-ID: TASK-NN-UI-006
VS: VS-008
Base-Commit: f00212b
Label: NUSACORE-DELTA; NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Terapkan instruksi terbaru dan klarifikasi pengguna: kontrol tanpa hak disembunyikan pada seluruh akun, dengan pengecualian akses penuh bagi Super System/developer. Ini penyesuaian VS-008 yang sudah tersedia. Perubahan makna tercatat pada CHANGE_REQUEST; Super Admin dan empat peran tenant tidak memperoleh hak baru.

## Dependensi <!-- Dependencies -->

Gunakan ADR-004/005, ResolveOperatorContext, OperatorContext, Policy domain, UiAuthorization, ModuleNavigation, NusaPermissionGuard/Link, pemilih operator dan RecordOperatorAudit yang sudah ada. TASK-NN-UI-005 menjadi dasar dan riwayat; keputusan menolak tenant langsung bagi developer diganti instruksi terbaru. Tidak menambah bypass Gate universal yang melewati aturan objek/data.

## Perubahan terencana <!-- Planned Changes -->

1. Tulis tes merah untuk menu lengkap Super System, GET tenant tanpa konteks, pemilihan operator tanpa membership, hak gabungan Owner/Admin/Kasir/Admin Jaringan, serta akun biasa yang memiliki izin fitur tetapi ditolak Policy.
2. Resolver memberi konteks khusus Super System hanya dari identitas server yang aktif/terverifikasi dan operator aktif. OperatorContext memusatkan pemeriksaan peran agar Policy dan kueri yang memeriksa role tetap mengesahkan konteks sebelum memberi pengecualian. Jangan menyimpan role Super System sebagai membership.
3. Pemilih operator menampilkan operator aktif untuk Super System dan mencatat pemilihan pada audit. Middleware GET tanpa pilihan mengarahkan ke pemilih; tujuan disimpan sebagai nama rute/parameter server dan dikembalikan sesudah pemilihan. Mutasi tanpa konteks tetap ditolak. Antarmuka memakai komponen/tema yang sudah ada.
4. UiAuthorization mengirim seluruh izin terdaftar untuk Super System di luar impersonasi. Bagi akun lain, izin tenant juga diperiksa terhadap Policy aktual, sehingga izin umum/tersimpan tidak mengalahkan batas peran. Sidebar, palet, tautan dan tombol tetap memakai sumber yang sama. Periksa kontrol lintas halaman/unduhan yang relevan dan perbaiki bila belum dilindungi.
5. Catat pengecualian terbaru pada cetak biru, ADR-005, AGENTS dan panduan. Sesudah tes/penerimaan, buat REPORT, perbarui status/serah terima/manifest, lalu commit lokal tanpa push.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Jalankan tes konteks, izin UI, dukungan dan regresi domain yang kebijakan perannya berubah; gunakan basis data testing/transaksi, bukan data bisnis nyata. Tes mencakup pemalsuan role/konteks, pencabutan Super System, Super Admin tetap ditolak, lintas operator, menu yang cocok dengan HTTP, audit pemilihan dan batas impersonasi. Buktikan hak seluruh Policy tenant bagi Super System melalui tes matriks; uji satu perubahan bisnis sampai tersimpan pada basis data testing saja. Tes komponen terkait, TypeScript/build klien/SSR diperlukan karena pemilih operator berubah. Browser developer: semua kelompok menu, alur memilih operator ke Langganan, tindakan dari beberapa peran, desktop/320 px/palet; peran terbatas tetap tanpa kontrol terlarang. Jangan mengirim transaksi atau operasi router melalui browser. Gunakan bukti lama yang tidak terdampak. Jalankan check-plan, check-report, validate-blueprint, tinjauan diff, pemindaian rahasia dan manifest.

## Risiko dan pemulihan <!-- Risks -->

Risiko utama adalah salah memberi pengecualian kepada Super Admin/akun impersonasi atau kehilangan pembatas operator. Hak diturunkan ulang dari identitas tersimpan setiap otorisasi konteks; role kiriman klien tetap ditolak, dan kueri tetap menyertakan operator_id. Pemilih tidak otomatis memilih operator pertama bagi Super System. Aturan bisnis/jaringan tetap berlaku meskipun role diizinkan. Tidak ada migrasi, dependensi, perubahan sumber nusacore, data bisnis nyata, push atau VS baru. Pemulihan melalui pembatalan patch dan pengosongan pilihan operator pada sesi terkait, tanpa perubahan data.
