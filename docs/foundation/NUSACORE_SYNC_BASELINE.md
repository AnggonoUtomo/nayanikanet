# Kondisi Awal Sinkronisasi NusaCore

## Penerimaan tujuan — 16 Desember 2026

[REPORT TASK-NN-001](../../tasks/plans/TASK-NN-001/REPORT.md) menerima fondasi pada lingkungan lokal NusaNet: dua DB terpisah, 15 migrasi, akun privat, email lokal, 283 pengujian PHP lulus, build/SSR dan browser. Seluruh 1.520 file/commit/Git/`.env` sumber tetap sama. Riwayat di bawah adalah kondisi saat impor/ZIP, bukan status penerimaan terbaru. Operasi produksi/pemulihan akhir tetap belum diterima.

## Sumber aktual — 15 Desember 2026

- Folder sumber: `C:\laragon\www\nusacore`, hanya dibaca; semua perubahan berada di `C:\laragon\www\nayanikabillingnet`.
- Repository sumber: `https://github.com/AnggonoUtomo/nusacore.git`.
- Commit sumber: `5a0f6f20de673be60403d39ae0a3000bebe52329`, cabang `main`, kondisi Git bersih saat pemeriksaan awal.
- Repository tujuan: `https://github.com/AnggonoUtomo/nayanikanet.git`, visibility **private** terkonfirmasi melalui metadata GitHub.
- Inventaris sumber berisi 1.520 file terlacak. Sebanyak 1.517 file disalin; README, `.gitignore`, dan `.gitattributes` tujuan dipertahankan. Aturan pengecualian sumber digabung ke `.gitignore` tujuan.
- Folder `tests/` tersedia dengan 58 file. Metadata `nusacore.json` dan `ApplicationVersion::SCHEMA` sudah sama-sama versi 15; kekurangan ZIP lama tidak dianggap sebagai kekurangan sumber sekarang.
- Dokumentasi sumber TASK-034 mencatat penyelesaian aktivasi email. Catatan ini adalah referensi sumber, bukan bukti pengujian ulang di tujuan.
- File pengunci Composer dan npm tetap mengikuti sumber. Identitas produk pada metadata fondasi tetap `NusaCore` untuk kompatibilitas; APP_NAME lingkungan tujuan adalah `NusaNet Cloud`.
- `.env`, APP_KEY, Git, dependensi terpasang, basis data, media, cache, sesi, dan cadangan sumber tidak disalin. APP_KEY tujuan dibuat baru.

Inventaris hash ada di [NUSACORE_SOURCE_FILES.sha256](NUSACORE_SOURCE_FILES.sha256); penyesuaian tujuan dan hasil integritas ada di [NUSACORE_IMPORT_EVIDENCE.json](NUSACORE_IMPORT_EVIDENCE.json). Hasil pemeriksaan aktual dicatat pada [REPORT penyalinan](../../tasks/plans/TASK-NN-IMPORT-001/REPORT.md). Ini persiapan VS-001; pengujian PostgreSQL dan penerimaan aplikasi penuh masih harus dikerjakan melalui TASK-NN-001.

## Riwayat paket ZIP

**SHA-256 ZIP Sumber lama:** `ed7e8482f7f3e7704351896212bbdf02755d0935d0e4b458de6088e75288029c`

Temuan historis dari paket ZIP, bukan kondisi kode sumber aktual di atas:

- Kode sumber aktual NusaCore mencakup kerangka aplikasi, identitas, pengelolaan pengguna, kontrol akses, Pengaturan Global, catatan audit/login, penyamaran pengguna, daftar modul, pemeriksaan kondisi sistem, tabel, media, notifikasi, konfigurasi/aktivasi email, serta pencadangan/pemulihan.
- Pemeriksaan sebelumnya menemukan 15 migrasi, sedangkan metadata masih merujuk skema 13; periksa commit terkini repositori sebelum mengubahnya.
- Sebagian dokumentasi autentikasi lama menyatakan verifikasi email belum aktif, meskipun kode sumber sudah menerapkannya; perbarui dokumentasi berdasarkan kode sumber aktual.
- Paket tidak menyertakan kode sumber `tests/` yang dapat dijalankan ulang, meskipun hasil dan dokumentasi historis tersedia; pulihkan pengujian dari repositori.
- ZIP tidak berisi `.git`; catat URL repositori serta commit/tag yang tepat sebelum membuat proyek turunan.

VS-001 tidak boleh menyimpulkan keberhasilan implementasi hanya dari dokumentasi. Jalankan pengujian, build, dan SSR yang sebenarnya, lalu catat kegagalan yang sudah diketahui.
