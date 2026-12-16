# Pendaftaran operator dan aktivasi Owner

Super Admin atau Super System membuka **Operator → Tambah operator**. Isi kode unik, nama, zona waktu, nama/email Owner dan kata sandi awal yang kuat. Bagikan kata sandi melalui saluran pribadi. Akun Owner tidak mendapat peran platform.

Owner masuk, membuka tautan email aktivasi pada akun yang sama, lalu masuk ke Beranda Operator. Bila email belum diterima, pilih kirim ulang; tautan berlaku 60 menit. Pengiriman gagal tidak mengaktifkan akun atau membuat akun kedua. Lingkungan lokal memakai Mailpit di 127.0.0.1:1025 dan kotak masuk 8025; tidak mengirim ke internet.

Pemilik dapat membuka Pengaturan Operator dan menyimpan profil/penagihan/metode pembayaran/koneksi bawaan. Untuk banyak keanggotaan, pilih operator yang aktif. Status keanggotaan dan status operator sama-sama diperiksa server.

Pada detail operator, pusat dapat menangguhkan/mengaktifkan akses dengan alasan. Operator ACTIVE harus mempunyai Owner aktif terverifikasi. Penangguhan tidak mengubah router. Penutupan bersifat final, mempertahankan seluruh data, dan ditolak bila pemeriksaan retensi mendeteksi data operasional. Saat modul operasional baru tersedia, daftar pemeriksaan retensi wajib diperluas sebelum penutupan dipakai pada data tersebut.

Akun contoh lokal disiapkan melalui OperatorOnboardingSeeder memakai berkas privat storage/app/private/through-vs008/accounts.json. Pengisi hanya berjalan di lokal dan tidak menimpa operator yang telah ada. Jangan memasukkan kredensial/tautan aktivasi ke Git atau bukti.
