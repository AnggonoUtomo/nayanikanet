# Penyiapan Secure Tunnel pada aplikasi

Edisi: 26 Desember 2026. Perubahan domain: `NUSANET-DOMAIN`, VS-021.

Panduan ini melengkapi [panduan instalasi lengkap](../../output/pdf/panduan-instalasi-lengkap-nusanet.pdf) dan [kontrak pembaca server](../connector/SERVER_ROUTER_READ_PROTOCOL.md). Secure Tunnel adalah jalur privat dari MikroTik ke gateway, yaitu server penghubung. Aplikasi membaca API-SSL router melalui jalur tersebut. Operator tidak perlu memasang Local Connector untuk mode ini.

**Batas hasil saat ini:** alur aplikasi dan satu RB951Ui-2HnD RouterOS 7.25.3 melalui SSTP/API-SSL telah diuji. Pada 26 Desember 2026, dua CHR 6.49.24/7.25.3 dengan sesi PPPoE berisi data dan isolasi API dua arah juga lulus melalui satu gateway salinan; lihat [laporan virtual](../../tasks/plans/TASK-NN-LAB-004/REPORT.md). Router tetap `LIMITED`; sesi pelanggan fisik, beberapa server gateway hidup dan kapasitas produksi belum terbukti. SSTP belum diputuskan sebagai protokol final produksi. Ubuntu 12.04 hanya untuk lab. Fitur ini hanya membaca, belum menghentikan atau memulihkan layanan pelanggan.

## Jumlah gateway dan jumlah tunnel berbeda

Aplikasi menerima beberapa entri pada objek `gateways` dalam registry; tidak ada batas khusus satu/dua atau pengaturan `GATEWAY_COUNT`. Batas ukuran berkas tetap berlaku. Satu gateway bisa melayani beberapa router/peer; satu penyiapan profil memilih satu gateway dan satu peer. Angka `max-sessions=2` hanya batas dua SSTP pada layanan gateway lab, bukan jumlah gateway produk atau pelanggan PPPoE.

Belum tersedia menu untuk menambah server gateway. Pengelola mengedit registry/kebijakan server; pusat memilih hasilnya pada popup. Pilihan disaring sesuai operator, ID profil dan peer, sehingga tiga entri registry tidak selalu menampilkan tiga pilihan pada satu profil. [Panduan beberapa gateway](GATEWAY_MANAGEMENT.md) menjelaskan lokasi Linux/Windows, contoh tiga server, kapasitas per layanan, pemindahan dan penanganan masalah. [Contoh registry](examples/tunnel-registry.example.json) serta [contoh peer](examples/peer-policy-pusat.example.json) belum berisi target/CA/sidik yang dapat dipakai. Aplikasi belum menyediakan pembagian beban atau perpindahan gateway otomatis.

## 1. Siapkan jalur privat terlebih dahulu

Pelaksana: pengelola jaringan dan server. Gunakan perangkat lab yang teridentifikasi sebelum menerapkan konfigurasi pada jaringan pelanggan. [Laporan gateway](../../tasks/plans/TASK-NN-021/GATEWAY_REVIEW_REPORT.md) mencatat konfigurasi lab yang benar-benar diuji; jangan menyalin alamat, akun atau aturan lab ke produksi tanpa penyesuaian dan pemeriksaan.

Syarat jalur:

- Setiap operator/profil mempunyai peer, yaitu identitas ujung tunnel, dan alamat privat yang tepat serta tidak ganda.
- MikroTik memulai sambungan keluar ke gateway. Sertifikat server tunnel dipercaya dan nama serta waktu sesuai. Jangan mematikan verifikasi sertifikat.
- Tidak ada rute bawaan, rute LAN pelanggan, bridge atau penerusan antarpeer melalui tunnel. Gateway hanya boleh mengakses alamat peer dan port API-SSL yang ditetapkan.
- API-SSL MikroTik memiliki sertifikat yang dipercaya, pembatas sumber akses dan akun khusus dengan izin positif tepat `read,api`. Bentuk `!write` berarti hak tersebut ditolak, bukan hak tambahan.
- Kunci SSH, konfigurasi gateway dan berkas kebijakan privat tidak dapat ditulis akun Web. Jangan memberikan kata sandi melalui argumen proses, alasan tindakan, metadata profil atau repositori.

Jangan menjalankan skrip lab penerapan sebagai pemasang produksi. Penyiapan gateway hidup tetap merupakan pekerjaan administrator dengan cadangan dan target yang telah diperiksa.

## 2. Buat permintaan profil dari aplikasi

Owner atau Admin Jaringan membuka **Koneksi**, membuat profil **Secure Tunnel**, mengisi nama dan identitas peer, lalu mengajukan. Catat ID operator dan ID profil dari data aplikasi. Super System atau petugas pusat yang mempunyai izin meninjau permintaan dan menyetujuinya. Status menjadi **Penyiapan**; persetujuan belum membuat koneksi aktif.

## 3. Daftarkan target pada server aplikasi

