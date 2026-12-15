# Keselamatan Jaringan

- Akses PPP dibatasi pada identitas, versi, sumber daya, `/ppp/secret`, `/ppp/profile`, dan `/ppp/active`.
- Penemuan data hanya membaca dan tidak mengubah router.
- Kepemilikan yang disetujui untuk dikelola wajib tersedia sebelum penulisan.
- Target harus tepat berdasarkan router_id + ppp_username; `.id` RouterOS hanya pengenal sementara hasil pengamatan.
- Daftar operasi yang diizinkan: periksa perangkat, baca daftar, aktifkan/nonaktifkan akun secret per pelanggan, dan akhiri sesi dengan target tepat.
- Dilarang membuat/menghapus akun secret, mengubah kata sandi, firewall, antrean, skrip, penjadwal, terminal, serta tindakan otomatis/massal.
- Setiap penulisan memvalidasi ulang revisi terkini, membaca sebelum menulis, menulis sekali, lalu membaca ulang hasilnya.
- Hasil yang belum jelas akibat batas waktu tetap tertunda/diperiksa sampai ada pembacaan ulang.
- Penghentian sementara darurat memblokir penghentian layanan baru; pembacaan dan pemulihan yang aman dapat dilanjutkan sesuai kebijakan.
- Tugas jaringan tidak boleh berjalan di dalam transaksi basis data yang lama.
