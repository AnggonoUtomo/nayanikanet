# Perubahan penerimaan - endpoint publik belum tersedia

Status: APPROVED
Requested-By: Pengguna proyek
Date: 2026-12-26
Affected-BR/CT/ADR/VS: CT-025; CT-026; ADR-018; VS-022

## Keputusan pengguna

Ketika diminta target endpoint API-SSL publik untuk penerimaan, pengguna menjawab: "tidak ada, saat ini buat catatan saja dan pastikan bahwa pengujian secara virtual memiliki kompatibilitas yang sama dengan pemasangan real nanti".

Endpoint publik berarti layanan router yang dapat dicapai langsung dari server melalui alamat publik. Lingkungan tersebut belum tersedia. Pengujian jaringan publik ditunda atas instruksi pengguna (`DEFERRED_BY_USER`); hasil aktual tetap `NOT_VERIFIED`, tidak diubah menjadi lulus.

## Penerimaan yang disesuaikan

Selesaikan pemeriksaan kesesuaian jalur virtual dengan sumber produksi: adapter API RouterOS, normalisasi data, TLS/CA/nama sertifikat, pembatasan sumber layanan, identitas target, kebijakan alamat publik dan alur aplikasi/perpindahan. Gunakan kembali bukti sintetis dan lab yang sumber/lingkungannya tidak berubah; ulangi hanya bagian yang membutuhkan bukti tambahan atau terdampak restart lab.

Pengujian virtual menggunakan dua CHR serta gateway salinan LAB-004 yang sudah diotorisasi. Boleh menyalakan kembali VM tersebut serta menjalankan layanan lab yang sudah terpasang dengan konfigurasi semula. Tidak membuat image baru, mengubah router fisik/VM asal, membuka layanan publik atau menambah hak akun router. Penemuan/pemeriksaan tetap hanya membaca.

Setelah bagian aplikasi dan pemeriksaan kompatibilitas virtual selesai serta batasnya terdokumentasi, VS-022 boleh diterima `ACCEPTED_WITH_EXCEPTION`, REPORT/check-report diselesaikan dan rencana konkret VS-023 dibuka. Implementasi VS-023 tetap memerlukan PLAN/persetujuan sendiri; pengecualian ini tidak mengizinkan penulisan PPP.

## Batas kompatibilitas

- Adapter, protokol dan validasi yang sama mengurangi perbedaan antara lab dan pemasangan nyata; tidak menjamin kondisi setiap router, versi, jaringan atau infrastruktur produksi.
- Pengujian adapter melalui alamat privat lab bukan bukti jalur Direct API-SSL publik lengkap. Kebijakan publik tidak boleh dilonggarkan agar menerima alamat lab, serta hasil lab tidak diberi label PUBLIC_ENDPOINT_VERIFIED.
- NAT, firewall, DNS/IP publik, alamat keluar server, sertifikat/nama/waktu pada instalasi sesungguhnya dan akses dari sumber lain tetap perlu diuji saat endpoint tersedia.
- Router tetap LIMITED, gateway Ubuntu lama LAB_ONLY, sesi pelanggan fisik dan kapasitas produksi tidak dinaikkan statusnya.
- Belum ada klaim siap produksi, pengujian endpoint publik berhasil atau penggantian paket connector yang dibagikan kepada pengguna.

## Pekerjaan lanjutan

Catat matriks bagian yang sama dan bagian yang masih memerlukan penerimaan pemasangan. Sebelum memakai mode langsung untuk produksi, wajib jalankan penerimaan endpoint nyata sesuai panduan. Pertahankan rencana/APPROVAL asli agar hash persetujuan tidak berubah; keputusan perubahan penerimaan berada pada dokumen ini.
