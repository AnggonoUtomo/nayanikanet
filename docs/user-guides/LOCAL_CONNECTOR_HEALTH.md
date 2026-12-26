# Sinyal berkala dan layanan Local Connector

Pembaruan VS-023: paket terkini 0.5.0 menambah tugas tulis per pelanggan melalui akses terpisah. Bagian diagnostik/penemuan pada panduan ini tetap hanya membaca. Lihat [penyiapan operasi pelanggan](../network/NETWORK_JOBS_SETUP.md) dan [batas kesesuaian produksi](../network/PRODUCTION_COMPATIBILITY.md). Hasil lama yang disebutkan tetap bukti historis.


Acuan VS-019: program terkini 0.4.0, pembacaan router terpisah tanpa penulisan. Lihat [protokol baca router](../connector/ROUTER_READ_PROTOCOL.md). Bagian VS-016/017/018 di bawah tetap menjelaskan cakupan tahapnya.
Gunakan program terkini **0.4.0** pada Windows atau Linux amd64. Seri sinyal kompatibel **0.2.x/0.3.x/0.4.x/0.5.x, protokol 1**; diagnostik dan pembacaan router memiliki syarat versi tersendiri. Ikuti [pemasangan identitas](LOCAL_CONNECTOR_SETUP.md) dahulu. Program lama 0.1.0 tidak memenuhi versi minimum sinyal. Checksum unduhan bukan tanda tangan penerbit. Pengujian perangkat nyata dan penggunaan lapangan Linux belum dinyatakan lulus.

## Membaca kondisi

Buka Pemasangan Connector pada operator atau Connector pada pusat. Owner/Admin Jaringan dapat memasangkan dan mencabut; Admin membaca; Kasir tidak memiliki menu. Dukungan hanya membaca sesuai target. Tidak ada izin baru pada tahap ini.

Klik nama instalasi untuk melihat waktu sinyal diterima cloud, waktu laporan perangkat, versi/protokol, kondisi program dan sidik publik. Waktu pengamatan menunjukkan kapan halaman dimuat; tekan **Muat ulang kondisi** untuk keadaan terbaru. Penyaring dan urutan Status memakai kondisi yang dihitung pada server, bukan status lama yang tertinggal pada tabel database.

| Kondisi | Arti |
|---|---|
| ONLINE | Cloud menerima sinyal paling lama 90 detik lalu |
| STALE | Sinyal lebih dari 90 sampai 300 detik lalu |
| OFFLINE | Sinyal lebih dari 300 detik lalu atau belum pernah diterima |
| INCOMPATIBLE_VERSION | Instalasi sah melaporkan versi/protokol di luar seri yang diterima; penulisan diblokir |
| REVOKED | Akses instalasi dicabut; kredensial lama ditolak |

Kondisi program READY berarti program siap mengirim sinyal, sedangkan DEGRADED berarti program melaporkan gangguan lokal. Cloud hanya menerima dua kode ini; tidak menerima pesan bebas atau rahasia. **ONLINE bukan bukti router sehat.** Jalur koneksi, router dan tugas tetap Belum diketahui. Sinyal tidak mengaktifkan profil, mengubah penagihan, memulihkan layanan pelanggan atau menjalankan tugas jaringan.

## Menjalankan program

Gunakan akun OS, yaitu akun sistem operasi, yang memiliki identitas pemasangan. Contoh berikut menggunakan nama program Linux; pada Windows gunakan berkas .exe.

```sh
./nusanet-connector-linux-amd64 heartbeat --state-dir /var/lib/nusanet-connector
./nusanet-connector-linux-amd64 run --state-dir /var/lib/nusanet-connector
```

heartbeat mengirim sekali. run langsung mengirim, lalu mengulang setiap sekitar 30–33 detik. Gangguan sementara dicoba lagi dengan jeda 5, 10, 20, 40, lalu paling lama 60 detik, ditambah variasi acak sampai tiga detik. UUID dan waktu dibuat baru setiap percobaan. Respons hilang aman untuk dicoba dengan sinyal baru, karena sinyal tidak menulis router. Jangan menjalankan beberapa proses untuk identitas yang sama.

Ctrl+C menghentikan run. Linux juga menerima SIGTERM, sinyal berhenti dari systemd. Permintaan HTTP yang berlangsung dibatalkan saat berhenti. Penolakan permanen seperti akses dicabut, profil/modul dinonaktifkan, waktu tidak sah atau versi tidak kompatibel menghentikan proses dengan kode 2; periksa penyebab sebelum memulai ulang. Gangguan DNS/TLS/jaringan dicoba kembali tanpa mencetak respons atau kredensial mentah.

Untuk pembaruan 0.1.0 ke 0.2.0: hentikan proses lama, cocokkan checksum, ganti program, lalu jalankan heartbeat/run memakai direktori identitas yang sama dan akun pemiliknya. Tidak perlu menyalin kunci atau meminta token baru. identity tetap tidak memperbarui sinyal. Program tidak memperbarui dirinya sendiri.

## Layanan Windows

Program menyediakan perintah service melalui Windows SCM, yaitu pengelola layanan Windows. Penyiapan ini dilakukan administrator komputer secara sengaja; aplikasi web tidak memasang layanan otomatis.

