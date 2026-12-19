# Indeks Tugas

## Keadaan VS-019 terkini

VS-019 berjalan, perangkat lunak tersedia tetapi penerimaan lab ROS6/7 belum terverifikasi. Jumlah selesai tetap 18/24; VS-020 belum dibuka. [REPORT VS-019](tasks/plans/TASK-NN-019/REPORT.md) IN_PROGRESS, check-report menahan penutupan. VS-017/018 telah dipush pada e0c36af; pengguna kemudian mengotorisasi [penyimpanan dan push kemajuan VS-019](tasks/plans/TASK-NN-019/PUSH_APPROVAL.md). Ringkasan VS-018 di bawah adalah riwayat.


VS adalah bagian fitur yang diselesaikan dari awal sampai akhir. PLAN adalah rencana, APPROVAL adalah persetujuan, dan REPORT adalah laporan hasil.

Perapian status dokumen: [TASK-NN-DOC-001](tasks/plans/TASK-NN-DOC-001/REPORT.md), selesai pada commit lokal 3c98ed3. Arti DRAFT pada rencana beku, status contoh dan riwayat dijelaskan pada [panduan status](docs/development/DOCUMENT_STATUS.md). Kelanjutan VS-011 yang diotorisasi pengguna juga sudah selesai.

VS-018 selesai; jumlah bagian fitur selesai 18/24. Tugas diagnostik tersimpan, peminjaman/konfirmasi/hasil, jurnal/pencegahan pengulangan dan rahasia lokal tersedia. Dua tugas Windows dari UI selesai melalui HTTPS aktual. Linux baru build; layanan OS/mati listrik/router belum diuji. Origin/main a4689b4, VS-017 pada 21c2151 dan VS-018 tetap lokal tanpa push baru. Cadangan sebelum migrasi tersedia, riwayat penyimpangan VS-015 tetap. VS-019 menunggu instruksi pengguna.

Perbaikan tampilan VS-009: [TASK-NN-UI-002](tasks/plans/TASK-NN-UI-002/REPORT.md), dialog popup tambah/edit pelanggan, selesai dengan pemeriksaan desktop dan ponsel.

Perbaikan penerimaan VS-008: [TASK-NN-UI-001](tasks/plans/TASK-NN-UI-001/REPORT.md), penyembunyian komponen tanpa hak akses, selesai. Perbaikan tetap dipertahankan pada tahap berikutnya.

[Pemetaan kebutuhan terhadap kode aktual](docs/foundation/NUSACORE_REQUIREMENT_MAPPING.md) menjelaskan bagian yang diwarisi/disesuaikan/dibuat baru dan hasil konkret setiap tahap. Alur bisnis pertama dituju pada VS-006; penagihan manual lengkap pada VS-013. Urutan dan dependensi resmi tetap.

