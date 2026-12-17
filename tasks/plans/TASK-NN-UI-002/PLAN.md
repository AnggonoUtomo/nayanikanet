# PLAN — Dialog tambah dan edit pelanggan

Status: DRAFT
Task-ID: TASK-NN-UI-002
VS: VS-009
Base-Commit: c02d39a
Label: NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Sesuai instruksi pengguna, tambah dan edit pelanggan memakai dialog popup di tengah layar. Perbaikan hanya pada penyajian formulir pelanggan VS-009.

## Dependensi <!-- Dependencies -->

Gunakan CustomerEditor bersama serta pilihan presentation="dialog" yang sudah tersedia pada NusaFormSheet. Acuan: AGENTS, laporan VS-009 dan panduan pelanggan. Komponen fondasi telah menyediakan fokus, penutupan dan konfirmasi isian belum disimpan.

## Perubahan terencana <!-- Planned Changes -->

Aktifkan penyajian dialog pada CustomerEditor yang dipakai halaman daftar dan rincian. Perbarui panduan, laporan serta catatan status. Buat commit lokal setelah pemeriksaan; push tidak termasuk instruksi ini.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Jalankan pemeriksaan TypeScript dan build klien/SSR sekali setelah perubahan. Browser nyata harus menampilkan dialog tambah dan edit pada desktop serta layar 320 piksel tanpa pelebaran halaman. Periksa penutupan dengan Escape dan konsol. Gunakan kembali bukti simpan, validasi, izin dan isolasi VS-009 karena perilaku tersebut tidak berubah. Tidak perlu menambah tes yang hanya menyalin prop tampilan.

## Risiko <!-- Risks -->

Dialog harus membatasi tinggi dan menyediakan gulir pada layar sempit, memakai aturan komponen yang sudah tersedia. Tidak ada perubahan data, server, izin, dependensi, migrasi atau sumber NusaCore asal. Tidak membuka VS-010.
