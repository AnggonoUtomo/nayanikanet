# Permintaan perubahan — API Android pelanggan

Status: APPROVED
Requested-By: Pengguna proyek
Date: 2026-12-19
Affected-BR/CT/ADR/VS: DOM-003; DOM-004; ADR-004; ADR-005; matriks akses API; VS-019; usulan VS-025

## Perubahan makna yang diminta

Pengguna meminta: "ok, baik bro. kalo gitu kita tunda dulu pengujian. buatkan Rest API untuk pelanggan internet. rencananya API tersebut untuk dikonsumsi Android App". Pengguna kemudian menegaskan pemakainya: "Pelanggan internet: melihat data, langganan, tagihan, dan pembayaran miliknya sendiri".

Penundaan uji perangkat VS-019 berlaku langsung sesuai instruksi tersebut. REPORT VS-019 tetap IN_PROGRESS dan bukti RouterOS nyata tetap NOT_VERIFIED. Tidak ada izin menyatakan VS-019 selesai atau membuka pekerjaan pemetaan VS-020 secara otomatis.

Usulan perubahan produk adalah REST API, yaitu antarmuka HTTP untuk aplikasi Android pelanggan akhir. Ini merupakan pengecualian terbatas atas larangan portal pelanggan pada cetak biru/AGENTS dan aturan API tenant yang sebelumnya mengutamakan Web. Aplikasi Android sendiri belum dibuat pada tugas ini. Permintaan pembuatan fitur sudah eksplisit; rancangan rinci pada [PLAN](PLAN.md) telah disetujui pengguna sebelum implementasi. Bagian usulan berikut mempertahankan konteks yang ditinjau.

## Alasan dan bukti

- CustomerService sudah menyimpan pelanggan, lokasi, paket, dan langganan, tetapi hanya memiliki rute Web.
- Billing sudah menyimpan tagihan/pembayaran; rutenya juga Web. Data ini tetap menjadi sumber kebenaran.
- Customer belum mempunyai relasi identitas login. CustomerPolicy yang ada melayani Owner/Admin, bukan pelanggan akhir; tidak boleh langsung dipasang pada API pelanggan.
- Fondasi mempunyai Laravel Sanctum dan token berversi, tetapi kemampuan token saat ini hanya untuk fungsi sistem. Endpoint penerbitan token yang ada memerlukan token pengguna yang sudah sah; bukan login Android pelanggan.
- Konteks operator staf memakai keanggotaan dan sesi Web. Pelanggan tidak boleh diberi peran Owner/Admin atau keanggotaan staf agar dapat membaca tagihan sendiri.

## Dampak cakupan

Usulkan VS-025 sebagai tambahan yang mandiri dari router: akses akun pelanggan yang dikelola Owner/Admin, autentikasi perangkat, dan pembacaan data sendiri. Jumlah 24 VS lama tidak diubah sebelum usulan disetujui; VS-001–018 tetap selesai, VS-019 tertunda penerimaan lab.

Termasuk: login/logout, ganti kata sandi sendiri, profil pelanggan, daftar/rincian langganan, tagihan, pembayaran terkonfirmasi, dokumentasi OpenAPI dan panduan integrasi Android. Owner/Admin mengelola akses dari popup pada halaman pelanggan.

Tidak termasuk: kode Android, pendaftaran akun publik, OTP/SMS, gerbang pembayaran, unggah bukti, pembuatan/konfirmasi pembayaran oleh pelanggan, pengubahan paket/profil bisnis oleh pelanggan, penulisan router, status koneksi langsung, dan portal Web pelanggan.

## Dampak data, migrasi, dan kompatibilitas

Usulan identitas pelanggan terpisah pada `customer_accounts`, terikat pasangan `operator_id`/`customer_id`; satu akun per pelanggan. `users` tetap identitas global staf/platform dan tidak menerima peran pelanggan baru. Identitas pelanggan memakai kemampuan token sendiri melalui paket Sanctum yang sudah terpasang. Perubahan batas identitas ini harus dijelaskan pada acuan arsitektur setelah persetujuan.

Tidak menyalin data pelanggan/tagihan/pembayaran. Pembacaan lintas domain memakai Query publik dengan pasangan operator/pelanggan dari akun terautentikasi. Skema bertambah secara aditif setelah cadangan sebelum migrasi; angka skema berikutnya diperiksa ulang saat implementasi. Tidak ada reset atau perubahan data bisnis lama.

## Risiko keamanan, keuangan, dan jaringan

Risiko utama adalah pelanggan membaca data orang lain, token pelanggan diterima sebagai token staf, dan kebocoran catatan internal. Wajib pengujian dua pelanggan dalam satu operator, operator berbeda, pertukaran ID pada setiap rincian, token staf/pelanggan yang tertukar, pencabutan, serta akun/operator yang dinonaktifkan. Data keuangan hanya dibaca; saldo mengikuti pembayaran CONFIRMED dan bilangan bulat rupiah. Tidak ada koneksi atau pengujian router.

## Alternatif

- Memberikan peran staf kepada pelanggan ditolak karena membuka batas akses yang tidak sesuai.
- Mengikat pelanggan ke `users` memerlukan rancangan login global dan email yang belum menjadi data wajib pelanggan; tidak dipilih pada usulan awal ini.
- Menunggu lab router tidak diperlukan untuk API penagihan yang hanya membaca data tersimpan. Pengguna secara eksplisit memindahkan fokus pekerjaan.

## Penerimaan dan pemulihan perubahan

Ikuti pengujian dan penerimaan [PLAN](PLAN.md). Sebelum implementasi, selaraskan cetak biru utama/salinan, AGENTS, matriks API, batas identitas, katalog VS, dan pemeriksa jumlah dokumen agar tambahan ini tercatat secara konsisten. Jangan mengurangi pemeriksaan 24 VS lama. Rute/modul baru dapat dinonaktifkan bila perlu; cabut token pelanggan tanpa menghapus data bisnis atau menjatuhkan tabel.

## Keputusan

Pengguna menyetujui rancangan yang ditunjukkan melalui instruksi "setuju bro. lanjutkan" pada 19 Desember 2026. Persetujuan mengesahkan batas akses pelanggan, login, pengelolaan akun, pengecualian identitas/cakupan, dan VS-025 mandiri sebagaimana PLAN yang diikat hash pada APPROVAL. Bagian usulan di atas dipertahankan sebagai isi yang ditinjau; implementasi dan bukti penerimaan dicatat pada REPORT.
