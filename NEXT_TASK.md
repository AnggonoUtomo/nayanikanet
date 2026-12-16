# Tugas Berikutnya — Tinjauan mockup, lalu penerimaan fondasi

## Prioritas saat ini: tinjau rancangan

Mockup TASK-NN-MOCKUP-001 sudah siap: [buka pratinjau lokal](http://nayanikabillingnet.test/mockups/nusanet/). Pilih enam peran dan peta 29 ruang kerja untuk melihat keseluruhan aplikasi. Gunakan [peta/daftar tinjauan](docs/ui-ux/mockups/INDEX.md) dan [REPORT](tasks/plans/TASK-NN-MOCKUP-001/REPORT.md) untuk memberi masukan. Persetujuan visual VS-003 masih `PENDING`; jangan memulai kode domain sebelum rancangan disetujui.

Permintaan mockup mengizinkan pratinjau statis lebih dahulu, tanpa menyelesaikan dependensi VS-001/VS-002. Sesudah tinjauan, lanjutkan pekerjaan fondasi di bawah dengan rencana dan persetujuannya sendiri.

## TASK-NN-001 / VS-001

**Judul:** Sinkronisasi NusaCore dan verifikasi kondisi awal  
**Status:** penyalinan sumber selesai melalui TASK-NN-IMPORT-001; penerimaan penuh menunggu PLAN final dan APPROVAL eksplisit.

## Tujuan

Menetapkan commit dasar NusaCore yang dapat dihasilkan ulang dengan kondisi yang sama, memulihkan kode sumber pengujian, menyelaraskan metadata skema dan dokumentasi aktivasi email, lalu memperoleh hasil pengujian, build, dan perenderan sisi server (SSR) untuk kondisi awal sebelum membuat tabel tenant.

## Hasil yang sudah tersedia

Sumber aktual commit `5a0f6f20de673be60403d39ae0a3000bebe52329`, folder pengujian, dan metadata skema 15 sudah tersedia. Penyalinan serta konfigurasi dasar tujuan selesai tanpa mengubah sumber. Dependensi terkunci, TypeScript, build klien/SSR, bootstrap rute, dan 38 pengujian komponen sudah lulus. Bukti ada pada [REPORT penyalinan](tasks/plans/TASK-NN-IMPORT-001/REPORT.md); jangan mengulang pemeriksaan yang tetap sah tanpa perubahan terkait.

Sisa penerimaan mencakup basis data PostgreSQL dan role khusus tujuan, basis data pengujian terpisah, migrasi/pengisi data/akun awal, pengujian fitur PHP, uji layanan SSR, serta penerimaan aplikasi di browser. Jangan memakai basis data, kredensial, atau layanan NusaCore. Panduan konfigurasi ada di [NUSANET_LOCAL_SETUP.md](docs/foundation/NUSANET_LOCAL_SETUP.md).

## Kumpulan referensi tugas

- `AGENTS.md`
- `PROJECT-BLUEPRINT.md` bagian 1, 4, 5, 18, 19
- `docs/foundation/NUSACORE_SYNC_BASELINE.md`
- `docs/foundation/DERIVATIVE_INTEGRATION_GUIDE.md`
- ADR-001, ADR-002, ADR-007, ADR-020, ADR-022
- CT-001, CT-002, CT-003, CT-007, CT-008
- `docs/blueprint/vertical-slices/specifications/VS-001.md`

Gunakan draf `tasks/plans/TASK-NN-001/PLAN.md`. Jangan membuat migrasi tabel tenant atau connector pada tugas ini.

Semua dokumen tugas berikutnya wajib memakai Bahasa Indonesia sederhana sesuai `AGENTS.md`. Nama file dan format yang dibaca alat tetap dipertahankan.
