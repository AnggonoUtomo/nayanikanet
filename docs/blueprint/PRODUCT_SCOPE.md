# Cakupan Produk MVP

Tambahan yang disetujui 19 Desember 2026 melalui TASK-NN-API-001: REST API Android pelanggan akhir untuk autentikasi dan pembacaan data sendiri, serta popup pengelolaan akses oleh Owner/Admin. Pengecualian ini terbatas; portal Web pelanggan, kode Android, pendaftaran publik, OTP/SMS, pembayaran baru oleh pelanggan, dan operasi router tetap di luar tugas. Katalog kini mencakup tambahan VS-025; uji lab VS-019 ditunda tanpa dinyatakan lulus.

## Dalam cakupan

- Aplikasi layanan cloud untuk banyak tenant dengan isolasi operator_id.
- Super System, Super Admin pusat, Owner, Admin, Kasir, Admin Jaringan.
- Pelanggan, lokasi layanan, paket, langganan.
- Tagihan bulanan tetap, pembayaran manual/sebagian, kuitansi, laporan penagihan.
- Profil koneksi jaringan: Local Connector, Secure Tunnel, Direct API-SSL.
- Pemasangan Local Connector, sinyal berkala, versi, peminjaman/konfirmasi/hasil tugas, serta batas data rahasia lokal.
- MikroTik RouterOS 6/7, pembacaan/penemuan/pemetaan data PPPoE lokal.
- Penghentian/pemulihan layanan manual per pelanggan dengan pembacaan ulang hasil pada router.
- Fondasi NusaCore: autentikasi, aktivasi email, kontrol akses berbasis peran (RBAC), pengaturan, audit, pemeriksaan kondisi, pencadangan/pemulihan, dan UI.

## Di luar cakupan

RouterOS 5, Hotspot, FreeRADIUS, OLT/ONT, banyak vendor, gerbang pembayaran, portal pelanggan, penagih lapangan, perintah kerja, inventaris, saldo kredit pelanggan, buku besar/buku pembantu, penutupan periode, penagihan mengikuti tanggal mulai berlangganan/prabayar/prorata, penghentian layanan otomatis/massal, pembuatan/penghapusan akun PPP secret, pengelolaan firewall/antrean/skrip, serta keputusan connector secara mandiri saat cloud terputus.
