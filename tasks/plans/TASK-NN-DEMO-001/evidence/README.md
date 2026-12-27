# Bukti pengisi data alur pelatihan

Tanggal: 27 Desember 2026. Semua pengujian penulisan menggunakan PostgreSQL **nayanikanet_testing**. Basis data bisnis aktif hanya diperiksa melalui transaksi baca saja untuk mengetahui apakah operator latihan sudah ada.

- [Hasil tes](phpunit-result.json): 15/15 lulus, 154 pemeriksaan. [Rincian kasus](phpunit.xml) mencatat nama tes dan hasilnya.
- [Gerbang rencana](plan-gate.txt): persetujuan eksplisit dan hash PLAN cocok.
- [Target lokal](local-target.json): LATIHAN-NUSANET belum tersedia; pemeriksaan hanya membaca, seeder tidak dijalankan pada basis data aktif.
- [Tinjauan](quality-review.json): cakupan pemeriksaan sumber, keselamatan, batas hasil dan penggunaan kembali bukti yang tidak terdampak.
- [Manifest sumber](source-manifest.json): SHA-256 berkas tugas dan sumber yang berubah, setelah penyelesaian dokumen. SHA-256 adalah nilai ringkas untuk memeriksa kesamaan isi berkas.

## Pemetaan bukti

| Hal yang diperiksa | Bukti dalam tes |
|---|---|
| Satu cerita lengkap, tagihan Lunas, dua pembayaran dan kuitansi | `test_complete_story_preserves_access_settings_other_operators_and_network` |
| Pelunasan dicatat saat Ditangguhkan, tidak mengaktifkan kembali secara otomatis | Pengamatan saat pembayaran dibuat; urutan audit Aktif → Ditangguhkan → Aktif → Diakhiri |
| Setelah diakhiri tidak ada calon tagihan bulan berikutnya | Pratinjau penagihan sesudah alur selesai |
| Semua akun, keanggotaan, role, permission, pengaturan dan data operator pembanding tetap sama | Perbandingan hash isi tabel sebelum/sesudah; data pembanding tersimpan pada operator lain |
| Tidak ada transport, antrean, email atau notifikasi | Pembatas permintaan HTTP, transport uji tanpa izin panggilan, serta pemeriksaan Bus/Queue/Mail/Notification |
| Pengulangan pada bulan berbeda tidak mengubah data/nomor/audit | `test_repeat_preserves_every_row_sequence_audit_and_original_month` |
| Dua proses PHP nyata menghasilkan satu cerita | `LifecycleExampleConcurrencyTest`; satu proses membuat, satu proses memakai hasil yang sudah ada |
| Gagal di tahap akhir mengembalikan seluruh transaksi | `test_failure_at_final_stage_rolls_back_business_data_sequences_and_audit` |
| Penolakan lingkungan/target/Owner/izin/pengaturan/data yang tidak sesuai | Kasus penolakan pada `LifecycleExampleSeederTest`, termasuk data terhapus sementara dan pemanggilan seeder tanpa penegasan |
| Bulan/tanggal mengikuti zona waktu operator pada pergantian tahun | `test_first_day_at_year_boundary_uses_operator_timezone` |
| Data arsip, rincian langganan/tagihan, dua kuitansi dan laporan dapat dibaca | Permintaan HTTP melalui aplikasi/Inertia dengan konteks Owner yang sah |

## Menjalankan ulang pengujian yang relevan

```powershell
python agent/scripts/check-plan tasks/plans/TASK-NN-DEMO-001
php vendor/phpunit/phpunit/phpunit --filter=LifecycleExample --no-progress
python agent/scripts/check-report tasks/plans/TASK-NN-DEMO-001
```

Pelindung `tests/TestCase.php` dan pekerja proses bersama menolak basis data selain nayanikanet_testing. Tes proses bersama membersihkan hanya fixture, yaitu data sementara yang dibuat tes itu sendiri, berdasarkan ID operator/akun miliknya. Pelindung riwayat keuangan pada database testing dinonaktifkan dan diaktifkan kembali dalam transaksi pembersihan yang sama, mengikuti pola tes proses bersama yang sudah ada. Ini bukan kemampuan pembersihan pada seeder dan tidak berlaku pada basis data bisnis.

Tidak ada uji browser visual baru, pemasangan operator/akun nyata, penulisan router/VM, uji endpoint publik atau keputusan penerimaan produksi baru. Permintaan halaman diuji melalui kernel HTTP aplikasi dengan SSR dinonaktifkan sesuai konfigurasi tes; ini tidak diklaim sebagai kunjungan browser. Gambar dalam panduan memakai aset contoh terdahulu yang diberi keterangan, bukan tangkapan layar hasil pengisian baru.
