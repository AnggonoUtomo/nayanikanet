# Panduan pengguna NusaNet Cloud

Untuk memasang sistem dari awal, gunakan [panduan instalasi bergambar](../installation/README.md), termasuk PDF 85 halaman. Panduan instalasi terpisah dari petunjuk pemakaian per peran di bawah.

Untuk pembinaan awal, gunakan [contoh satu alur pelanggan](../training/LIFECYCLE_EXAMPLE.md). Panduan tambahan ini menyediakan satu perintah pengisian pada salinan pelatihan, cerita pelanggan sampai diarsipkan, dua kuitansi dan urutan penjelasan per peran; akun/role/permission tetap utuh. Ini naskah tambahan, bukan revisi PDF edisi di bawah.

Panduan utama berbahasa Indonesia sederhana mencakup 40 bab dari penyiapan sampai penutupan layanan, matriks hak, enam jalur peran, contoh rupiah/tanggal, pemecahan masalah dan 18 tangkapan layar bernomor. Edisi 27 Desember 2026 mencakup Direct API-SSL, perpindahan jalur, henti/pulih satu pelanggan, ringkasan operasi, ekspor, pengaman pemulihan dan popup penerimaan uji coba. Tujuh PDF berisi total 317 halaman.

- **Dalam aplikasi:** Akun > Panduan pengguna (`/account/guide`). Panel bantuan **?** tetap tersedia dan menautkan bab terkait serta PDF.
- **Naskah lengkap:** [USER_GUIDE.md](USER_GUIDE.md).
- **PDF:** [Lengkap](../../output/pdf/user-guide/panduan-lengkap.pdf), [Super System](../../output/pdf/user-guide/panduan-super-system.pdf), [Super Admin](../../output/pdf/user-guide/panduan-super-admin.pdf), [Owner](../../output/pdf/user-guide/panduan-owner.pdf), [Admin](../../output/pdf/user-guide/panduan-admin.pdf), [Kasir](../../output/pdf/user-guide/panduan-kasir.pdf), [Admin Jaringan](../../output/pdf/user-guide/panduan-admin-jaringan.pdf).
- **Sumber isi:** [user-guide.json](../../resources/content/user-guide.json). Halaman aplikasi, naskah dan PDF memakai sumber yang sama. Pilihan bacaan peran tidak menambah hak akun.

## Memperbarui publikasi

Pembaruan penerimaan setelah publikasi PDF: VS-024 sudah diterima **COMPLETE/ACCEPTED_WITH_EXCEPTION** melalui jawaban pengguna yang berwenang mewakili Owner/platform. [Paket penerimaan](../../tasks/plans/TASK-NN-024/OWNER_PLATFORM_ACCEPTANCE.md) dan [tambahan penerimaan](../../tasks/plans/TASK-NN-024/ACCEPTANCE_ADDENDUM.md) mencatat status terbaru; PDF pada commit b372f0d tetap menjadi edisi sebelum keputusan manual ini. Penanganan dependensi ditunda dan pemeriksaan lokasi dilakukan saat pemasangan nyata sebelum penggunaan rutin.

1. Perbarui sumber isi dan screenshot data contoh di `public/guides/manual`. Gunakan akhir baris LF sesuai `.gitattributes` sebelum merakit agar checksum sumber cocok setelah checkout pada Windows/Linux. Cocokkan isi dengan Policy serta label UI aktual; jangan mengambil rahasia atau data pelanggan nyata.
2. Jalankan `node scripts/docs/build-user-guide.mjs`. Gunakan Chrome terpasang atau tetapkan `GUIDE_CHROME` ke berkas Chrome/Edge yang dipercaya. Tidak ada pengunduhan dependensi. Skrip memakai profil sementara khusus workspace, bukan profil browser pengguna.
3. Pada Windows, jalankan `powershell -File scripts/docs/render-user-guide-pages.ps1`. Periksa seluruh lembar kontak dan halaman rinci di `storage/framework/testing/user-guide`. Manifest menyimpan hash, pilihan bab, jumlah halaman dan hasil pemeriksaan tidak kosong.
4. Jalankan `node --test tests/Unit/UserGuidePublication.test.mjs` dan `php artisan test --compact --filter=UserGuideTest`. Hasil PDF memang harus sudah dibuat sebelum tes unduhan.

VS-019, VS-021, VS-022 dan VS-023 diterima dengan pengecualian masing-masing; VS-020 menyediakan pemetaan. LAB-004 dan VS-023 memverifikasi dua CHR virtual/PPPoE beserta operasi manual satu pelanggan. Endpoint publik dan modem pelanggan fisik tetap NOT_VERIFIED, router LIMITED dan Ubuntu lama LAB_ONLY. Hasil aplikasi/lab VS-024 sudah diterima Owner/platform secara bersyarat untuk dilanjutkan ke pemasangan nyata terbatas. Penggunaan rutin pada lokasi masih harus diverifikasi. REST API pelanggan tersedia; aplikasi Android berada di luar pekerjaan ini. Tangkapan layar memakai data sintetis pada database khusus, bukan bukti produksi.

## Standar panduan modul

Setiap ruang kerja yang selesai wajib memiliki panduan berdasarkan UI yang benar-benar diterapkan, bukan rancangan sementara. Sertakan tujuan, peran/izin yang diperlukan, prasyarat, tangkapan layar bernomor, perilaku berhasil/tertunda/gagal, dampak jaringan, pemecahan masalah, dan versi. Jangan menangkap data pelanggan nyata atau data rahasia.
