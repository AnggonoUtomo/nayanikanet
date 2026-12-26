# Tugas dan diagnostik connector

Pembaruan VS-023: paket terkini 0.5.0 menambah tugas tulis per pelanggan melalui akses terpisah. Bagian diagnostik/penemuan pada panduan ini tetap hanya membaca. Lihat [penyiapan operasi pelanggan](../network/NETWORK_JOBS_SETUP.md) dan [batas kesesuaian produksi](../network/PRODUCTION_COMPATIBILITY.md). Hasil lama yang disebutkan tetap bukti historis.


Acuan VS-019: program terkini 0.4.0, pembacaan router terpisah tanpa penulisan. Lihat [protokol baca router](../connector/ROUTER_READ_PROTOCOL.md). Bagian VS-016/017/018 di bawah tetap menjelaskan cakupan tahapnya.
Menu **Tugas Jaringan** saat ini menyediakan diagnostik program Local Connector, yaitu pemeriksaan program lokal tanpa menghubungi router. Ini bukan perintah penghentian/pemulihan PPPoE. Pendaftaran dan penemuan router mengikuti VS-019; operasi pelanggan mengikuti VS-023.

## Hak akses

Admin Jaringan meminta, membaca, membatalkan tugas tertunda dan mengunduh diagnostik. Owner membaca dan mengunduh hasil. Admin/Kasir tidak mendapat menu tugas. Pusat membuka Tugas dan diagnostik dari halaman Connector; permintaan/pembatalan/unduhan memerlukan izin platform.connectors.diagnose. Sesi dukungan hanya membaca sesuai target tanpa perubahan atau ekspor. Kontrol tanpa izin disembunyikan, dan server selalu memeriksa ulang kewenangan.

## Meminta dan membaca hasil

1. Pasangkan program terkini **0.4.0** pada profil Local Connector yang sudah disetujui pusat. Tugas diagnostik menerima seri **0.3.x/0.4.x/0.5.x, protokol 1**; pembacaan router memerlukan 0.4.x. Ikuti [pemasangan](LOCAL_CONNECTOR_SETUP.md) dan [layanan](LOCAL_CONNECTOR_HEALTH.md).
2. Buka Tugas Jaringan, tekan Minta diagnostik, pilih instalasi dan isi alasan. Bila belum ada instalasi yang sah, pasangkan dahulu. Jangan memasukkan kredensial ke alasan.
3. Jalankan run pada perangkat. Program mengirim sinyal, meminjam tugas, mengonfirmasi lalu mengirim hasil yang aman. Perintah jobs menjalankan satu putaran yang sama. Jangan menjalankan beberapa proses pada identitas yang sama.
4. Tekan Muat ulang tugas. Klik nama tugas untuk membaca kode, batas waktu, alasan dan percobaan. Tabel menyediakan pencarian, penyaring, paginasi dan tampilan pribadi. Waktu diamati menunjukkan kapan halaman dibaca.
5. Unduh diagnostik aman jika hasil tersedia dan akun memiliki izin. JSON, yaitu bentuk data terstruktur, hanya memuat ID tugas/operator/connector, jenis, status/kode, versi/platform/protokol, keadaan penyimpanan dan waktu. Tidak membawa alamat, nama pengguna, kata sandi, jalur berkas atau respons mentah router. Alasan pengguna juga tidak dimasukkan ke ekspor diagnostik.

Diagnostik lokal boleh pada profil PAIRING yang telah disetujui, karena tidak menjalankan operasi router. Hasil Selesai hanya berarti pemeriksaan program selesai. **Router tetap Belum diketahui dan profil tidak otomatis aktif.** Program 0.2.x masih dapat mengirim sinyal, tetapi tidak memenuhi versi minimum tugas.

| Keadaan | Arti |
|---|---|
| Tertunda | Tugas menunggu peminjaman |
| Menunggu koneksi | Belum ada sinyal/kondisi yang layak atau perlu peminjaman baru |
| Menunggu konfirmasi | Satu peminjaman sudah dicatat; program belum mengonfirmasi |
| Berjalan | Program sudah mengonfirmasi kemungkinan pelaksanaan |
| Perlu pemeriksaan | Hasil pelaksanaan belum diketahui; tidak diulang otomatis |
| Selesai | Diagnostik lokal selesai dengan kode COMPLETED |
| Gagal | Penyimpanan tidak tersedia atau batas tugas habis sebelum pelaksanaan |
| Dibatalkan | Tugas dihentikan sebelum berjalan atau akses instalasi dicabut |
| Digantikan | Ada keputusan/tugas yang lebih baru atau izin/profil berubah |

Tugas berlaku **sepuluh menit** dan peminjaman paling lama **60 detik**, tidak melewati batas tugas. Versi, sinyal, izin pelaku, profil dan instalasi diperiksa ulang. Permintaan baru menggantikan tugas connector itu yang belum selesai. Batalkan tugas melalui popup beralasan hanya sebelum konfirmasi pelaksanaan; data usang meminta muat ulang.

## Bila proses terputus

