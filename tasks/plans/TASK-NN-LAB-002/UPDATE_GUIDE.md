# Panduan pembaruan RouterOS 6 router lab

Pembaruan ke 6.49.24 sudah disetujui pengguna. Rencana dan batas perubahan mengikuti [PLAN](PLAN.md). Nama folder privat pada panduan ini tidak memuat kata sandi. Tindakan Winbox dijalankan pengguna karena alat agen belum mengendalikan aplikasi tersebut.

## 1. Periksa paket yang terpasang

Jalankan melalui Terminal Winbox dan kirim hasilnya:

```routeros
/system package print without-paging
```

Inventaris yang dikirim pengguna pada 22 Desember 2026 menunjukkan bundel routeros-mipsbe 6.42.3 beserta sepuluh paket komponennya; ipv6 berstatus nonaktif. Pilihan pembaruan adalah bundel routeros-mipsbe-6.49.24.npk. Pertahankan status/konfigurasi paket yang ada. Hasil inventaris ini menentukan paket yang diperlukan. Sasaran harus tetap mipsbe/6.49.24. Jangan memilih paket hanya berdasarkan nama model atau mengunggah paket sebelum inventaris ditinjau.

## 2. Cadangkan keadaan saat ini

Pada Winbox, buka Files lalu Backup. Gunakan nama nusanet-before-6-49-24-20261222 dan isi kata sandi cadangan secara privat. Simpan kata sandi sendiri; jangan mengirimkannya melalui chat. Pastikan cadangan memakai perlindungan kata sandi.

Jalankan pula ekspor dengan penyembunyian isian sensitif yang didukung RouterOS 6:

```routeros
/export hide-sensitive file=nusanet-before-6-49-24-20261222
```

Unduh berkas .backup serta .rsc dari Files ke folder berikut:

```text
C:\laragon\www\nayanikabillingnet\storage\app\private\router-lab\TASK-NN-LAB-002\backups
```

Berkas ekspor tetap diperlakukan sebagai berkas privat walaupun memakai hide-sensitive. Agen memeriksa keberadaan, ukuran dan checksum lokal tanpa menampilkan isinya. Jangan mengunggah paket atau reboot sebelum cadangan lokal diperiksa. Cadangan ini merekam keadaan sesudah penyiapan sertifikat, terpisah dari reset lama.

## 3. Siapkan paket resmi

Sesudah inventaris diterima, agen menyiapkan paket 6.49.24/mipsbe yang diperlukan dari HTTPS resmi MikroTik di folder privat packages pada tugas ini. Nama, sumber, ukuran serta SHA-256 dicatat; bandingkan checksum resmi bila tersedia. Checksum lokal saja bukan bukti keaslian paket.

Paket routeros-mipsbe-6.49.24.npk sudah tersedia lokal (12.400.710 byte); [bukti unduhan dan SHA-256](evidence/package-download.json). Cadangan lokal .backup 49.443 byte dan .rsc 10.115 byte sudah ditemukan, tidak kosong dan checksum dicatat; [bukti pemeriksaan](evidence/backup-ready-local-check.json). Pemulihan belum diuji. Jika berkas sasaran tidak tersedia atau ada paket/versi yang tidak sesuai, hentikan sebelum unggah. Pemilihan paket tidak boleh berubah ke RouterOS 7 atau versi lain tanpa peninjauan.

## 4. Pasang melalui Winbox

Inventaris, paket dan keberadaan cadangan lokal sudah diperiksa; tahap unggah/reboot dapat dilanjutkan sesuai persetujuan. Setelah agen menyampaikan berkas unggahan yang tepat, unggah melalui Files ke direktori utama router. Pastikan transfer selesai sebelum reboot pemasangan. Daya dan kabel Ethernet harus tetap terhubung.

Reboot memutus Winbox/API sementara. Tunggu perangkat kembali lalu sambungkan lagi melalui jalur LAN yang sama. Jangan mengulang reset/reboot hanya karena sesi terputus. Tidak ada perintah RouterBOOT, reset atau Netinstall dalam tahap ini.

## 5. Periksa hasil

Setelah perangkat kembali, ambil hasil versi/paket, jam, log pemasangan, layanan API-SSL dan sertifikat. Agen kemudian menguji TLS minimum 1.2 dengan CA yang sudah diverifikasi. Perubahan versi membenarkan pengujian ulang TLS; tes perangkat lunak yang tidak berubah tidak diulang.

Pembaruan berhasil bila versi/paket sasaran terbukti dan perangkat dapat diakses. TLS harus dinilai terpisah dari pemasangan paket. Jika ada kegagalan, hentikan dan catat keadaan sebelum menentukan langkah pemulihan. Penerimaan VS-019 tetap mengikuti matriks perangkat yang diwajibkan.

## Acuan

- [Pembaruan MikroTik](https://manual.mikrotik.com/docs/getting-started/installation-and-upgrade/upgrade/).
- [Cadangan MikroTik](https://manual.mikrotik.com/docs/getting-started/configuration-management/backup/).
