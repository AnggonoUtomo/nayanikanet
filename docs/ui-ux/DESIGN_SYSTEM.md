# Sistem Desain

Warisi kerangka antarmuka dan 15 komponen NusaCore. Pertahankan 11 tema aksen: `default`, `clean-default`, `grey`, `stone`, `forest`, `ruby`, `quartz`, `aurora`, `cooper`, `safron`, `plum`.

Pola wajib:

- `NusaDataTable` dengan paginasi, pengurutan, penyaringan, dan pencarian di sisi server.
- Jumlah minimum karakter pencarian, jeda pengiriman permintaan, dan jumlah baris per halaman berasal dari Pengaturan Global bertipe.
- `NusaPageHeader`, `NusaStatusBadge`, `NusaEmptyState`, `NusaConfirmDialog`, `NusaFormField`.
- Palet perintah `Ctrl/Cmd+K`, disaring berdasarkan izin akses.
- Sonner untuk hasil berhasil/gagal yang terkonfirmasi; bedakan keadaan dalam antrean, tertunda, dan terverifikasi.
- Panduan pengguna mengambang sesuai halaman.
- Tampilan komputer/perangkat seluler, papan ketik, fokus, perlindungan perubahan formulir yang belum disimpan, serta tema gelap/terang yang mudah dibaca.
- Ikon berwarna dapat menunjukkan kategori; makna warna status tetap konsisten.

## Tautan dan tombol berizin

Gunakan `NusaPermissionLink` untuk tautan ke halaman berizin. Properti `permission` wajib berisi izin halaman tujuan dari `auth.permissions`, yaitu keputusan efektif Gate/Policy untuk akun dan konteks operator aktif. Tambahkan `allOf` bila tautan tindakan juga memerlukan izin tindakan lain. Contoh: tautan Catat pembayaran memerlukan `tenant.invoices.view` dan `tenant.payments.create`.

Sidebar dan palet memakai hasil `UiAuthorization` yang sama dengan komponen tindakan. Bagi akun biasa, izin tenant memerlukan konteks operator sah serta keputusan Policy aktual; izin platform juga mengikuti Policy, sehingga izin tersimpan saja tidak dapat menampilkan tautan yang ditolak halaman. Jangan membangun menu dari izin tersimpan atau Gate umum saja.

Pengecualian terbaru yang disetujui: **Super System/developer** mendapat seluruh izin terdaftar dan semua menu modul aktif di luar impersonasi. Halaman tenant meminta pilihan operator aktif bila belum ada konteks, lalu kembali ke halaman tujuan. Akun ini tidak memerlukan membership tambahan. Super Admin tetap mengikuti aturan lama; selama impersonasi gunakan hak akun efektif. Lihat [laporan akses penuh](../../tasks/plans/TASK-NN-UI-006/REPORT.md); [perbaikan sebelumnya](../../tasks/plans/TASK-NN-UI-005/REPORT.md) dipertahankan sebagai riwayat.

Tanpa izin, komponen tidak menghasilkan elemen tautan/tombol, alamat tujuan atau titik fokus. Tautan tindakan hilang sepenuhnya. Untuk nomor/nama data yang tetap boleh dibaca, gunakan `fallback` berisi teks biasa. Jangan memberikan tautan atau tombol sebagai pengganti. `NusaPermissionGuard` tetap digunakan untuk tombol dan kumpulan tindakan; jangan hanya menonaktifkan kontrol karena kekurangan izin.

Penerusan properti Inertia dan `ref` tetap tersedia. Pembatasan pada komponen ini tidak menggantikan Policy/Gate di server. Tautan pribadi seperti profil, notifikasi dan keluar mengikuti kewenangan akun masing-masing; tidak memerlukan peran tenant tambahan. Lihat [laporan perbaikan](../../tasks/plans/TASK-NN-UI-003/REPORT.md).

Referensi visual `react.tailwind-admin.com` hanya sebagai inspirasi, bukan sumber kode/aset.

## Format rupiah dan tanggal

Gunakan fungsi pada `resources/js/Support/DisplayFormat.ts` untuk teks yang dibaca pengguna:

- `formatRupiah(150000)` menjadi **Rp150.000**, tanpa pecahan atau pembulatan diam-diam. Nilai kosong, pecahan atau angka tidak aman ditampilkan sebagai tanda pisah.
- `formatDate('2026-12-21')` menjadi **21 Desember 2026**. Tanggal kalender tidak digeser mengikuti zona komputer.
- `formatMonth('2026-12')` menjadi **Desember 2026** untuk periode penagihan.
- `formatDateTime(...)` memakai tanggal/jam Indonesia dan menyebut WIB, WITA atau WIT. Zona baku sistem adalah Asia/Jakarta; teruskan zona operator jika tersedia. Stempel waktu sumber tanpa offset mengikuti UTC, sesuai zona aplikasi.

Gunakan `NusaRupiahInput` pada isian nominal. Tampilan memakai pemisah ribuan, sedangkan `onValueChange` memberikan digit rupiah bulat bagi formulir. Pecahan/huruf tetap terlihat dengan pesan kesalahan dan tidak dikirim sebagai nominal yang telah diubah maknanya. Batas 12 digit mengikuti aturan domain; pemeriksaan sisa pembayaran tetap berlaku. Posisi kursor, label, galat dan papan ketik numerik dipertahankan.

Nilai `date`, `month`, atribut `dateTime`, penyimpanan dan kontrak API tetap memakai format teknis; berikan petunjuk tanggal Indonesia pada formulir. Ekspor CSV tetap cocok untuk pengolahan data. Kuitansi Web/cetak dan HTML unduhan memakai nama bulan Indonesia. Lihat [laporan format](../../tasks/plans/TASK-NN-UI-004/REPORT.md).