Pelaksana: pengelola server. Aplikasi sengaja tidak menyediakan kolom host, port, jalur program atau sertifikat bebas pada popup operator. Semua target berasal dari berkas yang dikelola pusat.

Contoh struktur daftar gateway, misalnya `/etc/nusanet/tunnel-registry.json`:

```json
{
  "version": 1,
  "gateways": {
    "gateway-lab": {
      "name": "Gateway lab",
      "policy": "/etc/nusanet/peer-policy.json",
      "probe_command": ["/usr/bin/ssh", "-F", "/etc/nusanet/ssh-config", "gateway-lab", "/usr/bin/python /opt/nusanet/probe.py --config /etc/nusanet/probe-config.json"],
      "read_command": ["/usr/bin/ssh", "-F", "/etc/nusanet/ssh-config", "gateway-lab", "/opt/nusanet/nusanet-router-read --policy /etc/nusanet/peer-policy.json"]
    }
  }
}
```

Ini contoh struktur, bukan berkas siap dijalankan. Setiap argumen merupakan elemen array terpisah; aplikasi tidak menjalankan shell lokal. Perintah SSH jarak jauh ditentukan pengelola server secara tetap. `ssh-config` harus menetapkan host/kunci yang benar, `BatchMode yes`, `IdentitiesOnly yes`, `StrictHostKeyChecking yes`, berkas known_hosts terverifikasi serta batas waktu. Jangan menyisipkan masukan browser ke perintah tersebut. Akun gateway hanya diberi kemampuan yang diperlukan untuk pemeriksaan dan pembacaan ini.

Contoh struktur kebijakan peer, sama pada aplikasi dan pembaca gateway:

```json
{
  "version": 1,
  "peers": [{
    "operator_id": "ID_OPERATOR_AKTUAL",
    "connection_id": "ID_PROFIL_AKTUAL",
    "peer_id": "peer-operator-a",
    "address": "10.203.21.3",
    "port": 8729,
    "server_name": "nama-pada-sertifikat-router",
    "ca_pem": "ISI_SERTIFIKAT_CA_PEM_DENGAN_NEWLINE",
    "fingerprint": "SIDIK_IDENTITAS_ROUTER_64_HEKSADESIMAL"
  }]
}
```

Ganti seluruh penanda dengan data yang sah. `fingerprint` adalah sidik identitas perangkat yang dinormalisasi pembaca, **bukan** sidik sertifikat TLS. Gunakan hasil pembacaan awal tepercaya yang sudah diterima pengelola. Alamat contoh tidak boleh dipakai jika berbenturan dengan jaringan lain. Hanya IPv4 privat dan port 1024–65535 diterima. Pembaca juga menolak target ganda/tidak sah; jangan memakai kebijakan ini untuk membuka LAN lain.

Salin program pembaca hasil build sesuai sistem operasi gateway melalui proses pengelolaan server yang dipercaya. [Petunjuk build](../connector/SERVER_ROUTER_READ_PROTOCOL.md) menjelaskan protokol masukan/hasil. Kata sandi router diberikan aplikasi melalui stdin, yaitu aliran masukan proses, dan tidak disimpan dalam berkas kebijakan.

Pemeriksa gateway lab ada pada [probe.py](../../scripts/gateway/probe.py). Konfigurasi privatnya memuat `policy`, `daemon_config`, `firewall_sha256`, dan `peers` dengan `session_user` serta `local_address` setiap peer. Pemeriksa membaca sesi Accel-PPP, alamat antarmuka, rute, status forwarding dan aturan firewall aktual. Nilai `firewall_sha256` harus berasal dari aturan yang telah ditinjau, bukan diubah agar pemeriksaan sekadar lulus. Nama rantai `NN_VS021_*` dan antarmuka `nnstp*` khusus rancangan lab ini; gateway lain memerlukan pemeriksa yang sesuai kontrak dan bukti penerimaan tersendiri.

Berkas JSON memakai jalur absolut, bukan tautan simbolis. Pada Linux, direktori dimiliki pengelola server dan berkas tidak boleh dapat ditulis grup/pengguna lain. Contoh izin baca `0640` dengan grup proses yang tepat dapat dipakai bila isinya memang perlu dibaca pekerja. Kunci privat memakai izin lebih ketat. Pada Windows, terapkan ACL agar hanya pengelola dan identitas proses yang perlu dapat membaca/menulis. Jangan mengubah izin seluruh direktori aplikasi menjadi terbuka.

Tambahkan pada lingkungan aplikasi, kemudian muat ulang konfigurasi serta pekerja sesuai cara penyebaran server:

```dotenv
SECURE_TUNNEL_REGISTRY=/etc/nusanet/tunnel-registry.json
```

Registry kosong berarti belum ada gateway yang bisa dipilih. Perubahan target/CA/sidik harus diikuti penyiapan dan verifikasi baru; bukti lama otomatis tidak sah.

## 4. Pastikan pekerja antrean berjalan

