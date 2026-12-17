# Penyesuaian aturan paket yang dipakai

Task-ID: TASK-NN-010
VS: VS-010
Date: 2026-12-17

Pembacaan rinci mockup yang sudah disetujui melalui VS-003 menemukan aturan pada mockups/nusanet/tenant-customers.tsx: langganan yang sedang memakai paket tetap tercatat ketika paket dinonaktifkan; paket nonaktif tidak ditawarkan untuk langganan baru. Ini memperjelas CT-017 tanpa mengubah cetak biru.

Dengan mengikuti persetujuan rancangan yang sudah ada dan instruksi pengguna melanjutkan VS-010, ketentuan pada PLAN butir 2 tentang penolakan penonaktifan diganti: **penonaktifan diizinkan, tidak mengubah langganan lama, dan pemilihan paket nonaktif untuk layanan baru ditolak**. Pemakaian paket tetap ditampilkan. Pengujian dan panduan mengikuti aturan ini. PLAN asli dan hash persetujuannya dipertahankan untuk riwayat.

Belum ada migrasi aplikasi atau data layanan nyata saat penyesuaian ini dicatat. Tidak ada perluasan ke VS-011. Bukti awal yang menguji penolakan penonaktifan adalah bukti pendekatan awal; digantikan pengujian akhir sesuai mockup.
