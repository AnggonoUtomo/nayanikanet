# Permintaan perubahan - Penundaan uji RouterOS 6 dan dua router

Status: APPROVED
Requested-By: Pengguna proyek
Date: 2026-12-24
Affected-BR/CT/ADR/VS: ADR-017; CT-025; CT-031; CT-032; VS-021

## Keputusan pengguna

Pengguna menginstruksikan: "commit/push dulu bro, sementara tinggalkan pengujian RouterOS 6 dan 2 Router. fokuskan yang ada saja."

Pengujian Secure Tunnel pada RouterOS 6 dan pengujian isolasi dengan dua router hidup ditunda atas permintaan pengguna (`DEFERRED_BY_USER`). Hasil perangkat untuk kedua pengujian itu tetap `NOT_VERIFIED`. Penundaan ini khusus VS-021 dan tidak memakai pengecualian VS-019 sebagai dasar.

## Fokus pekerjaan

Gunakan satu RB951Ui-2HnD dengan RouterOS 7.25.3 dan gateway Ubuntu yang sudah tersedia. Lanjutkan penyiapan serta pemeriksaan koneksi pusat, jalur baca router dan antarmuka sesuai PLAN yang sudah disetujui. Tidak perlu menunggu router kedua untuk mengerjakan bagian aplikasi tersebut. Jangan mencari perangkat pengganti, memasang image baru atau menurunkan versi router untuk mengejar pengujian yang ditunda.

Bukti pembacaan RouterOS 7 melalui SSTP/API-SSL, sambung ulang, verifikasi TLS, boot Ubuntu dan penolakan tujuan yang tidak diizinkan tetap dipakai selama masih berlaku. Penolakan tujuan peer yang belum ditetapkan bukan bukti isolasi dua router hidup. Bukti Local Connector RouterOS 6 terdahulu juga bukan bukti RouterOS 6 melalui Secure Tunnel.

## Batas penerimaan dan keselamatan

- Penundaan tidak mengubah pengujian menjadi lulus, tidak menetapkan kompatibilitas seluruh RouterOS 6/7 dan tidak menetapkan SSTP sebagai protokol final lintas versi.
- VS-021 tetap `IN_PROGRESS`, kemajuan 21/25 dan router `LIMITED`. Integrasi aplikasi serta penerimaan alur lengkap masih harus diselesaikan; VS-022 belum dibuka.
- Validasi operator, target, peer (identitas ujung tunnel), revisi, sertifikat dan isolasi tetap wajib dalam implementasi dan pengujian perangkat lunak. Rahasia tetap terlindungi.
- Tidak ada izin baru untuk penulisan PPP pelanggan, reset, perubahan versi perangkat, perubahan hak akun router atau perluasan akses jaringan.
- Pengujian yang ditunda perlu dibuka kembali ketika perangkat tersedia dan sebelum membuat klaim bahwa RouterOS 6 melalui tunnel serta isolasi dua router nyata sudah diverifikasi.

## Penyimpanan kemajuan

Commit perbaikan gateway `34ae0d5` sudah dipush terlebih dahulu ke `origin/main`; HEAD remote telah diperiksa sama dengan commit lokal. Catatan keputusan ini termasuk penyimpanan kemajuan yang diminta pengguna. Implementasi berikutnya tetap mengikuti PLAN/APPROVAL yang dibekukan; instruksi ini tidak mengotorisasi push pekerjaan baru di masa berikutnya.

## Acuan

[Persetujuan](APPROVAL.md), [daftar kerja](TODO.md), [laporan sementara](REPORT.md), [laporan gateway](GATEWAY_REVIEW_REPORT.md), dan [matriks kompatibilitas](../../../docs/network/ROUTEROS_COMPATIBILITY.md).
