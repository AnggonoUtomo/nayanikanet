# Acuan Keamanan

- HTTPS, sesi aman, perlindungan CSRF, pembatasan laju permintaan, kebijakan kata sandi, dan verifikasi email.
- Pendaftaran terbuka dinonaktifkan.
- Policy/Gate untuk perubahan data; akses ditolak bila konteks tenant tidak valid.
- Data rahasia dienkripsi/dihash dan disamarkan.
- Sesi dukungan memiliki alasan, masa berlaku, penanda terlihat, serta pelaku asli dan efektif.
- Connector memakai TLS, pemasangan sekali pakai, pencabutan akses, daftar operasi yang diizinkan, dan penyimpanan kredensial lokal.
- Pemisahan tenant pada Secure Tunnel; tidak ada akses LAN atau rute bawaan.
- Validasi sertifikat dan daftar sumber yang diizinkan pada Direct API-SSL.
- Audit siklus hidup operator, keanggotaan, penagihan, koneksi, connector, pemetaan, tugas jaringan, pengaturan, dan pencadangan/pemulihan.
- Pengujian keamanan mencakup tebakan ULID, pemalsuan ID operator, peminjaman tugas connector lintas tenant, penggunaan ulang token, sertifikat tidak valid, tugas lama, dan pemindaian kebocoran data rahasia.
