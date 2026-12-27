# Tambahan penerimaan hasil aplikasi sebelum pemasangan nyata

Status: APPROVED
Task-ID: TASK-NN-024
Tanggal: 27 Desember 2026
Commit yang ditinjau: b372f0df8545d28832d74e250e8b37b3bcd3293a
PLAN asal tetap beku: e2971ec387ea411a39160001fe72ac92ccc2b2c9ae4d11a61a0c3c1d32e4e46f

## Arahan yang sudah berlaku

Pengguna menyatakan: "temuan keamanan dependensi sementara abaikan dulu". Penilaian/perbaikan dependensi **DEFERRED_BY_USER**. Temuan audit tetap tercatat, hasilnya tidak diubah menjadi PASS dan tidak ada perubahan paket.

Pengguna juga menjelaskan bahwa setelah aplikasi selesai, pekerjaan akan dibawa ke lingkungan nyata dan meminta penerimaan Owner/platform dituntaskan. [Peninjauan teknis](OWNER_PLATFORM_ACCEPTANCE.md) sudah diselesaikan berdasarkan bukti yang masih sah. Commit b372f0d sudah dikirim ke origin/main sesuai instruksi push sebelumnya.

## Batas penerimaan yang disetujui

1. Pemilik menerima hasil aplikasi dan bukti lab pada commit tersebut untuk **pemasangan nyata terbatas**. Peninjauan bukti ini tidak diklaim sebagai pengguna telah mencoba sendiri seluruh alur bisnis.
2. Persetujuan pemilik proyek/pihak yang berwenang atas Owner dan platform dapat dicatat manual melalui percakapan. Tidak membuat identitas, tanda tangan, audit atau riwayat popup aplikasi atas nama akun lain. Aturan popup dua akun tidak diubah.
3. Pemasangan nyata menjadi tahap untuk membuktikan layanan server, mode koneksi yang dipilih, startup/reboot, cadangan di luar server dan satu pelanggan uji. Hasilnya wajib diperiksa sebelum penggunaan rutin atau perluasan pelanggan.
4. Gateway tambahan hanya menjadi syarat bila memilih Secure Tunnel. Local Connector dan Direct API-SSL tidak diwajibkan memiliki gateway Secure Tunnel. Pemeriksaan endpoint publik hanya menjadi syarat pemasangan Direct API-SSL.
5. Setelah penerimaan pemilik atas tambahan ini tercatat, VS-024 dapat diserahterimakan **COMPLETE/ACCEPTED_WITH_EXCEPTION** untuk hasil aplikasi/lab. REPORT dapat mencatat PASS dengan pengecualian nyata tersebut; kesiapan penggunaan rutin pada lokasi tetap NOT_VERIFIED sampai pemeriksaan pemasangan selesai. Penanganan dependensi tetap ditunda sesuai arahan pengguna.

Tambahan yang disetujui ini tidak menyatakan server telah dipasang, router/modem fisik telah diuji, Ubuntu lab layak produksi, router SUPPORTED atau seluruh pemeriksaan G01-G15 sudah PASS produksi. Tidak mengizinkan perubahan perangkat, pembukaan port, restore data aktif atau penerapan pada target yang belum diketahui. Rencana pemasangan konkret disusun setelah target dan jalur dipilih.

## Mengapa keputusan pemilik diperlukan

PLAN asal menyatakan: "VS-024 tidak berstatus COMPLETE/PASS produksi sebelum matriks jaringan yang dijanjikan terpenuhi, uji coba operator dilaksanakan dan keputusan nyata tersedia." Tambahan ini mengusulkan pemisahan penerimaan aplikasi dari pemeriksaan lokasi agar pemasangan dapat menjadi langkah berikutnya. Karena mengubah batas penerimaan PLAN yang sudah disetujui, persetujuannya harus berasal dari pemilik/pihak yang berwenang, bukan diisi agen.

## Pencatatan keputusan

- Penundaan penanganan dependensi: **DISETUJUI PENGGUNA**, melalui arahan di atas.
- Penerimaan aplikasi secara bersyarat/pemisahan tahap pemasangan: **DISETUJUI BERSYARAT OLEH PENGGUNA**.
- Identitas/peran pihak penerima: **PENGGUNA MENYATAKAN BERWENANG MEWAKILI OWNER/PLATFORM**.
- Tidak ada keputusan LANJUT atau tanda tangan yang dibuat otomatis dalam database.


## Persetujuan yang diterima

27 Desember 2026: pengguna menjawab **"Saya berwenang dan menerima bersyarat"** atas pertanyaan yang secara eksplisit mencakup tambahan ini dan penerimaan aplikasi b372f0d untuk pemasangan nyata terbatas. [Pencatatan persetujuan](APPROVAL.md) memuat batas lengkapnya. VS-024 COMPLETE/ACCEPTED_WITH_EXCEPTION; penggunaan rutin di lokasi tetap NOT_VERIFIED sampai pemeriksaan pemasangan selesai.
