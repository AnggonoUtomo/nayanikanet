# Matriks Konsistensi

| Fakta | Sumber Kebenaran | Turunan / Pengamat |
|---|---|---|
| Identitas pengguna | users NusaCore | keanggotaan, audit |
| Akses tenant | operator_memberships | navigasi/model baca |
| Pelanggan/layanan | DOM-003 | tampilan penagihan/jaringan |
| Tagihan/sisa tagihan | DOM-004 | dasbor/tampilan kelayakan pemulihan |
| Pembayaran terkonfirmasi | DOM-004 | laporan; tidak pernah RouterOS |
| Siklus hidup koneksi | DOM-005 | kondisi connector/router |
| Koneksi/versi connector | DOM-006 sinyal berkala | dasbor platform/tenant |
| Pemetaan PPP yang dikelola | DOM-007 network_accounts | kelayakan tugas jaringan |
| Keadaan router yang diamati | DOM-007 pengamatan | kemutakhiran data/perbedaan keadaan pada UI |
| Tindakan jaringan yang diinginkan | DOM-007 network_jobs | adapter connector/tunnel/koneksi langsung |
| Dasbor/laporan | DOM-008 model baca | tidak pernah menulis ke tabel sumber |
