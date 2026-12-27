# Cara membaca bukti VS-024

Seluruh contoh beban/browser/pemulihan memakai data sintetis dan target khusus. PASS laboratorium tidak menyatakan produksi bebas kendala. Pengguna berwenang mewakili Owner/platform sudah menerima hasil aplikasi secara bersyarat melalui percakapan: REPORT/check-report PASS dan VS-024 COMPLETE/ACCEPTED_WITH_EXCEPTION. Pemeriksaan lokasi tetap dilakukan saat pemasangan sebelum penggunaan rutin.

1. `schema-additive.json`: cadangan sebelum migrasi pada aplikasi aktif dan pembandingan 52 tabel lama; bukan restore aktif.
2. `recovery-runtime.json`: pencadangan dan pg_restore nyata pada database baru milik tugas ini, termasuk media, penolakan arsip dan pengembalian pengaman. Tidak mengirim perintah perangkat.
3. `capacity-runtime.json`: target database terisolasi berbeda dari putaran pemulihan final. Identitas target dicatat dalam setiap bukti. Lima proses/pengguna, dua operator, HTTP Kernel Laravel tanpa SSR/server Web/VPS dan builder ekspor 800 baris. Tidak mengukur worker nyata atau kapasitas jaringan produksi.
4. `browser-acceptance.json`: 11 pemeriksaan Chrome pada server loopback dan database khusus. Akun, kata sandi dan penanda pemulihan tetap privat. PNG di sini serta gambar 17/18 panduan memakai data sintetis.
5. `dependency-audit.json`: hasil registry resmi Composer/npm pada 27 Desember 2026. Composer belum bersih; jangan menafsirkan hasil ini sebagai semua peringatan sudah dinilai atau diperbaiki.
6. `regression-summary.json`: seluruh 526 kasus PHP dan 86 tes JavaScript tercakup oleh gabungan hasil lulus yang relevan, termasuk putaran ulang kegagalan. Nama tes dan hash sumber/log dicatat tanpa keluaran privat.
7. `active-data-recheck.json`: pembandingan ulang 49 tabel lama data aktif persis sama; tiga perubahan tersisa sesuai sinkronisasi izin yang diotorisasi. Tabel sementara dan tabel tambahan tidak termasuk pembandingan lama.
8. `quality-review.json` dan `report-gate.txt`: peninjauan sumber serta pemeriksaan laporan terbaru yang PASS setelah tambahan penerimaan disetujui. Hasil lokasi dan audit dependensi tidak ikut dijadikan PASS.
9. Manifest PDF menyimpan hash sumber, gambar dan keluaran. Delapan PDF/402 halaman dirender dan diperiksa; bab baru diperiksa visual.
10. `publication-portability.json`: sumber LF, HTML dan PDF cocok dengan bita Git. Tujuh PDF pengguna dibandingkan dengan gambar halaman sebelumnya; acuan kode instalasi diperbarui dan diperiksa kembali. Kecocokan checksum Windows/Linux bukan pengujian instalasi server Linux.
11. `acceptance-review.json`: pencatatan peninjauan bukti dan jawaban penerimaan pengguna yang sebenarnya. Tidak mengklaim ada tes runtime atau tanda tangan akun aplikasi baru.

Pengulangan yang memadai bila diperlukan:

```powershell
python agent/scripts/check-plan tasks/plans/TASK-NN-024
php vendor/phpunit/phpunit/phpunit
# Tes pemasangan pertama pada database baru; tidak menghapus database yang sudah ada:
php agent/scripts/vs024-regression.php
node node_modules/typescript/bin/tsc --noEmit
npm run build
```

Pelaksana `vs024-recovery.php` membuat database baru setiap kali dipanggil; `vs024-capacity.php` menambah data sintetis hanya pada database bukti yang penandanya cocok. `vs024-browser-fixture.php` membuat akun khusus di database tersebut dan `vs024-browser.mjs` memakai profil Chrome terpisah serta server 127.0.0.1:8026. Jangan mengganti target menjadi database aktif. Berkas privat jangan dicetak atau dimasukkan ke Git. Pengulangan bukan syarat bila bukti sebelumnya masih berlaku dan tidak ada perubahan terkait.
