# Otorisasi lanjutan perbaikan gateway lab

Status: APPROVED
Task-ID: TASK-NN-021
Tanggal: 24 Desember 2026

Pengguna menyetujui kelanjutan perbaikan gateway Ubuntu melalui pesan **"ok, lakukan"**, setelah urutan pekerjaan dijelaskan. Otorisasi VM sebelumnya mencakup pemakaian lab dan pemasangan perangkat lunak pada Ubuntu yang sama, tanpa image baru. Persetujuan ini tidak mengubah PLAN yang dibekukan atau memberi izin mengubah profil/akun PPPoE pelanggan.

Diagnosis rute sudah dicatat. Kandidat Accel-PPP 1.15.0 pada direktori terpisah telah dibangun dari sumber resmi tanpa perubahan kode upstream; TLS 1.2/1.3, CA/nama benar dan penolakan CA/nama salah lulus melalui pemeriksaan lokal VM. Penerusan SSH tetap dilarang. Nol akun peer diaktifkan selama uji kandidat. [Usulan dan batas](GATEWAY_CANDIDATE_PREVIEW.md).

## Penerapan tepat yang mengikuti perbaikan tersebut

1. Sasaran tetap VM `DFIR-RTR2-01` yang sama. Simpan konfigurasi SoftEther, pekerjaan startup, aturan firewall serta hash binary lama secara privat sebelum pergantian.
2. Gunakan kembali sertifikat/CA dan identitas/kata sandi SSTP lab yang sama. Tetapkan pasangan alamat PPP privat pengelola `10.203.21.1` dan router `10.203.21.3` melalui konfigurasi resmi Accel-PPP. Hanya satu peer lab boleh masuk.
3. Tambahkan tepat lima aturan pada rantai firewall milik tugas untuk antarmuka `nnstp+`: izin keluar API-SSL 8729 ke `.3`, penolakan keluar lainnya, penolakan masuk baru, serta penolakan penerusan dua arah. Aturan lama dipertahankan dan IPv4 forwarding tetap 0.
4. Ganti hanya daemon gateway pada port 443 VM. Alamat/port Windows, penerusan VirtualBox dan konfigurasi klien SSTP MikroTik tidak diubah. Router akan menyambung kembali secara otomatis; tidak ada perintah tulis RouterOS atau siklus disable/enable klien baru.
5. Baca ulang rute, peer, identitas/API-SSL serta isolasi. Jika gagal, hentikan kandidat dan pulihkan layanan/aturan milik tugas dari cadangan setelah keadaan dibaca ulang.
6. Sesudah penerapan langsung lulus, arahkan pekerjaan startup lab yang sama ke konfigurasi baru dan uji pemulihan melalui satu boot Ubuntu. Tidak mengubah kernel, image VM, RouterOS atau jalur admin.

Otorisasi ini tidak memperluas sumber API pada router, hak akun baca, akses LAN/default route, NAT, ketentuan dua peer atau matriks versi. Pengguna mengonfirmasi **belum ada perangkat kedua**; pengujian RouterOS 6 dan dua peer tetap menunggu perangkat. VS-021 tetap IN_PROGRESS. Tidak ada otorisasi push baru.
