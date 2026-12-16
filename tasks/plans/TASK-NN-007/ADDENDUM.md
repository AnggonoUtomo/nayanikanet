# Tambahan rencana — Versi perubahan yang tidak berulang

Status: APPROVED
Task-ID: TASK-NN-007
VS: VS-007
Approver: Pengguna melalui otorisasi pelaksanaan sampai VS-008

Temuan pengujian: cap waktu model baru dan hasil baca DB dapat berbeda presisi; perubahan berulang dalam detik yang sama juga dapat menghasilkan versi lama yang sama. Perbaikan integritas ini diperlukan agar alur keanggotaan dapat dipakai sesuai spesifikasi, termasuk siklus hidup yang bergantung pada operator.

PLAN asli/hash tetap utuh. Pengecualian terhadap perkiraan tanpa migrasi pada rencana awal: tambahkan satu migrasi aditif 19 untuk penghitung revision pada operators dan operator_memberships. Penghitung bertambah saat model diperbarui di bawah kunci operator; versi memakai penghitung serta status/peran, bukan presisi cap waktu. Tidak menghapus/mengubah data lama. Skema menjadi 19. Uji pada DB khusus, cadangkan DB aplikasi sebelum penerapan, pertahankan akun/operator/pengaturan. Uji versi lama setelah perubahan bolak-balik dalam detik sama.

Dasar otorisasi tetap pesan pengguna: "ok, sementara ini kamu lanjut saja. sampai vs-008 baru saya cek kondisi realnya". Ini perbaikan dalam cakupan integritas alur VS-007/ketergantungannya, bukan perubahan cetak biru. Tidak mencakup push atau destruksi data.
