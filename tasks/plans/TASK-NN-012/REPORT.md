# REPORT — Pengaturan penagihan dan tagihan bulanan

Status: PASS
Task-ID: TASK-NN-012
VS: VS-012
Date: 2026-12-17
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Hasil <!-- Result -->

Menu **Tagihan** sudah dapat digunakan untuk simulasi periode tanpa penulisan, pembuatan draf atau penerbitan langsung, rincian tetap, penerbitan draf dan pembatalan beralasan. Tabel memakai pencarian, penyaring status, pengurutan, paginasi dan tampilan pribadi NusaCore. Semua formulir memakai popup. Panduan mengambang, gambar akun contoh, [panduan tertulis](../../../docs/user-guides/INVOICES.md), audit dan pengisi contoh dua operator tersedia.

Pengaturan operator yang sudah tersedia dipakai melalui kontrak baca terbatas: profil/kontak, zona waktu, tanggal terbit/jatuh tempo, masa tenggang, awalan nomor dan catatan bawah. Kasir tidak mendapat akses pengaturan umum. Pengaturan global tetap terpisah. Sesuai mockup yang disetujui, generator memilih layanan ACTIVE dengan pelanggan ACTIVE dan bulan awal penagihan yang tidak melewati periode pilihan. Tertunda/Ditangguhkan/Diakhiri dilewati. Periode lampau memakai keadaan saat proses, bukan rekonstruksi sejarah status. Tarif bulanan penuh berasal dari salinan harga langganan, tanpa prorata/pajak atau jadwal otomatis.

Satu kewajiban operator/langganan/periode dilindungi batas unik DB. Nomor awalan/periode/urutan unik dalam operator, dialokasikan di bawah kunci operator bersama dengan penulis pengaturan/langganan. Generator membaca ulang kelayakan dan akses, membuat hanya kewajiban yang belum ada, serta menyimpan audit wajib dalam transaksi. Percobaan ulang atau dua proses bersamaan tidak menggandakan tagihan/item/nomor/audit. VOID tetap memegang kewajiban dan tidak menghasilkan pengganti otomatis. Hasil aktual menunjukkan jumlah dibuat/dilewati; simulasi tidak dijanjikan terkunci terhadap perubahan data berikutnya.

Identitas pelanggan/lokasi/paket, harga integer rupiah, periode, profil operator, tanggal, zona waktu dan catatan bawah disalin sejak draf dibuat. Penerbitan mempertahankan draf yang diperiksa. Tidak ada rute edit nominal atau hapus. Pelindung PostgreSQL menolak perubahan salinan yang sudah tersimpan serta perubahan/hapus item dan hapus tagihan. Perubahan status/sisa/versi disediakan untuk penyambungan pembayaran pada VS-013.

Draf diterbitkan menjadi UNPAID, atau PAID jika total nol tanpa menciptakan pembayaran palsu. Penerbitan ulang mengembalikan hasil sebelumnya tanpa audit ganda. Pembatalan DRAFT/UNPAID memerlukan alasan 5–500 karakter dan versi cocok, hanya jika belum ada pembayaran terkonfirmasi dan sisa masih sama dengan total. PARTIAL/PAID/VOID ditolak. Pembatalan menyimpan alasan pada rincian, menjaga total/riwayat dan membuat sisa nol; alasan bebas tidak disalin ke audit umum. OVERDUE dihitung sesudah tanggal jatuh tempo dalam kalender zona waktu operator ketika sisa positif, bukan status tersimpan atau pemicu jaringan; masa tenggang tidak mengubah penanda tersebut.

Owner/Admin/Kasir membaca, menyimulasikan dan membuat draf/terbit langsung sesuai CT-019. Owner/Admin menerbitkan draf atau membatalkan; Kasir tidak mempunyai tombol atau kewenangan kedua tindakan tersebut. Admin Jaringan belum memperoleh halaman/nominal tagihan; kelayakan jaringan tetap VS-014. Dukungan pusat hanya membaca sesuai peran target tanpa mutasi. Policy memeriksa konteks segar dan kontrol tanpa izin tidak dirender. Super System satu peran dengan semua izin. Tidak ada pembayaran, kuitansi, ekspor laporan atau penulisan router pada tahap ini.