Peminjaman yang belum dikonfirmasi boleh ditawarkan kembali dengan ID baru. Setelah konfirmasi, program/server tidak menganggap operasi aman untuk diulang. Jika waktu habis atau proses kembali dengan catatan STARTED, hasil menjadi EXECUTION_UNKNOWN, yaitu pelaksanaan belum dapat dipastikan. Bahkan jika jurnal lokal hilang, penawaran yang sudah dikonfirmasi tidak memberi izin menjalankan ulang.

Hasil yang sudah selesai disimpan pada jurnal lokal sebelum dikirim. Sambungan terputus hanya menyebabkan pengiriman hasil dicoba kembali, bukan pelaksanaan ulang. Hasil sama tidak menggandakan pengamatan/audit. Hasil dengan lease, tenant, profil, instalasi atau keputusan lama ditolak. Periksa perangkat sebelum membuat permintaan baru. Jangan menghapus jurnal untuk memaksa tugas berjalan.

## Penyimpanan kredensial router lokal

Program menyediakan **secret-put** untuk menyimpan/merotasi kredensial secara lokal. Fitur ini belum menguji atau menghubungi router. Gunakan akun OS pemilik identitas dan hentikan proses run/service lebih dahulu karena kunci proses mencegah penulisan bersamaan.

```text
nusanet-connector-windows-amd64.exe secret-put --state-dir DIREKTORI_PRIVAT --ref router-kantor
```

Masukkan satu objek JSON melalui stdin, yaitu masukan standar proses: host, port, username dan password. Referensi lokal hanya huruf kecil, angka, garis bawah atau tanda hubung, maksimal 64 karakter. Jangan menaruh kata sandi pada argumen, riwayat perintah, catatan atau tangkapan layar. Gunakan pembaca masukan rahasia atau alat lokal yang mengirim ke stdin tanpa mencatat isi; jangan mengetik JSON rahasia ke terminal yang merekam masukan. Tidak ada perintah untuk menampilkan kembali isi rahasia.

Gunakan PowerShell 7 dengan keluaran UTF-8 agar karakter kredensial tidak berubah saat melewati stdin. Contoh PowerShell berikut meminta kredensial melalui bidang kata sandi tersembunyi, lalu mengirim JSON langsung ke program. Ganti jalur dan referensi sesuai perangkat; jangan mengganti variabel kata sandi dengan nilai literal.

```powershell
$routerCredential = Get-Credential -Message 'Kredensial RouterOS lokal; tidak dikirim ke cloud'
$routerRecord = @{ host = (Read-Host 'Host router lokal'); port = 8729; username = $routerCredential.UserName; password = $routerCredential.GetNetworkCredential().Password }
$routerRecord | ConvertTo-Json -Compress | & '.\nusanet-connector-windows-amd64.exe' secret-put --state-dir 'C:\ProgramData\NusaNetConnector' --ref router-kantor
$routerRecord.Clear()
Remove-Variable routerRecord, routerCredential
```

Windows memakai DPAPI akun berjalan. Linux memakai AES-256-GCM melalui pustaka standar Go, dengan kunci acak pada router-vault.key, berkas 0600 dan direktori 0700. Kunci Linux berada pada perangkat; pembatasan akun/berkas OS tetap wajib. Perlindungan ini tidak dimaksudkan melindungi dari administrator yang menguasai perangkat beserta kuncinya. Jangan mengirim direktori ini ke cloud atau cadangan aplikasi web.

Kredensial tersimpan pada router-secrets, jurnal pada job-journal.dat dan kunci proses pada connector.lock. Semua bersifat privat. Jalur simbolik/izin tidak aman atau berkas rusak ditolak. Kunci Linux yang hilang ketika data masih ada tidak dibuat ulang diam-diam. Kesalahan jurnal menghasilkan LOCAL_STATE_UNAVAILABLE dan menghentikan program dengan kode 2; periksa penyebab, jangan menghapus data untuk melewati pemeriksaan.

Rotasi memakai secret-put dengan referensi yang sama, setelah layanan dihentikan. Program menulis berkas sementara privat, melakukan sinkronisasi lalu menggantinya. Tidak ada kredensial RouterOS yang masuk konfigurasi cloud, API tugas atau ekspor. Pembacaan/penulisan RouterOS tetap tahap berikutnya.

## Batas pengujian

Windows diuji langsung terhadap Laravel/PostgreSQL lokal melalui HTTPS dengan CA terpercaya, termasuk tugas dari UI, proses latar dan penyimpanan DPAPI dengan data sintetis. Tes proses Go membuktikan pemulihan setelah berhenti mendadak tanpa pelaksanaan ulang. Linux berhasil dibangun; pelaksanaan Linux, systemd/SCM aktual, mati listrik dan operasi router belum diverifikasi. Contoh riwayat dua operator dibatalkan dengan kode DEMO_NO_EXECUTION; contoh tersebut bukan bukti pelaksanaan.

Lihat [protokol tugas](../connector/CONNECTOR_TASK_PROTOCOL.md) untuk aturan teknis dan [API](../api/connector-openapi.yaml) untuk bentuk kiriman.
