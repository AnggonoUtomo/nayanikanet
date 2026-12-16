# Tugas Berikutnya — VS-003 / Persetujuan rancangan seluruh aplikasi

## Kondisi yang sudah diterima

TASK-NN-001 / VS-001 dan TASK-NN-002 / VS-002 selesai untuk lingkungan lokal. [Laporan fondasi](tasks/plans/TASK-NN-001/REPORT.md) mencatat penerimaan awal. [Laporan identitas/integrasi](tasks/plans/TASK-NN-002/REPORT.md) mencatat merek NusaNet, namespace/panduan modul, 43 pengujian terarah, build/SSR serta browser desktop/320 px.

[Aplikasi nyata](http://nayanikabillingnet.test/login) sudah memakai NusaNet Cloud. Akun tetap pada `storage/app/private/task-nn-001/AKUN_LOKAL.txt`; jangan menaruh nilainya di chat, dokumentasi atau Git. SSR memakai bundel akhir VS-002, PID di `storage/app/private/task-nn-002/ssr.pid`. Lihat [panduan lokal](docs/foundation/NUSANET_LOCAL_SETUP.md).

## Tujuan VS-003

Pengguna meninjau dan menyetujui rancangan tampilan/navigasi seluruh aplikasi sebelum kode domain dibuat. [Mockup statis](http://nayanikabillingnet.test/mockups/nusanet/) sudah tersedia: 29 ruang kerja, 18 tenant dan 11 pusat. [Peta dan daftar tinjauan](docs/ui-ux/mockups/INDEX.md) menjadi pegangan.

Bagian yang ditinjau:

- Navigasi dan kewenangan enam peran, pemisahan ruang pusat/operator.
- Alur operator/Owner, pelanggan/paket/layanan, tagihan/pembayaran/kuitansi serta jaringan.
- Keadaan kosong/gagal/tertunda, larangan kelebihan bayar, layanan tetap tidak pulih otomatis setelah pembayaran, dan hasil jaringan ambigu.
- Tampilan desktop/seluler, tema, komponen bersama, palet serta panduan.

Persetujuan pembuatan mockup sebelumnya hanya untuk pekerjaan statis. Persetujuan visual hasil akhirnya masih PENDING. Catat masukan dan persetujuan eksplisit pengguna melalui PLAN/APPROVAL/REPORT VS-003 yang sesuai; jangan mengubah status menjadi disetujui sendiri. Jika ada perubahan rancangan, siapkan cakupan konkret berdasarkan masukan tersebut.

## Sesudah persetujuan visual

VS-004 membuat skema/pengaturan/konteks operator melalui PLAN dan persetujuannya sendiri. Pengguna tetap global; keanggotaan melalui operator_memberships dan data tenant penting menyimpan operator_id. Jangan menambah modul kosong, API atau migrasi sebelum alur nyata memerlukannya.

[Pemetaan aktual](docs/foundation/NUSACORE_REQUIREMENT_MAPPING.md) tetap menjadi pegangan 80 kebutuhan/lima modul bisnis/24 VS. Alur bisnis pertama dituju pada VS-006: pusat membuat operator/Owner → aktivasi → login ke ruang operator. Penagihan manual hingga kuitansi lengkap pada VS-013.

## Batas yang tetap berlaku

Domain belum dimulai; tidak ada operator/keanggotaan/pelanggan/tagihan/router baru. SSR belum autostart; worker, penjadwal, cadangan/pemulihan dan penerimaan produksi tetap belum selesai. Issue bawaan dua select pratinjau akses tanpa id/name dicatat pada laporan VS-002; jangan memperluas pekerjaan tanpa kaitan dengan tugas berikutnya.

Commit mockup/fondasi awal sudah di-push sampai 76d2024 atas permintaan pengguna. Hasil VS-002 disimpan sebagai commit lokal; push berikutnya memerlukan otorisasi. Folder sumber C:\laragon\www\nusacore tidak boleh diubah. Gunakan ulang bukti pengujian yang tetap sah.

## Referensi minimum

- AGENTS.md dan bagian 17/19 cetak biru utama.
- docs/blueprint/vertical-slices/specifications/VS-003.md.
- docs/ui-ux/mockups/INDEX.md dan mockups/nusanet/README.md.
- REPORT mockup serta REPORT TASK-NN-002.

Seluruh komunikasi/dokumen/UI tetap Bahasa Indonesia sederhana; nama file dan identifier teknis dipertahankan.
