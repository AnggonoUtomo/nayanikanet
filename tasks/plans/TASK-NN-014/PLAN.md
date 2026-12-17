# PLAN — Laporan penagihan dan kelayakan pemulihan

Status: DRAFT
Task-ID: TASK-NN-014
VS: VS-014
Base-Commit: 6ca6e23
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Tujuan dan cakupan <!-- Goal and Scope -->

Selesaikan VS-014, CT-023 dan bagian dasbor CT-037 sesuai DOM-004, ADR-008/010/021, WS-T01/10 serta mockup yang disetujui. Instruksi pengguna: "commit/push dulu bo. kemudian lanjut ke task berikutnya." VS-012/013 sudah di-push sampai 6ca6e23 dan lokal/remote sama. Bangun laporan tenant berpaginasi, penyaring, ringkasan, umur tunggakan, ekspor CSV dan indikator kelayakan bisnis. Dasbor penuh lintas platform/ekspor domain umum berantre WS-T18/CT-038 tetap VS-024; jaringan tetap VS-015 dan sesudahnya.

## Dependensi <!-- Dependencies -->

Billing aktual menyimpan invoice/item tetap dan pembayaran CONFIRMED/VOIDED, pengaturan zona waktu, kunci operator dan audit. Gunakan Policy/konteks segar, tabel/paginasi/panduan/tema NusaCore. Modul tetap 14 dan skema tetap 24 karena laporan membaca data yang sudah ada; hanya registrasi izin baru. Tidak mengubah sumber nusacore, menambah dependensi, mereset atau menghapus data.

## Perubahan terencana <!-- Planned Changes -->

1. Query laporan Billing membaca hanya invoice UNPAID/PARTIAL/PAID dalam operator aktif dan pembayaran CONFIRMED terkait. DRAFT/VOID tidak masuk angka. Salinan nominal integer tetap; total dibayar dihitung dari pembayaran dan sisa dibandingkan dengan sumber invoice, ketidaksesuaian ditandai untuk pemeriksaan, bukan diperbaiki diam-diam. Penyaring periode tagihan/semua, keadaan semua/bersisa/lewat tempo/lunas, pencarian, pengurutan yang diizinkan dan paginasi bersama. Ringkasan/umur mengikuti seluruh hasil penyaring, bukan satu halaman.
2. as_of adalah tanggal acuan umur tunggakan (2000 sampai hari ini zona operator), bukan rekonstruksi saldo historis. Label menjelaskan saldo dan pembayaran memakai keadaan saat dimuat. Lewat tempo hanya sisa positif dan tanggal acuan sesudah due_at; kelompok belum lewat, 1–7, 8–30, lebih 30 hari. Data membawa observed_at dan batas kesegaran lima menit, UI menandai usang dan menyediakan muat ulang; tidak ada cache saldo sebagai kebenaran.
3. Owner/Admin/Kasir membaca laporan/mengekspor; dukungan hanya membaca tanpa ekspor. Admin Jaringan ditolak laporan/nominal. Daftarkan tenant.reports.billing, tenant.reports.export dan tenant.billing.eligibility; Super System satu peran/semua izin. Policy memeriksa ulang akses, modul dan konteks aktif. Kontrol tanpa izin tidak dirender.
4. Ekspor CSV langsung maksimal 10.000 baris, mengikuti semua penyaring/pengurutan/kolom yang ditampilkan dan mengabaikan paginasi. Token terenkripsi singkat terikat pelaku/operator/penyaring/hash isi hasil dan kedaluwarsa sepuluh menit; perubahan data/penyaring/konteks menolak ekspor usang. Pembacaan konsisten di dalam transaksi REPEATABLE READ, audit ekspor wajib, response attachment/private/no-store/nosniff. CSV melindungi rumus spreadsheet. Tidak menyimpan berkas publik, data lintas tenant, bukti atau referensi bebas pembayaran. Ekspor umum berantre/arsip unduhan bukan tahap ini.
5. Sambungkan beranda operator melalui Query kontrak baca Billing: ringkasan periode dan tren enam bulan dari data aktual untuk peran keuangan; peran jaringan tidak memperoleh angka keuangan pada props. Query ringkasan pelanggan/langganan milik CustomerService tetap dipisahkan. Kondisi jaringan ditampilkan belum tersedia/UNKNOWN, bukan angka sehat palsu. Bagian awal CT-037 saja, tanpa metrik jaringan yang belum ada.
6. Indikator per layanan memeriksa seluruh tagihan terbit lintas periode: belum ada tagihan, masih bersisa, atau tanpa sisa. Sisa nol berarti layak ditinjau secara penagihan; bukan konfirmasi router atau izin menjalankan pemulihan. Status layanan bisnis tetap terpisah. Tampilkan ringkasan dan lima layanan terbaru pada dasbor serta rincian tagihan. Tidak ada tombol penulisan/pemulihan/router.
7. Gunakan contoh pembayaran/tagihan VS-013 dua operator tanpa menambah data uji aplikasi; pengisi contoh laporan memanggil pengisi contoh yang sudah idempoten hanya lokal/pengujian. Tambah panduan tertulis/mengambang dan gambar akun contoh, registri tabel/izin/audit. REPORT, status/indeks/serah terima, pemeriksaan dan commit lokal setelah selesai. Push hasil VS-014 dan VS-015 memerlukan instruksi baru.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes gagal sebelum implementasi untuk agregasi sebagian/penuh/batal, umur tanggal batas/zona operator, semua penyaring/ringkasan bukan halaman, konsistensi saldo, kelayakan lintas periode dan tanpa tagihan. Uji CSV keseluruhan penyaring/kolom/rumus, token pelaku/operator/kedaluwarsa/usang, audit gagal, batas 10.000, referensi tenant, empat peran/dukungan/konteks dicabut dan tanpa HTTP/antrean jaringan. Jalankan hanya kelompok laporan/Billing/dukungan/registri/peran yang terdampak, komponen, TypeScript/build SSR/Pint. Browser Owner/Kasir laporan/penyaring/ekspor, Admin baca, jaringan dasbor tanpa nominal, 1440/320/panduan/konsol. Pertahankan bukti lama yang masih sah; jangan mengulang seluruh suite. Verifikasi izin aktual/Super System/kompatibilitas serta jumlah data tidak berubah, check-report/manifest/rahasia lalu commit lokal.

## Risiko <!-- Risks -->

Laporan cepat usang setelah pembayaran: observed_at/penanda usang/token isi dan pembacaan ulang ekspor wajib. Tanggal acuan umur tidak menyatakan saldo historis. Pembayaran VOIDED tidak dihitung; laporan tidak mengubah uang/status. Periode laporan tidak membatasi pemeriksaan seluruh kewajiban layanan. Ekspor besar ditolak agar penyaring dipersempit. Token terikat konteks dan output dikirim privat tanpa arsip publik. Kondisi router belum diketahui; tidak ada pemulihan otomatis atau pengujian menulis router produksi.
