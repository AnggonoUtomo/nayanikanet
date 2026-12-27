# Permintaan perubahan - mendahulukan persiapan mandiri VS-024

Status: SUPERSEDED_BY_USER
Task-ID: TASK-NN-024
VS: VS-024
Label: NUSANET-DOMAIN
Tanggal: 26 Desember 2026

## Permintaan dan dasar

Pengguna meminta "commit/push dan jalankan VS-024 bro." Kemajuan VS-022 telah dikirim melalui commit 4ada7e7. Spesifikasi VS-024 bergantung pada seluruh VS-001 sampai VS-023, sementara penerimaan endpoint publik VS-022 belum selesai dan VS-023 belum dimulai. AGENTS.md dan ADR-022 melarang membuka implementasi bagian berikutnya sebelum penerimaan sebelumnya selesai tanpa keputusan eksplisit yang sesuai.

## Perubahan terbatas yang diajukan

Mendahulukan bagian mandiri VS-024 setelah PLAN konkret disetujui: laporan/ekspor, kondisi berlapis, pengamanan setelah pemulihan dan pengujian pada data/penyimpanan terisolasi. Persetujuan PLAN juga mencakup pengecualian urutan ini. Setelah disetujui, tambahkan pengecualian yang merujuk dokumen ini pada AGENTS.md sebelum implementasi.

Tidak mengubah cakupan produk, kontrak penulisan perangkat, kriteria penerimaan akhir atau status dependensi. VS-022 tetap IN_PROGRESS/NOT_VERIFIED untuk endpoint publik; VS-023 NOT_STARTED. Tidak menyatakan keduanya ditunda oleh pengguna atau diterima. Uji yang memerlukan hasil keduanya tetap menunggu.

## Batas penerimaan

VS-024 tidak ditutup dan keputusan produksi tetap TUNDA sampai dependensi, bukti pemulihan/isolasi, alur jaringan manual dan uji coba operator terpenuhi. Tidak ada tanda tangan atau hasil uji yang dibuat atas nama pemilik. Router LIMITED dan Ubuntu LAB_ONLY tetap berlaku.

## Persetujuan

Masih menunggu persetujuan eksplisit atas PLAN dan perubahan urutan terbatas ini. Instruksi untuk memulai pekerjaan sudah dicatat; rincian rencana baru sekarang tersedia untuk ditinjau. Jangan mengubah status dokumen ini menjadi APPROVED sebelum persetujuan diterima.

## Arahan pengganti

26 Desember 2026: pengguna meminta penerimaan VS-022 dan pekerjaan VS-023 diselesaikan lebih dahulu. Usulan pengecualian urutan ini tidak dilanjutkan. Rencana VS-024 disimpan sebagai rancangan untuk setelah dependensi diterima; bukan persetujuan implementasi.

27 Desember 2026: VS-022/023 telah diterima dengan pengecualian yang tercatat pada tugas masing-masing dan dikirim melalui commit 8300bcf. Pengguna kembali meminta VS-024. PLAN diperbarui agar mengikuti urutan biasa; permintaan perubahan urutan ini tetap SUPERSEDED_BY_USER dan tidak perlu disetujui atau diaktifkan kembali. Persetujuan implementasi mengacu pada hash PLAN terbaru di APPROVAL.md.
