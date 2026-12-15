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

Referensi visual `react.tailwind-admin.com` hanya sebagai inspirasi, bukan sumber kode/aset.
