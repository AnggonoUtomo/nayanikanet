# REPORT — Isolasi tenant

Status: PASS
Task-ID: TASK-NN-005
VS: VS-005
Label: NUSANET-DOMAIN

## Hasil <!-- Result -->

Query pengaturan terikat operator, pemeriksaan referensi rute/sesi/query/JSON dan middleware pekerjaan terikat operator selesai. Jalur tanpa sesi tidak lagi menghasilkan kegagalan karena session store tidak tersedia; kandidat rute tetap harus lolos resolver/Policy. Pekerjaan mengambil bukti akses terbaru, tidak menerima peran lama sebagai kewenangan, dan membersihkan konteks setelah selesai/gagal.

Otorisasi pengguna untuk pelaksanaan sampai VS-008 dicatat pada APPROVAL. PLAN/hash dicatat dan check-plan lulus sebelum implementasi. Tidak ada API produk, antrean bisnis, migrasi atau UI baru. Pengaturan, Policy/audit dan data contoh VS-004 dipakai ulang. UI tidak berubah; tidak memerlukan build/browser baru pada VS ini.

## Pengujian <!-- Testing -->

16 pengujian PostgreSQL terarah lulus dengan 110 pemeriksaan: OperatorIsolationTest, OperatorContextTest dan OperatorSettingsTest. Tes baru gagal sebelum implementasi karena middleware mengharuskan sesi dan kontrak pekerjaan belum ada. Setelah perubahan: A tidak membaca ULID pengaturan B, rute/query palsu ditolak, ekspor terbatas, pekerjaan berhenti setelah akses dicabut dan tidak mewariskan konteks. Probe API/ekspor hanya terdaftar di pengujian; ini bukan penerimaan endpoint API tenant atau worker produksi. Pint terarah lulus.

## Penerimaan <!-- Acceptance -->

- [x] Penolakan akses A/B dan tebakan ULID diuji melalui transport Web/probe API/pembaca ekspor.
- [x] Middleware pekerjaan memeriksa ulang akses sebelum handler dan membersihkan konteks setelah kegagalan.
- [x] Query pembacaan pengaturan memakai operator_id eksplisit; Action tetap memakai pasangan operator/key dalam transaksi.
- [x] Batasan unik/kunci asing yang sudah tersedia diperiksa terhadap kebutuhan; tidak ada relasi tenant tambahan yang membutuhkan migrasi gabungan sekarang.

Keanggotaan nyata tetap tahap VS-006; dukungan tenant lengkap VS-008. Tidak mengklaim pendaftaran/dukungan sudah bisa dipakai pada VS-005.

## Bukti <!-- Evidence -->

[Keluaran tes](evidence/tests.json), [pemeriksaan dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json) dan [panduan isolasi](../../../docs/development/OPERATOR_ISOLATION.md). Bukti skema/komponen VS-004 yang tidak berubah dipertahankan; tidak mengulang seluruh suite atau mockup.

## Serah terima <!-- Handoff -->

Lanjutkan VS-006 sesuai otorisasi pengguna untuk mencapai akun operator nyata sampai VS-008. Skema tetap 17, sumber NusaCore tidak ditulis, tidak ada router atau push. Simpan commit lokal setelah check-report/manifest lulus.
