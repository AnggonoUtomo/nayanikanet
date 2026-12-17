# Membaca status dokumentasi

Gunakan [STATUS](../../STATUS.md), [indeks tugas](../../TASK_INDEX.md) dan [tugas berikutnya](../../NEXT_TASK.md) untuk keadaan proyek terkini. Bagian riwayat mencatat keadaan pada waktu penulisan; instruksi yang lebih baru mengatasi penundaan lama.

## Template adalah format kosong

Nama berkas yang mengandung TEMPLATE serta berkas pada agent/templates adalah contoh untuk tugas baru. APPROVAL diawali PENDING, PLAN/perubahan cakupan diawali DRAFT dan REPORT diawali BLOCKED atau DRAFT. Nilai tersebut mencegah contoh dianggap sebagai persetujuan atau hasil berhasil. Jangan menggantinya menjadi APPROVED/PASS hanya karena proyek telah maju.

## Status tugas berada pada berkas tugas

Pada tasks/plans/TASK-NN-... baca APPROVAL untuk persetujuan eksplisit dan REPORT untuk hasil pekerjaan. PLAN boleh tetap bertuliskan DRAFT setelah disetujui karena bita rencana dibekukan dan diikat oleh SHA-256, yaitu sidik digital isi berkas. Mengubah satu karakter pun akan memutus kecocokan hash persetujuan. Penanda DRAFT pada rencana beku bukan status pekerjaan aktif.

Jangan menyunting PLAN beku atau mengarang ulang persetujuan. Catat penyesuaian yang sah secara terpisah, disertai dasar keputusan. check-plan memeriksa persetujuan/hash dan check-report memeriksa struktur laporan; keduanya tidak membuktikan sendiri kebenaran hasil aplikasi.

## Riwayat dan keadaan terkini

Laporan awal dapat mencatat persetujuan visual PENDING yang kemudian ditutup tugas peninjauan. Pertahankan fakta awal dengan catatan penghubung ke persetujuan akhir. Spesifikasi VS yang sudah selesai harus mengikuti laporan penerimaan pada status dan daftar penerimaannya.

Sesudah push yang diotorisasi, perbarui ringkasan berikutnya berdasarkan commit lokal/remote yang benar-benar diverifikasi. Catatan sebelum pengiriman tetap menjadi riwayat, bukan perintah untuk mengirim ulang.

## Status data bisnis

PENDING pada layanan, DRAFT pada tagihan/operator dan status teknis lain pada kontrak merupakan nilai data aplikasi. Nilai itu tidak menunjukkan dokumen belum disetujui. VS berikut yang belum dimulai tetap NOT_STARTED sampai ada pelaksanaan yang diotorisasi dan bukti penyelesaiannya.
