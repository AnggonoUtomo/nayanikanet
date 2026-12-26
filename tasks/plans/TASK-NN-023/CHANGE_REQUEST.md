# Usulan batas penerimaan - tiga transport dan lab virtual

Status: APPROVED
Task-ID: TASK-NN-023
VS: VS-023
Label: NUSANET-DOMAIN
Tanggal: 26 Desember 2026

## Kondisi

Pengguna meminta VS-023 diselesaikan dan menjelaskan endpoint publik belum tersedia pada penerimaan VS-022. Keputusan VS-022 tidak otomatis memberikan hak tulis atau mengecualikan pengujian VS-023; keduanya diajukan secara konkret pada PLAN tugas ini.

## Batas yang diminta dalam persetujuan PLAN

- Implementasi dan pengujian perangkat lunak mencakup Local Connector, Secure Tunnel dan Direct API-SSL dengan aturan target/identitas/revisi/TLS yang setara.
- Penulisan router nyata hanya untuk dua CHR dan dua akun PPP lab yang disebutkan pada PLAN. Adapter produksi yang sama digunakan untuk pengujian itu. Tidak menyentuh router fisik, akun pelanggan nyata atau VM asal.
- Pengujian endpoint Direct API-SSL publik nyata belum dapat dijalankan. Jika usulan ini disetujui, tandai DEFERRED_BY_USER dengan hasil NOT_VERIFIED; catat pemeriksaan publik yang wajib sebelum produksi. Jangan membuat alamat publik palsu, membuka port atau mengendurkan kebijakan alamat/TLS.
- Setelah seluruh penerimaan aplikasi/lab lain benar-benar lulus, VS-023 dapat diterima ACCEPTED_WITH_EXCEPTION dalam batas ini. Tidak ada klaim produksi atau peningkatan router LIMITED menjadi SUPPORTED.

## Status persetujuan

Masih menunggu persetujuan eksplisit atas PLAN dan usulan batas ini. Jangan menandai APPROVED atau menganggap penulisan PPP sudah diizinkan sebelum persetujuan tersebut diterima.

Persetujuan diterima 26 Desember 2026: pengguna menyatakan "Setuju rencana dan pengujian dua CHR lab" pada pertanyaan yang mencakup PLAN beserta CHANGE_REQUEST. Batas ini kini berlaku; implementasi tetap mengikuti PLAN/hash yang dibekukan.
