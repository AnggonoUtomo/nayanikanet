# Rencana - Dua router virtual dan sesi PPPoE hidup

Task-ID: TASK-NN-LAB-004
VS: VS-021
Status: APPROVED
Label: NUSANET-DOMAIN
Tanggal: 26 Desember 2026

## Tujuan dan cakupan <!-- Goal and Scope -->

Menjalankan dua MikroTik CHR resmi bersamaan pada VirtualBox untuk menguji isolasi operator/jalur tunnel serta sesi PPPoE yang benar-benar terhubung. Pengguna sudah menyetujui usulan dua image CHR melalui pesan "ok, jalankan dan lakukan pengujianya bro". CHR adalah RouterOS yang berjalan sebagai mesin virtual. Ini membuka kembali pengujian yang sebelumnya ditunda, khusus pada lab virtual; bukan izin menulis PPP pada router fisik.

Gunakan CHR 6.49.24 dan 7.25.3 bila image resmi tersedia, satu CPU/512 MB per router, diturunkan sampai minimum resmi 256 MB bila sumber daya host memerlukan. Gateway memakai salinan Ubuntu lab yang sudah ada, satu CPU/768 MB, tanpa mengganti VM asal. Semua disk/rahasia/hasil mentah disimpan privat dalam workspace. Tidak membeli lisensi atau menambah dependensi aplikasi.

## Dependensi <!-- Dependencies -->

- VS-019/021 dan laporan sebelumnya; bukti lama yang tidak terdampak tetap digunakan.
- VirtualBox 7.2.14 terpasang, VM Ubuntu DFIR-RTR2-01 dalam keadaan mati, kunci SSH lab sudah tersedia privat.
- Adapter pembaca Go, registry/verifier Laravel, normalisasi dan antrean Secure Tunnel yang sudah lulus.
- Dokumentasi resmi CHR VirtualBox, lisensi CHR, PPPoE serta SSTP MikroTik. Unduhan hanya dari domain resmi MikroTik melalui HTTPS; catat versi/ukuran/hash dan verifikasi checksum penerbit bila tersedia.

## Perubahan dan urutan kerja <!-- Planned Changes -->

1. Catat persetujuan, hash rencana, inventaris awal dan identitas VM asal. Pastikan sumber daya dan jalur disk cukup.
2. Unduh dua image CHR resmi; salin Ubuntu menjadi gateway khusus. Buat tiga VM baru berlabel TASK-NN-LAB-004 tanpa mengubah disk/konfigurasi VM asal. Pengelolaan host hanya melalui loopback; tidak membuat bridge ke LAN pelanggan.
3. CHR memakai NAT untuk menuju gateway salinan. Dua jaringan internal terpisah dipakai PPPoE: CHR6 melayani akun A dan menjadi klien B; CHR7 melayani akun B dan menjadi klien A. Tidak memasang default route atau DNS dari PPPoE uji. Tidak memindahkan trafik internet pengguna.
4. Konfigurasi hanya VM baru: identitas lab unik, kredensial acak privat, jam benar, CA/sertifikat TLS, akun API read,api dan sumber API-SSL terbatas. Gateway memberi dua peer unik 10.203.24.6/.7, menolak penerusan antarpeer/LAN, hanya mengizinkan pembaca gateway menuju port API-SSL target. Konfigurasi lama pada VM asal tidak disentuh.
5. Buktikan kedua tunnel hidup bersamaan, login TLS yang diverifikasi, pembacaan versi/identitas/PPP, profil dan akun berisi data serta sesi PPPoE aktif. Putus/sambung hanya klien PPPoE uji dan pastikan pengamatan berubah lalu pulih. Simpan pembanding proyeksi konfigurasi sebelum/sesudah pembacaan.
6. Uji negatif dengan target yang memang hidup: peer A tidak dapat mencapai API peer B dan sebaliknya melalui tunnel; port selain API/LAN/default route ditolak. Verifier/reader dengan operator/profil/peer/CA/nama salah harus menolak dan tidak meminjam hasil. Jangan mematikan firewall atau verifikasi TLS demi lulus.
7. Uji alur Laravel pada database testing menggunakan identitas operator/router virtual terpisah. Rahasia hanya stdin/memori atau penyimpanan privat terenkripsi. Data uji tidak dimasukkan ke database produksi. Bukti sintetik lama tidak disebut hasil perangkat baru.
8. Simpan laporan, tangkapan layar aman dan bukti ringkas, jalankan check-report, perbarui matriks/status serta commit lokal. Push tidak diotorisasi. VS-022 tetap rencana belum disetujui.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

- Dua CHR hidup bersamaan, versi tepat dibaca dari RouterOS dan identitas berbeda.
- Dua SSTP aktif, TLS/CA/nama benar, rute hanya peer dan tidak ada penerusan antarpeer/LAN.
- API-SSL masing-masing dapat dibaca gateway; koneksi lintas peer dan tujuan lain ditolak ketika target pembanding terbukti hidup.
- Akun/profil PPPoE berisi data dan sesi aktif sungguhan tersedia, dibaca adapter dan aplikasi; putus/sambung klien uji teramati.
- Identitas operator/profil/peer salah tidak menghasilkan pengamatan atau aktivasi milik operator lain.
- Pembacaan tidak mengubah konfigurasi akun/profil/firewall; perubahan konfigurasi terbatas pada penyiapan VM baru dan putus/sambung klien lab yang diminta.
- Hasil dicatat sebagai bukti virtual CHR x86_64; tidak membuktikan arsitektur MIPS, kapasitas pelanggan, kabel/OLT/ONT atau pemulihan produksi.

## Risiko dan pemulihan <!-- Risks -->

Host mempunyai RAM 8 GB dan sekitar 2,3 GB kosong pada pemeriksaan awal. Jalankan hanya tiga VM lab baru yang ringan; jangan menyalakan VM Windows. Jika perlu hentikan VM lab baru secara normal setelah bukti tersimpan. Jangan mengubah pengaturan keamanan virtualisasi host.

VM baru memakai direktori absolut yang telah diperiksa di bawah storage/app/private/virtual-router-lab/TASK-NN-LAB-004. Tidak menghapus VM/disk asal. Kunci/sandi tidak masuk log, argumen CLI, screenshot atau Git. Jangan menjalankan helper penyiapan SoftEther lama. Pemulihan cukup menghentikan VM baru yang identitasnya cocok; tidak reset/reboot/downgrade MikroTik fisik atau memulihkan seluruh database.

Jika ada kendala nyata, simpan kemajuan dan hasil gagal apa adanya. Jangan menaikkan LIMITED menjadi SUPPORTED secara otomatis atau menganggap bukti virtual sebagai penerimaan produksi.
