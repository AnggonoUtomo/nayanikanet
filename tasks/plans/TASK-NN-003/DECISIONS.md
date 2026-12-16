# Keputusan rancangan VS-003

Tanggal: 16 Desember 2026
Status: APPROVED
Acuan persetujuan: [APPROVAL](APPROVAL.md)

## Rancangan yang diterima

Pengguna mengikuti rancangan mockup 29 ruang kerja yang telah ditinjau: 18 operator dan 11 pusat, dengan enam peran. Susunan halaman, navigasi, komponen, tema, keadaan halaman dan alur contoh menjadi acuan implementasi bertahap. Persetujuan mengacu pada [snapshot berkas statis](DESIGN_SNAPSHOT.json), dengan hash gabungan `78f8574dd5610a86978a353571dda9b0fb3e2746a46504e0df1782f2b668798c`.

## Super System dan impersonasi

1. **Super System adalah satu peran platform dengan seluruh izin sistem yang terdaftar.** Ketika modul nyata menambah izin, sinkronisasi izin fondasi harus memasukkannya ke peran tersebut. Delapan izin contoh pada mockup adalah penyederhanaan tampilan, bukan batas jumlah izin produk. Fondasi lokal saat VS-002 mempunyai 29 izin; domain berikutnya menambah izin sesuai kebutuhan yang disetujui.
2. Akun Super System tidak perlu diberi peran Owner, Admin, Kasir atau Admin Jaringan sekaligus. Empat peran operator tetap berasal dari keanggotaan pengguna pada operator terkait, bukan penugasan global tambahan kepada Super System.
3. Untuk masuk sebagai pengguna operator, gunakan **impersonasi**, yaitu sesi dukungan yang mewakili akun pengguna aktif. Pilih operator dan akun pengguna tujuan; perannya mengikuti keanggotaan akun itu. Pemilih peran pada bilah pratinjau mockup hanya alat demonstrasi, tidak menjadi mekanisme otorisasi atau impersonasi produk.
4. Sesi dukungan menampilkan operator, pengguna yang diwakili, pelaku asli, alasan dan batas waktu. Audit mencatat pelaku asli serta efektif. Setelah sesi diakhiri, pengguna kembali ke konteks platform. Izin penuh tetap mengikuti integritas data, aturan transaksi dan keselamatan jaringan.
5. Tidak dibuat jalur baru agar Super System mengoperasikan seluruh halaman tenant secara langsung tanpa sesi dukungan/konteks operator yang sah. Keputusan ini menegaskan pemisahan pusat/operator yang sudah direncanakan.

## Batas contoh dan pekerjaan lanjutan

Mockup yang diterima menyediakan contoh dukungan hanya baca, menggunakan tampilan Owner pada operator tujuan. Halaman Kontrol Akses awalnya meninjau matriks Super Admin; pilihan matriks terpisah dari peran pratinjau aktif. Memilih Super System memperlihatkan delapan dari delapan izin contoh tercentang dan dilindungi. Kondisi itu sudah dijelaskan kepada pengguna sebelum penegasan akhir.

Pemilihan akun tujuan Owner/Admin/Kasir/Admin Jaringan secara lengkap, konteks operator pada sesi dukungan, masa berlaku, pencabutan sesi, audit serta penolakan tindakan terlarang diimplementasikan pada **VS-008** setelah fondasi operator/keanggotaan tersedia. Persetujuan VS-003 tidak mengklaim fitur tersebut sudah berjalan di server dan tidak mengizinkan seluruh mutasi selama impersonasi.

Tidak ada perubahan kode mockup, domain, Policy, migrasi, akun/peran tersimpan atau router untuk mencatat keputusan ini. Tidak ada perubahan makna cetak biru yang memerlukan ADR baru. Pegangan implementasi tetap `PROJECT-BLUEPRINT.md` bagian 3.1, 6.2–6.5, CT-006 dan VS-008.
