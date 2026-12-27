# Pencadangan dan Pemulihan

Warisi implementasi NusaCore. Cadangan penuh mencakup seluruh tenant dan media privat sesuai konfigurasi.

- Pemulihan penuh hanya boleh dilakukan Super System dengan autentikasi ulang dan konfirmasi.
- Super Admin hanya boleh melihat/menjalankan pencadangan jika memiliki izin eksplisit; secara bawaan tidak boleh melakukan pemulihan penuh.
- Tenant mendapat ekspor data domain miliknya, bukan cadangan penuh.
- Produksi mewajibkan salinan di luar server utama, retensi, pemeriksaan integritas, uji pemulihan, serta RPO/RTO yang terdokumentasi.
- Setelah pemulihan: cabut sesi lama sesuai kebutuhan implementasi; tandai koneksi/router NEEDS_REVALIDATION atau status setara; tahan penulisan ke jaringan; wajibkan sinyal berkala connector serta verifikasi jalur koneksi/router tanpa perubahan.

## Penerapan pengaman VS-024

Pemulihan melalui aplikasi sekarang mencabut seluruh sesi/token, akses connector dan token pemasangan lama. Profil koneksi menunggu verifikasi ulang, router kembali UNTESTED dan tugas terbuka menjadi SUPERSEDED. Riwayat serta pembayaran dipertahankan. Penanda generasi bertanda tangan pada RECOVERY_ROOT berada di luar arsip; kehilangan, kerusakan atau ketidakcocokan penanda menahan operasi jaringan. Jangan membuat ulang penanda untuk melewati penolakan.

Arsip harus memuat daftar migrasi yang cocok dengan kode. Arsip lama tanpa daftar tersebut ditolak; simpan arsip dan gunakan kode yang sesuai pada lingkungan pemulihan terpisah. Latihan pemulihan VS-024 memakai database/media khusus, bukan aplikasi aktif. Langkah operasional, kunci, pemulihan pengaman dan pemeriksaan ulang dijelaskan dalam [panduan kesiapan uji coba](PILOT_READINESS.md) serta buku instalasi edisi 27 Desember 2026.
