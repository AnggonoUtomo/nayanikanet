# Tugas Berikutnya — VS-002 / Pembuatan basis proyek turunan NusaNet

## Kondisi yang sudah diterima

TASK-NN-001 / VS-001 selesai untuk lingkungan lokal. [REPORT](tasks/plans/TASK-NN-001/REPORT.md) mencatat dua database terpisah, 15 migrasi, dua akun admin privat, email/aktivasi lokal, 283 pengujian PHP lulus, build klien/SSR, browser dan integritas sumber.

[Aplikasi nyata](http://nayanikabillingnet.test/login) sudah dapat login. Pegangan akun awal hanya berada pada `storage/app/private/task-nn-001/AKUN_LOKAL.txt`, tidak dilacak Git. Gunakan [panduan lokal](docs/foundation/NUSANET_LOCAL_SETUP.md) untuk proses SSR dan batas penerimaan.

## Tujuan VS-002

Lengkapi identitas merek NusaNet dan titik integrasi proyek turunan tanpa membuat ulang fondasi atau menambahkan domain. Repository/konfigurasi terpisah, asal sumber dan pemetaan kebutuhan sudah tersedia; jangan menyalin ulang NusaCore.

Cakupan rencana berikutnya:

- Sesuaikan label/logo/judul/keterangan organisasi yang masih literal NusaCore pada UI yang relevan.
- Pastikan namespace dua tingkat NusaNet, provider/rute, izin/Policy, menu/palet/panduan, dan metadata skema mengikuti kontrak integrasi saat modul nyata ditambahkan; jangan membuat modul kosong yang tidak dipakai.
- Pertahankan pengguna global, dua peran pusat terlindungi, pengaturan global dan audit. Pengaturan operator/keanggotaan tetap VS-004 dan seterusnya.
- Jalankan hanya regresi fondasi, build/SSR dan browser yang terdampak perubahan. Gunakan ulang bukti VS-001 yang masih sah.

Siapkan satu PLAN konkret VS-002 dan catat persetujuan eksplisit sebelum implementasinya. Tidak ada persetujuan otomatis VS berikutnya dari perintah TASK-NN-001.

## Rancangan dan alur bisnis

Mockup [29 ruang kerja](http://nayanikabillingnet.test/mockups/nusanet/) tetap tersedia. Persetujuan visual VS-003 masih PENDING; [peta/daftar tinjauan](docs/ui-ux/mockups/INDEX.md) menjadi pegangan sebelum kode domain VS-004.

[Pemetaan lengkap](docs/foundation/NUSACORE_REQUIREMENT_MAPPING.md) mencakup 80 kebutuhan, lima modul bisnis dan urutan 24 VS. Alur pertama pada VS-006: pusat mendaftarkan operator/Owner → aktivasi → login ke ruang operator. Penagihan manual hingga kuitansi lengkap pada VS-013.

## Batas operasi yang belum diterima

Doctor tidak memiliki temuan kritis; worker, penjadwal, pemulihan/konfigurasi produksi, pengawas/autostart dan cadangan otomatis tetap peringatan. SSR saat ini proses sesi lokal, belum autostart. Tidak ada penerimaan produksi, migrasi tenant, domain, operasi router atau push yang diotorisasi pada tugas berikutnya sebelum PLAN-nya disetujui.

## Referensi minimum

- `AGENTS.md`, cetak biru bagian 4–7 dan 17–19.
- `docs/foundation/NUSACORE_REQUIREMENT_MAPPING.md` dan `DERIVATIVE_INTEGRATION_GUIDE.md` pada folder yang sama.
- `docs/foundation/NUSANET_LOCAL_SETUP.md`.
- ADR-001/002/003/007/022, CT-001/004/005/007.
- `docs/blueprint/vertical-slices/specifications/VS-002.md`.

Seluruh dokumen/pembaruan tetap Bahasa Indonesia sederhana; nama file dan identifier teknis tetap.
