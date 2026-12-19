# Tugas berikutnya - VS-017, sinyal berkala dan kondisi connector

VS-016 selesai; lihat [laporan](tasks/plans/TASK-NN-016/REPORT.md) dan [panduan](docs/user-guides/LOCAL_CONNECTOR_SETUP.md). Hasil sampai VS-015 sudah di-push pada e2172c4. VS-016 disimpan sebagai commit lokal; push hasil baru dan pembukaan VS-017 menunggu instruksi pengguna.

Berikutnya menyelesaikan CT-028 sesuai DOM-006, ADR-013 dan spesifikasi VS-017: sinyal berkala, versi/protokol, waktu pengamatan dan kondisi connector, beserta layanan yang berjalan stabil. Buat PLAN satu tahap dan persetujuan sebelum implementasi. Program Go 0.1.0 saat ini menyediakan init/pair/identity/version. Gunakan identitas/kredensial/nonce yang sudah ada; jangan membuat jalur otentikasi pengguna baru. Pemasangan atau identity tidak memperbarui last_seen dan bukan bukti router sehat. Operasi tugas serta rahasia RouterOS tetap VS-018; router dan jalur alternatif mengikuti urutan.

Keadaan aplikasi: skema 26/modul 16/izin 87, delapan akun/dua peran global, Super System satu peran dengan seluruh izin. Empat tagihan/empat pembayaran/lima layanan tetap, sisa utama Rp50.000/pembanding Rp125.000. Tujuh profil, satu instalasi uji REVOKED, empat token historis, tujuh peristiwa connector dan satu pemeriksaan identity. Dua profil Contoh pemasangan Connector masih PAIRING. Dukungan aktif nol dan tabel router belum ada.

Program Windows berhasil dipasangkan ke aplikasi lokal melalui HTTPS/CA Laragon tervalidasi; pencabutan UI membuat program lama HTTP 401. Linux baru dibuktikan build, belum pelaksanaan atau layanan. Rilis privat ada di storage/app/private/connector-releases/0.1.0 dan dapat dibangun dengan connector/build.ps1. Identitas penerimaan DPAPI tetap privat; gunakan --state-dir baru ketika memasang pengganti yang telah diotorisasi. Checksum belum tanda tangan penerbit. Unduhan HTTPS kedua program terverifikasi 200/checksum cocok, sedangkan klik unduhan browser alat 204 belum membuktikan simpan berkas.

Cadangan VS-016 benar-benar dibuat sebelum migrasi aplikasi dan belum diuji pemulihan. Nama database diperiksa melalui current_database() sebelum migrasi. Tidak ada .env.testing; PHPUnit memakai phpunit.xml, berbeda dari artisan --env=testing. Penyimpangan cadangan VS-015 tetap tercatat sebagai riwayat. Jangan ulangi apply-013/015/016 atau alat migrasi lama pada skema sekarang.

Gunakan pengujian terarah dan bukti yang masih sah. Pembersihan fixture hanya untuk ID pengujian pada nayanikanet_testing; jangan reset atau menghapus data aplikasi. Pertahankan Policy/konteks segar, pemisahan tenant, versi/idempotensi/audit, hash token, rahasia lokal serta penyembunyian kontrol tanpa izin. Jangan mengedit sumber nusacore, menambah dependensi, menulis router produksi atau melakukan push tanpa otorisasi.

Akun/cadangan/PID/log/alat tetap privat through-vs008. SSR memakai build penerimaan akhir; belum otomatis mulai setelah Windows menyala.
