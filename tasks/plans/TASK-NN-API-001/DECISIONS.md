# Keputusan — API Android pelanggan

Status: ACCEPTED
Task-ID: TASK-NN-API-001
VS: VS-025
Tanggal: 21 Desember 2026

1. Persetujuan pengguna "setuju bro. lanjutkan" mengikat PLAN melalui APPROVAL. PLAN tetap dibekukan, termasuk tulisan DRAFT dan usulan di dalamnya; status pelaksanaan mengikuti APPROVAL dan REPORT. Pengecualian produk/identitas telah dicatat pada cetak biru, ADR-005, DOM-009, AGENTS dan katalog. VS-019 tetap IN_PROGRESS/NOT_VERIFIED, lab ditunda pengguna, VS-020 belum dibuka.
2. `customer_accounts` terpisah dari `users`, peran staf dan `operator_memberships`. Provider autentikasi, jenis model, kemampuan token dan keadaan akun diperiksa pada server. Akun contoh nonaktif tanpa kata sandi bersama; percobaan ulang pengisi contoh tidak mengubah akses lama.
3. CustomerAccess mengelola autentikasi dan adaptasi HTTP. CustomerService/Billing tetap memiliki pembacaan bisnis melalui Query publik yang menerima konteks operator/pelanggan internal. Ringkasan akses Web memakai antarmuka milik CustomerService yang diimplementasikan CustomerAccess, sehingga dependensi modul tidak melingkar.
4. Token perangkat berlaku 24 jam, hanya `customer:self:read`. Logout mencabut perangkat saat ini; perubahan kata sandi, reset operator dan penonaktifan mencabut semua token. Tidak ada penyegaran token atau pembayaran oleh pelanggan. Penguncian operator, pelanggan, lalu akun serta pemeriksaan ulang revisi/hash mencegah login lama menerbitkan token setelah reset.
5. Mengikat provider Sanctum staf mengungkap pemilihan guard izin Spatie yang bergeser. Model `User` kini menetapkan registry izin `web` secara eksplisit; API dan Web staf tetap memakai izin yang sama. Regresi gagal dan pemulihannya dipertahankan dalam bukti, bukan disembunyikan.
6. Kontrak API sistem lama memeriksa seluruh awalan `api/`, sehingga ikut menghitung connector/pelanggan. Pemeriksa diperjelas menjadi `api/v1/`; seluruh 20 operasi dan 15 kemampuan sistem tetap diperiksa. Sepuluh operasi pelanggan diperiksa terpisah terhadap OpenAPI baru.
7. Tes komponen baru sempat berbenturan dengan pembersihan direktori sementara saat impor asinkron lain berjalan. Pendaftaran tes dipindahkan setelah impor selesai; seluruh 18 tes komponen kemudian lulus. Tidak menambah dependensi untuk mengatasi masalah alat ini.
8. Pemformatan Pint diterapkan setelah tes PHP terarah. Perubahan akhir hanya format; bukti tes yang masih berlaku digunakan kembali. Penerimaan browser/HTTPS dan pemeriksaan keadaan akhir tetap dijalankan pada kode akhir. Pemeriksa OpenAPI formal tidak tersedia; yang diklaim hanya struktur, referensi dan pemeriksaan bagian skema terhadap tujuh respons HTTPS aktual.
9. Penerimaan lokal memakai akun/kata sandi/token privat. Akun uji dinonaktifkan kembali, seluruh token dicabut. Tidak ada operasi router, perubahan sumber nusacore, dependensi baru, atau push baru. Commit lokal dibuat setelah gerbang dokumen, manifest dan pemindaian rahasia lulus.
