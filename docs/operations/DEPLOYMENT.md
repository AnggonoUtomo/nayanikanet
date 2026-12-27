# Penerapan

[Panduan instalasi lengkap bergambar](../installation/README.md) menyediakan langkah server Windows/Laragon atau Linux/VPS, PostgreSQL, Laravel/HTTPS, layanan latar, connector dan jaringan sampai modem pelanggan. Gunakan panduan itu untuk urutan pemasangan; ringkasan berikut tetap menjadi batas operasional.

Proses aplikasi cloud: server web/PHP-FPM, PostgreSQL, layanan Node SSR, pekerja antrean, penjadwal, HTTPS, rotasi catatan, pemantauan, penyimpanan privat, dan cadangan di luar server utama.

Infrastruktur opsional atau sesuai kondisi:

- Distribusi berkas program connector dan metadata versi.
- Gerbang Secure Tunnel saat mode tersebut diaktifkan.
- Redis hanya setelah kebutuhan terukur; kondisi awal memakai antrean berbasis basis data.

Docker tidak diwajibkan. Gunakan akun sistem operasi, basis data, dan layanan dengan hak minimum. Kesiapan produksi memerlukan uji pemulihan, pengujian isolasi tenant, matriks RouterOS, pemulihan connector, dan persetujuan hasil uji coba.

## Server aplikasi dan gateway sesuai jalur

Server aplikasi adalah komputer lokal atau VPS tempat Laravel, PostgreSQL, penyimpanan privat dan layanan latar dijalankan. Pemeriksaan layanan pada mesin tujuan merupakan bagian dari pemasangan nyata; mesin tujuan tidak harus tersedia sebelum hasil aplikasi dapat ditinjau pemilik.

| Jalur yang dipilih | Komponen pada lokasi/tujuan | Gateway Secure Tunnel tambahan |
|---|---|---|
| Local Connector | Server aplikasi dan program connector pada jaringan yang dapat menjangkau MikroTik | Tidak diperlukan. |
| Secure Tunnel | Server aplikasi, gateway dan sambungan MikroTik yang terverifikasi | Diperlukan; jumlahnya sesuai registry dan kapasitas yang dipilih. |
| Direct API-SSL | Server aplikasi dan endpoint API-SSL MikroTik yang sah, TLS terverifikasi serta pembatasan sumber | Tidak diperlukan. |

Saat pemasangan, periksa kode/skema yang cocok, HTTPS, akun nyata, antrean `default` dan `table-exports` sesuai pemakaian, penjadwal, SSR, penyimpanan privat serta cadangan. Uji startup/reboot dan satu pelanggan uji sebelum penggunaan rutin. Endpoint publik harus diuji jika memilih Direct API-SSL; penundaan endpoint publik tidak mewajibkan pemasangan tersebut bila memilih Local Connector.

Hasil lab dan pemasangan nyata dicatat terpisah. [Hasil penerimaan aplikasi Owner/platform](../../tasks/plans/TASK-NN-024/OWNER_PLATFORM_ACCEPTANCE.md) memuat bukti yang sudah tersedia; [tambahan penerimaan](../../tasks/plans/TASK-NN-024/ACCEPTANCE_ADDENDUM.md) memuat keputusan pemilik yang sudah disetujui secara bersyarat. Penanganan dependensi ditunda pengguna pada 27 Desember 2026; hasil audit historis tetap tercatat.

## Integrasi Secure Tunnel

Ikuti [penyiapan aplikasi Secure Tunnel](../network/SECURE_TUNNEL_SETUP.md) untuk registry privat, target, akun baca terenkripsi dan pekerja database. Antrean tunnel harus dilayani melalui `php artisan queue:work database --tries=1 --timeout=85`, termasuk bila antrean lain lokal masih sync. Ketersediaan alur satu RouterOS 7 lab tidak menggantikan pemeriksaan kesiapan produksi.

## Pemeriksaan kesesuaian terbaru

Sebelum pemasangan nyata, baca [matriks kesesuaian virtual dan produksi](../network/PRODUCTION_COMPATIBILITY.md) serta [penyiapan operasi per pelanggan](../network/NETWORK_JOBS_SETUP.md). Gunakan paket connector 0.5.x untuk tugas tulis dan akun API terpisah. Dua CHR telah diuji, tetapi endpoint publik, modem pelanggan fisik dan penerimaan penggunaan rutin di lokasi tetap belum terbukti. VS-024 sudah diterima bersyarat untuk pemasangan nyata terbatas sesuai tambahan penerimaan; kesiapan lokasi dibuktikan saat pemasangan.
