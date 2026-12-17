# REPORT — Dukungan operator yang terkontrol

Status: PASS
Task-ID: TASK-NN-008
VS: VS-008
Label: NUSANET-DOMAIN; NUSACORE-DELTA
Date: 2026-12-17

## Hasil <!-- Result -->

Impersonasi kini memilih operator lalu pengguna anggota aktif beserta peran nyata. Operator, keanggotaan, revisi peran, identitas, ikatan sesi dan masa berlaku diperiksa ulang di server. Target pusat, diri sendiri, tidak aktif, tanpa keanggotaan dan perpindahan tenant ditolak. Sesi tidak membuat keanggotaan pusat atau menempelkan peran tenant pada Super System.

Kontrak cakupan fondasi memiliki bawaan menolak akses; implementasi domain menyediakan cakupan tenant. Banner menampilkan pelaku pusat, target, operator/peran, alasan, mode dan hitung mundur. Durasi dibatasi pengaturan/maksimum 15 menit. Berhenti, keluar, kedaluwarsa atau pencabutan akses mengakhiri sesi. Super System berizin dapat menghentikan sesi lain; audit tambahan mencatat penghenti sebenarnya.

Baca saja menjadi bawaan. Tulis terbatas hanya menambah perubahan profil usaha/penagihan untuk target Owner/Admin dengan izin pusat; notifikasi mempertahankan aturan dua izin. Metode pembayaran, koneksi, akun global, token/kata sandi, peran/anggota, siklus hidup operator, ekspor dan tindakan keamanan tetap diblokir. Middleware, Gate/Policy (pemeriksa kewenangan) dan Action (aturan perubahan data) memeriksa batas tersebut. Penulisan pengaturan serta akhir sesi memakai kunci baris sesi yang sama agar keputusan akhir tidak dilewati penulisan lama. Audit menyertakan operator dan pelaku asli/efektif.

Pemeriksaan akhir menemukan versi pengaturan dapat berulang bila nilai kembali sama dalam detik yang sama. Tes baru mereproduksi kegagalan; pembaruan memakai penghitung revision (versi perubahan) operator yang sudah tersedia dan versi pembacaan menyertakannya. Formulir lama kini ditolak. Tidak ada migrasi baru pada VS ini; skema tetap 19.

## Pengujian <!-- Testing -->

Bukti dipakai ulang bila sumber terkait tetap sama. Tes awal dukungan gagal sebelum implementasi. Kelompok impersonasi/konteks awal: 25 tes/314 pemeriksaan lulus. Eksekusi gabungan 59 tes memperlihatkan 57 lulus dan dua data uji fondasi tertinggal: hitungan modul 11 dan peran Super Admin yang belum dibuat pada satu data uji. Keduanya diperbarui mengikuti konteks NusaNet tanpa menghapus pemeriksaan keamanan. Kelompok dukungan/penerimaan API/kesehatan setelah perbaikan: 24 tes/470 pemeriksaan lulus.

Pengujian baris perintah/peran: 12 dari 13 lulus; satu harapan izin masih terkunci pada 32. Harapan itu diganti dengan jumlah registri aktual sesuai keputusan seluruh izin, lalu tes terkait saja diulang dan lulus (1 tes/45 pemeriksaan). Sesudah temuan versi pengaturan, hanya kelompok pengaturan/dukungan terdampak diulang: 18 tes/230 pemeriksaan lulus, termasuk tes baris perintah Owner terakhir. Angka kelompok bukan jumlah unik atau klaim seluruh suite.

Kasus meliputi empat peran, operator wajib, A/B ketika target mempunyai beberapa keanggotaan, expiry, perubahan revisi/penangguhan, ikatan sesi, mulai/berhenti/penghentian paksa, penolakan tindakan sensitif, dua aktor audit dan pembatalan transaksi. Mutasi khusus baris perintah pada salinan privat resolver menghapus perbandingan operator; tes A/B gagal sebagaimana diharapkan. Berkas aplikasi yang melayani browser tidak dimutasi. Pint, TypeScript, delapan tes panduan dan build (pembuatan berkas aplikasi) untuk klien serta render sisi server (SSR) lulus. Build akhir diulang karena beranda menyembunyikan pemilih operator selama dukungan; perubahan akhir hanya PHP/tes tidak membutuhkan build tambahan.

