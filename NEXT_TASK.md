# Tugas berikutnya - menunggu arahan setelah API pelanggan selesai

[VS-025 / TASK-NN-API-001](tasks/plans/TASK-NN-API-001/REPORT.md) COMPLETE/PASS. API `/api/customer/v1` serta popup akses Owner/Admin sudah dapat digunakan. Baca [panduan API](docs/api/CUSTOMER_API.md), [OpenAPI](docs/api/customer-openapi.json) dan [panduan operator](docs/user-guides/CUSTOMER_ANDROID_ACCESS.md) untuk penggunaan/integrasi. Android App asli belum dibuat; pekerjaan Android atau perluasan API memerlukan tugas tersendiri.

Hasil disimpan sebagai commit lokal tanpa push baru; origin/main terakhir 0301edd. Jangan mengulang tes/build yang masih sah hanya karena pergantian sesi. Periksa Git dan REPORT jika melanjutkan. Akun contoh akses pelanggan nonaktif, semua token uji dicabut. Pengguna dapat mengaktifkan akses dari rincian pelanggan memakai kata sandi privat baru.

## Penerimaan VS-019 yang ditunda

Pengguna menunda lab RouterOS dan menyetujui VS-025 mandiri melalui [permintaan perubahan](tasks/plans/TASK-NN-API-001/CHANGE_REQUEST.md). VS-019 tetap IN_PROGRESS/NOT_VERIFIED; jangan menanyakan kembali lab sebelum pengguna melanjutkannya. VS-020-024 tidak otomatis dibuka. [REPORT VS-019](tasks/plans/TASK-NN-019/REPORT.md) mempertahankan gerbang penerimaan perangkat nyata.

Saat pengguna melanjutkan lab, gunakan [panduan router](docs/user-guides/ROUTER_DISCOVERY.md), [protokol baca](docs/connector/ROUTER_READ_PROTOCOL.md), [matriks](docs/network/ROUTEROS_COMPATIBILITY.md), CT-030/031/032 dan ADR-015/016. Perlu target RouterOS 6/7 terotorisasi serta CA tepercaya; kredensial hanya pada connector lokal, tanpa perubahan perangkat/produksi. Identitas alternatif tanpa nomor seri belum tersedia dan tidak boleh ditebak.

Keadaan akhir terkini: skema 30/modul 18/izin 98; akun staf delapan/peran global dua, Super System satu peran/semua izin, empat kompatibilitas lulus. Data bisnis lama tetap, sisa Rp50.000/Rp125.000. Delapan profil tanpa ACTIVE/lima connector REVOKED, dua router/satu tugas baca gagal/satu pengamatan lama tanpa data perangkat. Tidak ada operasi router. Bukti API lengkap pada REPORT; cadangan pra-migrasi tersedia tetapi pemulihan belum diuji.
