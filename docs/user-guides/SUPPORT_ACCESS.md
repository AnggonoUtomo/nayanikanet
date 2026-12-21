# Akses Super System dan dukungan operator

## Akses langsung Super System

Akun developer dengan peran **Super System** melihat seluruh menu dan mempunyai seluruh hak akses sistem. Buka menu operator, misalnya **Langganan**. Bila belum memilih operator, aplikasi menampilkan **Pilih operator**. Pilih **Masuk ruang operator** pada operator aktif yang ingin dikelola; aplikasi melanjutkan halaman tujuan. Pemilihan tercatat pada audit. Tidak perlu menambah peran atau keanggotaan operator pada akun developer.

Untuk berpindah, buka **Beranda Operator → Pilih operator**. Data selalu mengikuti operator yang dipilih. Aturan status transaksi, keabsahan data, Owner terakhir dan keselamatan perangkat tetap berlaku. Operator tidak aktif dikelola melalui menu platform **Operator**. Akun Super Admin tidak menerima akses langsung ini.

## Dukungan melalui impersonasi

Masuk sebagai Super System atau Super Admin pusat, lalu buka **Impersonasi**. Pilih operator aktif, kemudian akun anggota yang akan dibantu. Pilihan menampilkan nama dan peran nyata: Owner, Admin, Kasir, atau Admin Jaringan. Akun pusat tidak menjadi anggota tenant dan tidak menerima empat peran tenant.

Isi alasan yang jelas tanpa rahasia. Pilih durasi 1 sampai batas Pengaturan Global, paling lama 15 menit. **Baca saja** adalah bawaan. Mulai sesi untuk masuk ke Beranda Operator sebagai target.

Banner memperlihatkan pelaku pusat, pengguna target, operator/peran, alasan, mode dan waktu tersisa. Anda hanya dapat mengakses operator yang dipilih; perpindahan operator selama dukungan diblokir, termasuk bila pengguna target menjadi anggota operator lain.

| Mode | Tindakan yang diizinkan |
|---|---|
| Baca saja | Membaca sesuai peran target |
| Tulis terbatas | Profil usaha dan penagihan operator untuk target Owner/Admin, bila pelaku pusat memiliki izin terkait; penandaan notifikasi massal tetap memerlukan dua izin |

Akun/kata sandi/token, peran/keanggotaan, metode pembayaran, koneksi, siklus hidup operator, penghapusan dan ekspor tidak dapat diubah selama dukungan. UI dan server sama-sama membatasi tindakan. Pembaruan pengaturan dicatat dengan operator, pelaku asli, pelaku efektif dan sesi dukungan.

Menu, tombol dan pintasan tindakan di luar hak akses tidak ditampilkan. Kelompok pengaturan yang hanya boleh dibaca menampilkan nilai sebagai teks tanpa kontrol ubah atau simpan. Tombol simpan tampilan pribadi dan pengelolaan anggota juga disembunyikan selama dukungan. Tombol yang sah dapat sementara nonaktif saat sedang memproses atau belum ada perubahan isian.

Pilih **Berhenti dan kembali** untuk memulihkan akun pusat. Keluar akun juga menutup sesi. Sesi yang kedaluwarsa, operator ditangguhkan, atau keanggotaan berubah dihentikan sebelum permintaan berikutnya diproses. Riwayat tersimpan; alasan dienkripsi pada penyimpanan.

Pelaku pusat dapat menghentikan sesi miliknya lewat riwayat. Super System dengan izin menghentikan sesi lain dapat memilih **Hentikan sesi** pada riwayat seluruh sesi. Akun yang sedang membantu akan kembali ke pusat pada permintaan berikutnya; penghenti juga dicatat di audit.

Riwayat lama sebelum operator diwajibkan tetap dipertahankan. Kolom operator menampilkan **Tidak tersedia** jika catatan lama belum memiliki metadata tersebut. Pemilih saat ini menampilkan sampai 200 target aktif. Riwayat keamanan tidak diisi dengan sesi palsu; contoh muncul dari alur nyata.
