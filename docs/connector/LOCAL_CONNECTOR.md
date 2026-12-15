# Local Connector MVP

Local Connector termasuk MVP dan menjadi jalur uji coba pertama RouterOS 6/7.

## Tanggung Jawab Program

- Jalankan sebagai Windows Service dan/atau layanan Linux systemd yang stabil sesuai hasil penjajakan teknis yang disetujui.
- Lakukan pemasangan melalui koneksi keluar dengan token sekali pakai dan kunci/sidik digital instalasi.
- Kirim sinyal berkala yang memuat versi, platform, dan kondisi.
- Pinjam tugas yang diizinkan, konfirmasikan, jalankan melalui API asli RouterOS, baca ulang hasilnya, lalu kirim hasil yang telah disamarkan.
- Simpan kredensial RouterOS secara lokal dalam bentuk terenkripsi.
- Jangkau beberapa router pada jaringan tenant.

## Di Luar Tanggung Jawab

- Tidak menentukan keputusan penagihan/kelayakan layanan.
- Tidak menyimpan keadaan keuangan.
- Tidak menjalankan CLI/skrip RouterOS bebas.
- Tidak menghentikan layanan secara mandiri saat cloud tidak tersedia.
- MVP tidak mencakup dukungan banyak vendor atau administrasi web lokal yang kompleks.

Komputer tempat connector berjalan tidak harus baru, tetapi wajib stabil, selalu menyala, tidak masuk mode tidur, dan mampu menjangkau router.
