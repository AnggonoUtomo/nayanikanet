# Rencana — Tautan dan tombol sesuai hak akses

Status: DRAFT
Task-ID: TASK-NN-UI-003
VS: VS-008
Base-Commit: 028bfe397a9c7e5266d1c2a0d43e3d38fb1fd1cf
Label: NUSACORE-DELTA; NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Perbaiki penerimaan tampilan fitur yang sudah tersedia berdasarkan instruksi langsung pengguna: tautan atau tombol yang tidak dapat diakses harus disembunyikan dengan tidak dirender. Mockup Android tetap ditunda. Tidak membuka VS baru atau mengubah matriks peran, Policy maupun izin server.

## Dependensi <!-- Dependencies -->

Gunakan izin efektif `auth.permissions` dari UiAuthorization/Gate dan NusaPermissionGuard yang sudah tersedia. Acuan AGENTS, ADR-005 dan perbaikan TASK-NN-UI-001. Pemeriksaan kode menemukan tautan lintas halaman yang belum memeriksa izin tujuan: tugas connector, langganan ke pelanggan, pembayaran ke tagihan, serta beberapa tautan kembali/rincian tabel. Tombol utama yang sudah memakai Policy/izin tetap mengikuti aturan yang sama.

## Perubahan terencana <!-- Planned Changes -->

1. Sediakan komponen tautan bersama dengan izin tujuan wajib. Tanpa izin, jangan hasilkan elemen tautan/tombol, href, fokus atau interaksi. Untuk nomor/nama pada data yang sah dibaca, pertahankan teks biasa sebagai pengganti tautan; tautan tindakan hilang sepenuhnya.
2. Terapkan pada tautan domain NusaNet yang menuju halaman berizin, terutama lintas modul dan rincian tabel. Tautan tindakan memerlukan izin tindakan serta halaman tujuan. Pertahankan dukungan ref untuk pemulihan fokus popup dan perilaku Inertia.
3. Periksa tautan cepat token pada dasbor sistem terhadap izin efektif serta penanda server. Sidebar/palet, unduhan, dan tombol berizin yang sudah benar dipertahankan. Kontrol pribadi seperti keluar, tema, profil atau halaman masuk mengikuti kewenangan akun masing-masing; tidak memerlukan peran tenant tambahan.
4. Tambahkan regresi perilaku izin ditolak/diizinkan/dicabut, lalu periksa browser dengan akun operator dan peran terbatas. Perbarui panduan komponen, REPORT, status, serah terima dan manifest; commit lokal sesudah pemeriksaan lulus, tanpa push.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Reproduksi melalui tes render yang gagal dahulu untuk tautan lintas halaman tanpa izin tujuan, termasuk kontrol yang tampil seperti tombol. Sesudah perbaikan, buktikan elemen/href benar-benar tidak ada, informasi sah tetap teks biasa, dan izin yang sah mengembalikan tautan. Jalankan tes komponen yang terdampak, TypeScript, build klien/SSR dan penerimaan browser desktop/320 px/konsol. Gunakan kembali bukti Policy/server yang tidak berubah; akses langsung terlarang diperiksa pada penerimaan yang relevan. Jalankan check-plan sebelum implementasi, check-report, validate-blueprint, pemindaian rahasia dan manifest sebelum commit.

## Risiko dan pemulihan <!-- Risks -->

Jangan menyembunyikan data baca yang sah hanya karena tautannya terlarang; jangan menebak akses dari nama peran atau awalan URL. Pakai kode izin aktual. Kesalahan render dapat dipulihkan dengan membatalkan patch UI tanpa menyentuh data. Tidak ada migrasi, perubahan data bisnis, dependensi baru, operasi router, perubahan sumber nusacore atau push. Pengujian perangkat VS-019 tetap ditunda pengguna.
