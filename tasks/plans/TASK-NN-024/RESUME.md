# Serah terima setelah penerimaan Owner/platform

Tanggal: 27 Desember 2026.
Status VS-024: COMPLETE/ACCEPTED_WITH_EXCEPTION.
Kemajuan aplikasi: 25/25. REPORT/check-report: PASS.
Pemasangan nyata terbatas: diterima bersyarat. Penggunaan rutin di lokasi: NOT_VERIFIED.

## Keputusan pengguna

Pengguna menjawab **"Saya berwenang dan menerima bersyarat"** atas pertanyaan penerimaan Owner/platform yang mencakup ACCEPTANCE_ADDENDUM.md dan aplikasi b372f0df8545d28832d74e250e8b37b3bcd3293a. Penerimaan manual melalui percakapan dicatat pada APPROVAL.md dan OWNER_PLATFORM_ACCEPTANCE.md. Tidak membuat tanda tangan/riwayat popup akun lain atau menyatakan pengguna sudah mencoba semua alur.

Penanganan temuan dependensi DEFERRED_BY_USER sesuai arahan pengguna; audit historis tetap memiliki temuan. PLAN implementasi/hash asli dipertahankan. Pengecualian penerimaan ini dicatat pada AGENTS.md; bukan perluasan izin operasi jaringan atau restore data aktif.

## Bukti yang tetap dapat dipakai

Implementasi b372f0d sudah di-push. Seluruh 526 kasus PHP dan 86 tes JavaScript memiliki bukti lulus gabungan yang relevan, termasuk pemulihan/isolasi/izin/ekspor dan tiga transport. Browser, TypeScript/build klien/SSR, Go/vet, kapasitas 100/400/800 dan delapan PDF/402 halaman memiliki bukti sesuai batas yang tercatat dalam REPORT. Penerimaan saat ini hanya mengubah dokumentasi; tidak menjalankan ulang tes atau mengklaim pengujian lokasi baru.

Riwayat keselamatan pelaksana regresi serta pembandingan data tetap ada pada REPORT dan evidence/active-data-recheck.json. Data/kunci/arsip/browser privat tetap di storage/app/private/vs024; tidak masuk Git atau dihapus.

## Langkah berikutnya: pemasangan nyata terbatas

1. Pertanyaan target sudah diajukan: komputer lokal ini (Laragon) atau komputer/server/VPS lain. Catat jawaban pengguna sebelum menyusun perintah target. Jangan mengasumsikan target/OS atau meminta kata sandi di percakapan.
2. Tentukan jalur yang dipakai. Local Connector tidak memerlukan gateway Secure Tunnel; Direct API-SSL juga tidak. Gateway tambahan hanya untuk Secure Tunnel, dengan jumlah/kapasitas sesuai registry. Ubuntu 12.04 lama tetap LAB_ONLY.
3. Susun rencana pemasangan konkret berdasarkan target: cadangan, kode/skema, HTTPS, akun nyata, penyimpanan privat, SSR, antrean, penjadwal serta startup/reboot. Rencana instalasi tidak boleh memakai migrate:fresh, reset atau restore yang menimpa data aktif tanpa izin khusus.
4. Pada lokasi, baca identitas router/akun/sesi, tinjau pemetaan dan uji satu pelanggan yang diotorisasi. Endpoint publik nyata hanya disyaratkan jika memilih Direct API-SSL. Jangan memakai sertifikat/kredensial lab pada pelanggan nyata.
5. Buktikan salinan cadangan terpisah dan pemulihan pada target uji tujuan, kemudian periksa koneksi/modem serta hasil henti/pulih satu pelanggan sebelum penggunaan rutin. Tidak mengklaim semua lokasi bebas kendala. Router tetap LIMITED.
6. Catat hasil lokasi dan keputusan penggunaan rutin. Penerimaan VS-024 sekarang adalah penerimaan aplikasi/lab dengan pengecualian yang disetujui, bukan bukti semua poin lokasi telah PASS.

Perubahan dokumentasi penerimaan disimpan dalam commit lokal setelah pemeriksaan. Push baru belum diotorisasi. Jangan mengubah VM/router fisik, membuka port, menghentikan layanan pengguna atau menjalankan pemasangan sebelum target dan rencana sesuai izin.
