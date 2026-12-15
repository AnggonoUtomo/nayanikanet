# Daftar Risiko

| ID | Risiko | Dampak | Mitigasi / Pemeriksaan |
|---|---|---|---|
| R-001 | Commit dasar/pengujian NusaCore tidak lengkap | Regresi fondasi tidak dapat dibuktikan | VS-001 wajib sebelum domain |
| R-002 | Kebocoran data lintas tenant | Kritis | Konteks operator, Policy, batasan data, pengujian penolakan akses |
| R-003 | Kebocoran token/kredensial connector | Kritis | Hash/enkripsi, token sekali pakai, pencabutan akses, penyamaran data rahasia |
| R-004 | Tugas connector ganda/kedaluwarsa | Dampak jaringan yang salah | TTL peminjaman, pencegahan efek ganda, pembacaan ulang hasil, revisi terbaru |
| R-005 | Salah target PPP | Pelanggan lain terputus | Pemetaan MANAGED yang tepat, router+username, tindakan per pelanggan |
| R-006 | Perbedaan RouterOS | Penguraian/penulisan gagal | Matriks versi yang tepat, data uji, laboratorium/uji coba |
| R-007 | Isolasi tenant pada tunnel gagal | Akses lintas tenant | Pemisahan gerbang, pengujian firewall, tanpa rute LAN |
| R-008 | Direct API terbuka | Router disusupi | API-SSL, verifikasi sertifikat, daftar sumber yang diizinkan, hak minimum |
| R-009 | Tagihan/pembayaran ganda | Integritas keuangan terganggu | Kewajiban/kunci pencegah efek ganda yang unik, transaksi, pengujian proses bersamaan |
| R-010 | Pemulihan penuh menghidupkan keadaan proses usang | Perintah jaringan salah | NEEDS_REVALIDATION setelah pemulihan, tahan penulisan jaringan |
| R-011 | Perluasan cakupan dari v1.0 | MVP terlambat/kompleks | Daftar di luar cakupan, CR wajib, status penanganan dokumen lama |
| R-012 | Komputer connector tidak selalu menyala | Tugas tertunda | Kondisi terlihat, PENDING_CONNECTION, pengujian pemulihan |
