# Bukti perbaikan gateway SSTP

Tanggal: 24 Desember 2026
Task-ID: TASK-NN-021

Komponen perbaikan gateway lulus; seluruh VS-021 tetap IN_PROGRESS. Folder ini tidak menimpa bukti SoftEther/profil lama pada folder lab dan router-lab.

| Berkas | Arti |
|---|---|
| `route-diagnosis.json` | Pembacaan awal yang mengonfirmasi rute publik sebelum perbaikan dan kesamaan rute lama. |
| `candidate-tls-forward-attempt.json` | Percobaan laptop gagal karena forwarding SSH dilarang. Bukan hasil penolakan CA oleh server. |
| `candidate-tls-native-initial.json` | TLS 1.2/1.3 dan nama salah diperiksa di VM; kasus CA keempat belum selesai karena pembatas laju. |
| `candidate-tls.json` | Empat kasus akhir lulus setelah hanya kasus CA diulang; pembatas laju dan forwarding SSH tidak diubah. |
| `build-runtime.json` | Versi/artefak gateway, sumber resmi, checksum, 392 berkas/27 tautan, izin berkas privat dan startup. |
| `repository-sources.json` | Hash sumber startup/probe pada agent/scripts/lab, sama dengan yang sudah dijalankan. |
| `switch-result.json` | Cadangan privat tersedia; layanan diganti dan API TCP terjangkau, saat itu belum pembacaan identitas. |
| `tunnel-gateway-after.json`, `router-after-switch.json` | Pembaca Linux berhasil serta 13 perbandingan router setelah pergantian. |
| `boot-verification.json` | Ringkasan hasil pembacaan langsung setelah boot: boot ID baru, startup, daemon, forwarding dan API. |
| `tunnel-gateway-reboot.json`, `router-after-reboot.json` | Pembaca Linux dan 13 perbandingan setelah boot; rute publik tetap tidak ada. |
| `gateway-isolation.json` | Satu tujuan API diizinkan dan tiga tujuan lain ditolak setelah boot. Bukan pengujian dua peer hidup. |
| `secret-boundary.json`, `local-secret-boundary.json` | Pemeriksaan nilai rahasia secara lokal tanpa mencetak atau mengirim dokumen ke VM. |
| `document-checks.json`, `manifest.json` | Pemeriksaan dokumen/hash dan manifest berkas. check-report masih menolak penutupan seluruh VS. |

Kredensial, kunci, konfigurasi mentah, nomor seri, binary dan log build rinci tetap privat. Tidak ada perubahan rekaman aplikasi; ULID pada uji pembaca hanya metadata fixture. [Laporan lengkap](../../GATEWAY_REVIEW_REPORT.md) menjelaskan batas, kegagalan awal serta pemulihan.
