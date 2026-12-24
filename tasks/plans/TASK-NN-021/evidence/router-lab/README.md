# Bukti penerapan router SSTP lab

Tanggal: 24 Desember 2026
Task-ID: TASK-NN-021

**RouterOS 7.25.3: pembacaan API-SSL serta profil khusus dengan pemicu otomatis lulus.** Sesudah uji manual lama, pengguna menyetujui profil tambahan; satu putus/sambung baru berhasil tanpa ping manual. Profil lama dan akun pelanggan tetap sama. VS-021 belum selesai.

| Berkas | Makna |
|---|---|
| `preflight.json` | Kondisi awal hanya-baca sebelum perubahan, bukan keadaan terkini. |
| `host-firewall-verified.json`, `router-forward.json` | Aturan Windows dan penerusan VirtualBox yang sudah diterapkan serta dibaca ulang. |
| `router-files-prepared.json`, `router-syntax-pass.png` | Hash skrip privat dan hasil dry-run salinan tanpa rahasia pada router aktual. |
| `backup-verified.json` | Dua cadangan baru sudah diunduh, ukuran serta SHA-256 dicatat. Bukan bukti pemulihan cadangan. |
| `tunnel-first.json` | Identitas nyata dari pembaca Linux melalui SSTP/API-SSL, sesudah paket awal manual. |
| `tunnel-disconnected.json` | UNREACHABLE ketika hanya SSTP lab diputus; tidak menyimpulkan pelanggan terputus. |
| `tunnel-reconnect.json` | PPP_DISCOVER sesudah satu sambung ulang dan paket awal manual; akun/sesi PPPoE tetap nol. |
| `gateway-session-first.json`, `gateway-session-reconnect.json` | Sesi SSTP RouterOS nyata, IP dan DHCP; keluaran autentikasi admin gateway disamarkan. |
| `gateway-isolation.json` | API yang diizinkan berhasil, port/alamat lain dan LAN langsung ditolak; forwarding gateway mati. Bukan uji dua peer hidup. |
| `api-tls-negative.json` | API melalui tunnel menolak nama sertifikat salah dan CA tidak dipercaya sebelum autentikasi, tanpa kredensial asli. |
| `router-readback.json` | Bukti historis 25 syarat pada tahap manual sebelum profil khusus ditambahkan. |
| `router-connected-manual.png` | Status connected/IP tunnel setelah sambung ulang. Ping timeout di atasnya adalah penolakan gateway yang disengaja. |
| `profile-backup-verified.json`, `profile-preparation.json`, `profile-syntax-pass.png` | Cadangan kondisi terbaru diunduh/hash dicatat, metadata skrip dan dry-run sebelum profil dibuat. |
| `profile-created.json` | Isi profil baru diperiksa sebelum diikat; dua profil lama tetap sama. |
| `profile-auto-reconnect.json`, `profile-auto-icmp.json` | 23 pemeriksaan otomatis lulus, satu paket awal terlihat tanpa payload, satu siklus tambahan tanpa ping manual. |
| `tunnel-final.json`, `gateway-session-final.json`, `gateway-session-auto-reconnect.json` | Pembaca Linux berhasil setelah uji otomatis dan sesi gateway sebelum/sesudah berbeda. |
| `profile-connected.png` | Status SSTP tersambung setelah profil khusus dan pengujian otomatis. |
| `progress.json` | Posisi terkini dan pekerjaan yang masih tertunda. |
| `secret-boundary.json`, `local-secret-boundary.json` | Pemeriksaan nilai rahasia tanpa mengeluarkan nilainya. |
| `document-checks.json`, `manifest.json` | Pemeriksaan dokumen, hash sumber tetap, serta hash bukti. check-report tetap menolak penutupan VS yang belum selesai. |

RSC berkredensial, kata sandi cadangan/peer/API, private key, nomor seri dan konfigurasi mentah hanya disimpan privat. Metadata ULID dalam uji proses adalah fixture lab, bukan perubahan rekaman aplikasi. [Laporan rinci](../../ROUTER_LAB_REPORT.md).
