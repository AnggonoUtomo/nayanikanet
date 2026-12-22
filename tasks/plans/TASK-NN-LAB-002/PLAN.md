# Rencana - Pembaruan RouterOS 6 pada router lab

Status: APPROVED
Task-ID: TASK-NN-LAB-002
VS: VS-019
Base-Commit: 7754bcd
Label: NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Perbarui satu router lab RB951Ui-2HnD dari RouterOS 6.42.3 ke 6.49.24 untuk menguji kembali API-SSL dengan keamanan koneksi yang sama. Arsitektur mipsbe dikonfirmasi melalui hasil /system resource print yang dikirim pengguna. Daftar resmi MikroTik pada 22 Desember 2026 mencantumkan 6.49.24 sebagai Stable/Long-term, terbit 9 Desember 2026. Versi sasaran dikunci; tawaran versi lain diperiksa sebelum penulisan perangkat.

Pembaruan merupakan langkah penanganan yang diusulkan, bukan diagnosis pasti penyebab kegagalan atau janji bahwa TLS akan berhasil. Log dengan penyaring ssl/tls tidak menghasilkan entri; tidak menyimpulkan router tidak mempunyai kesalahan. Penerimaan VS-019 tetap memerlukan matriks perangkat yang direncanakan.

Rencana ini hanya tambahan operasional pada VS-019. PLAN TASK-NN-LAB-001 yang sudah disetujui secara eksplisit mengecualikan pembaruan RouterOS dan tetap beku. Pengguna secara eksplisit menyetujui pembaruan ke 6.49.24 pada 22 Desember 2026. Persetujuan mencakup pencadangan, pemilihan paket sesuai inventaris, unggahan dan reboot pemasangan yang dijelaskan di bawah. Tidak mengotorisasi reset atau tindakan pemulihan otomatis.

## Dependensi <!-- Dependencies -->

- Persetujuan eksplisit pengguna terhadap rencana ini dan check-plan lulus setelah persetujuan dicatat.
- Sasaran lab, model, arsitektur dan versi dikonfirmasi pengguna. Sumber daya dilaporkan: RAM 128 MiB, penyimpanan 128 MiB/sisa 111,3 MiB, bad-blocks 0 persen. Angka ini bukan pemeriksaan kesehatan lengkap.
- Akses Winbox melalui Ethernet tetap tersedia. Pengguna menjalankan tindakan pada Winbox karena alat agen belum mengendalikan aplikasi tersebut; agen memeriksa paket lokal, bukti dan hasil koneksi.
- Cadangan sebelum pembaruan harus benar-benar dibuat dan diunduh. Cadangan sebelum reset lama belum diverifikasi dan tidak dianggap memenuhi syarat ini.
- Inventaris paket terpasang belum dibaca. Tentukan paket utama/tambahan dari inventaris sebelum memilih berkas dan mengunggah. Semua paket yang diperbarui memakai mipsbe/6.49.24.

## Perubahan terencana <!-- Planned Changes -->

1. Sesudah persetujuan, baca /system package print, jam, layanan API-SSL dan sertifikat sebagai pembanding. Verifikasi sumber komputer connector masih sesuai pembatasan layanan. Pastikan daya dan sambungan Ethernet stabil.
2. Buat cadangan biner berpassword melalui Winbox dan ekspor konfigurasi tanpa rahasia. Kata sandi diisi pengguna secara privat, tidak ditulis pada chat, argumen proses atau bukti. Unduh ke storage/app/private/router-lab/TASK-NN-LAB-002/backups. Periksa berkas ada/tidak kosong dan catat checksum lokal. Cadangan memuat keadaan setelah penyiapan sertifikat; jangan menyamakannya dengan cadangan sebelum reset.
3. Unduh paket mipsbe versi 6.49.24 dari HTTPS resmi MikroTik ke folder privat lokal setelah inventaris menentukan kebutuhan paket utama/tambahan. Catat sumber, nama, ukuran dan SHA-256. Bandingkan checksum resmi bila diterbitkan; checksum lokal saja tidak membuktikan keaslian. Bila paket sasaran tidak tersedia atau arsitektur/versi tidak sesuai, berhenti sebelum unggah. Jangan menurunkan verifikasi HTTPS atau mengunduh dari cermin tidak resmi.
4. Pengguna mengunggah paket yang sudah ditinjau melalui Files pada Winbox ke direktori utama router. Periksa unggahan selesai dan inventaris sasaran konsisten sebelum reboot terencana untuk pemasangan. Koneksi Winbox/API terputus selama reboot adalah dampak yang diperkirakan. Jangan mengulang reboot/reset karena sesi terputus.
5. Setelah perangkat kembali, baca versi dan paket, jam, sumber daya, log pemasangan, layanan API-SSL dan sertifikat. Pertahankan konfigurasi yang telah dibuat; setiap perbedaan di luar pembaruan paket harus diperiksa. Bila ada kegagalan, hentikan sebelum membuat perubahan lanjutan.
6. Bila versi/paket/jam/sertifikat benar, ulangi pemeriksaan TLS nyata sekali dengan minimum TLS 1.2, CA privat, verifikasi alamat/masa berlaku dan cipher bawaan. Perubahan lingkungan berupa versi RouterOS membenarkan pengujian ulang ini. Jangan mengubah cipher/protokol agar pengujian dipaksa lulus.
7. Catat hasil pada REPORT pembaruan dan tugas lab sebelumnya. Setelah gerbang TLS lulus, lanjutkan pembuatan akun baca serta pengujian VS-019 sesuai otorisasi TASK-NN-LAB-001. Kegagalan TLS tetap dilaporkan dengan alasan yang didukung bukti, tanpa membuat akun atau menjalankan perintah API.