Verifikasi tunnel dan pembacaan router memakai koneksi antrean `database`, termasuk bila lingkungan lain masih memakai `sync`. Pekerja harus memakai database, `APP_KEY`, registry dan akses proses privat yang sama dengan aplikasi:

```sh
php artisan queue:work database --tries=1 --timeout=85
```

Jalankan sebagai layanan melalui pengelola proses sistem operasi yang sudah digunakan. Bila `DB_QUEUE` diatur, pekerja harus membaca nama antrean yang sama. Nilai `retry_after` harus lebih panjang dari batas waktu pekerja; bawaan proyek 90 detik. Proses gateway dan pembaca masing-masing dibatasi 40 detik. Jangan menambahkan percobaan ulang buta. Pantau antrean gagal dengan fasilitas antrean Laravel; periksa konfigurasi/jalur tanpa menyalin payload atau rahasia ke tiket publik.

## 5. Isi akses melalui popup pusat

Pusat membuka rincian profil lalu **Siapkan akses tunnel**. Pilih gateway yang sudah ditetapkan. Masukkan akun baca API-SSL MikroTik dan kata sandinya. Ini akun API router, bukan akun login gateway atau kata sandi SSTP. Simpan. Kredensial terenkripsi pada database menggunakan `APP_KEY` dan tidak ditampilkan kembali; cadangkan kunci aplikasi dengan aman bersama prosedur pemulihan.

Tinjau **Catat penyiapan**, kemudian **Verifikasi tanpa perubahan**. Halaman menampilkan proses sedang mengantre/berjalan. Tekan **Perbarui hasil** setelah pekerja selesai. Pemeriksaan yang belum dimulai setelah dua menit memerlukan pemeriksaan pekerja; muat ulang lalu ajukan ulang bila masalah sudah diperbaiki. Permintaan baru membatalkan hasil lama melalui revisi/identitas percobaan.

Aktivasi hanya muncul setelah bukti peer, rute/firewall, TLS dan identitas router lulus serta sesuai revisi. Bukti aktivasi berlaku lima menit. Hasil **Belum diketahui** berarti jalur belum terbukti; jangan menganggap router atau pelanggan mati dan jangan memaksa aktivasi dengan mengubah database.

## 6. Daftarkan router dan baca PPP

Admin Jaringan memilih profil aktif pada halaman **Router**, mengisi nama/referensi lalu menyimpan. Satu penyiapan peer mengikat satu router; `connector_id` memang kosong. Tekan pemeriksaan router, lalu penemuan PPP sesuai izin. Pekerja menjalankan pembacaan dan aplikasi mencatat pengamatan serta waktu hasil. Muat ulang untuk melihat hasil terbaru.

Owner dapat melihat hasil sesuai izin. Admin/Kasir yang tidak berhak tidak melihat tombol; URL langsung tetap diperiksa server. Pemetaan akun PPPoE membutuhkan pengamatan baru yang sah, identitas router cocok dan profil tetap aktif. Nol akun/sesi adalah hasil kosong yang sah; jangan membuat data pelanggan palsu untuk menandainya berhasil.

## 7. Saat koneksi bermasalah atau akses diganti

| Gejala | Tindakan |
|---|---|
| Pilihan gateway kosong | Cocokkan ID operator/profil/peer, jalur registry, format JSON dan hak baca proses. |
| Tetap mengantre | Periksa pekerja `database`, nama antrean, lingkungan dan akses berkas; tunggu batas dua menit sebelum permintaan baru. |
| Hasil belum diketahui | Periksa sesi tunnel, rute/firewall, waktu, TLS/API-SSL serta akun `read,api`; jangan mematikan pemeriksaan TLS. |
| Target berubah | Nonaktifkan profil, perbarui kebijakan pusat yang ditinjau, masukkan kembali akses melalui popup, tinjau daftar periksa, verifikasi dan aktivasi ulang. |
| Pengamatan lama | Jalankan pembacaan baru setelah koneksi pulih. Hasil usang tidak dipakai untuk keputusan baru. |
| Perlu menghentikan penggunaan tunnel | Nonaktifkan profil aplikasi agar tugas/hasil lama tidak diterima. Jangan menghapus riwayat atau mengubah pembayaran. Pelepasan objek jaringan memerlukan prosedur administrator tersendiri. |

Pemasangan skema memakai migrasi aditif setelah cadangan terenkripsi. Jangan menjalankan `migrate:fresh`, reset database atau rollback migrasi transport berisi riwayat. Pemulihan cadangan dan pemulihan server produksi masih harus dilatih pada lingkungan yang tepat sebelum peluncuran.

## Bukti dan gambar

[Laporan aplikasi](../../tasks/plans/TASK-NN-021/REPORT.md) memisahkan bukti perangkat nyata dan data sintetis. [Panduan pengguna lengkap](../../output/pdf/user-guide/panduan-lengkap.pdf) serta edisi peran menjelaskan lifecycle dalam Bahasa Indonesia sederhana. Tangkapan layar popup desktop dan layar kecil tersedia dalam [bukti VS-021](../../tasks/plans/TASK-NN-021/evidence/).
