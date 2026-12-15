# Batasan Basis Data

- Kunci utama ULID untuk entitas milik aplikasi.
- Unique `operators.code`.
- Unique `(operator_id,user_id)` keanggotaan.
- Unique `(operator_id,key)` operator pengaturan.
- Unique `(operator_id,customer_number)` dan paket kode.
- Kunci kewajiban tagihan dan nomor tagihan/kuitansi unik dalam operator.
- Nominal pembayaran positif dan tidak boleh melebihi sisa tagihan dalam transaksi aplikasi.
- Unique aktif router identitas/sidik digital dan `(router_id,ppp_username)` akun jaringan.
- Referensi koneksi/router/connector/akun harus memiliki operator_id yang sama.
- Hasil akhir tugas jaringan tidak dapat diubah; percobaan ulang membuat percobaan/tugas baru sesuai ketentuan.
- Fakta audit, pembayaran, tagihan terbit, dan operasi jaringan tidak pernah dihapus berantai.
