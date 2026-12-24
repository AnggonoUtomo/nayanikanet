# Usulan profil khusus SSTP lab

Status: APPROVED
Task-ID: TASK-NN-021
Tanggal: 24 Desember 2026

## Hasil yang sudah terbukti

SSTP `nn-vs021-lab` pada RB951Ui-2HnD RouterOS 7.25.3 sudah tersambung dengan verifikasi sertifikat dan nama/IP server aktif. IP router `10.203.21.3` sudah terbaca. Program Linux di Ubuntu berhasil membaca identitas melalui API-SSL; sidik perangkat sama dengan jalur langsung. Cadangan terenkripsi dan ekspor konfigurasi sudah diunduh serta dicatat hash-nya secara privat.

Pada gateway SoftEther 4.44 Build 9807, jalur IP belum melayani permintaan masuk sebelum ada paket IP pertama dari router. Satu ping router ke `10.203.21.1` membuat pembacaan API berhasil. Firewall gateway tetap menolak ping tersebut; yang diperlukan adalah pengiriman paket awal, bukan balasan ping. Pembatasan API-SSL tidak dilonggarkan.

## Perubahan tambahan yang dimintakan persetujuan

Tambahkan **satu profil PPP khusus tunnel lab** bernama `nn-vs021-lab`. PPP adalah protokol dasar koneksi SSTP. Ini merupakan objek konfigurasi persisten tambahan, sehingga memerlukan persetujuan khusus. Pada pengajuan awal, upaya penerapannya ditolak peninjauan izin otomatis sebelum perintah dijalankan. Persetujuan eksplisit berikutnya mencakup objek tambahan ini.

Pengguna kemudian memberi persetujuan eksplisit pada 24 Desember 2026: **"ok, tambahkan profil khusus SSTP diijinkan"**. [APPROVAL](APPROVAL.md) mencatat cakupan tambahan. Status APPROVED adalah izin penerapan; hasil aktual akan dicatat terpisah setelah pemeriksaan dan pengujian.

Profil hanya dipakai antarmuka SSTP `nn-vs021-lab`, tanpa pengguna/profil PPPoE pelanggan atau perubahan profil bawaan. Pengaturan yang diusulkan:

```routeros
/ppp profile add name=nn-vs021-lab comment="NN-VS021 SSTP only" use-encryption=yes use-compression=no use-ipv6=no use-mpls=no change-tcp-mss=yes on-up={ :delay 1s; /ping address=10.203.21.1 interface=nn-vs021-lab count=1 size=32 }
```

`on-up` adalah tindakan tetap setelah tunnel tersambung. Tindakannya hanya menunggu satu detik dan mengirim satu paket kecil ke gateway lab. Tidak ada perintah dari pengguna aplikasi, penjadwal berkala, akun baru, atau perubahan izin akun baca.

Sesudah objek diverifikasi, ubah properti `profile` hanya pada SSTP lab dari `default-encryption` ke profil baru. Uji ulang membutuhkan satu putus/sambung tambahan jika pengujian manual sebelumnya sudah selesai. Catat jumlah putus/sambung aktual; jangan mengganti bukti manual menjadi bukti otomatis.

## Pemeriksaan dan risiko

- Cocokkan identitas router dengan hasil privat sebelum menulis. Pastikan nama profil belum digunakan dan tidak dirujuk akun PPPoE.
- Pastikan CA, verifikasi sertifikat/nama, sumber API-SSL dan izin `read,api` tetap sama.
- Baca ulang profil dan ikatan antarmuka; pastikan seluruh akun serta profil pelanggan lama tetap sama.
- Uji koneksi ulang tanpa ping manual, lalu pembacaan identitas/API-SSL dari Ubuntu.
- Risiko dibatasi pada tunnel lab: kesalahan skrip dapat membuat pemicu awal gagal. Jangan menjalankan ulang penerapan tanpa membaca keadaan sebelumnya.

## Pemulihan

Nonaktifkan hanya SSTP lab, kembalikan `profile=default-encryption`, lalu aktifkan kembali bila masih digunakan. Hapus profil baru hanya setelah tidak dirujuk antarmuka/akun apa pun. Jangan mengubah profil bawaan atau akun/profil PPPoE pelanggan. Pada konfigurasi tanpa profil tambahan, paket awal tetap dapat dikirim manual untuk pengujian.

Persetujuan ini tidak menutup VS-021, tidak mengizinkan target RouterOS 6 baru, perubahan versi perangkat, penulisan PPPoE pelanggan, atau aktivasi mode tunnel pada aplikasi.

## Hasil penerapan

Profil dan satu sambung ulang tambahan sudah lulus, tanpa pemicu manual. [Laporan profil](ROUTER_LAB_PROFILE_REPORT.md) mencatat cadangan, satu paket otomatis, 23 pemeriksaan dan batas hasil. Persetujuan ini sudah dipenuhi; status seluruh VS tetap IN_PROGRESS.
