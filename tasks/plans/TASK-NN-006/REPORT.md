# REPORT — Pendaftaran operator dan aktivasi Owner

Status: PASS
Task-ID: TASK-NN-006
VS: VS-006
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Hasil <!-- Result -->

Pusat dapat membuat operator/Owner, memeriksa aktivasi, mengirim ulang email dan mengubah siklus hidup dengan alasan/versi. Akun Owner wajib verifikasi, tidak mempunyai peran platform. Peristiwa Verified mengaktifkan keanggotaan dan operator secara idempoten. Keanggotaan unik aktual menjadi bukti akses, menggantikan pemeriksa kosong. Beranda/pemilih operator, tabel pusat, profil dan pengaturan dapat digunakan dengan data tersimpan. Tidak ada staf baru sebelum VS-007.

Migrasi aditif keanggotaan diterapkan setelah cadangan lokal, skema 18; akun pusat dipertahankan. NUSACORE-DELTA meliputi kontrak pembuatan akun operator melalui Gate/verifikasi wajib dan kirim setelah commit, sinkronisasi izin operator pusat, registrasi tabel, jembatan konteks untuk props Inertia yang ditunda, kelompok navigasi Platform/Operator, label audit/izin dan metadata skema. Sumber C:/laragon/www/nusacore tidak ditulis.

## Pengujian <!-- Testing -->

Tes awal gagal karena Action/rute belum ada. Gabungan onboarding/konteks/pengaturan/isolasi/identitas: 31 tes, 227 pemeriksaan. Regresi onboarding/verifikasi/pengguna/kompatibilitas: 30 tes, 219 pemeriksaan. Setelah temuan navigasi ditambahkan regresi props nyata dan dijalankan ulang hanya onboarding/isolasi: 7 tes, 43 pemeriksaan. Semua lulus; angka kelompok bukan jumlah tes unik. Pint, delapan tes panduan, TypeScript, build klien/SSR lulus. PLAN dibuat dengan CRLF; atribut Git khusus mempertahankan bita/hash persetujuan aslinya tanpa mengubah isi rencana. Rencana berikutnya memakai LF sejak awal. Pemeriksaan panduan dicatat terpisah.

Browser membuktikan pembuatan oleh Super Admin, Owner wajib aktivasi, tautan email lokal mengaktifkan dan membuka beranda, simpan profil serta reload, navigasi dan 1440/320 tanpa overflow; konsol pusat/Owner bersih. Mailpit ternyata berhenti pada awal pemeriksaan, sehingga dijalankan kembali dan kirim ulang dipakai; tidak membuat akun kedua atau melewati aktivasi. Tangkapan layar tanpa kredensial disimpan. Proses SSR lokal diperbarui, bukan penerimaan produksi.

## Penerimaan <!-- Acceptance -->

- [x] Owner menyelesaikan pendaftaran melalui verifikasi email.
- [x] Operator ACTIVE memerlukan Owner aktif terverifikasi; versi lama dan pembukaan ulang CLOSED ditolak.
- [x] Penangguhan hanya mengubah akses aplikasi; tidak ada klien/pekerjaan RouterOS pada jalur ini.
- [x] Penutupan mempertahankan data dan menolak data operasional pada pemeriksaan retensi. Daftar pemeriksaan wajib diperluas bersama modul operasional mendatang.
- [x] Policy pusat, keanggotaan aktual, transaksi/audit, UI, pengisi lokal dan panduan tersedia.

## Bukti <!-- Evidence -->

[Pengujian](evidence/php.txt), [regresi akun](evidence/php-account.txt), [konteks UI](evidence/php-ui-context.txt), [migrasi/cadangan](evidence/application-migration.json), [browser](evidence/browser.json), [build](evidence/build.txt), [TypeScript](evidence/typescript.txt), [pemeriksaan dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json), [panduan](../../../docs/user-guides/OPERATOR_ONBOARDING.md). Cadangan dibuat tetapi belum diuji pemulihannya.

## Serah terima <!-- Handoff -->

Operator contoh dan Owner nyata sudah aktif. Kredensial/tautan hanya pada penyimpanan privat through-vs008, tidak ditulis ke laporan. Lanjut VS-007 dan VS-008 sesuai otorisasi yang sama. Pengguna memeriksa kondisi nyata setelah VS-008. Commit lokal setelah pemeriksaan; tidak ada push, reset, dependensi baru, perubahan sumber NusaCore atau penulisan router.