| Urutan | VS | Judul | Status | PLAN/APPROVAL/REPORT |
|---:|---|---|---|---|
| 1 | VS-001 | Sinkronisasi NusaCore dan verifikasi kondisi awal | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-001/PLAN.md); [persetujuan](tasks/plans/TASK-NN-001/APPROVAL.md); [laporan](tasks/plans/TASK-NN-001/REPORT.md) |
| 2 | VS-002 | Pembuatan basis proyek turunan NusaNet dan panduan integrasi | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-002/PLAN.md); [persetujuan](tasks/plans/TASK-NN-002/APPROVAL.md); [laporan](tasks/plans/TASK-NN-002/REPORT.md) |
| 3 | VS-003 | Persetujuan rancangan tampilan dan navigasi seluruh aplikasi | Selesai (`COMPLETE`), visual `APPROVED` | [Rencana](tasks/plans/TASK-NN-003/PLAN.md); [persetujuan](tasks/plans/TASK-NN-003/APPROVAL.md); [keputusan](tasks/plans/TASK-NN-003/DECISIONS.md); [laporan](tasks/plans/TASK-NN-003/REPORT.md) |
| 4 | VS-004 | Skema, pengaturan, dan konteks operator | Selesai (`COMPLETE`), dipakai melalui VS-006–008 | [Rencana](tasks/plans/TASK-NN-004/PLAN.md); [persetujuan](tasks/plans/TASK-NN-004/APPROVAL.md); [laporan](tasks/plans/TASK-NN-004/REPORT.md) |
| 5 | VS-005 | Isolasi tenant dan pengujian penolakan akses tanpa izin | Selesai (`COMPLETE`) | [Rencana](tasks/plans/TASK-NN-005/PLAN.md); [persetujuan](tasks/plans/TASK-NN-005/APPROVAL.md); [laporan](tasks/plans/TASK-NN-005/REPORT.md) |
| 6 | VS-006 | Pendaftaran awal melalui platform dan aktivasi Owner | Selesai (`COMPLETE`) | [Rencana](tasks/plans/TASK-NN-006/PLAN.md); [persetujuan](tasks/plans/TASK-NN-006/APPROVAL.md); [laporan](tasks/plans/TASK-NN-006/REPORT.md) |
| 7 | VS-007 | Keanggotaan tenant dan peran tetap | Selesai (`COMPLETE`) | [Rencana](tasks/plans/TASK-NN-007/PLAN.md); [persetujuan](tasks/plans/TASK-NN-007/APPROVAL.md); [laporan](tasks/plans/TASK-NN-007/REPORT.md) |
| 8 | VS-008 | Penyesuaian akses dukungan yang terkontrol | Selesai (`COMPLETE`); pemeriksaan pengguna | [Rencana](tasks/plans/TASK-NN-008/PLAN.md); [persetujuan](tasks/plans/TASK-NN-008/APPROVAL.md); [laporan](tasks/plans/TASK-NN-008/REPORT.md) |
| 9 | VS-009 | Tambah, baca, ubah, hapus pelanggan dan impor CSV | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-009/PLAN.md); [persetujuan](tasks/plans/TASK-NN-009/APPROVAL.md); [laporan](tasks/plans/TASK-NN-009/REPORT.md) |
| 10 | VS-010 | Lokasi layanan dan paket internet | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-010/PLAN.md); [persetujuan](tasks/plans/TASK-NN-010/APPROVAL.md); [penyesuaian](tasks/plans/TASK-NN-010/ADDENDUM.md); [laporan](tasks/plans/TASK-NN-010/REPORT.md) |
| 11 | VS-011 | Siklus hidup layanan berlangganan | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-011/PLAN.md); [persetujuan](tasks/plans/TASK-NN-011/APPROVAL.md); [laporan](tasks/plans/TASK-NN-011/REPORT.md) |
| 12 | VS-012 | Pengaturan penagihan dan tagihan bulanan | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-012/PLAN.md); [persetujuan](tasks/plans/TASK-NN-012/APPROVAL.md); [laporan](tasks/plans/TASK-NN-012/REPORT.md) |
| 13 | VS-013 | Pembayaran manual dan kuitansi | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-013/PLAN.md); [persetujuan](tasks/plans/TASK-NN-013/APPROVAL.md); [laporan](tasks/plans/TASK-NN-013/REPORT.md) |
| 14 | VS-014 | Laporan penagihan dan tampilan kelayakan pemulihan layanan | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-014/PLAN.md); [persetujuan](tasks/plans/TASK-NN-014/APPROVAL.md); [laporan](tasks/plans/TASK-NN-014/REPORT.md) |
| 15 | VS-015 | Siklus hidup profil koneksi jaringan | Selesai (`COMPLETE`), penerimaan lokal; penyimpangan cadangan dicatat | [Rencana](tasks/plans/TASK-NN-015/PLAN.md); [persetujuan](tasks/plans/TASK-NN-015/APPROVAL.md); [laporan](tasks/plans/TASK-NN-015/REPORT.md) |
| 16 | VS-016 | Pemasangan Local Connector dan identitas instalasi | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-016/PLAN.md); [persetujuan](tasks/plans/TASK-NN-016/APPROVAL.md); [laporan](tasks/plans/TASK-NN-016/REPORT.md) |
| 17 | VS-017 | Sinyal berkala, versi, dan kondisi connector | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-017/PLAN.md); [persetujuan](tasks/plans/TASK-NN-017/APPROVAL.md); [laporan](tasks/plans/TASK-NN-017/REPORT.md) |
| 18 | VS-018 | Peminjaman tugas connector, pencegahan efek ganda, dan batas data rahasia | Selesai (`COMPLETE`), penerimaan lokal | [Rencana](tasks/plans/TASK-NN-018/PLAN.md); [persetujuan](tasks/plans/TASK-NN-018/APPROVAL.md); [laporan](tasks/plans/TASK-NN-018/REPORT.md) |
| 19 | VS-019 | Pendaftaran router dan penemuan data tanpa perubahan melalui connector | Berjalan (`IN_PROGRESS`); menunggu lab ROS6/7 nyata | [PLAN](tasks/plans/TASK-NN-019/PLAN.md), [APPROVAL](tasks/plans/TASK-NN-019/APPROVAL.md), [REPORT](tasks/plans/TASK-NN-019/REPORT.md) |
| 20 | VS-020 | Pencocokan PPPoE dan kepemilikan yang dikelola | Belum dimulai (`NOT_STARTED`) | Belum tersedia |
| 21 | VS-021 | Jalur koneksi alternatif Secure Tunnel | Belum dimulai (`NOT_STARTED`) | Belum tersedia |
| 22 | VS-022 | Alternatif Direct API-SSL dan perpindahan mode | Belum dimulai (`NOT_STARTED`) | Belum tersedia |
| 23 | VS-023 | Penghentian dan pemulihan layanan manual di seluruh jalur koneksi | Belum dimulai (`NOT_STARTED`) | Belum tersedia |
| 24 | VS-024 | Laporan, pemulihan cadangan, penguatan keamanan, dan uji coba | Belum dimulai (`NOT_STARTED`) | Belum tersedia |
