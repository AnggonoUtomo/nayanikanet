# Keamanan Connector

Acuan VS-019: program terkini 0.4.0, pembacaan router terpisah tanpa penulisan. Lihat [protokol baca router](ROUTER_READ_PROTOCOL.md). Bagian VS-016/017/018 di bawah tetap menjelaskan cakupan tahapnya.
- Token pemasangan disimpan sebagai hash, memiliki masa berlaku, dan hanya dapat dipakai sekali.
- Kredensial instalasi/kunci privat dapat dicabut dan tidak ditampilkan kembali.
- TLS wajib; validasi sertifikat diaktifkan.
- Kredensial router dienkripsi dengan penyimpanan data rahasia sesuai sistem operasi, yang dipilih melalui penjajakan teknis VS-018.
- Proses connector berjalan dengan hak minimum dan izin file lokal dibatasi.
- Log menyamarkan nama pengguna sesuai konfigurasi, kata sandi, token, kunci privat, data rahasia dalam kiriman, dan respons mentah router.
- Daftar perintah yang diizinkan menolak operasi tidak dikenal, target atau operator tidak cocok, peminjaman kedaluwarsa, serta protokol/versi yang tidak kompatibel.
- Ekspor diagnostik dibatasi izin dan dibersihkan dari data sensitif.
- Pembaruan MVP dilakukan manual dan terkontrol; server memberlakukan versi minimum yang kompatibel.

## Pelaksanaan VS-018

Penyimpanan lokal Windows memakai DPAPI akun layanan; Linux AES-GCM pustaka standar dengan kunci lokal 0600. Program hanya memproses CONNECTOR_DIAGNOSTIC, tanpa operasi router. Kredensial tidak dibawa ke cloud; kiriman/hasil memakai daftar kolom ketat dan diagnostik tanpa pesan mentah. Jurnal sebelum pelaksanaan, penanda konfirmasi cloud, TTL dan penguncian proses menolak pengulangan yang tidak diketahui. [Protokol](CONNECTOR_TASK_PROTOCOL.md) dan [panduan](../user-guides/CONNECTOR_JOBS.md) mencatat batas bukti Linux/layanan OS/mati listrik.
