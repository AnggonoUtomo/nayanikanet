# Rincian Syarat Penerimaan Jaringan

- N01: Penggunaan ulang, manipulasi, atau penggunaan token connector lintas tenant ditolak.
- N02: Connector yang dicabut aksesnya/tidak kompatibel tidak dapat meminjam tugas penulisan.
- N03: Connector terputus/terhubung kembali tidak menghasilkan efek ganda atau menjalankan tugas usang.
- N04: Versi RouterOS 6 dan 7 yang tepat dicatat beserta bukti kemampuannya.
- N05: Penemuan data tidak mengubah router dan tidak memuat kata sandi.
- N06: Nama pengguna yang sama pada router berbeda tetap dapat dibedakan berdasarkan router_id.
- N07: Akun yang belum dikelola/berkonflik tidak boleh menerima tugas penulisan.
- N08: Penghentian layanan memakai akun secret/sesi yang tepat dan pembacaan ulang hasil.
- N09: Pemulihan berhasil berarti akun secret aktif; sesi bisa tetap terputus.
- N10: Jika batas waktu habis setelah penulisan, baca ulang hasil sebelum mencoba lagi.
- N11: Pembayaran saat penghentian layanan membuat revisi terbaru menjadi acuan.
- N12: Secure Tunnel tidak membuka akses LAN, rute bawaan, atau tenant lain.
- N13: Mode langsung menolak sertifikat tidak valid dan sumber di luar daftar izin.
- N14: Penulisan ke jaringan setelah pemulihan tetap ditahan sampai validasi ulang.
