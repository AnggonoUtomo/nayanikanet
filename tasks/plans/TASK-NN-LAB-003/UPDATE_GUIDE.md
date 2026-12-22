# Panduan - Peningkatan router lab ke RouterOS 7

**Status 22 Desember 2026: upgrade dan pengujian baca NusaNet pada 7.25.3 sudah lulus.** Jam pascapemasangan sempat salah dan telah diperbaiki pengguna. Langkah pemasangan di bawah adalah riwayat panduan; jangan dijalankan ulang. Lihat [laporan](REPORT.md).

Rencana [TASK-NN-LAB-003](PLAN.md) telah disetujui melalui instruksi pengguna. Sasaran hanya RB951Ui-2HnD lab yang sama, dari 6.49.24 ke **7.25.3 stable, mipsbe**. Pengguna menjalankan langkah Winbox; agen memeriksa paket, cadangan dan hasil. Jangan mereset konfigurasi.

## 1. Buat cadangan terbaru

Tetap gunakan Ethernet ke port LAN dan pastikan daya router stabil. Pada Winbox yang tersambung ke router lab:

1. Buka **Files > Backup**.
2. Isi **Name**: `nusanet-before-v7-20261222`.
3. Isi **Password** dengan kata sandi cadangan pilihan sendiri. Simpan privat; jangan kirim ke chat. Jangan centang **Don't Encrypt**.
4. Klik **Backup** dan tunggu berkas `.backup` muncul.
5. Buka **New Terminal**, lalu jalankan perintah RouterOS 6 ini:

```routeros
/export hide-sensitive file=nusanet-before-v7-20261222
```

6. Unduh kedua berkas dari Files:

```text
nusanet-before-v7-20261222.backup
nusanet-before-v7-20261222.rsc
```

Simpan pada folder komputer yang telah disiapkan:

```text
C:\laragon\www\nayanikabillingnet\storage\app\private\router-lab\TASK-NN-LAB-003\backups
```

Jika Winbox menyimpan ke Downloads, salin kedua berkas ke folder tersebut melalui Explorer. Jangan mengirim isi berkas ke chat. Beri tahu agen setelah keduanya tersedia; agen memeriksa ukuran/checksum. Berkas pada router saja belum memenuhi syarat cadangan lokal. Cadangan lama sebelum pembaruan 6.49.24 tidak menggantikan cadangan keadaan terbaru ini.

**Berhenti di tahap ini sampai agen memastikan cadangan lokal dan kedua paket lengkap.**

## 2. Periksa kesiapan pemasangan

Paket yang dipilih berdasarkan halaman resmi perangkat:

```text
routeros-7.25.3-mipsbe.npk
wireless-7.25.3-mipsbe.npk
```

Keduanya disimpan agen dalam folder privat `TASK-NN-LAB-003\packages`. Paket wireless harus ikut dengan versi sama agar konfigurasi Wi-Fi v6 tetap tersedia pada v7. Jangan memilih paket ARM/SMIPS/MIPS-LE, wifi-qcom atau berkas RouterBOOT. Agen mencatat asal HTTPS, ukuran dan checksum; jangan memasang sebelum hasil unduhan dinyatakan cocok.

Sebelum unggah, agen meminta/membaca keadaan perangkat yang diperlukan sebagai pembanding: versi/paket, identitas, PPP, jam serta layanan/sertifikat. Jangan menghapus CA atau mengganti akun baca. Tidak ada akun admin baru yang perlu diberikan ke agen.

## 3. Unggah dua paket dan reboot pemasangan

Tahap ini hanya dijalankan setelah kesiapan dinyatakan lulus.

1. Buka **Files** Winbox pada router lab yang sama.
2. Unggah **kedua** NPK dari folder packages ke direktori utama Files, di luar subfolder.
3. Tunggu kedua transfer selesai. Nama, versi dan ukuran harus sesuai catatan agen.
4. Jalankan **System > Reboot**, lalu setujui reboot pemasangan yang sudah direncanakan.
5. Tunggu router kembali dan sambungkan Winbox melalui Ethernet. Sambungan terputus saat reboot adalah hal yang diharapkan. Jangan mematikan daya, menekan reset atau mengulang reboot ketika proses belum diketahui.

## 4. Periksa hasil setelah kembali tersambung

Jalankan pembacaan berikut pada Terminal, lalu kirim hasilnya tanpa rahasia:

```routeros
/system resource print
/system package print without-paging
/system clock print
/ip service print detail where name="api-ssl"
/certificate print where name~"nusanet-lab-"
/log print without-paging where message~"install|upgrade"
/log print without-paging where topics~"error|critical"
```

Versi routeros dan wireless harus 7.25.3; model tetap sama. Agen membandingkan sumber akses, sertifikat serta hasil konversi konfigurasi. Jangan mengubah pengaturan lain bila ada perbedaan. Nilai paket IPv6 yang sebelumnya nonaktif pada v6 tidak dianggap otomatis sama pada struktur paket v7; catat hasil nyata.

## 5. Uji NusaNet sesudah peningkatan

Agen menguji TLS, login read,api dan penemuan PPP melalui connector lokal serta aplikasi. Kredensial DPAPI tetap memakai akun Windows pemiliknya. Bukti v6 dipertahankan sebagai riwayat, bukti v7 disimpan terpisah. Jika akun atau sesi PPP masih kosong, hasil itu tidak disebut bukti pembacaan akun/sesi berisi data. Status penerimaan penuh VS-019 mengikuti matriks, bukan hanya keberhasilan memasang v7.

Jika perangkat gagal tersambung atau ada galat pemasangan, catat hasil terlebih dahulu. Pemulihan cadangan, downgrade, Netinstall, reset dan RouterBOOT memerlukan pembahasan tersendiri; tidak dijalankan otomatis.

## Acuan

- [Paket resmi perangkat](https://mikrotik.com/product/RB951Ui-2HnD).
- [Peningkatan ke v7](https://manual.mikrotik.com/docs/getting-started/upgrading-to-v7/).
- [Cadangan](https://manual.mikrotik.com/docs/getting-started/configuration-management/backup/).