Perubahan dibatasi paket RouterOS 6 pada satu perangkat lab dan reboot pemasangannya. Peningkatan ke RouterOS 7, RouterBOOT, reset/Netinstall, pemulihan cadangan, penurunan versi, perubahan PPP/firewall/rute serta perangkat lain memerlukan keputusan terpisah. Tidak ada perubahan basis data aplikasi, dependensi aplikasi atau push.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

- Cadangan baru tersedia lokal dan tidak kosong sebelum paket diunggah/reboot. Pemulihan cadangan tidak diklaim berhasil tanpa pelaksanaan terpisah.
- Paket resmi sesuai mipsbe/6.49.24 dan inventaris terpasang; ukuran serta checksum dicatat.
- Sesudah reboot, Winbox dapat diakses dan versi/paket 6.49.24 dibuktikan melalui hasil perangkat. Jam, layanan dan sertifikat diperiksa ulang.
- Pemeriksaan TLS nyata menghasilkan bukti tersanitasi. CA dan nama server diverifikasi tanpa pemasangan CA global. Hasil PASS hanya diklaim bila negosiasi terverifikasi benar-benar berhasil.
- Bila versi berubah tetapi TLS masih gagal, laporkan pembaruan berhasil dengan gerbang integrasi belum lulus; jangan menyatakan TASK-NN-LAB-001 atau VS-019 selesai.
- Tes Go/PHP/build yang tidak terdampak tidak diulang. Hasil satu router tidak menggantikan penerimaan RouterOS 7 atau seluruh matriks VS-019.

## Risiko dan pemulihan <!-- Risks -->

Pembaruan memasang perangkat lunak dan me-reboot router, sehingga sambungan sementara terputus. Kegagalan daya, paket yang tidak sesuai atau kesalahan penyimpanan dapat membuat perangkat belum dapat diakses. Cadangan, akses Ethernet lokal dan daya stabil diperiksa terlebih dahulu. Kebutuhan paket ditentukan dari inventaris; RAM/sisa penyimpanan yang tampak cukup tidak menjadi jaminan pemasangan.

Jika perangkat tidak kembali atau hasil berbeda, hentikan. Jangan melakukan reset, Netinstall, pemulihan cadangan atau penurunan versi secara otomatis; susun langkah pemulihan berdasarkan keadaan nyata dan minta otorisasi jika tindakan tersebut diperlukan. Jangan menghapus CA yang dapat ikut menghapus sertifikat turunannya. Tidak ada jaminan pembaruan menyelesaikan TLS; hasil sesudah perubahan menjadi acuan.

## Acuan

- [Rilis resmi MikroTik](https://mikrotik.com/download/changelogs?channelFilter=stable): versi 6.49.24, Stable/Long-term, 9 Desember 2026.
- [Pembaruan RouterOS](https://manual.mikrotik.com/docs/getting-started/installation-and-upgrade/upgrade/): pemilihan arsitektur/paket, unggahan Winbox, reboot dan pemeriksaan sesudahnya. Dokumentasi terkini memuat RouterOS 7; gunakan sintaks yang didukung versi perangkat.
- [Cadangan MikroTik](https://manual.mikrotik.com/docs/getting-started/configuration-management/backup/): cadangan sebelum pembaruan dan perlindungan berkas.
- [Batas rencana lab awal](../TASK-NN-LAB-001/PLAN.md) dan [laporan TLS](../TASK-NN-LAB-001/REPORT.md).
