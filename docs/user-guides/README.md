# Panduan pengguna NusaNet Cloud

Untuk memasang sistem dari awal, gunakan [panduan instalasi bergambar](../installation/README.md), termasuk PDF 74 halaman. Panduan instalasi terpisah dari petunjuk pemakaian per peran di bawah.

Panduan utama berbahasa Indonesia sederhana mencakup 34 bab dari penyiapan sampai penutupan layanan, matriks hak, enam jalur peran, contoh rupiah/tanggal, pemecahan masalah dan 15 screenshot bernomor. Edisi 26 Desember 2026 menambahkan penyiapan Direct API-SSL dan perpindahan/pemulihan jalur melalui popup, beserta batas penerimaan endpoint publik yang belum tersedia.

- **Dalam aplikasi:** Akun > Panduan pengguna (`/account/guide`). Panel bantuan **?** tetap tersedia dan menautkan bab terkait serta PDF.
- **Naskah lengkap:** [USER_GUIDE.md](USER_GUIDE.md).
- **PDF:** [Lengkap](../../output/pdf/user-guide/panduan-lengkap.pdf), [Super System](../../output/pdf/user-guide/panduan-super-system.pdf), [Super Admin](../../output/pdf/user-guide/panduan-super-admin.pdf), [Owner](../../output/pdf/user-guide/panduan-owner.pdf), [Admin](../../output/pdf/user-guide/panduan-admin.pdf), [Kasir](../../output/pdf/user-guide/panduan-kasir.pdf), [Admin Jaringan](../../output/pdf/user-guide/panduan-admin-jaringan.pdf).
- **Sumber isi:** [user-guide.json](../../resources/content/user-guide.json). Halaman aplikasi, naskah dan PDF memakai sumber yang sama. Pilihan bacaan peran tidak menambah hak akun.

## Memperbarui publikasi

1. Perbarui sumber isi dan screenshot data contoh di `public/guides/manual`. Cocokkan isi dengan Policy serta label UI aktual; jangan mengambil rahasia atau data pelanggan nyata.
2. Jalankan `node scripts/docs/build-user-guide.mjs`. Gunakan Chrome terpasang atau tetapkan `GUIDE_CHROME` ke berkas Chrome/Edge yang dipercaya. Tidak ada pengunduhan dependensi. Skrip memakai profil sementara khusus workspace, bukan profil browser pengguna.
3. Pada Windows, jalankan `powershell -File scripts/docs/render-user-guide-pages.ps1`. Periksa seluruh lembar kontak dan halaman rinci di `storage/framework/testing/user-guide`. Manifest menyimpan hash, pilihan bab, jumlah halaman dan hasil pemeriksaan tidak kosong.
4. Jalankan `node --test tests/Unit/UserGuidePublication.test.mjs` dan `php artisan test --compact --filter=UserGuideTest`. Hasil PDF memang harus sudah dibuat sebelum tes unduhan.

VS-019 diterima dengan pengecualian dan VS-020 menyediakan pemetaan. Integrasi VS-021 serta LAB-004 telah memverifikasi dua CHR virtual/PPPoE; sesi pelanggan fisik tetap NOT_VERIFIED, router LIMITED dan Ubuntu lama LAB_ONLY. VS-022 masih IN_PROGRESS: aplikasi penyiapan akses langsung dan perpindahan tersedia, tetapi endpoint publik nyata belum diterima. VS-023 dan VS-024 belum selesai. REST API pelanggan tersedia; aplikasi Android dan penghentian/pemulihan router manual belum tersedia. Screenshot memakai data sintetis pada database testing, bukan bukti produksi.

## Standar panduan modul

Setiap ruang kerja yang selesai wajib memiliki panduan berdasarkan UI yang benar-benar diterapkan, bukan rancangan sementara. Sertakan tujuan, peran/izin yang diperlukan, prasyarat, tangkapan layar bernomor, perilaku berhasil/tertunda/gagal, dampak jaringan, pemecahan masalah, dan versi. Jangan menangkap data pelanggan nyata atau data rahasia.
