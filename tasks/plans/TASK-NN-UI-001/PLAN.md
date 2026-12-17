# PLAN — Sembunyikan komponen di luar hak akses

Status: DRAFT
Task-ID: TASK-NN-UI-001
VS: VS-008
Base-Commit: cf93780
Label: NUSACORE-DELTA; NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Perbaikan penerimaan setelah VS-008, berdasarkan permintaan eksplisit pengguna: menu sidebar (bilah samping), tombol, dan komponen tanpa hak akses harus disembunyikan. Mengikuti izin efektif dari Gate/Policy (pemeriksa kewenangan server), termasuk batas sesi dukungan dan keanggotaan operator. Tidak membuka VS-009 atau mengubah matriks peran.

## Dependensi <!-- Dependencies -->

VS-007/008 selesai. Gunakan UiAuthorization, NusaPermissionGuard, registri perintah, komponen NusaCore dan konteks operator yang sudah tersedia. Acuan: AGENTS, VS-007/008, kebijakan pengaturan/keanggotaan dan kontrak dukungan yang sudah diterapkan. Sumber NusaCore di folder asal tidak boleh diubah.

## Perubahan terencana <!-- Planned Changes -->

1. Pastikan navigasi dan pintasan menggunakan izin efektif, kelompok kosong tidak ditampilkan, serta tautan cepat operator mengikuti izin masing-masing, bukan satu penanda bersama.
2. Sembunyikan tombol simpan pengaturan pada kelompok yang tidak boleh diubah, panel aktivitas tanpa izin audit, dan tombol masuk bila operator/keanggotaan tidak aktif. Informasi yang boleh dibaca tetap tersedia. Tombol boleh nonaktif selama proses atau ketika formulir belum valid.
3. Ganti kontrol penugasan peran/izin di luar wewenang dengan informasi status tanpa kontrol perubahan. Pertahankan tampilan baca yang diizinkan dan aturan peran sistem yang dilindungi. Jangan mengubah izin server untuk membuat UI tampak berhasil.
4. Tambahkan regresi perilaku tampilan; periksa akun pusat, Owner/Admin serta Kasir/Admin Jaringan dan sesi dukungan dengan pengujian terarah serta browser nyata. Perbarui panduan, laporan, status/serah terima dan manifest; buat commit lokal setelah pemeriksaan lulus, tanpa push.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes tampilan harus gagal dahulu untuk tombol simpan tanpa izin, panel terlarang, akses operator tidak aktif dan kontrol izin yang tidak dapat diberikan. Sesudah perbaikan, tes yang sama lulus; tindakan yang sah tetap muncul. Tes PHP terarah membuktikan navigasi/izin empat peran, pencabutan izin serta akses langsung yang tetap ditolak. TypeScript dan build klien/SSR (pembuatan aset untuk browser dan render server) diperlukan karena sumber UI berubah. Browser memeriksa sidebar, palet, tombol dan konsol dengan akun nyata, termasuk tampilan seluler. Gunakan kembali bukti lama yang tidak terdampak.

## Risiko <!-- Risks -->

Jangan menyembunyikan informasi yang memang boleh dibaca hanya karena pengguna tidak boleh mengubahnya. Profil, notifikasi pribadi, tampilan dan keluar adalah kemampuan akun yang mempunyai aturan akses sendiri, tidak wajib mempunyai peran tenant. Batas akses server tetap berlaku walau kontrol tidak dirender. Tidak ada migrasi, perubahan data bisnis, dependensi, operasi router atau push.
