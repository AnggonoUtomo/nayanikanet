# Tagihan bulanan

Owner, Admin dan Kasir dapat membaca, menyimulasikan serta membuat tagihan bulanan. Kasir hanya membuat draf; Owner/Admin juga menerbitkan dan membatalkan tagihan sesuai syarat. Admin Jaringan tidak memperoleh halaman atau nominal tagihan. Super System dapat bertindak langsung pada operator aktif yang dipilih; petugas pusat lain mengikuti hak target dalam sesi dukungan.

## Pengaturan dan simulasi

Owner/Admin membuka **Pengaturan Operator → Penagihan** untuk mengatur tanggal terbit/jatuh tempo (1–28), masa tenggang, awalan nomor dan catatan bawah. Zona waktu/profil usaha berasal dari pengaturan operator, terpisah dari pengaturan global. Pengaturan baru tidak mengubah tagihan yang sudah dibuat.

1. Buka **Tagihan → Buat tagihan bulanan**.
2. Isi periode, pilih **Simpan sebagai draf** atau **Terbitkan tagihan**, lalu **Simulasikan periode**. Simulasi tidak menyimpan tagihan, nomor atau audit.
3. Periksa jumlah layanan layak, jumlah tagihan baru/sudah ada, total dan tanggal. Lalu simpan melalui tombol di bawah popup.

Hanya layanan **Aktif** dengan pelanggan **Aktif** dan bulan awal penagihan yang tidak melewati periode pilihan yang diproses. Layanan Tertunda, Ditangguhkan dan Diakhiri dilewati. Untuk bulan lampau, sistem memakai keadaan saat proses; sistem belum merekonstruksi riwayat keadaan pada bulan tersebut. Tarif bulanan penuh mengikuti harga tersalin pada langganan, tanpa prorata atau pajak.

Simulasi dapat berubah bila data/akses berubah sebelum penyimpanan. Generator membaca ulang data dan menampilkan hasil sesungguhnya. Satu kewajiban adalah satu layanan untuk satu periode pada satu operator. Percobaan ulang atau proses bersamaan tidak membuat tagihan ganda. Tagihan yang dibatalkan tetap mengikat kewajiban; generator tidak membuat pengganti otomatis. Saat koneksi putus, periksa daftar atau ulangi periode yang sama.

## Rincian, penerbitan dan pembatalan

Buka nomor tagihan untuk melihat pelanggan, lokasi, paket, harga, periode, tanggal, zona waktu, total dan sisa. Informasi tersebut merupakan salinan tetap sejak draf dibuat. Perubahan pelanggan, paket, langganan atau pengaturan berikutnya tidak mengubah tagihan. Nomor memakai awalan/periode/urutan dan unik per operator.

Owner/Admin dapat memilih **Terbitkan tagihan** pada draf dan mengisi alasan 5–500 karakter. Harga dan tanggal tetap mengikuti draf yang diperiksa. Tagihan terbit menjadi **Belum dibayar**, atau **Lunas** bila totalnya nol; tidak ada pembayaran palsu untuk tagihan nol.

**Batalkan tagihan** hanya tersedia pada Draf/Belum dibayar yang belum memiliki pembayaran terkonfirmasi. Isi alasan 5–500 karakter. Tagihan Sebagian/Lunas tidak dapat dibatalkan pada alur ini. Pembatalan menyimpan riwayat dan alasan; tidak menghapus data. Data berubah berarti rincian perlu dimuat ulang sebelum mencoba kembali. Jangan memasukkan kredensial pada alasan. Alasan bebas pembatalan tampil pada rincian tetapi tidak disalin ke audit umum.

Penanda **Lewat jatuh tempo** dihitung ketika sisa positif dan tanggal setempat sudah melewati jatuh tempo. Masa tenggang tidak menunda penanda tersebut dan tidak menjalankan penghentian layanan. Draf/Dibatalkan tidak dianggap tunggakan. Daftar mendukung pencarian minimal tiga karakter, penyaring status, pengurutan, paginasi dan tampilan pribadi.

## Batas tahap ini

Belum ada penjadwalan penerbitan otomatis. [Pembayaran manual dan kuitansi](PAYMENTS.md) tersedia melalui rincian tagihan; [laporan dan kelayakan](USER_GUIDE.md#laporan) sudah tersedia. Pembuatan, penerbitan dan pembatalan tagihan tidak mengubah status langganan atau router. Tidak ada perubahan nominal atau penghapusan tagihan melalui aplikasi.
