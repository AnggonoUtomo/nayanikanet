# Alur Kerja Pengembangan

PLAN → APPROVAL → check-plan → satu VS → implementasi → pengujian terarah → penerimaan → REPORT → check-report → perbarui STATUS/NEXT_TASK/TASK_INDEX/SESSION_HANDOFF → commit → push yang diotorisasi.

Syarat siap dikerjakan:

- dependensi selesai;
- BR/CT/ADR/VS dan ruang kerja teridentifikasi;
- repositori, commit dasar, dan lingkungan diketahui;
- izin akses, data, pemulihan perubahan, dan risiko dipahami;
- bukti pengujian dan penerimaan ditentukan;
- persetujuan eksplisit tercatat.

Kriteria penyelesaian:

- sisi server dan UI selesai sesuai kebutuhan;
- Policy, audit, dan isolasi tenant;
- migrasi, batasan data, pembuat data uji, dan pengisi data;
- panduan pengguna dan tangkapan layar aktual setelah implementasi;
- pengujian terarah untuk keberhasilan, penolakan, dan proses bersamaan;
- REPORT dan catatan serah terima;
- tidak ada perluasan cakupan atau kebocoran data rahasia yang belum diselesaikan.
