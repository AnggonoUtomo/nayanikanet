# PLAN — Dukungan terkontrol yang terikat operator

Status: DRAFT
Task-ID: TASK-NN-008
VS: VS-008
Base-Commit: 58bb17d
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Tujuan dan cakupan <!-- Goal and Scope -->

CT-006, ADR-005/021, BR-011/012, WS-P03 dan VS-008: pengguna pusat membantu sebagai akun tenant nyata pada satu operator, tanpa menjadi anggota atau menambah peran tenant. Empat peran dipilih melalui akun anggota aktif, bukan peran buatan. Pengguna telah mengotorisasi pekerjaan sampai VS-008 dan pemeriksaan pribadi sesudahnya.

## Dependensi <!-- Dependencies -->

VS-006/007 selesai; dua operator dan empat peran nyata tersedia. Gunakan sesi, enkripsi alasan, ikatan sesi, audit, masa berlaku dan penutupan NusaCore. Skema 19. Tidak menambah dependensi atau migrasi.

## Perubahan terencana <!-- Planned Changes -->

1. Kontrak cakupan impersonasi fondasi dengan bawaan menolak akses; implementasi domain memvalidasi akun pusat, operator ACTIVE dan keanggotaan target ACTIVE. Operator wajib pada alur NusaNet. Simpan operator_id, membership_id, role_key/revision dalam client_context sebagai metadata server, bukan rahasia. Periksa ulang seluruhnya dan identitas/masa berlaku/ikatan sesi setiap permintaan. Perubahan keanggotaan atau status menghentikan sesi sebelum handler.
2. Formulir memilih operator lalu pengguna nyata beserta perannya, alasan wajib dan durasi 1 sampai batas GlobalSettings/maksimum 15 menit. Target pusat/diri sendiri/tidak aktif/tanpa keanggotaan ditolak. Beranda dan konteks diarahkan ke operator terikat; pemilihan/perpindahan tenant selama dukungan diblokir.
3. Baca saja menjadi bawaan. Mode tulis terbatas mempertahankan penandaan notifikasi dua izin; tambahan eksplisit hanya profil usaha/penagihan operator untuk target Owner/Admin dan izin platform.support.update_settings pada aktor asli. Metode pembayaran, koneksi, akun global, kata sandi/token, peran/keanggotaan, lifecycle, ekspor dan perubahan keamanan tetap diblokir pada middleware dan Policy/Action. UI mencerminkan kelompok yang dapat disimpan.
4. Banner menampilkan pelaku asli, target, operator/peran, alasan, mode dan hitung mundur; berhenti membersihkan konteks dan mengembalikan identitas pusat. Riwayat memuat operator. Akun asli dapat menghentikan sesi miliknya dari riwayat; Super System dengan system.impersonation.stop_any dapat menghentikan sesi lain secara paksa, dengan audit penghenti tambahan.
5. Audit mulai/akhir/perubahan menyertakan operator dan aktor asli/efektif. Perbarui data contoh/panduan, kredensial privat yang dapat dibaca pengguna, tes dan bukti browser, pemeriksaan sumber nusacore tidak berubah, REPORT/status/serah terima serta commit lokal. Berhenti di VS-008 dan tidak memulai VS-009/push.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes gagal dahulu: target akun nyata, operator wajib, A/B bahkan target punya dua keanggotaan, empat peran, expiry/membership revoke/role revision, stop/force-stop, ikatan sesi, baca saja serta daftar tulis/kunci terlarang, audit dua aktor dan rollback. Sesuaikan fixture tes fondasi dengan kebutuhan operator wajib tanpa membuang pemeriksaan keamanan sebelumnya. Regresi impersonasi/konteks/pengaturan/keanggotaan, Pint, TypeScript/build dan tes panduan/komponen yang terdampak. Browser pusat melihat target nyata, masuk/berhenti minimal Owner dan peran staf, perubahan terbatas tersimpan/audit, pembatasan UI, 1440/320 dan konsol. Rahasia/tautan tidak masuk bukti. Bukti lama dipertahankan.

## Risiko <!-- Risks -->

Sesi dukungan bukan login permanen target dan tidak menyalin peran tenant ke pusat. Daftar tulis sempit diperiksa lagi dalam Action; Policy/Gate wajib walau UI membatasi. Jembatan kontrak harus menolak jika modul/operator/keanggotaan berubah. Penutupan paksa dan expiry tidak mengizinkan permintaan tulis lama berjalan. Tidak menulis router/produksi, tidak menghapus data, dan sumber nusacore tidak diedit. Pengujian lokal tidak menyatakan kesiapan produksi.
