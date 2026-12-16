# PLAN — Isolasi tenant dan pemeriksaan penolakan akses

Status: DRAFT
Task-ID: TASK-NN-005
VS: VS-005
Base-Commit: 909b33b
Label: NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Memperkuat jalur konteks/pembacaan operator yang sudah ada sebelum akun nyata dibuka. Referensi VS-005, CT-012/013, ADR-004/005/021, BR-023/024/025/026 dan bagian 6 cetak biru. Pengguna mengotorisasi pelaksanaan berurutan sampai VS-008 dan menunda pemeriksaan pribadinya sampai tahap tersebut.

## Dependensi <!-- Dependencies -->

VS-004 selesai pada 909b33b. Skema 17; tabel operators/operator_settings tersedia. Pemeriksa akses bawaan masih menolak seluruh tenant sampai keanggotaan tersedia. Tidak mengubah cakupan pendaftaran/peran/dukungan VS-006–008.

## Perubahan terencana <!-- Planned Changes -->

1. Buat Query pengaturan terikat konteks: setiap daftar/pencarian berdasarkan ID memakai operator_id dan Policy; Values memakai Query ini. Periksa batasan unik/kunci asing yang sudah ada. Belum ada relasi dua entitas tenant yang memerlukan kunci asing gabungan baru; jangan membuat tabel/migrasi contoh.
2. Periksa kesesuaian referensi operator dari rute/sesi/query/badan JSON. Transport tanpa sesi hanya mengambil kandidat operator dari rute, tetap memerlukan bukti akses server. Jangan mempercayai ID atau peran dari klien.
3. Tambah kontrak dan middleware pekerjaan berlatar operator: muat ulang aktor/operator/keanggotaan sebelum handler, tetapkan konteks hanya selama handler, bersihkan setelah sukses/gagal. Tidak membuat antrean/pekerjaan bisnis atau operasi jaringan baru.
4. Pengujian A/B, tebakan ULID, pemalsuan rute/JSON, pencabutan akses sebelum pekerjaan, serta pembacaan ekspor terbatas. Rute uji API/ekspor hanya terdaftar di pengujian; tidak ditambah ke daftar API produk. Uji tanpa keanggotaan nyata menggunakan pengganti khusus pengujian VS-004.
5. Panduan konvensi isolasi, REPORT, status/serah terima, pemeriksaan dokumen dan manifest; commit lokal. Tidak ada UI baru karena VS ini memperkuat jalur VS-004 yang telah diterima. Policy/audit/data contoh dipakai ulang sesuai alur, tidak membuat audit pembacaan palsu.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

- Pengujian baru harus gagal sebelum perubahan, lalu lulus: A tidak membaca ID pengaturan B; rute/query/JSON palsu ditolak; pekerjaan memeriksa ulang akses dan tidak mewariskan konteks; pembaca ekspor memakai batas yang sama.
- Jalankan OperatorIsolationTest dan regresi OperatorContextTest/OperatorSettingsTest yang terdampak. PostgreSQL khusus nayanikanet_testing. Tidak ada reset/fresh/migrasi aplikasi.
- Tinjau semua Query/Action pengaturan untuk pembatasan operator eksplisit; API produk tidak bertambah. Pint terarah; tidak perlu build karena UI tidak berubah. Pertahankan bukti VS-004 yang masih sah.
- check-plan sebelum implementasi, check-report sebelum commit dan tahap berikutnya. Tidak ada push.

## Risiko <!-- Risks -->

Pemeriksaan ID saja bukan kewenangan: resolver dan Policy tetap wajib. Middleware pekerjaan tidak menerima peran tersimpan dari kiriman; ambil bukti terbaru. Keanggotaan nyata belum tersedia dan bukan diklaim lulus dalam VS ini. Tidak menyimpan rahasia dalam bukti. Sumber NusaCore tidak disentuh.