Browser nyata membuktikan target empat peran, Owner baca saja, simpan penagihan lewat dukungan, batas koneksi, penghentian paksa antar akun pusat, Kasir serta berhenti manual, 1440/320 dan konsol akhir bersih. Dialog aset lama sempat menahan browser alat; proses Chrome dengan profil khusus alat dipulihkan, aplikasi/DB tetap merespons dan Chrome pengguna tidak disentuh. Bukti akhir memakai aset/sesi baru. Pemeriksaan aplikasi berjalan mengonfirmasi data tersimpan dan audit, bukan hanya tampilan statis.

## Penerimaan <!-- Acceptance -->

- [x] Super Admin/Super System pusat tetap tanpa keanggotaan tenant.
- [x] Sesi terikat operator, alasan/durasi/banner dan penutupan tersedia.
- [x] Penulisan sensitif dan akses lintas operator ditolak server.
- [x] Audit asli/efektif/operator dan penghenti paksa terbukti.
- [x] Akun empat peran aktif/terverifikasi; kredensial privat cocok dengan hash akun.
- [x] Satu peran Super System mempunyai seluruh 40 izin terdaftar; tidak diberi peran tenant.
- [x] Delapan akun, dua operator aktif, enam keanggotaan aktif, dua peran platform, nol keanggotaan pusat dan nol sesi dukungan aktif pada penutupan.

Pemilih target dibatasi 200 entri. Riwayat fondasi lama dipertahankan dan dapat menampilkan operator Tidak tersedia bila belum mempunyai metadata operator. Penerimaan ini lokal, bukan bukti produksi, pemulihan cadangan atau jaringan. Cadangan dari VS-006/007 belum diuji pemulihannya. Tidak ada pelanggan/tagihan/pembayaran/router baru.

## Bukti <!-- Evidence -->

[Pengujian awal terarah](evidence/php-initial.txt), [perbaikan data uji](evidence/php-final.txt), [pengaturan/dukungan akhir](evidence/php-settings-final.txt), [Baris perintah/peran](evidence/php-cli.txt), [harapan jumlah izin](evidence/php-role-count.txt), [mutasi salinan](evidence/mutation.txt), [versi gagal dahulu](evidence/settings-version-red.txt), [browser](evidence/browser.json), [Aplikasi berjalan](evidence/runtime.json), [sumber NusaCore](evidence/source-integrity.json), [build akhir](evidence/build-final.txt), [TypeScript](evidence/typescript-final.txt), [dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json), [panduan dukungan](../../../docs/user-guides/SUPPORT_ACCESS.md), [panduan pemeriksaan pengguna](REVIEW.md).

## Serah terima <!-- Handoff -->

VS-005 sampai VS-008 selesai berurutan berdasarkan otorisasi pengguna yang sama. Kredensial operator hanya pada storage/app/private/through-vs008/AKUN_OPERATOR.txt; akses folder dibatasi pengguna Windows saat ini dan SYSTEM. Akun pusat tetap pada penyimpanan privat VS-001. Jangan menyalin isi ke laporan/Git/tangkapan layar. Proses SSR lokal berjalan pada port 13716; PID/log privat through-vs008. Mailpit lokal pada 1025/8025. Proses ini belum disiapkan untuk otomatis hidup setelah restart OS.

Sumber nusacore: 1.520 hash (sidik pemeriksaan berkas) bita asli, HEAD 5a0f6f2 dan Git bersih, tanpa perubahan. Simpan commit lokal setelah check-report/manifest/pemindaian rahasia lulus. Tidak ada push, reset, penghapusan data atau dependensi baru. Berhenti untuk pemeriksaan pengguna; jangan membuka VS-009 otomatis.
