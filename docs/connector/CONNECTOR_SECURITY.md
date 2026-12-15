# Keamanan Connector

- Token pemasangan disimpan sebagai hash, memiliki masa berlaku, dan hanya dapat dipakai sekali.
- Kredensial instalasi/kunci privat dapat dicabut dan tidak ditampilkan kembali.
- TLS wajib; validasi sertifikat diaktifkan.
- Kredensial router dienkripsi dengan penyimpanan data rahasia sesuai sistem operasi, yang dipilih melalui penjajakan teknis VS-018.
- Proses connector berjalan dengan hak minimum dan izin file lokal dibatasi.
- Log menyamarkan nama pengguna sesuai konfigurasi, kata sandi, token, kunci privat, data rahasia dalam kiriman, dan respons mentah router.
- Daftar perintah yang diizinkan menolak operasi tidak dikenal, target atau operator tidak cocok, peminjaman kedaluwarsa, serta protokol/versi yang tidak kompatibel.
- Ekspor diagnostik dibatasi izin dan dibersihkan dari data sensitif.
- Pembaruan MVP dilakukan manual dan terkontrol; server memberlakukan versi minimum yang kompatibel.
