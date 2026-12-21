# Permintaan perubahan — Akses penuh Super System

Status: APPROVED
Requested-By: Pengguna proyek
Date: 2026-12-21
Affected-BR/CT/ADR/VS: ADR-004; ADR-005; VS-008; TASK-NN-UI-005

Pengguna menegaskan semua tautan/tombol berizin harus disembunyikan bila akses ditolak, dan meminta akun tertinggi melihat seluruh tautan tanpa pembatasan role/permission. Setelah nama peran diklarifikasi, pengguna memilih **Super System — akun developer**. Super Admin tidak mendapat pengecualian ini.

Keputusan terbaru mengganti penolakan akses tenant langsung bagi Super System pada TASK-NN-UI-005. Super System aktif dan terverifikasi boleh memilih operator aktif tanpa membership tambahan, lalu menggunakan seluruh hak peran tenant pada operator yang dipilih. Menu tersedia sebelum memilih operator; GET halaman tenant tanpa konteks mengarahkan ke pilihan operator dan kembali ke halaman tujuan sesudah pemilihan. Konteks tetap memisahkan data operator, bukan pembatasan hak Super System.

Selama impersonasi, akun efektif dan pembatasan dukungan tetap berlaku. Akun nonaktif/belum terverifikasi, operator nonaktif, validasi data, status transaksi, perlindungan Owner terakhir, isolasi data, audit dan keselamatan router tidak dilewati. Tidak ada peran baru, migrasi, membership platform otomatis, perubahan identitas pelanggan/API, dependensi atau operasi perangkat. Semua akun lainnya mengikuti Policy; kepemilikan izin umum tidak boleh menampilkan tautan yang ditolak Policy.

Instruksi pengguna dan jawaban klarifikasi merupakan persetujuan eksplisit perubahan terbatas ini. PLAN konkret dibekukan sebelum implementasi; tidak mengotorisasi push. Jumlah VS tetap 25, selesai 19; lab VS-019 dan mockup Android tetap ditunda.

## Temuan saat penerimaan

Regresi kewenangan router menemukan salah ketik lama: aturan reference memuat baris baru literal sehingga menolak referensi sah. Perbaikan menghapus satu baris baru tersebut agar sesuai pola karakter yang dimaksud; tes mempertahankan penolakan baris baru, huruf besar, spasi, awalan tanda hubung dan nilai terlalu panjang. Ini pemulihan jalur penerimaan perangkat lunak, bukan perubahan aturan bisnis atau penerimaan lab VS-019. Tidak ada router dihubungi.
