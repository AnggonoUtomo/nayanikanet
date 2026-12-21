# Rencana — Menu sesuai konteks operator

Status: DRAFT
Task-ID: TASK-NN-UI-005
VS: VS-008
Base-Commit: 455751a6a3e3a37fca7ba73ffa0562a960633682
Label: NUSACORE-DELTA; NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Perbaiki laporan pengguna: akun developer melihat tautan Langganan pada sidebar tetapi halaman menolak akses. Ini perbaikan penerimaan VS-008 yang sudah tersedia, bukan fitur atau VS baru. Menu, palet perintah dan tombol harus memakai izin efektif dalam konteks aktif. Seluruh izin yang dimiliki peran Super System tetap dipertahankan; akses tenant tetap melalui keanggotaan/konteks atau impersonasi yang sah.

## Dependensi <!-- Dependencies -->

Acuan AGENTS, ADR-004/005/006, DOM-002, VS-008 dan TASK-NN-UI-003. Pemeriksaan awal menemukan Gate izin fitur tanpa argumen menerima seluruh izin Super System, sedangkan RequireOperatorContext/Policy halaman memerlukan operator yang sah. UiAuthorization dan ModuleNavigation saat ini sama-sama masih menerima keputusan izin umum tersebut untuk tenant.

## Perubahan terencana <!-- Planned Changes -->

1. Reproduksi melalui tes akun Super System dengan seluruh izin: halaman langsung ditolak tetapi izin/menu tenant masih dikirim.
2. UiAuthorization mensyaratkan konteks operator terverifikasi untuk seluruh izin tenant, menggunakan ResolveOperatorContext sebagai aturan yang sama dengan middleware. Konteks kosong, milik pelaku lain, dicabut atau operator nonaktif harus ditolak. Pemeriksaan Gate/Policy dan batas impersonasi yang sudah ada tetap berlaku.
3. ModuleNavigation memakai hasil UiAuthorization yang sama dengan komponen tautan/tombol/palet. Pemeriksaan rute, ketersediaan modul dan Policy tambahan tetap berlaku. Jangan menambah hak akses, mengganti role atau menyembunyikan tautan hanya berdasarkan nama akun.
4. Periksa developer di browser dan regresi empat peran operator/impersonasi yang terdampak. Perbarui panduan, laporan, status/serah terima dan manifest; commit lokal setelah lulus, tanpa push.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes merah dahulu, lalu tes UiAuthorization dan TenantSupport yang relevan pada basis data testing. Buktikan Super System tetap memiliki seluruh izin tersimpan tetapi tidak menerima izin/menu tenant di luar konteks; akses URL tetap ditolak. Buktikan operator yang sah tetap melihat menu sesuai perannya dan dukungan tidak memperoleh hak tulis tambahan. Browser developer: sidebar desktop/seluler, palet dan akses langsung; Owner tetap dapat membuka Langganan. Periksa konsol. Tidak mengulang build/tes format yang sumbernya tidak berubah. Jalankan check-plan sebelum implementasi, check-report, validate-blueprint, tinjauan perubahan dan pemindaian rahasia/manifest sebelum commit.

## Risiko dan pemulihan <!-- Risks -->

Jangan menyamakan kepemilikan seluruh izin dengan konteks operator yang aktif. Jangan menggunakan konteks request lama atau konteks pelaku lain. Tetap sembunyikan kontrol dengan tidak merendernya; pembatasan UI tidak menggantikan middleware/Policy. Pemulihan melalui pembatalan patch kode tanpa migrasi atau perubahan data. Tidak ada dependensi baru, perubahan data bisnis, sumber nusacore, operasi router, push atau pembukaan VS lain. Mockup Android dan lab VS-019 tetap ditunda pengguna.
