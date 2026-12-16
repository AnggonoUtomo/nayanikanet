# PLAN — Keanggotaan dan empat peran tenant

Status: DRAFT
Task-ID: TASK-NN-007
VS: VS-007
Base-Commit: bf42f9b
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Tujuan dan cakupan <!-- Goal and Scope -->

CT-011/012, ADR-005, BR-021/022/023/024, WS-T17 dan VS-007: Owner/Admin mengelola staf melalui keanggotaan unik dengan empat peran tetap. Pengguna telah mengotorisasi pelaksanaan sampai VS-008. Tidak membuat peran khusus atau modul bisnis berikutnya.

## Dependensi <!-- Dependencies -->

VS-006 selesai, skema 18, Owner contoh aktif lewat email lokal. Gunakan kontrak akun operator dan verifikasi NusaCore; tidak menulis users dari domain. Sumber nusacore tetap hanya baca.

## Perubahan terencana <!-- Planned Changes -->

1. Policy/Action keanggotaan: Owner mengelola seluruh peran; Admin hanya mengundang/mengelola Kasir dan Admin Jaringan, tidak mengubah Owner/Admin atau diri sendiri. Kasir/Admin Jaringan tidak mengelola pengguna/pengaturan. Keanggotaan dibatasi operator, versi dan kunci operator; peran platform dilarang.
2. Akun baru wajib aktivasi email. Pengguna global yang sudah aktif/terverifikasi boleh ditetapkan melalui email tepat, tanpa mengubah identitas/sandi/peran global; akun pusat dan duplikasi ditolak. Penangguhan keanggotaan hanya berlaku pada operator tersebut. Kirim ulang aktivasi dapat dipakai pengelola yang berwenang.
3. Lindungi Owner aktif terakhir pada perubahan peran/status dan perubahan akun global yang menghilangkan akses (hapus/nonaktif/ganti email). Tambah peristiwa sebelum perubahan akun di fondasi dan pendengar domain yang memeriksa Owner di bawah kunci operator, tanpa penulisan lintas domain. Audit transaksi wajib.
4. Daftar/formulir pengguna tenant dengan tabel/paginasi/tampilan tersimpan bersama. Identitas tabel menyertakan operator, pemeriksaan konteks saat menyimpan tampilan menolak pemalsuan lintas tenant. Navigasi, panduan mengambang dan beranda mengarah ke pengguna operator. Tidak ada UI peran khusus.
5. Pengisi lokal untuk tiga staf dan operator pembanding melalui Action/verifikasi, kredensial hanya privat. Panduan/matriks izin yang sudah tersedia; tidak mendaftarkan izin modul masa depan. REPORT/status/serah terima, check-report dan commit lokal. Tidak ada migrasi baru/push.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes gagal dahulu untuk matriks empat peran, Owner terakhir, duplikasi, lintas tenant/ULID, akun pusat, versi dan isolasi tampilan tersimpan. Regresi pendaftaran/pengaturan dan perubahan akun global yang terdampak; tanpa reset DB atau suite penuh. Pint, TypeScript/build serta browser Owner mengundang/mengelola staf, aktivasi lokal dan login staf. Periksa ukuran 1440/320, navigasi/izin dan konsol. Bukti VS-006 yang tidak terdampak dipertahankan.

## Risiko <!-- Risks -->

Semua mutasi memuat ulang konteks dan kewenangan di dalam transaksi. Kunci operator mencegah dua pencabutan Owner bersamaan. Mengelola keanggotaan tidak mengelola users global atau peran Spatie. Parameter role pada formulir adalah peran target, bukan peran konteks; role_key kiriman sebagai konteks tetap ditolak. Tidak mengubah router, data operasional atau sumber NusaCore.
