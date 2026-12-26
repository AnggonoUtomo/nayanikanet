# Pemetaan kebutuhan VS-023

Status: ASSESSED_PLAN_PENDING
Task-ID: TASK-NN-023
VS: VS-023
Label: NUSANET-DOMAIN
Tanggal: 26 Desember 2026
Commit-Dasar: d7cb47f

| Kebutuhan | Dasar kode aktual | Penyesuaian |
|---|---|---|
| Target yang dikelola | ManageNetworkAccounts, NetworkAccount, NetworkAccountEvidence; status/revisi/managed_fields serta fingerprint dan bukti segar tersedia | Keputusan/tugas tulis belum ada. Pisahkan identitas tetap dari disabled yang sengaja diubah agar siklus henti/pulih tidak merusak kepemilikan pemetaan. |
| Keputusan andal | RouterJobProtocol, RouterReadJob dan ConnectorRequests menyediakan pola idempotensi, lease, revisi dan hasil lama | Operasi baca tidak boleh diubah menjadi tugas tulis terselubung. Tambah keputusan/tugas/percobaan jaringan yang terikat akun serta jalur rekonsiliasi baca saja. |
| Tiga transport | RouterAccessGateway, RouterTransport, RunServerRead, DirectRuntime/TunnelRuntime dan reader Go | Semua saat ini hanya membaca. Perlu pelaksana tulis terpisah tanpa melonggarkan akun/gerbang pembaca. |
| Connector | Paket 0.4.1, identitas/tanda tangan, penyimpanan lokal, heartbeat dan daftar tugas baca/diagnostik | Perlu negosiasi kemampuan/versi tulis, endpoint tugas terbatas dan catatan lokal tahan crash. Gerbang versi pembacaan yang terkait harus diperiksa serentak. |
| Penagihan | BillingEligibility menyajikan CLEAR/HAS_BALANCE/CHECK/NO_INVOICE; pembayaran tetap terpisah | Perlu kontrak perubahan untuk evaluasi ulang keputusan jaringan yang sedang berjalan. Tidak memulihkan otomatis atau membatalkan uang. |
| Penghentian darurat | Pengaturan global dan Policy platform tersedia | Belum ditemukan gerbang penghentian darurat domain jaringan; tambah tindakan berizin/audit dan cek saat meminta serta sebelum menulis. |
| Tampilan | Akun PPPoE, layanan/pelanggan/tagihan serta rancangan WS-T15 tersedia | Halaman tugas jaringan, popup henti/pulih, hasil sebelum/sesudah dan pemulihan ambigu belum tersedia. |
| Bukti perangkat | Dua CHR LAB-004 hidup, satu akun/sesi per router; adapter baca ROS6/7 lulus VS-022 | Akun tulis dan uji penonaktifan secret/pengakhiran sesi belum ada. Persetujuan PLAN harus mencakup target dan operasi tulis secara jelas. |

Pemeriksaan ini berdasarkan sumber, bukan implementasi VS-023. Endpoint publik tetap DEFERRED_BY_USER/NOT_VERIFIED, router LIMITED dan Ubuntu LAB_ONLY. VS-022 diterima dengan pengecualian yang sah; bukan pernyataan seluruh mode siap produksi.
