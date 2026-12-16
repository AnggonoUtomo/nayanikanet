# PLAN — Peninjauan dan persetujuan rancangan NusaNet

Status: DRAFT
Task-ID: TASK-NN-003
VS: VS-003
Base-Commit: 4dc8ccab6619f8248fd5b48b1cd03933cdd1317b
Tanggal: 16 Desember 2026
Label: NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Menetapkan keputusan pengguna atas rancangan tampilan dan navigasi seluruh aplikasi yang sudah tersedia: 29 ruang kerja, 18 operator dan 11 pusat, dengan enam peran. [Paket tinjauan](REVIEW.md) menjelaskan objek yang disetujui serta cara memeriksanya. [Snapshot rancangan](DESIGN_SNAPSHOT.json), yaitu daftar hash berkas statis, mengikat keputusan ke versi yang benar-benar ditampilkan.

Pesan pengguna "ok, lanjut ke VS-003" mengotorisasi persiapan peninjauan. Pesan itu belum menyatakan hasil rancangan disetujui. Pelaksanaan penutupan rencana ini dan keputusan visual dicatat pada [APPROVAL](APPROVAL.md) setelah pengguna meninjau paket konkret. Satu jawaban eksplisit dapat menyetujui rencana penutupan dan rancangan sekaligus; tidak perlu meminta persetujuan visual yang sama dua kali.

Referensi: [VS-003](../../../docs/blueprint/vertical-slices/specifications/VS-003.md), ADR-007/022, bagian 17/19 cetak biru, [peta 29 ruang kerja](../../../docs/ui-ux/mockups/INDEX.md), serta [REPORT mockup](../TASK-NN-MOCKUP-001/REPORT.md). Tidak ada kontrak domain baru pada VS ini.

Di luar cakupan: kode Laravel/domain, migrasi/operator/keanggotaan, perubahan API/Policy, koneksi atau penulisan router, data pelanggan nyata, dependensi, deployment, perancangan ulang fondasi dan push. Revisi tampilan yang diminta pengguna dicatat dengan cakupan konkret; perubahan makna produk memerlukan permintaan perubahan sesuai cetak biru.

## Dependensi dan kondisi repositori <!-- Dependencies -->

- VS-001 dan VS-002 selesai lokal. [REPORT TASK-NN-002](../TASK-NN-002/REPORT.md) lulus pemeriksaan. Commit `4dc8cca` sudah di-push; cabang `main` dan `origin/main` sama sebelum persiapan ini.
- Mockup dari commit `bb8b733` sudah menyediakan 29 ruang kerja dan laporan teknis. Enam berkas statis di `public/mockups/nusanet` tetap sama; tidak dibuat ulang hanya untuk peninjauan.
- Hash gabungan berkas statis: `78f8574dd5610a86978a353571dda9b0fb3e2746a46504e0df1782f2b668798c`. Persetujuan atas hash ini tidak menyatakan kode domain sudah diimplementasikan.
- Sumber NusaCore `C:\laragon\www\nusacore` tidak boleh diubah. Semua persiapan berada di workspace tujuan dan dokumentasi tugas ini.

## Rencana perubahan <!-- Planned Changes -->

1. **Siapkan paket konkret.** Tautkan peta, enam gambar, peran, alur utama, batas simulasi dan snapshot artefak. Pastikan halaman lokal serta peta 29 ruang kerja dapat dibuka. Persiapan dokumentasi ini tidak mengubah rancangan/aplikasi.
2. **Terima keputusan pengguna.** Pengguna menyetujui rencana dan rancangan, atau menyampaikan perubahan per halaman. Persetujuan pembuatan mockup lama tidak dipakai sebagai persetujuan visual. Jika ada keberatan yang belum selesai, status visual tetap PENDING.
3. **Tutup hanya setelah persetujuan.** Catat kutipan pengguna, hash PLAN dan hash rancangan di APPROVAL; jalankan `python agent/scripts/check-plan tasks/plans/TASK-NN-003`. Pastikan artefak tetap sama. Catat keputusan visual pada peta/VS-003, tulis REPORT, jalankan `check-report`, perbarui status/serah terima/manifest lalu commit lokal. Tidak memulai VS-004 otomatis.

Berkas yang disiapkan/ditutup: `tasks/plans/TASK-NN-003/{PLAN,APPROVAL,REVIEW}.md`, `DESIGN_SNAPSHOT.json`, bukti persiapan, peta mockup, spesifikasi VS-003, status/indeks/serah terima/manifest. Tidak mengubah PLAN/APPROVAL/REPORT historis mockup atau VS-002.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

- Peta runtime memuat 29 ruang kerja dan enam peran; hasil statis cocok dengan snapshot. Browser dapat membuka mockup tanpa error/warning atau permintaan fetch/XHR pada pemeriksaan persiapan.
- Gunakan ulang bukti mockup yang berkas hasilnya tetap sama: 58 pemeriksaan desktop/320 px, sepuluh tablet, 22 kombinasi tema, keyboard/peran dan alur pembayaran/jaringan. Itu bukti eksekusi sebelumnya, bukan hasil pengujian baru. Jika ada revisi visual, jalankan ulang hanya pemeriksaan yang terdampak.
- Pengguna menilai tujuh butir dalam REVIEW: navigasi/peran, pemisahan pusat/operator, kepadatan halaman, alur pelanggan/penagihan, keamanan/status jaringan, keadaan alternatif, serta responsivitas/tema/keyboard/panduan. Daftar tidak dicentang sendiri oleh agen.
- Visual hanya APPROVED setelah keputusan eksplisit pengguna atas paket ini. REPORT tidak diberi PASS dan VS-003 tidak COMPLETE selama keputusan belum ada.
- Validasi dokumen/tautan, hash PLAN/rancangan dan manifest sebelum commit. Tidak menjalankan suite PHP, build, migrasi, seed atau pengujian router untuk perubahan dokumentasi ini.

## Risiko dan pemulihan perubahan <!-- Risks -->

| Risiko | Pengendalian |
|---|---|
| Pesan lanjut dianggap persetujuan hasil visual | APPROVAL memisahkan keputusan rencana dan visual; simpan kutipan eksplisit serta dua hash. |
| Rancangan berubah sesudah pengguna meninjau | Ikat keputusan ke snapshot; jika hash berubah, periksa revisi yang terdampak sebelum mencatat persetujuan. |
| Pratinjau dianggap transaksi/pengamanan produksi | Jelaskan simulasi memori, data contoh dan kewajiban Policy/isolasi/server pada VS domain. |
| Tautan pusat dibuka memakai peran operator | Peta di dalam mockup memilih peran yang sesuai; panduan menjelaskan penggantian peran. |
| Tugas melebar menjadi implementasi domain | Tidak ada migrasi/kode server/router pada VS-003; VS-004 memerlukan rencana tersendiri. |

Pemulihan hanya menyentuh dokumentasi/revisi mockup yang disepakati; tidak ada data atau skema yang perlu dipulihkan. Jangan menghapus artefak historis atau memakai reset paksa. Push tetap memerlukan otorisasi.