1. Siapkan akun layanan khusus dengan hak masuk sebagai layanan. Buat direktori privat yang hanya dapat dibaca akun tersebut serta administrator. Letakkan program pada direktori yang tidak dapat diubah pengguna biasa.
2. Jalankan init/pair/heartbeat **sebagai akun layanan itu**, dengan --state-dir berupa jalur absolut, misalnya C:\ProgramData\NusaNetConnector. DPAPI terikat akun tersebut; identitas dari akun interaktif lain tidak dapat langsung dipakai. Jika memakai --ca, simpan CA terpercaya pada jalur absolut yang dapat dibaca akun layanan. Jangan menyalin kata sandi/kunci ke cloud.
3. Pada PowerShell administrator, buat layanan dengan perintah di bawah. Get-Credential meminta akun/kata sandi secara interaktif; jangan menaruh kata sandi pada argumen, dokumen atau log.

```powershell
$credential = Get-Credential
New-Service -Name NusaNetConnector -DisplayName 'NusaNet Local Connector' -BinaryPathName '"C:\Program Files\NusaNetConnector\nusanet-connector-windows-amd64.exe" service --state-dir "C:\ProgramData\NusaNetConnector"' -Credential $credential -StartupType Automatic
Remove-Variable credential
sc.exe failure NusaNetConnector reset= 86400 actions= restart/10000/restart/30000/restart/60000
sc.exe failureflag NusaNetConnector 0
Start-Service NusaNetConnector
Get-Service NusaNetConnector
```

Periksa sinyal pada web sesudah mulai. Hentikan dengan Stop-Service NusaNetConnector, mulai ulang dengan Restart-Service NusaNetConnector. Untuk menghapus pemasangan, hentikan lalu jalankan sc.exe delete NusaNetConnector. Menghapus layanan tidak mencabut identitas; cabut akses melalui web bila perangkat diganti. Jangan menghapus identitas sebelum memastikan keputusan penggantian.

Konfigurasi pemulihan SCM di atas untuk proses yang berhenti mendadak. Penolakan akses/versi dilaporkan sebagai berhenti terkontrol agar tidak terus dimulai ulang. Jalankan run secara interaktif dengan akun yang sama bila perlu memeriksa pesan aman. Perintah service yang dijalankan langsung dari terminal akan ditolak; ini bukan kegagalan pemasangan identitas.

## Layanan Linux dengan systemd

Gunakan akun nusanet-connector tanpa hak administrator. Letakkan program pada /opt/nusanet-connector, identitas pada /var/lib/nusanet-connector milik akun tersebut, direktori 0700 dan berkas 0600. Jalankan init/pair/heartbeat sebagai akun itu. CA tambahan, bila dipakai, harus berupa jalur absolut yang dapat dibaca layanan, di luar direktori rumah yang dibatasi unit.

Salin [contoh unit](../../connector/nusanet-connector.service) ke /etc/systemd/system/nusanet-connector.service setelah memeriksa jalur dan akun. Jalankan sebagai administrator:

```sh
systemctl daemon-reload
systemctl enable --now nusanet-connector
systemctl status nusanet-connector
journalctl -u nusanet-connector --since today
systemctl restart nusanet-connector
systemctl stop nusanet-connector
```

Unit mencoba ulang proses yang gagal, tetapi kode keluar 2 tidak dimulai ulang otomatis. Untuk menghapus pemasangan: systemctl disable --now nusanet-connector, hapus hanya unit yang dipasang, lalu systemctl daemon-reload. Identitas tetap privat dan pencabutan dilakukan melalui web. Jangan menyalin identitas antarperangkat.

## Bila sinyal terlambat

Periksa proses layanan/akun/izin identitas, sambungan HTTPS keluar, DNS, CA/TLS dan waktu perangkat. Server menerima waktu paling lama lima menit lampau atau 30 detik mendatang, tetapi waktu laporan harus lebih baru daripada laporan terakhir. Laporan lama atau UUID berulang ditolak dan tidak mengganti sinyal terbaru. Betulkan jam sebelum mencoba ulang; jangan menonaktifkan pemeriksaan TLS.

Versi/protokol tidak kompatibel hanya dicatat setelah kredensial serta tanda tangan sah. Respons menyebut versi minimum; tidak memberi izin penulisan. Setelah program kompatibel mengirim laporan baru, kondisi dapat kembali ONLINE. Pencabutan tidak dapat dipulihkan dengan sinyal baru; pasangkan pengganti secara sengaja.

## Batas bukti tahap VS-017

Program Windows diuji terhadap aplikasi lokal melalui HTTPS CA terpercaya. Build Windows/Linux dan pengujian loop tersedia. Pemasangan SCM Windows serta pelaksanaan systemd/Linux pada komputer layanan belum diuji; lakukan pemeriksaan layanan aktual pada lingkungan pemasangan sebelum mengandalkannya. Tidak ada pembuktian kesehatan atau penulisan router pada tahap ini.

Rujukan pelaksanaan layanan: [kontrol layanan Windows](https://learn.microsoft.com/en-us/windows/win32/services/service-control-handler-function), [pelaporan status layanan Windows](https://learn.microsoft.com/en-us/windows/win32/api/winsvc/nf-winsvc-setservicestatus), dan [unit systemd](https://www.freedesktop.org/software/systemd/man/latest/systemd.service.html).

## Lanjutan VS-018

Run versi 0.3.0 juga memproses tugas diagnostik lokal. [Panduan tugas](CONNECTOR_JOBS.md) menjelaskan jobs, secret-put, jurnal, pemulihan dan izin. Operasi router tetap belum tersedia; catatan batas fitur VS-017 di atas merupakan riwayat.
