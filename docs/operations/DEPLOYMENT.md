# Penerapan

Proses aplikasi cloud: server web/PHP-FPM, PostgreSQL, layanan Node SSR, pekerja antrean, penjadwal, HTTPS, rotasi catatan, pemantauan, penyimpanan privat, dan cadangan di luar server utama.

Infrastruktur opsional atau sesuai kondisi:

- Distribusi berkas program connector dan metadata versi.
- Gerbang Secure Tunnel saat mode tersebut diaktifkan.
- Redis hanya setelah kebutuhan terukur; kondisi awal memakai antrean berbasis basis data.

Docker tidak diwajibkan. Gunakan akun sistem operasi, basis data, dan layanan dengan hak minimum. Kesiapan produksi memerlukan uji pemulihan, pengujian isolasi tenant, matriks RouterOS, pemulihan connector, dan persetujuan hasil uji coba.
