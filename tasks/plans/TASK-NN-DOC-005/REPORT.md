# Laporan - Evaluasi dan revisi panduan gateway

Status: PASS
Task-ID: TASK-NN-DOC-005
VS: VS-021
Label: NUSANET-DOMAIN
Tanggal: 26 Desember 2026

## Hasil <!-- Result -->

Panduan telah dievaluasi berdasarkan kode aktual pada `37527cb`, lalu direvisi. Jumlah gateway aplikasi tidak dibatasi satu/dua: pengelola menambah entri pada objek `gateways` di registry JSON privat yang ditunjuk `SECURE_TUNNEL_REGISTRY`. Tidak ada `GATEWAY_COUNT` atau menu Tambah gateway. Satu gateway dapat melayani beberapa peer/router; satu penyiapan profil memilih satu gateway/peer. `max-sessions=2` pada lab hanya batas dua tunnel di layanan gateway salinan, bukan batas jumlah server/pelanggan.

[Panduan terperinci](../../../docs/network/GATEWAY_MANAGEMENT.md) memuat lokasi Linux/Windows, pembagian tiga server, kapasitas per layanan, urutan penambahan, pembatasan jaringan, pilihan popup, gangguan dan pemindahan manual. Tiga contoh JSON tersedia tanpa sandi/sertifikat/kunci nyata. Semua ID, alamat, CA dan sidik merupakan penanda latihan yang harus diganti sebelum dipakai.

Panduan instalasi dengan nama berkas lama telah dibuat ulang sebagai [HTML](../../../docs/installation/INSTALLATION_GUIDE.html) dan [PDF](../../../output/pdf/panduan-instalasi-lengkap-nusanet.pdf): **80 halaman, 73 bab, 8 tangkapan layar, 8 diagram dan 12 ilustrasi isian**. Enam bab baru pada halaman 64-69, penjelasan lab asal/salinan pada halaman 70. Screenshot popup berasal dari bukti sintetis VS-021, bukan sesi browser baru. Panduan penyiapan tunnel, pemeliharaan lab, indeks dan pengantar kontrak pembaca juga diselaraskan.

## Temuan dan perbaikan <!-- Acceptance -->

| Temuan sebelumnya | Perbaikan |
|---|---|
| Angka satu/dua pada lab mudah dianggap batas produk. | Bedakan server gateway, peer SSTP, sesi pelanggan PPPoE dan default gateway WAN. |
| Hanya satu contoh entri registry, lokasi pengaturan jumlah belum jelas. | Contoh tiga entri lengkap; jumlah berasal dari banyaknya entri, bukan kolom angka atau UI baru. |
| Kebijakan, konfigurasi pemeriksa dan registry bisa tertukar. | Tabel tempat/fungsi serta contoh `peer-policy-pusat` dan `probe-config-pusat` terpisah. |
| Pilihan popup yang kosong/satu belum cukup dijelaskan. | Cocokkan operator, profil dan peer; hanya gateway yang memenuhi binding ditampilkan. |
| Kapasitas sesi belum dipisahkan dari batas program. | Jelaskan `[common] max-sessions`, sumber masuk `client-ip-range`, batas 131.072 byte/berkas dan 128 peer/kebijakan pembaca; tanpa klaim kapasitas produksi. |
| Panduan masih menyebut VS-021 IN_PROGRESS/belum terhubung Laravel serta dua CHR/sesi berisi data ditunda. | Sesuaikan dengan laporan aplikasi dan LAB-004; bukti virtual tetap dipisahkan dari sesi pelanggan fisik. |
| Lab asal dan salinan bisa tertukar. | Nama VM, port, alamat dan batas boot dibedakan; konfigurasi salinan bukan layanan produksi/boot teruji. |
| Sandi RouterOS seolah selalu tersimpan lokal. | Batasi pernyataan itu untuk Local Connector; Secure Tunnel melalui penyiapan pusat terenkripsi. |
| Beberapa gateway bisa dianggap memberi failover otomatis. | Tegaskan satu profil satu penyiapan, tanpa pembagian beban/perpindahan otomatis; prosedur pemindahan memerlukan penyiapan dan verifikasi baru. |
| Profil cetak Chrome lama mengakibatkan cache terkunci. | Profil sementara unik per proses cetak, tanpa mematikan sandbox browser atau sesi Chrome pengguna. Dua halaman yang terlalu tinggi diperbaiki sebelum PDF akhir. |

