# Rencana — Panduan siklus kerja lengkap dan PDF bergambar

Status: DRAFT
Task-ID: TASK-NN-DOC-002
VS: VS-003
Base-Commit: 21105e2
Label: NUSACORE-DELTA; NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Penuhi instruksi pengguna untuk panduan rinci dari awal sampai akhir, secara umum dan menurut peran, dalam Bahasa Indonesia sederhana, disertai screenshot. Panduan tersedia pada sheet bantuan yang sudah ada, halaman penuh dalam aplikasi, serta satu PDF lengkap dan enam PDF peran. Ini penyempurnaan panduan VS-003, bukan pembukaan VS domain baru.

## Dependensi <!-- Dependencies -->

Acuan perilaku aktual pada 19 bagian fitur yang selesai, batas VS-019 dan API VS-025, keputusan akses penuh Super System UI-006, Policy/peran, panduan modul dan WorkspaceGuides. Gunakan komponen, tema dan autentikasi staf yang sudah tersedia. Git awal bersih; empat commit UI terakhir sudah dipush sampai 21105e2. Tidak mengulang pengujian domain yang sumbernya tidak berubah.

## Perubahan terencana <!-- Planned Changes -->

1. Susun satu sumber isi terstruktur untuk panduan umum, matriks peran dan enam jalur tugas. Tiap tahap menjelaskan pelaksana, syarat, letak menu, langkah, hasil, pemeriksaan dan penanganan kendala. Cakup masuk/aktivasi, penyiapan pusat/operator/staf, paket/pelanggan/lokasi/langganan, tagihan/pembayaran/kuitansi/laporan, koneksi/connector/router baca, akses Android, penangguhan/pengakhiran/arsip/penutupan, pemeliharaan, contoh angka, istilah dan pemecahan masalah.
2. Ambil screenshot aplikasi dengan akun/data contoh yang sudah ada. Nomori gambar dan beri keterangan peran serta penjelasan. Jangan menyimpan transaksi, mengubah peran, menampilkan rahasia atau menghubungi router. Batas fitur yang belum diterima/tersedia dijelaskan tanpa langkah tombol rekaan.
3. Tambahkan halaman Panduan pengguna pada area akun, navigasi/palet dan tautan dari sheet bantuan menuju bab terkait. Sediakan daftar isi, pencarian dan pilihan bacaan menurut peran, serta unduhan PDF. Bacaan peran tidak mengubah hak akun. Tautan tindakan aplikasi tetap mengikuti izin; dokumen tidak berisi data tenant dinamis atau kredensial. Endpoint panduan/unduhan memerlukan identitas staf aktif yang sah dan hanya melayani nama publikasi tetap.
4. Buat naskah Markdown dan tujuh PDF dari sumber yang sama, memakai screenshot lokal, daftar isi, nomor halaman, istilah Indonesia dan alur status. Gunakan Chromium dan renderer PDF Windows yang sudah tersedia bila pustaka PDF khusus tidak tersedia; tidak menambah dependensi. Simpan PDF final pada output/pdf/user-guide dan sediakan skrip pembuatan/pemeriksaan yang dapat dipakai ulang.
5. Perbarui panduan modul yang bertentangan dengan perilaku terbaru, indeks, REPORT, status/serah terima dan manifest. Commit lokal setelah gerbang lulus; tidak ada push baru.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes terarah untuk autentikasi staf/penolakan akun pelanggan, akses baca mandiri, pilihan peran, unduhan PDF/penolakan nama berkas di luar daftar, isi panduan dan integrasi tautan sheet. Periksa isi/matriks terhadap Policy, seluruh gambar/tautan/ID bab dan konsistensi keluaran. TypeScript/build klien/SSR/Pint serta browser desktop/320 px: buka dari sidebar/sheet, pilih peran, cari, navigasi bab dan unduh. PDF harus dapat dibuka, semua halaman tidak kosong, gambar/teks tidak terpotong; render dan tinjau halaman hasil. Gunakan kembali bukti domain yang masih sah. Jalankan check-plan sebelum kode, check-report, validate-blueprint, tinjauan diff, pemindaian rahasia dan manifest.

## Risiko dan pemulihan <!-- Risks -->

Hindari panduan tahap lama dianggap kondisi terbaru, peran Owner dianggap berhak menulis semua jaringan, pembayaran dianggap otomatis memulihkan router, atau PDF dianggap bukti perangkat. Jangan menangkap kata sandi/token/rahasia/identitas pelanggan nyata. Screenshot hanya akun contoh dan bukaan formulir tanpa penyimpanan. Tidak ada migrasi, dependensi baru, perubahan sumber nusacore atau data bisnis, operasi perangkat, mockup Android, pembukaan VS-020–024 atau push. Pemulihan melalui pembatalan perubahan dokumen/UI dan aset panduan tanpa menyentuh data.
