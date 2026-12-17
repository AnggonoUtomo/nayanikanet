# Tugas berikutnya — Pemeriksaan pengguna setelah VS-008

VS-005–008 selesai sesuai otorisasi; lihat [REPORT VS-008](tasks/plans/TASK-NN-008/REPORT.md) dan [panduan pemeriksaan](tasks/plans/TASK-NN-008/REVIEW.md). Berhenti sampai pengguna selesai memeriksa kondisi nyata. Jangan membuka VS-009 atau push otomatis.

Perbaikan tampilan berdasarkan izin selesai pada [TASK-NN-UI-001](tasks/plans/TASK-NN-UI-001/REPORT.md). Muat ulang halaman untuk memakai aset terbaru. Menu/tindakan yang tidak diizinkan tidak ditampilkan; informasi baca tetap tersedia.

Buka http://nayanikabillingnet.test/login. Akun operator aktif berada pada `storage/app/private/through-vs008/AKUN_OPERATOR.txt`; akun pusat tetap pada berkas privat VS-001. Delapan akun, dua operator, enam keanggotaan aktif; skema 19, 40 izin terdaftar, satu peran Super System dengan seluruh izin dan nol keanggotaan pusat. Seluruh sesi dukungan pengujian sudah ditutup.

Lanjut hanya setelah instruksi berikutnya. Sumber nusacore tidak boleh diedit; bukti yang tidak terdampak tetap digunakan. Hasil tahap ini berupa commit lokal, belum di-push.