Pernyataan beberapa gateway adalah perilaku struktur konfigurasi yang sudah ada, bukan fitur baru atau hasil uji tiga server hidup. Tidak ada perubahan kode domain, UI aplikasi, database, dependensi, layanan gateway atau router pada tugas ini.

## Pengujian terarah <!-- Testing -->

- [Registry aktual secara luring](evidence/registry-check.json): tiga entri dibaca melalui `TunnelRegistry`, tiap binding hanya memilih gateway yang cocok, operator/profil salah mendapat daftar kosong. Data kebijakan sintetis disimpan sementara di `storage/framework/testing/gateway-guide`; tidak menjalankan proses remote, verifikasi TLS atau query database.
- [Pemeriksaan dokumen](evidence/document-checks.json): JSON sah/tanpa kunci ganda, struktur alias/perintah benar, ID/sidik contoh sesuai bentuk dan tautan lokal tersedia. Placeholder CA sengaja belum dapat dipakai untuk TLS.
- `node --check` untuk naskah utama, bab gateway dan pembuat buku lulus. Manifest mencatat hash sumber tambahan serta contoh JSON.
- Pengukuran Chrome lulus: 80 bagian, tanpa lebar/tinggi berlebih, seluruh gambar termuat dan jangkar tersedia. PDF akhir dibuka/dihitung/dirender ulang, 80 halaman tidak kosong. Lembar kontak dan halaman tambahan diperiksa visual; [ringkasan penerimaan dokumen](evidence/verification.json) mencatat hasil dan hash.
- Tes router, Laravel domain, browser aplikasi, antrean dan PDF lain tidak diulang karena tidak diubah. Bukti perangkat LAB-004 serta penerimaan VS-021 dipakai kembali dan diberi tanggal yang benar.

## Bukti dan sumber <!-- Evidence -->

Acuan kode: `TunnelRegistry`, `TunnelProvisioning`, `TunnelRuntime`, `config/secure_tunnel.php`, `connector/internal/routerreader/reader.go` dan `scripts/gateway/probe.py`; hash dicatat pada pemeriksaan dokumen. Acuan parameter sesi adalah [dokumentasi Accel-PPP common](https://docs.accel-ppp.org/configuration/common.html), sesuai nilai yang benar-benar pernah diperbaiki pada lab. Pemeriksaan ini tidak menguji kapasitas daemon baru.

Sumber naskah dan keluaran terikat pada [manifest PDF](../../../output/pdf/installation-guide-manifest.json). [Gambar penerimaan](evidence/gateway-pages.png) merangkum halaman baru; gambar hanya bukti dokumen, bukan tangkapan layar tiga server yang sedang berjalan. Isi panduan berbahasa Indonesia sederhana; nama berkas keluaran tetap.

## Serah terima <!-- Handoff -->

Mulai dari [panduan gateway](../../../docs/network/GATEWAY_MANAGEMENT.md), lalu gunakan [indeks instalasi](../../../docs/installation/README.md) untuk halaman PDF. Jangan menerapkan nilai contoh sebagai konfigurasi aktif. Penyiapan server baru, perubahan kapasitas atau pemindahan peer belum dijalankan pada tugas ini.

Produk tetap 22/25, VS-021 COMPLETE/ACCEPTED_WITH_EXCEPTION, router LIMITED, Ubuntu 12.04 LAB_ONLY. Tiga gateway hidup, failover, kapasitas/pemulihan produksi dan sesi pelanggan fisik belum dibuktikan. VS-022 tetap DRAFT/PENDING; VS-023/024 belum selesai.

Laporan/check-report lulus sebelum commit lokal. Tidak ada otorisasi push pada tugas ini.
