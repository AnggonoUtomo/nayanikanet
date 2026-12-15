# Matriks Mode Koneksi

| Area | Local Connector | Secure Tunnel | Direct API-SSL |
|---|---|---|---|
| Status MVP | Uji coba pertama | Alternatif | Alternatif |
| IP publik tenant | Tidak | Tidak | Ya/FQDN terjangkau |
| Komputer lokal tambahan | Program berjalan stabil; tidak wajib PC baru bila komputer tersedia | Tidak | Tidak |
| Kredensial RouterOS | Tetap lokal | Terenkripsi di cloud | Terenkripsi di cloud |
| API router ke internet | Tidak | Tidak | Terbatas API-SSL/daftar sumber yang diizinkan |
| Jalur koneksi cloud | HTTPS keluar untuk pemasangan, sinyal berkala, peminjaman tugas, dan hasil | Tunnel manajemen | TLS langsung |
| Adapter domain | RouterAccessGateway melalui connector | API asli melalui tunnel | API-SSL asli |
| Risiko Utama | komputer terputus, versi, dan siklus hidup agen | isolasi tunnel/gerbang | sertifikat, firewall, dan keterbukaan akses publik |
| Aktivasi | Pemasangan + pemeriksaan tanpa perubahan | Penyiapan tunnel + pemeriksaan kemampuan | TLS/firewall + pemeriksaan kemampuan |
