# Matriks Akses API

Web Inertia memanggil Action/Query langsung; tidak memanggil REST API aplikasi itu sendiri.

| Bagian | Akses | Catatan |
|---|---|---|
| Profil, token, dan pembacaan inti NusaCore | Diwarisi hanya setelah pemeriksaan kompatibilitas | Wajib tetap dilindungi Policy/ability dan aman antar-tenant |
| Administrasi operator oleh platform | Mengutamakan Web | REST dinonaktifkan kecuali ditambahkan secara eksplisit melalui ADR/kontrak |
| Pelanggan, penagihan, dan jaringan tenant | MVP mengutamakan Web | Tidak menyediakan REST CRUD umum secara bawaan |
| Pembacaan pelanggan akhir melalui Android | REST `/api/customer/v1`, VS-025 | Pengecualian TASK-NN-API-001 disetujui: autentikasi/token pelanggan terpisah, profil/langganan/tagihan/pembayaran sendiri; bukan CRUD staf atau pembayaran baru |
| Protokol pemasangan, sinyal berkala, dan tugas connector | API connector berversi | Kredensial/protokol terpisah, bukan token Sanctum pengguna |
| Endpoint publik pemeriksaan kondisi | Hanya informasi minimum | Tidak memuat rincian internal atau data rahasia |
| Dukungan/penyamaran pengguna | Hanya Web | Tidak ada penyamaran pengguna melalui API |
| Pencadangan/pemulihan | Hanya Web/internal | Pemulihan penuh hanya oleh Super System |

Endpoint yang tidak tercatat dalam matriks ini dilarang dibuat. OpenAPI connector tetap terpisah dari kontrak API pelanggan VS-025.
