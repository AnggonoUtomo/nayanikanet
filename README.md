# NusaNet Cloud — Cetak Biru Utama v1.2

**Status:** ACUAN AKHIR MVP — PAKET KERJA CODEX YANG DIPERLUAS  
**Tanggal:** 15 Desember 2026  
**Fondasi aktual:** NusaCore commit `5a0f6f20de673be60403d39ae0a3000bebe52329`; hash ZIP pada catatan lama adalah acuan historis.

Paket ini adalah hasil penyesuaian cetak biru lama terhadap keputusan MVP terbaru. MVP adalah versi awal produk dengan fitur utama. NusaNet Cloud akan menjadi aplikasi penagihan internet RT/RW Net dengan operasi jaringan MikroTik yang terbatas.

> **ATURAN KERAS:** **WAJIB: mulai sekarang, semua dokumen baru dan pembaruan dokumen harus menggunakan Bahasa Indonesia sederhana, jelas, dan mudah dipahami.** Nama file tetap seperti semula. Identifier, enum, kode izin, nama rute, kode kesalahan, nama komponen, perintah, dan struktur yang dibaca alat tetap mengikuti bentuk teknis aslinya. Istilah teknis yang harus dipertahankan wajib dijelaskan secara singkat saat pertama digunakan. Aturan lengkap ada di `AGENTS.md`.

## Mengapa cetak biru lama memiliki jauh lebih banyak file?

Cetak biru v1.0 berisi **540 file** karena:

- 86 catatan keputusan arsitektur (ADR) dipisahkan satu file per keputusan;
- 96 kontrak logis dipisahkan satu file per kontrak;
- 76 bagian fitur yang dikerjakan dari awal sampai akhir (vertical slice/VS);
- 90 spesifikasi ruang kerja dan 90 rancangan tampilan HTML;
- fitur yang sekarang tidak lagi masuk MVP, seperti RouterOS 5, gerbang pembayaran, portal pelanggan, penagih lapangan, buku pembantu keuangan, penutupan periode, dan penghentian layanan otomatis.

Cetak biru ringkas v1.1 hanya sedikit file karena dibuat sebagai **dokumen keputusan tunggal**, bukan paket kerja repositori. v1.2 menggabungkan kelebihan keduanya: keputusan v1.1 tetap menjadi sumber kebenaran, sedangkan struktur kerja Codex lama dipertahankan secara lebih terukur.

## Panduan instalasi bergambar

[Panduan instalasi lengkap](docs/installation/README.md) mencakup server lokal/VPS, Laravel, connector, MikroTik, OLT dan modem pelanggan, dengan bahasa sederhana, gambar serta tanda berhasil setiap tahap. Tersedia sebagai [HTML](docs/installation/INSTALLATION_GUIDE.html) dan [PDF 74 halaman](output/pdf/panduan-instalasi-lengkap-nusanet.pdf). Contoh alamat/VLAN wajib disesuaikan; bagian yang masih dalam pengerjaan dijelaskan terpisah.

## Urutan baca

1. `AGENTS.md`
2. `STATUS.md`, `NEXT_TASK.md`, `TASK_INDEX.md`, `SESSION_HANDOFF.md`
3. `PROJECT-BLUEPRINT.md`
4. `docs/blueprint/INDEX.md`
5. Kumpulan referensi tugas VS aktif saja

## Kontrak utama

- Super System memegang hak tertinggi seluruh sistem.
- Super Admin adalah operator internal NusaNet pusat, bukan pengguna tenant.
- Tenant, yaitu operator pengguna aplikasi, memiliki Owner, Admin, Kasir, dan Admin Jaringan.
- Local Connector termasuk MVP dan menjadi jalur uji coba pertama.
- Secure Tunnel dan Direct API-SSL tetap mode alternatif MVP.
- RouterOS hanya versi 6 dan 7.
- Penagihan memakai siklus bulanan tetap; pembayaran dicatat manual untuk satu tagihan.
- Penghentian/pemulihan layanan dilakukan manual per pelanggan; tindakan otomatis/massal ditunda.
- NusaCore diwarisi, bukan dibangun ulang.

Lihat `docs/migration/MIGRATION_REPORT.md` untuk perbandingan rinci dan `docs/migration/LEGACY_FILE_DISPOSITION.csv` untuk status seluruh file lama.

## Kode sumber NusaCore

Kode aplikasi dan pengujian telah disalin dari repositori NusaCore tanpa membawa konfigurasi rahasia atau data lokal sumber. Repository tujuan `AnggonoUtomo/nayanikanet` berstatus **private**. Dokumen pengendali proyek ini tetap menjadi acuan utama; `docsNusacore` menyimpan referensi fondasi dan hasil historis sumber.

Lihat [kondisi awal sumber](docs/foundation/NUSACORE_SYNC_BASELINE.md) dan [panduan lingkungan workspace](docs/foundation/NUSANET_LOCAL_SETUP.md). Penyalinan belum berarti seluruh VS-001 selesai atau aplikasi siap digunakan dengan basis data.
