# Panduan reset pabrik router lab

Status: READY_FOR_USER
Task-ID: TASK-NN-LAB-001

Pengguna sudah menyetujui reset satu router lab sebelum penyiapan API-SSL. Panduan ini belum menjadi bukti bahwa reset sudah dijalankan. Alat saat ini tidak mengendalikan jendela Winbox pengguna.

## Cadangkan konfigurasi

1. Pastikan sesi Winbox terhubung ke RB951Ui-2HnD lab yang dimaksud. Sambungkan komputer ke port LAN 2-5 agar tetap dapat masuk setelah konfigurasi bawaan dipulihkan.
2. Buka Files > Backup. Gunakan nama sebelum-reset-nusanet-20261222 dan isi kata sandi cadangan secara privat. Jangan mengirim kata sandi atau isi cadangan melalui chat.
3. Unduh berkas .backup ke folder privat storage/app/private/router-lab/TASK-NN-LAB-001/backups dalam workspace ini. Folder sudah disiapkan dan diabaikan Git. Pastikan unduhan ada dan ukurannya tidak nol sebelum reset. Cadangan otomatis saat reset merupakan salinan tambahan pada router, bukan pengganti unduhan ini.

## Jalankan reset

Buka New Terminal di Winbox, lalu jalankan satu kali:

```routeros
/system reset-configuration no-defaults=no keep-users=no skip-backup=no
```

Jika terminal meminta konfirmasi, jawab y. Opsi tersebut menerapkan konfigurasi bawaan, tidak mempertahankan akun lama dan tetap membuat cadangan otomatis. Konfigurasi lama, termasuk konfigurasi PPP yang mungkin ada, akan dihapus. Router melakukan reboot dan sesi Winbox terputus. Reset konfigurasi tidak memperbarui versi RouterOS.

Jangan mengulang reset hanya karena koneksi terputus. Tunggu router selesai menyala kembali.

## Masuk kembali

Buka Neighbors pada Winbox dan pilih alamat MAC perangkat lab yang sama dari sisi LAN. Gunakan kredensial bawaan perangkat; periksa label perangkat bila diminta kata sandi bawaan. Jangan menebak berulang kali. Jika muncul jendela konfigurasi bawaan, pilih OK agar konfigurasi tersebut dipertahankan.

Setelah masuk, tetapkan kata sandi admin secara privat bila masih memakai kredensial bawaan. Beri tahu bahwa reset selesai dan Winbox sudah terhubung kembali, tanpa mengirim kata sandi. Penyiapan sertifikat dan akun baca dimulai sesudah keadaan setelah reset diketahui.

## Acuan

- [Reset konfigurasi MikroTik](https://manual.mikrotik.com/docs/cli-reference/system/reset-configuration/).
- [Pengelolaan konfigurasi dan cadangan MikroTik](https://manual.mikrotik.com/docs/getting-started/configuration-management/).
- [Panduan perangkat RB951](https://help.mikrotik.com/docs/spaces/UM/pages/16351546/RB951-series).
