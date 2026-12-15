# PLAN — TASK-NN-001 / VS-001

Status: DRAFT
Task-ID: TASK-NN-001
VS: VS-001
Base-Commit: UNKNOWN

## Konteks terbaru — 15 Desember 2026

Penyalinan terbatas yang diperintahkan pengguna telah selesai melalui `TASK-NN-IMPORT-001`. Sumber aktual adalah NusaCore commit `5a0f6f20de673be60403d39ae0a3000bebe52329`; pengujian sumber tersedia dan metadata skema sudah 15. Lihat `docs/foundation/NUSACORE_IMPORT_EVIDENCE.json` dan REPORT penyalinan untuk bukti build/komponen yang sudah lulus. Rencana penuh ini tetap DRAFT dan APPROVAL tetap PENDING; finalisasi dari kondisi aktual sebelum penerimaan PostgreSQL dan aplikasi penuh.

## Tujuan dan Cakupan <!-- Goal and Scope -->

Sinkronkan kode sumber NusaCore, tentukan commit dasar yang disetujui, pulihkan kode sumber pengujian, selaraskan skema/dokumentasi, lalu jalankan pengujian kondisi awal, build, dan SSR. BR/CT/ADR terkait: kebutuhan fondasi, CT-001/002/003/007/008, ADR-001/002/007/020/022.

Di luar cakupan: migrasi tenant, modul domain, kode connector, dan operasi RouterOS.

## Dependensi dan Kondisi Repositori <!-- Dependencies and Repository State -->

URL/commit repositori, kode sumber/pengujian NusaCore lengkap, lingkungan PHP/Node/PostgreSQL yang didukung, tanpa data rahasia/data produksi.

## Rencana Perubahan <!-- Planned Changes -->

Dilengkapi setelah pemeriksaan repositori: sinkronisasi metadata/dokumentasi, pemulihan pengujian, rencana identitas merek, dan bukti kondisi awal. Tidak boleh menulis kode sebelum persetujuan.

## Pengujian dan Penerimaan <!-- Testing and Acceptance -->

Penyiapan baru, migrasi/pemulihan perubahan, rangkaian pengujian PHP, build antarmuka, uji singkat SSR, pemindaian dependensi/data rahasia, dan perintah pemeriksaan kesiapan/kondisi. Penerimaan mengikuti VS-001.

## Risiko <!-- Risks -->

Commit dasar belum diketahui, pengujian tidak tersedia, skema tidak cocok, lingkungan tidak kompatibel, dan penyalinan data rahasia tanpa sengaja.
