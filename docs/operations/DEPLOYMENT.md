# Penerapan

[Panduan instalasi lengkap bergambar](../installation/README.md) menyediakan langkah server Windows/Laragon atau Linux/VPS, PostgreSQL, Laravel/HTTPS, layanan latar, connector dan jaringan sampai modem pelanggan. Gunakan panduan itu untuk urutan pemasangan; ringkasan berikut tetap menjadi batas operasional.

Proses aplikasi cloud: server web/PHP-FPM, PostgreSQL, layanan Node SSR, pekerja antrean, penjadwal, HTTPS, rotasi catatan, pemantauan, penyimpanan privat, dan cadangan di luar server utama.

Infrastruktur opsional atau sesuai kondisi:

- Distribusi berkas program connector dan metadata versi.
- Gerbang Secure Tunnel saat mode tersebut diaktifkan.
- Redis hanya setelah kebutuhan terukur; kondisi awal memakai antrean berbasis basis data.

Docker tidak diwajibkan. Gunakan akun sistem operasi, basis data, dan layanan dengan hak minimum. Kesiapan produksi memerlukan uji pemulihan, pengujian isolasi tenant, matriks RouterOS, pemulihan connector, dan persetujuan hasil uji coba.

## Integrasi Secure Tunnel

Ikuti [penyiapan aplikasi Secure Tunnel](../network/SECURE_TUNNEL_SETUP.md) untuk registry privat, target, akun baca terenkripsi dan pekerja database. Antrean tunnel harus dilayani melalui `php artisan queue:work database --tries=1 --timeout=85`, termasuk bila antrean lain lokal masih sync. Ketersediaan alur satu RouterOS 7 lab tidak menggantikan pemeriksaan kesiapan produksi.

## Pemeriksaan kesesuaian terbaru

Sebelum pemasangan nyata, baca [matriks kesesuaian virtual dan produksi](../network/PRODUCTION_COMPATIBILITY.md) serta [penyiapan operasi per pelanggan](../network/NETWORK_JOBS_SETUP.md). Gunakan paket connector 0.5.x untuk tugas tulis dan akun API terpisah. Dua CHR telah diuji, tetapi endpoint publik, modem pelanggan fisik dan penerimaan VS-024 tetap belum terbukti. Produksi belum dinyatakan siap.
