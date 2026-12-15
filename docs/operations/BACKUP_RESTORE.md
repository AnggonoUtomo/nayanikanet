# Pencadangan dan Pemulihan

Warisi implementasi NusaCore. Cadangan penuh mencakup seluruh tenant dan media privat sesuai konfigurasi.

- Pemulihan penuh hanya boleh dilakukan Super System dengan autentikasi ulang dan konfirmasi.
- Super Admin hanya boleh melihat/menjalankan pencadangan jika memiliki izin eksplisit; secara bawaan tidak boleh melakukan pemulihan penuh.
- Tenant mendapat ekspor data domain miliknya, bukan cadangan penuh.
- Produksi mewajibkan salinan di luar server utama, retensi, pemeriksaan integritas, uji pemulihan, serta RPO/RTO yang terdokumentasi.
- Setelah pemulihan: cabut sesi lama sesuai kebutuhan implementasi; tandai koneksi/router NEEDS_REVALIDATION atau status setara; tahan penulisan ke jaringan; wajibkan sinyal berkala connector serta verifikasi jalur koneksi/router tanpa perubahan.
