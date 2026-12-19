# Kompatibilitas RouterOS 6/7

Dukungan ditentukan berdasarkan bukti untuk versi tertentu, bukan seluruh keluarga versi.

Catat pada setiap baris pengujian: model/arsitektur, versi RouterOS yang tepat, mode koneksi, versi klien API asli, autentikasi/TLS, pembacaan profil/secret/aktif, pengaktifan/penonaktifan akun uji, pengakhiran sesi dengan target tepat, pembacaan ulang, hasil, dan keterbatasan.

Status: UNTESTED, SUPPORTED, LIMITED, UNREACHABLE, UNSUPPORTED.

## Keadaan VS-019 — 19 Desember 2026

**Matriks perangkat nyata: NOT_VERIFIED. VS-019 belum lulus penerimaan penuh.** Tidak ada router laboratorium/produksi yang dihubungi pada tahap ini. Jangan mengubah baris berikut menjadi SUPPORTED berdasarkan pengujian sintetis.

| Perangkat nyata | Versi tepat | Jalur | Klien | Hasil |
|---|---|---|---|---|
| Lab RouterOS 6 belum tersedia | Belum diketahui | Local Connector / API-SSL | native-read/1 | NOT_RUN |
| Lab RouterOS 7 belum tersedia | Belum diketahui | Local Connector / API-SSL | native-read/1 | NOT_RUN |

Pengujian perangkat lunak terpisah memakai server TLS sintetis yang mengirim label versi 6.49.18 (long-term) dan 7.18.2 (stable), identitas/model/nomor seri buatan, pembacaan profil/secret/aktif, kata sandi tambahan yang harus dibuang, autentikasi/TLS salah dan respons rusak. Ini membuktikan parser/batas protokol, bukan model/izin/layanan perangkat tersebut. Windows 0.4.0 juga terbukti berkomunikasi dengan Laravel HTTPS aktual, memverifikasi jalur dari diagnostik dan melaporkan LOCAL_SECRET_UNAVAILABLE tanpa panggilan router.

Klien hanya mendukung login modern sejak 6.43 melalui TLS terverifikasi. Perangkat tanpa nomor seri yang dapat dibaca tetap IDENTITY_UNAVAILABLE; identitas alternatif CHR belum diadopsi. Hasil baca berhasil tetap LIMITED pada implementasi ini, tanpa jalur otomatis ke SUPPORTED. Status dukungan penuh memerlukan pekerjaan lanjutan berdasarkan hasil lab yang nyata dan disetujui.

Untuk melanjutkan penerimaan, sediakan dua perangkat lab yang diotorisasi dengan versi/model tepat, akun baca/API dan sertifikat CA tepercaya. Masukkan rahasia hanya pada connector lokal. Catat sebelum/sesudah serta daftar operasi baca yang benar-benar terjadi; jangan menjalankan uji pengaktifan/penonaktifan akun atau pengakhiran sesi pada VS-019. Bukti penulisan tetap tahap VS-023.

RouterOS 5 berada di luar cakupan aktif. REST v7 bukan adapter utama. Local Connector diuji pertama; tunnel/koneksi langsung wajib memiliki kontrak yang setara sebelum rilis.
