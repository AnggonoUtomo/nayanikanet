# Permintaan perubahan — Login API RouterOS lama

Status: APPROVED
Requested-By: Pengguna proyek
Date: 2026-12-22
Affected-BR/CT/ADR/VS: VS-019; TASK-NN-019; ADR-015; ADR-016; CT-031; CT-032

Pengguna melaporkan RB951Ui-2HnD memakai RouterOS 6.42.3 (stable), kemudian secara eksplisit meminta penambahan dukungan login versi lama pada connector agar router tetap digunakan. Instruksi ini mengganti batas implementasi TASK-NN-019 yang menolak autentikasi sebelum 6.43. PLAN lama tetap beku dan menjadi riwayat keputusan.

Perubahan hanya pada interoperabilitas autentikasi dan pengenalan versi RouterOS 6. Login modern tetap didahulukan, login lama hanya mengikuti tantangan sah dari server API-SSL terverifikasi. Tidak ada jalur non-TLS, pengabaian sertifikat, perubahan RouterOS/konfigurasi router, operasi tulis PPP, dependensi baru atau perluasan ke RouterOS 5. Kontrak cloud native-read/1 tetap sama.

Persetujuan mencakup implementasi, pengujian sintetis terarah, paket lokal dan dokumentasi. Pengujian baca router lab tetap diotorisasi oleh instruksi sebelumnya bila prasyarat teknis tersedia; penerimaan nyata tetap terpisah. Push dan pembaruan otomatis tidak termasuk persetujuan ini.

## Temuan saat penerimaan integrasi

Pengujian hasil baca menemukan baris baru literal pada pola validasi fingerprint di RouterPayload. Akibatnya, sidik 64 karakter heksadesimal yang sah ditolak, termasuk hasil baca connector baru. Tes gagal terarah mereproduksinya, lalu satu baris baru dihapus agar aturan kembali sesuai kontrak yang sudah ada. Tes menjaga penolakan panjang salah, huruf kapital/nonheksadesimal, spasi dan baris baru. Ini pemulihan jalur hasil baca yang diperlukan tugas, bukan perubahan kontrak, bypass validasi atau bukti perangkat nyata. PLAN tetap beku.

Tes baru juga harus memajukan jam pengujian satu detik sebelum sinyal kedua karena server dengan benar menolak waktu sinyal yang sama/lama. Perlindungan sinyal server tetap utuh.
