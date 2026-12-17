# REPORT — Dialog tambah dan edit pelanggan

Status: PASS
Task-ID: TASK-NN-UI-002
VS: VS-009
Date: 2026-12-17
Label: NUSANET-DOMAIN

## Hasil <!-- Result -->

Tambah dan edit pelanggan menggunakan dialog popup di tengah layar melalui presentation="dialog" pada CustomerEditor bersama. Memakai komponen NusaCore yang sudah tersedia. Panduan pelanggan telah disesuaikan.

## Pengujian <!-- Testing -->

TypeScript dan build klien/SSR lulus. SSR lokal telah memakai aset akhir. Browser Owner nyata memeriksa kedua formulir pada 1440×1000 dan 320×850 piksel: penyajian dialog, posisi terpusat, fokus berada di dialog dan halaman tidak melebar. Pada layar 320 piksel, badan formulir dapat bergulir dan tombol bagian bawah tetap terlihat. Escape menutup kedua formulir; konsol akhir tanpa peringatan atau kesalahan. Tidak mengirim perubahan pelanggan selama pemeriksaan tampilan.

Bukti simpan, validasi, audit, izin dan isolasi pada laporan VS-009 tetap dipakai karena sumber aturan bisnis tidak berubah. Tidak mengulang pengujian server atau menambah tes yang sekadar memeriksa prop tampilan.

## Penerimaan <!-- Acceptance -->

- [x] Tambah pelanggan membuka popup di tengah layar.
- [x] Edit pelanggan membuka popup dengan data pelanggan terisi.
- [x] Desktop dan layar sempit tidak mengalami pelebaran halaman.
- [x] Penutupan, fokus awal, gulir dan tombol formulir tersedia.

## Bukti <!-- Evidence -->

[TypeScript](evidence/typescript.txt), [build](evidence/build.txt), [browser](evidence/browser.json), [tambah pada ponsel](evidence/create-320.png), [edit pada desktop](evidence/edit-desktop.png), [pemeriksaan dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json).

## Serah terima <!-- Handoff -->

Muat ulang halaman pelanggan untuk memuat aset terbaru. Perubahan disimpan sebagai commit lokal setelah pemeriksaan laporan dan manifest. Tidak ada push atau pembukaan VS-010. Tidak ada perubahan server, data bisnis, dependensi, migrasi atau sumber NusaCore asal.