## Pengujian <!-- Testing -->

Empat tes awal gagal karena ManageInvoices belum ada. Kelompok domain awal kemudian lulus 4 tes/30 pemeriksaan. Setelah rute modul didaftarkan melalui loadRoutesFrom sesuai pola provider NusaCore, integrasi akhir lulus **40 tes/636 pemeriksaan**: tagihan, dua proses nyata, dukungan, kesehatan modul dan peran sistem. Dua kasus diperkuat untuk simulasi tanpa nomor/audit serta kewenangan Kasir, lalu hanya kasus terdampak dijalankan: **2 tes/64 pemeriksaan lulus**. Tambahan dua layanan menghasilkan nomor berbeda dan penerbitan mempertahankan harga/tanggal draf meskipun langganan/pengaturan berubah: **1 tes/5 pemeriksaan lulus**. Kelompok saling tumpang tindih dan tidak dijumlahkan sebagai tes unik atau klaim seluruh suite.

Bukti mencakup kelayakan/status/bulan awal, bulan tidak sah, Februari tahun kabisat dengan tanggal 28, pergantian hari pada Asia/Jayapura, harga nol, kewajiban dibatalkan yang tetap dilewati, penerbitan dua kali, versi lama, perlindungan PARTIAL/PAID, referensi asing dan penolakan ubah/hapus langsung pada DB, rollback saat audit gagal, empat peran, penolakan tampilan tersimpan operator lain, pencabutan keanggotaan serta dukungan tanpa penulisan. Matriks dan generator menggunakan pencegahan HTTP liar serta antrean palsu tanpa panggilan/antrean jaringan. Tes konkurensi berjalan pada nayanikanet_testing, memulai dua proses sungguhan dan memeriksa satu tagihan/item/nomor/audit; pembersihan hanya menyentuh data pengujian sendiri, dengan pelindung riwayat diaktifkan kembali dalam transaksi yang sama.

Komponen lulus **7 tes**, termasuk tindakan dan panduan sesuai izin serta penyajian teks aman. Perangkat tes sempat menghapus folder sementara sebelum impor dinamis tambahan selesai; pemuatan dipindahkan sebelum pendaftaran tes. Peringatan key React pada perangkat ini berasal dari stub header yang mengembalikan array, bukan konsol browser aplikasi.

Browser menemukan popup generator terkunci sebelum simulasi karena disabled menutup seluruh fieldset. Regresi mereproduksi kegagalan; perubahan ke submitDisabled menahan tombol simpan sambil membiarkan isian/simulasi aktif. **Satu tes regresi terdampak lulus** dan browser akhir membuktikan simulasi/penyimpanan. TypeScript serta build klien/SSR setelah perbaikan lulus. Build terakhir diulang setelah textarea alasan memakai kelas NusaCore agar memenuhi lebar popup; penerimaan akhir memverifikasi bidang 270 piksel dalam dialog 304 piksel pada layar 320. Pint lulus termasuk tes tambahan. Bukti domain yang tetap sah tidak diulang.

Tinjauan sumber memeriksa batas modul, daftar masukan yang diizinkan, cakupan operator, penguncian/unik, harga integer, pelindung salinan, validasi pengurutan, audit transaksional dan larangan pengelolaan saat dukungan. Tidak ada temuan yang menghalangi penutupan. Tidak ada dependensi baru atau perubahan sumber nusacore.

## Penerimaan <!-- Acceptance -->

- [x] Pengaturan operator tersambung, simulasi tanpa penulisan dan siklus bulanan tetap tersedia.
- [x] Percobaan ulang serta dua proses menghasilkan satu kewajiban/nomor/item/audit.
- [x] Salinan draf/terbit tetap, tanggal/zona waktu benar dan riwayat tidak dihapus.
- [x] Penerbitan dua kali aman; pembatalan beralasan/berversi menolak status dan pembayaran yang dilindungi.
- [x] Empat peran, dukungan, referensi tenant, audit wajib dan kontrol tersembunyi diuji.
- [x] UI, contoh idempoten, panduan, browser, build dan laporan tersedia.

