# Matriks Otorisasi

| Kemampuan | Super System | Super Admin pusat | Owner | Admin | Kasir | Admin Jaringan |
|---|:---:|:---:|:---:|:---:|:---:|:---:|
| Fondasi/pengaturan global | Penuh | Sesuai izin | Tidak | Tidak | Tidak | Tidak |
| Pencadangan/pemulihan penuh | Penuh | Tidak boleh memulihkan | Tidak | Tidak | Tidak | Tidak |
| Buat/aktifkan tenant | Penuh | Ya | Tidak | Tidak | Tidak | Tidak |
| Sesi dukungan terkontrol | Ya | Ya | Tidak | Tidak | Tidak | Tidak |
| Pengguna tenant | Hanya dukungan | Pendaftaran awal/dukungan | Penuh | Terbatas | Tidak | Tidak |
| Pelanggan/paket/langganan | Hanya dukungan | Hanya dukungan | Penuh | Penuh | Baca terbatas | Baca terbatas |
| Tagihan/pembayaran | Hanya dukungan | Hanya dukungan | Penuh | Penuh/terbatas | Pembayaran penuh | Baca kelayakan |
| Pengajuan profil koneksi | Hanya dukungan | Periksa/siapkan | Penuh | Lihat/terbatas | Tidak | Penuh |
| Pemasangan connector | Darurat | Terbitkan/cabut akses | Minta | Tidak | Tidak | Pasangkan/kelola |
| Penemuan data/pemetaan router | Darurat | Dukungan | Setujui/baca | Tidak | Tidak | Penuh |
| Penghentian/pemulihan per pelanggan | Darurat dengan audit | Dukungan dengan izin eksplisit | Persetujuan opsional | Tidak | Tidak | Penuh |
| Kondisi/audit platform | Penuh | Sesuai cakupan | Hanya tenant terkait | Hanya tenant terkait | Penagihan tenant | Jaringan tenant |

Policy/Gate di sisi server menjadi acuan kewenangan; menyembunyikan menu tidak menggantikan otorisasi.
