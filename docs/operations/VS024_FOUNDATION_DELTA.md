# Penyesuaian fondasi untuk operasi dan pemulihan

Label: NUSACORE-DELTA. Tugas: TASK-NN-024. Edisi: 27 Desember 2026.

Repositori sumber NusaCore tidak diubah. Tambahan berikut hanya diterapkan pada aplikasi turunan NusaNet.

- `RecoveryState` membandingkan generasi database dengan penanda privat bertanda tangan di luar arsip. Penanda hilang, rusak, berbeda atau masih memulihkan membuat operasi jaringan ditahan. `initialize()` hanya untuk pemasangan migrasi pertama; bukan perintah pemulihan penanda yang hilang.
- Manifest modul boleh menyebut `restore_handlers`, berisi kelas yang memenuhi `DataRestoreHandler::execute()`. Fondasi mendaftarkan pengaman ini walaupun modul dinonaktifkan. Metode `quiesce()` bila tersedia dijalankan sebelum database diganti untuk menunggu izin singkat yang sudah diterbitkan.
- `BackupManager` mewajibkan daftar migrasi arsip cocok, sesi database, pemeliharaan berkas, kunci data eksklusif dan arsip pengaman. Selesainya pemulihan serta pengembalian pengaman sama-sama mencabut kepercayaan lama. Kegagalan yang belum pasti mempertahankan pemeliharaan.
- `nusanet.json` mencatat jumlah dan sidik isi migrasi aplikasi turunan. Nomor skema NusaCore tetap 30; migrasi domain tidak dianggap perubahan nomor skema fondasi. `CheckCompatibility` memeriksa manifes turunan dan migrasi terpasang. Isi migrasi dinormalisasi LF agar Windows/Linux memberi hasil yang sama.
- `UiAuthorization` memakai satu hasil pemeriksaan konteks hanya saat menghitung petunjuk tampilan pada GET yang sudah divalidasi. Hasil tidak dipakai oleh tindakan server, permintaan berikutnya atau impersonasi. Pengujian mencabut membership setelah GET untuk memastikan otorisasi server kembali membaca hak terbaru.
- Layanan `TableExports` yang sudah ada menerima sumber pelanggan/tagihan/pembayaran dari modul ReportingOperations. Policy, penyaring dan kolom tetap diperiksa pada permintaan, pengerjaan dan unduhan; identitas operator melekat pada ekspor. Batas dan penyimpanan privat fondasi tetap berlaku.

Migrasi 40 menambahkan penanda generasi database. Migrasi 41 menambahkan riwayat keputusan uji coba yang tidak dapat diubah. Keduanya aditif; cadangan terenkripsi dibuat sebelum pemasangan pada database aktif dan isi tabel lama diperiksa tetap sama. Tidak tersedia migrasi turun yang menghapus pengaman pemulihan.

Verifikasi: [bukti pemulihan](../../tasks/plans/TASK-NN-024/evidence/recovery-runtime.json), [bukti kapasitas](../../tasks/plans/TASK-NN-024/evidence/capacity-runtime.json), pengujian RecoverySafetyTest, ReportingOperationsTest, CompatibilityTest dan UiAuthorizationPerformanceTest. Status keseluruhan mengikuti [REPORT](../../tasks/plans/TASK-NN-024/REPORT.md); bukti lab tidak sama dengan penerimaan produksi.
