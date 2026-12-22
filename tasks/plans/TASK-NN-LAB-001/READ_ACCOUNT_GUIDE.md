# Panduan pemasangan akun baca router lab

**Status 22 Desember 2026: impor berhasil dan akun sudah dipakai membaca perangkat nyata. Jangan mengunggah atau mengimpor ulang skrip.** Connector baru sudah dipasangkan; login/izin read,api dan pembacaan PPP lulus. Langkah pemasangan di bawah adalah catatan prosedur. Lihat [laporan hasil](REPORT.md).

Penyiapan akun ini sudah disetujui melalui [PLAN](PLAN.md). Setelah pembaruan ke 6.49.24, pemeriksaan TLS nyata lulus dengan CA/sidik server yang sama. Akun nusanet-lab-read memakai kelompok khusus nusanet-lab-readonly dengan izin read,api dan pembatasan sumber komputer connector yang sudah diverifikasi.

## Persiapan lokal yang selesai

Kata sandi acak dibuat lokal dan disimpan pada vault (penyimpanan kredensial terenkripsi) connector dengan Windows DPAPI. Folder state dan kredensial memakai izin terbatas untuk akun Windows interaktif yang menjalankan Explorer/Winbox, akun sandbox Codex dan SYSTEM. Vault DPAPI terikat akun Windows interaktif; jalankan connector dengan akun Windows yang sama. Akses baca berkas dari akun interaktif dan penyimpanan ulang DPAPI dengan kata sandi yang sama sudah diuji setelah perbaikan izin folder. Tidak ada kata sandi pada chat, argumen proses atau bukti Git. Identitas connector cloud baru sudah dipasangkan dan akun router terverifikasi melalui pembacaan nyata.

Skrip penyiapan sementara tersedia pada folder privat:

```text
C:\laragon\www\nayanikabillingnet\storage\app\private\router-lab\TASK-NN-LAB-001\credentials\nusanet-lab-read-setup.rsc
```

Berkas ini memuat kata sandi acak. Gunakan hanya untuk penyiapan router lab melalui Winbox; jangan mengirim atau menempelkan isinya ke chat. Skrip memeriksa model/versi dan menolak nama akun/kelompok yang sudah dipakai, membuat satu kelompok serta akun baca, lalu menghapus salinan berkas penyiapan sementara dari Files router setelah berhasil. Berkas lokal tetap privat.

## Jalankan melalui Winbox

1. Unggah hanya nusanet-lab-read-setup.rsc melalui Files ke direktori utama router lab yang sama.
2. Setelah unggahan selesai, jalankan satu kali melalui Terminal:

```routeros
/import file-name=nusanet-lab-read-setup.rsc
```

3. Setelah pesan berhasil muncul, baca akun/kelompok tanpa kata sandi:

```routeros
/user print where name="nusanet-lab-read"
/user group print where name="nusanet-lab-readonly"
```

Pada penyiapan baru, catat hasil pembacaan tersebut tanpa kata sandi. Jika ada galat, hentikan dan kirim pesan galat tanpa isi skrip. Jangan mengulang impor atau mengubah kata sandi karena hasil sebelumnya harus diperiksa dahulu. Skrip yang berhasil diimpor menghapus salinan sementara pada router; jangan menganggap berkas hilang berarti impor gagal.

## Pemeriksaan berikutnya

Agen memeriksa login serta izin efektif akun melalui API-SSL dengan CA terverifikasi dan kredensial dari vault lokal. Pembacaan berikutnya tetap mengikuti daftar operasi connector; tidak ada penulisan PPP, pemulihan layanan otomatis atau perintah router bebas. Uji perangkat RouterOS 6 ini tidak menggantikan matriks lengkap VS-019.

## Acuan

- [Pengguna dan kelompok MikroTik](https://manual.mikrotik.com/docs/authentication-authorization-accounting/user/): kelompok khusus dengan izin minimum dan pembatasan alamat sumber. Gunakan sintaks RouterOS 6, bukan opsi baru khusus RouterOS 7.