Browser Owner membuat draf Januari Rp150.000, menerbitkan menjadi Belum dibayar, lalu membatalkan dengan alasan. Setiap hasil dibuktikan setelah muat ulang; total tetap Rp150.000 dan sisa akhir nol. Kasir memilih konteks melalui halaman pemilihan karena mempunyai dua keanggotaan; akses langsung sebelum memilih konteks ditolak sebagaimana mestinya. Kasir membaca draf tanpa tombol terbit/batal atau pengaturan, kemudian menyimulasikan dan membuat langsung terbit Februari Rp150.000; hasil Belum dibayar bertahan setelah muat ulang. Admin Jaringan tidak memperoleh menu Tagihan. Desktop 1440 dan seluler 320 tanpa pelebaran halaman; popup terpusat, fokus tetap di dalam, isi dapat digulir, gambar panduan termuat. Konsol akhir ketiga akun tanpa error/warn. Perubahan emulasi ketika formulir kotor memicu beforeunload; dibatalkan agar isian tetap, lalu ukuran diubah setelah penyimpanan.

Migrasi aplikasi aditif dilakukan setelah cadangan privat 96.825 bita, belum diuji pemulihan. Skema 23, modul 14, izin 61 dan empat pemeriksaan kompatibilitas aktual lulus. Delapan akun/dua peran global tetap; Super System satu peran dengan seluruh 61 izin. Empat tagihan/item/urutan contoh/uji: dua draf Desember untuk dua operator, Januari VOID revision 3 dengan tiga audit, Februari UNPAID revision 1 dengan satu audit. Operator pembanding tetap satu draf. Pelanggan enam/lokasi lima/paket lima/langganan lima tidak berubah. Sesi dukungan aktif nol; tabel pembayaran/router belum ada. Sumber nusacore Git bersih.

## Bukti <!-- Evidence -->

[Gagal awal](evidence/red.txt), [domain awal](evidence/domain.txt), [migrasi pengujian](evidence/testing-migration.txt), [kekurangan rute awal](evidence/integration.txt), [integrasi akhir](evidence/integration-final.txt), [dua kasus akhir](evidence/domain-final.txt), [dua layanan/salinan](evidence/multiple-services.txt), [komponen akhir](evidence/components-final.txt), [regresi generator gagal](evidence/generator-red.txt), [regresi generator lulus](evidence/generator-final.txt), [TypeScript akhir](evidence/typescript-generator.txt), [build akhir](evidence/build-final.txt), [Pint](evidence/pint.txt), [Pint tes tambahan](evidence/pint-final.txt), [penerapan migrasi](evidence/application-migration.json), [keadaan aplikasi](evidence/runtime.json), [browser](evidence/browser.json), [popup akhir](evidence/browser-final-dialog.json), [desktop](evidence/invoices-desktop.png), [generator 320 piksel](evidence/invoice-generator-320.png), [penerbitan 320 piksel](evidence/invoice-publish-320.png), [pemeriksaan dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json).

## Serah terima <!-- Handoff -->

Buka menu **Tagihan** sebagai Owner/Admin/Kasir. Pengaturan penagihan berada pada Pengaturan Operator. Pembayaran manual dan kuitansi menjadi VS-013 setelah instruksi baru; tagihan contoh Februari Rp150.000 tersedia untuk alur tersebut. Pertahankan salinan invoice/item dan gunakan kunci operator/tagihan untuk pembaruan sisa serta audit. Tidak ada pemulihan router otomatis.

Hasil sampai VS-011 sudah di-push pada 8539115 atas instruksi pengguna. Hasil VS-012 dibuat sebagai commit lokal setelah check-report/manifest/pemindaian rahasia; tidak ada otorisasi push hasil baru atau pembukaan VS-013 otomatis. Status, NEXT_TASK, indeks, spesifikasi VS-012 dan serah terima diselaraskan dengan hasil ini. PLAN/hash persetujuan tetap utuh.

Akun, cadangan, PID/log dan skrip penerapan/pemeriksa tetap privat pada through-vs008. SSR memakai build akhir, belum mempunyai pengaturan mulai otomatis setelah Windows dimulai ulang. Jangan menjalankan ulang apply-012.php karena prasyarat skema 22 telah berubah. Tidak ada reset, penghapusan fisik data aplikasi, pembayaran atau operasi router.
