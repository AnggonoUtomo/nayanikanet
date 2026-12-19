# Operasi Connector

Siklus hidup: UNPAIRED → ONLINE → STALE/OFFLINE → ONLINE atau REVOKED; INCOMPATIBLE_VERSION memblokir tugas penulisan.

Panduan operasional:

- Pasang, jalankan, hentikan, mulai ulang, dan hapus pemasangan layanan.
- Pasangkan dan verifikasi sidik digital instalasi.
- Tambahkan kredensial router lokal dan uji tanpa perubahan.
- Rotasi kredensial router lokal tanpa mengirimkannya ke cloud.
- Cabut akses dan pasangkan ulang connector setelah penggantian komputer tempatnya berjalan.
- Periksa kegagalan sinyal berkala, DNS/TLS/selisih waktu, keterjangkauan router, kredensial tidak valid, dan ketidakcocokan versi.
- Pemulihan setelah terputus: connector hanya meminjam tugas terbaru; tugas kedaluwarsa/lama divalidasi ulang atau digantikan.

## Pelaksanaan sampai VS-017

Pemasangan/pencabutan dan sinyal versi 0.2.0 tersedia. [Panduan layanan dan kondisi](../user-guides/LOCAL_CONNECTOR_HEALTH.md) menjelaskan run, SCM Windows, unit systemd, akun DPAPI, mulai/henti/mulai ulang dan batas bukti. Kredensial router lokal, tugas, rotasi rahasia dan pemulihan tugas di daftar umum di atas tetap VS-018 atau tahap sesudahnya. Jangan menganggap daftar operasi sasaran sebagai fitur yang sudah dilaksanakan.
