# Tugas berikutnya - setelah perbaikan tautan selesai

[TASK-NN-UI-003](tasks/plans/TASK-NN-UI-003/REPORT.md) PASS: tautan/tombol tanpa hak akses tidak dirender; informasi baca yang sah tetap sebagai teks. Hasil dibuat commit lokal, belum ada otorisasi push baru. API pelanggan 028bfe3 sudah dipush sebelumnya. Periksa Git dan REPORT sebelum melanjutkan; jangan mengulang bukti yang tidak terdampak.

Mockup Android ditunda atas instruksi terbaru pengguna. VS-025 tetap selesai, jumlah selesai 19/25. Tidak membuka pekerjaan baru otomatis. Panduan penggunaan komponen ada pada [sistem desain](docs/ui-ux/DESIGN_SYSTEM.md); dokumentasi API pada [panduan API](docs/api/CUSTOMER_API.md).

## Penerimaan VS-019 yang ditunda

Pengguna menunda lab RouterOS dan menyetujui VS-025 mandiri melalui [permintaan perubahan](tasks/plans/TASK-NN-API-001/CHANGE_REQUEST.md). VS-019 tetap IN_PROGRESS/NOT_VERIFIED; jangan menanyakan kembali lab sebelum pengguna melanjutkannya. VS-020-024 tidak otomatis dibuka. [REPORT VS-019](tasks/plans/TASK-NN-019/REPORT.md) mempertahankan gerbang penerimaan perangkat nyata.

Saat pengguna melanjutkan lab, gunakan [panduan router](docs/user-guides/ROUTER_DISCOVERY.md), [protokol baca](docs/connector/ROUTER_READ_PROTOCOL.md), [matriks](docs/network/ROUTEROS_COMPATIBILITY.md), CT-030/031/032 dan ADR-015/016. Perlu target RouterOS 6/7 terotorisasi serta CA tepercaya; kredensial hanya pada connector lokal, tanpa perubahan perangkat/produksi. Identitas alternatif tanpa nomor seri belum tersedia dan tidak boleh ditebak.

Keadaan akhir terkini: skema 30/modul 18/izin 98; akun staf delapan/peran global dua, Super System satu peran/semua izin, empat kompatibilitas lulus. Data bisnis lama tetap, sisa Rp50.000/Rp125.000. Delapan profil tanpa ACTIVE/lima connector REVOKED, dua router/satu tugas baca gagal/satu pengamatan lama tanpa data perangkat. Tidak ada operasi router. Bukti API lengkap pada REPORT; cadangan pra-migrasi tersedia tetapi pemulihan belum diuji.
