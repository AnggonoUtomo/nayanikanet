# Tugas berikutnya - persiapan VS-021

Catatan terbaru 23 Desember 2026: push sampai 3a100b4 sudah berhasil. Permintaan panduan khusus jaringan telah selesai melalui [TASK-NN-DOC-003](tasks/plans/TASK-NN-DOC-003/REPORT.md); [PDF 24 halaman](output/pdf/panduan-konfigurasi-mikrotik-olt-pelanggan.pdf) beserta [sumber](docs/network/README.md) tersedia. Hasil panduan disimpan lokal; belum ada otorisasi push baru. Tidak ada perubahan perangkat/aplikasi atau pembukaan VS berikutnya. Nilai VLAN/IP contoh harus dipadankan dengan model OLT dan jaringan sebenarnya sebelum penerapan.

[VS-020](tasks/plans/TASK-NN-020/REPORT.md) COMPLETE/PASS. Halaman Akun PPPoE siap dipakai Owner/Admin Jaringan/Super System pada operator yang sah. Coba di `/tenant/network-accounts`; router lab yang tidak memiliki akun tetap kosong. Contoh berlabel Dilepas hanya memperlihatkan riwayat aplikasi.

Kemajuan 21/25. Bagian berikutnya adalah [VS-021 - Secure Tunnel](docs/blueprint/vertical-slices/specifications/VS-021.md), masih NOT_STARTED. Susun satu rencana konkret sesuai CT-025/031/032 dan ADR-017, kemudian minta persetujuan sebelum implementasi. Jangan menganggap penyelesaian VS-020 mengotorisasi penyiapan tunnel atau perubahan perangkat.

VS-019 diterima dengan pengecualian yang disetujui; pengujian sesi nyata tetap ditunda dan baris akun/sesi fisik berisi data belum diverifikasi. Router nyata tetap LIMITED. Jangan mengulang lab/upgrade, membuat akun PPPoE pada router nyata, menaikkan status dukungan, atau menghidupkan operasi penghentian/pemulihan untuk melewati batas ini.

Cadangan DB sebelum skema 31 tersedia privat pada `storage/app/private/network-accounts/TASK-NN-020`; pemulihan belum diuji. Seluruh 13 tabel bisnis lama sama. Tidak ada reset data atau perubahan folder nusacore. Tes lulus yang tidak terdampak dipakai kembali. Perubahan VS-020 telah dipush sampai 3a100b4 sebelum pembuatan panduan jaringan. Hasil panduan setelahnya memerlukan otorisasi baru untuk push.
