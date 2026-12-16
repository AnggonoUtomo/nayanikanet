# Tugas Berikutnya — Persiapan VS-005 / Isolasi tenant

## Kondisi yang sudah selesai

VS-001–004 selesai. [REPORT TASK-NN-004](tasks/plans/TASK-NN-004/REPORT.md) menerima dua tabel baru, pengaturan, konteks/Policy, audit dan formulir WS-T16 sesuai batas rencana. Skema/ledger 17, modul 12, izin 32. Tiga akun dan dua peran pusat tetap; operator/pengaturan aplikasi belum berisi contoh. Cadangan lokal telah dibuat sebelum migrasi, bukan bukti pemulihan produksi.

Super System tetap satu peran global dengan seluruh izin terdaftar. Akses tenant biasa masih ditolak sampai keanggotaan nyata tersedia; provider aplikasi menggunakan DenyOperatorAccess. Pengganti pemeriksa akses hanya pada tests/Support, bukan rute/sakelar demo. Impersonasi tenant lengkap tetap VS-008. Alur operator/Owner yang dapat digunakan tetap VS-006.

## Persiapan yang diperlukan

Susun satu PLAN konkret sesuai [VS-005](docs/blueprint/vertical-slices/specifications/VS-005.md), CT-012/013, ADR-004/005/021 dan BR-023/024/025/026. Petakan konteks, Query/Policy dan pengujian A/B yang sudah tersedia agar tidak membuat lapisan atau tes duplikat.

Cakupan VS-005: alat bantu isolasi, konvensi Policy/query, batasan data gabungan saat benar-benar ada relasi yang memerlukannya, perangkat pengujian penolakan, serta pemeriksaan cakupan Web/API/ekspor/antrean yang relevan. Jangan menciptakan API, ekspor, antrean atau data bisnis palsu hanya untuk melengkapi daftar. Jelaskan batas bukti keanggotaan nyata yang belum tersedia.

PLAN tidak mengubah cetak biru atau mengambil pengelolaan data bisnis/peran keanggotaan dari VS berikutnya. Tinjau/disetujui eksplisit, catat hash, lalu check-plan sebelum implementasi. VS-005 belum dimulai.

## Pegangan penerimaan dan lingkungan

- Gunakan ulang 66 tes PHP/770 pemeriksaan, dua regresi profil akhir/21 pemeriksaan, 14 tes komponen/panduan serta bukti UI/SSR yang masih sah. Pengulangan hanya untuk perubahan, kegagalan atau risiko yang terdampak.
- Screenshot formulir VS-004 berasal dari HTML SSR data uji; tidak membuktikan simpan lewat browser tenant nyata. Browser akun pusat membuktikan penolakan tenant dan navigasi tetap bekerja.
- DB aplikasi nayanikanet dan DB uji nayanikanet_testing terpisah. Dilarang reset/fresh atau pemulihan migrasi aplikasi yang menghapus data tanpa persetujuan.
- Akun privat tetap storage/app/private/task-nn-001/AKUN_LOKAL.txt. SSR akhir port 13716, PID privat task-nn-004/ssr.pid; periksa jalur proses sebelum menghentikan. Belum autostart atau penerimaan produksi.
- Sumber C:\laragon\www\nusacore tidak boleh diubah. Commit VS-003 9127792 sudah di-push; hasil VS-004 disimpan lokal dan tidak memiliki otorisasi push.

Baca AGENTS.md, STATUS/TASK_INDEX/SESSION_HANDOFF, INDEX cetak biru dan kumpulan referensi VS-005. Semua komunikasi, dokumen dan UI memakai Bahasa Indonesia sederhana.
