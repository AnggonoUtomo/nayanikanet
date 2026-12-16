# PLAN — Pendaftaran operator dan aktivasi Owner

Status: DRAFT
Task-ID: TASK-NN-006
VS: VS-006
Base-Commit: 018d02b
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Tujuan dan cakupan <!-- Goal and Scope -->

Menyelesaikan VS-006 sesuai CT-003/009/010/011, ADR-005, DOM-002 dan WS-P02/P03. Pengguna mengotorisasi kelanjutan sampai VS-008; hasil diperiksa pengguna setelah tahap itu. Pendaftaran melalui pusat, aktivasi Owner, siklus hidup dan akses ruang operator nyata; staf tetap VS-007, dukungan VS-008.

## Dependensi <!-- Dependencies -->

VS-004/005 selesai, HEAD 018d02b, skema 17. Gunakan MutateUser/SendAccountVerification dan peristiwa Verified NusaCore, bukan penulisan users lintas domain. Pertahankan akun pusat dan sumber NusaCore. Tidak menambah dependensi.

## Perubahan terencana <!-- Planned Changes -->

1. Migrasi aditif operator_memberships dengan ULID, FK operator/user, keunikan pasangan dan daftar empat peran tetap/status. VS ini hanya menyediakan Owner. Ganti pemeriksa akses kosong dengan pemeriksa keanggotaan aktual; skema 18.
2. Action/Policy platform membuat operator PENDING_ACTIVATION dan akun Owner wajib verifikasi. Penyesuaian kontrak MutateUser untuk memaksa verifikasi dan menunda pengiriman sampai transaksi luar selesai diberi label NUSACORE-DELTA. Kata sandi tidak masuk audit/props/isian lama. Pengiriman gagal tidak mengaktifkan akun; dapat dikirim ulang.
3. Pendengar Verified mengaktifkan keanggotaan/pendaftaran secara transaksional dan idempoten. Siklus hidup memakai kunci/versi/alasan, Owner aktif wajib untuk ACTIVE, CLOSED terminal dan tanpa penghapusan. Penutupan hanya saat pemeriksaan retensi menyatakan tidak ada data operasional di modul yang telah tersedia; pengaturan/audit/anggota dipertahankan. Tidak memanggil router.
4. UI daftar/detail/tambah operator menggunakan komponen dan tabel/paginasi bersama, status Owner dan kirim ulang aktivasi. Beranda/pemilih operator nyata, sesi konteks tervalidasi dan navigasi tenant. Akun pusat tetap tidak memiliki akses langsung tenant.
5. Pengisi data lokal melalui Action, panduan, audit, tes, REPORT/status/serah terima dan commit lokal. Cadangkan DB aplikasi sebelum migrasi; uji migrasi pada DB khusus tanpa reset. Jangan menyimpan rahasia pada Git. Tidak ada push.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes terarah harus gagal sebelum implementasi: akun Owner wajib verifikasi, pendaftaran/duplikasi/penolakan izin, aktivasi idempoten, lifecycle/versi/Owner/penutupan, konteks aktual dan isolasi. Jalankan regresi konteks/pengaturan serta identitas yang terdampak. Pint, TypeScript dan build klien/SSR untuk UI baru. Periksa browser pusat membuat/melihat operator, Owner aktivasi/masuk/simpan pengaturan, ukuran 1440/320 dan konsol. Bukti lama yang tidak terdampak tetap sah. check-plan sebelum kode dan check-report sebelum tahap berikutnya.

## Risiko <!-- Risks -->

Akun users global tidak boleh mendapat peran tenant Spatie. Seluruh mutasi memuat ulang kewenangan dan mengunci operator; status ACTIVE mensyaratkan Owner aktif terverifikasi. Pengiriman aktivasi setelah commit, kegagalan dapat dicoba ulang tanpa akun ganda. Penutupan mempertahankan data, pemeriksaan retensi harus diperluas saat domain operasional ditambahkan. Sumber nusacore hanya dibaca; tidak menghapus/reset data atau menulis router.
