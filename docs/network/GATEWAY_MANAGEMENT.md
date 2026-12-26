# Panduan mengelola satu atau beberapa gateway

Edisi: 26 Desember 2026. Acuan perilaku: kode aplikasi pada `37527cb`. Panduan ini menjelaskan konfigurasi yang tersedia, tanpa menerapkan perubahan server, VM atau MikroTik.

**Jawaban utama:** aplikasi tidak dibatasi satu atau dua gateway. Tambahkan entri pada berkas daftar gateway milik server. Angka `max-sessions=2` pada pengujian terakhir hanya membatasi dua sambungan tunnel aktif di satu gateway lab. Tidak ada kolom `GATEWAY_COUNT` atau menu **Tambah gateway** pada aplikasi saat ini.

## 1. Bedakan empat hal ini

| Istilah | Arti sederhana | Contoh terakhir |
|---|---|---|
| Server gateway Secure Tunnel | Server penghubung agar aplikasi dapat membaca API router melalui tunnel privat. | Satu VM `NN-LAB004-GATEWAY`. |
| Router/peer tunnel | MikroTik yang menyambung ke server gateway. Peer adalah identitas ujung tunnel. | Dua CHR, masing-masing mempunyai satu SSTP. |
| Sesi PPPoE pelanggan | Sambungan modem pelanggan ke MikroTik penyedia internet. | Satu sesi per CHR, dua sesi total. |
| Default gateway WAN | Pintu keluar internet pada pengaturan IP/DHCP router. | Bagian jalur internet, berbeda dari daftar gateway aplikasi. |

Menambah 100 pelanggan PPPoE pada satu MikroTik **tidak otomatis membutuhkan 100 tunnel ke gateway**. Hitung kapasitas tunnel berdasarkan router/peer aktif, sedangkan kapasitas pelanggan, bandwidth dan perangkat harus diuji tersendiri. Layanan Accel-PPP lab hanya menjalankan SSTP; batas sesi di dalam layanan tersebut tidak menghitung sesi PPPoE yang diterminasi pada MikroTik.

## 2. Di mana mengatur jumlah dan kapasitasnya?

| Yang ingin diatur | Lokasi | Pelaksana |
|---|---|---|
| Menambah nama/server gateway | Objek `gateways` pada JSON yang ditunjuk `SECURE_TUNNEL_REGISTRY`. | Pengelola server. |
| Menunjuk berkas daftar tersebut | `.env` aplikasi; dibaca melalui `config/secure_tunnel.php`. | Pengelola Laravel. |
| Menambah router pada gateway | Berkas kebijakan `peers`, akun SSTP/alamat peer, konfigurasi pemeriksa dan aturan API di gateway. | Teknisi jaringan/server. |
| Batas tunnel aktif per layanan | `[common]` → `max-sessions` pada konfigurasi daemon Accel-PPP yang benar-benar berjalan. | Pengelola gateway. |
| Memilih gateway untuk satu profil | **Pusat → Koneksi → rincian profil → Siapkan akses tunnel**. | Super System atau akun pusat dengan izin penyiapan. |
| Jumlah pelanggan PPPoE | Akun/profil, kapasitas MikroTik, jaringan akses dan modem; bukan banyaknya entri registry. | Admin Jaringan. |

Contoh lokasi Linux: `/etc/nusanet/tunnel-registry.json`. Contoh Windows lokal: `C:/laragon/www/nayanikabillingnet/storage/app/private/tunnel/tunnel-registry.json`. Buat berkas tersebut melalui pengelolaan server yang benar; contoh lokasi tidak berarti berkas sudah tersedia atau terisi pada komputer Anda. Jangan simpan dalam `public`, repositori, atau mengunggahnya melalui browser.

```dotenv
# Linux/VPS
SECURE_TUNNEL_REGISTRY=/etc/nusanet/tunnel-registry.json
```

Pada Windows gunakan lokasi absolut privat yang sesuai. Daftar gateway dihitung dari nama entri pada objek `gateways`; tidak ada angka jumlah yang perlu disalin ke tempat lain. `name` hanya label, sedangkan nama entri seperti `gateway-pusat` merupakan kunci yang disimpan bersama penyiapan profil.

## 3. Contoh satu gateway melayani beberapa router

```mermaid
flowchart LR
  APP[Laravel] --> P[Gateway Pusat]
  APP --> T[Gateway Timur]
  APP --> B[Gateway Barat]
  P --> P1[Router Pusat 01]
  P --> P2[Router Pusat 02]
  T --> T1[Router Timur 01]
  B --> B1[Router Barat 01]
```

Ini **rencana contoh**, bukan hasil uji tiga server. Satu gateway dapat mempunyai beberapa peer. Satu profil koneksi aplikasi memilih **satu gateway dan satu peer**; penyiapan peer itu diikat pada satu router. Dua router pada satu operator memakai dua profil/peer yang sesuai. Aplikasi tidak otomatis membagi beban atau memindahkan profil ke gateway lain saat server gagal.

| Kunci contoh | Server/alias SSH contoh | Alamat pengelola tunnel | Alamat peer contoh |
|---|---|---|---|
| `gateway-pusat` | `gateway-pusat` → `gw-pusat.example.net` | `10.203.31.1` | `.31.11`, `.31.12` |
| `gateway-timur` | `gateway-timur` → `gw-timur.example.net` | `10.203.32.1` | `.32.11` |
| `gateway-barat` | `gateway-barat` → `gw-barat.example.net` | `10.203.33.1` | `.33.11` |

Domain/alamat merupakan latihan. Pastikan tidak bertabrakan dengan LAN, VPN atau jaringan lain. Gunakan alamat peer tetap dan berbeda untuk rancangan beberapa gateway ini agar pemeriksaan serta pemindahan tidak membingungkan. Setiap server memiliki akun, sertifikat, aturan dan pemulihannya sendiri.

## 4. Langkah menambahkan gateway kedua, ketiga dan seterusnya

1. **Catat penempatan router.** Tentukan operator, ID profil aktual, identitas peer, server tujuan, alamat privat, nama sertifikat dan sidik perangkat. Buat permintaan profil Secure Tunnel melalui aplikasi; pusat meninjau sampai status Penyiapan. Jangan membuat ID operator/profil secara tebakan.
2. **Siapkan server gateway.** Gunakan OS yang masih didukung, akses pemulihan, sertifikat, autentikasi tunnel, akun administrasi terbatas, layanan boot dan cadangan. Pilih implementasi yang lulus kontrak pemeriksa proyek. Panduan ini tidak mengubah Ubuntu 12.04 lab menjadi pemasang produksi.
3. **Atur kapasitas layanan di server itu.** Sesuaikan `max-sessions` dengan target tunnel bersamaan dan hasil uji sumber daya. Sediakan akun/alamat peer serta aturan untuk masing-masing router. Menambah entri JSON saja tidak menjalankan server atau membuat akun SSTP.
4. **Siapkan jalur baca.** Pasang pembaca Go dan pemeriksa yang sesuai. Pada gateway, kebijakan hanya memuat tujuan server tersebut. Pada server Laravel, simpan salinan kebijakan yang sama pada jalur `policy` untuk gateway tersebut. Perbarui `peers` pada konfigurasi pemeriksa: `session_user` adalah akun SSTP yang benar, `local_address` adalah alamat lokal PPP gateway.
5. **Batasi jaringan.** Hanya izinkan gateway membaca IP/port API-SSL peer yang ditetapkan. Tolak akses antarpeer, LAN pelanggan dan default route melalui tunnel. API MikroTik menerima sumber gateway yang sesuai serta akun `read,api` dengan TLS terverifikasi. Jangan membuka seluruh subnet/port karena jumlah router bertambah.
6. **Daftarkan server di registry.** Tambahkan entri baru dengan kunci unik, label, lokasi kebijakan, `probe_command` dan `read_command`. Jangan mengganti/menghapus kunci lama yang masih dipakai profil. Contoh lengkap tiga entri ada pada [tunnel-registry.example.json](examples/tunnel-registry.example.json).
7. **Periksa akses SSH dan Laravel.** Alias pada kedua perintah harus menunjuk server gateway yang sama. `ssh-config` milik aplikasi menetapkan host, akun, kunci privat, known_hosts yang terverifikasi, `BatchMode yes`, `IdentitiesOnly yes`, `StrictHostKeyChecking yes`, `ForwardAgent no`, `ClearAllForwardings yes` dan batas waktu. Jangan memakai akun root dari lab sebagai pola produksi. Kunci/konfigurasi tidak boleh dapat ditulis akun Web.
8. **Muat ulang konfigurasi dan pekerja sesuai penyebaran.** Pada aplikasi yang memakai cache konfigurasi, bangun ulang cache setelah `.env` berubah. Pekerja antrean memakai registry/kunci yang sama dan perlu membaca konfigurasi baru. Jalankan perintah ini pada direktori rilis yang benar, sebagai akun layanan/penyebaran yang sah:

```sh
php artisan config:cache
php artisan queue:restart
```

`queue:restart` meminta pekerja keluar setelah pekerjaan saat ini; pengelola layanan harus menyalakannya kembali. Jika pekerja dijalankan manual, jalankan lagi `php artisan queue:work database --tries=1 --timeout=85`. Pembangunan ulang cache konfigurasi diperlukan saat nilai konfigurasi berubah; isi registry dibaca dari berkas oleh pemeriksa, tetapi profil yang targetnya berubah tetap memerlukan penyiapan/verifikasi baru.

9. **Pilih dan verifikasi lewat aplikasi.** Buka popup pusat, pilih gateway yang telah dipetakan, masukkan akun API-SSL router, lalu simpan. Lanjutkan Catat penyiapan → Verifikasi tanpa perubahan → Perbarui hasil → Aktivasi setelah lulus. Kredensial pada popup adalah akun API MikroTik, bukan sandi login server atau SSTP.
10. **Uji dampak sebelum menambah router berikutnya.** Dua peer pembanding harus hidup. Baca API masing-masing, tolak akses silang dan port lain, pastikan operator hanya membaca router sendiri, lalu periksa tidak ada perubahan pada pelanggan/tagihan. Latih boot/pemulihan server dan pantau waktu antrean, CPU, RAM, disk serta batas deskriptor proses pada lingkungan calon produksi.

## 5. Memahami tiga berkas yang berbeda

| Berkas | Letak | Isi |
|---|---|---|
| `tunnel-registry.json` | Server Laravel | Daftar gateway dan perintah tetap untuk menjangkau tiap server. |
| `peer-policy.json` | Salinan di Laravel **dan** gateway bersangkutan | Ikatan operator, profil, peer, alamat API, port, CA/nama TLS dan sidik router. Tidak berisi sandi. |
| `probe-config.json` | Setiap gateway | Lokasi kebijakan/daemon, hash aturan firewall yang ditinjau, pemetaan peer ke akun sesi SSTP dan alamat lokal gateway. |

Contoh berkas siap dibaca sebagai struktur:

- [Registry tiga gateway](examples/tunnel-registry.example.json).
- [Kebijakan dua router di Gateway Pusat](examples/peer-policy-pusat.example.json).
- [Konfigurasi pemeriksa Gateway Pusat](examples/probe-config-pusat.example.json).

**Ketiganya contoh struktur, belum dapat mengaktifkan router.** ID numerik 26 karakter, domain, alamat dan sidik contoh wajib diganti data aktual. Isi CA bukan sertifikat; ganti dengan sertifikat PEM publik tepercaya, bukan kunci privat. `fingerprint` merupakan sidik identitas router dari pembaca, berbeda dari sidik sertifikat TLS. Timur/Barat memerlukan kebijakan serta pemeriksanya sendiri; jangan menyalin dua peer Pusat ke semua gateway.

Contoh registry menggunakan SSH menuju gateway Linux dengan `python3` terpasang dan pembaca Linux. Ini berbeda dari laboratorium Ubuntu lama yang memakai `/usr/bin/python`. Jalur executable, akun dan layanan bergantung server; pastikan program tersedia dan kontrak pemeriksa lulus sebelum mengaktifkan profil. Bila aplikasi/pembaca berjalan pada host yang sama, pemanggilan dapat langsung memakai program lokal tepercaya; isolasi proses/jaringan tetap wajib.

Ketika peer ditambahkan, aturan pembatas API berubah. Tinjau seluruh rantai, uji penolakan kembali pada target hidup, baru perbarui `firewall_sha256`. Nilai tersebut bukan tombol untuk melewati kegagalan. Pemeriksa yang disertakan khusus pola Accel-PPP/antarmuka `nnstp*` dan rantai `NN_VS021_*`; implementasi gateway berbeda memerlukan pemeriksa serta bukti tersendiri.

Pemeriksa lab perlu membaca sesi CLI privat dan aturan `iptables`. Akun Linux biasa belum tentu mempunyai hak tersebut. Teknisi harus menyiapkan pemeriksa dengan hak minimum yang cukup atau pembungkus perintah tetap yang ditinjau; jangan memberikan `sudo` bebas atau membuka berkas rahasia agar contoh langsung berjalan. Pemasang gateway produksi umum belum disediakan oleh panduan ini.

## 6. Mengatur kapasitas tunnel per gateway

Contoh **potongan** konfigurasi Accel-PPP untuk server yang direncanakan menerima sampai sepuluh tunnel bersamaan:

```ini
[common]
max-sessions=10
```

Angka sepuluh adalah contoh penjelasan, **bukan hasil uji kapasitas**. Ganti pada berkas konfigurasi yang benar-benar digunakan proses daemon. Di salinan lab terakhir lokasinya `/opt/nusanet-lab/lab004/gateway.conf`, sedangkan lab asal memakai `candidate/private/active.conf`. Jangan mengedit salah satunya hanya karena nama berkas mirip.

Menurut [dokumentasi Accel-PPP bagian common](https://docs.accel-ppp.org/configuration/common.html), `max-sessions` membatasi sesi yang diterima layanan; nilai `0` menonaktifkan batas. Panduan ini tidak menyarankan membuka tanpa batas. Terapkan perubahan melalui prosedur pemeliharaan layanan versi terpasang karena mulai ulang dapat memutus tunnel; mengedit berkas saja belum membuktikan proses memakai nilai baru. Jangan menyalin potongan `[common]` ini menggantikan konfigurasi lengkap.

`client-ip-range` adalah batas **sumber koneksi masuk** yang dipakai layanan, bukan jumlah gateway atau pool alamat peer. Nilai lab `10.0.2.2/32` berasal dari NAT VirtualBox; alamat itu tidak cocok untuk semua VPS atau operator. Jika beberapa router berada di balik NAT yang sama, batas sumber saja tidak membedakan operator: akun tunnel, peer tetap dan kebijakan aplikasi tetap harus terpisah. Jangan membuka `0.0.0.0/0` untuk menutupi masalah sumber tanpa rancangan/pemeriksaan.

### Batas program berbeda dari kapasitas jaringan

| Batas aktual kode | Makna |
|---|---|
| Registry/kebijakan maksimum 131.072 byte per berkas | Banyaknya entri juga dibatasi panjang nama, perintah dan isi sertifikat. |
| Pembaca Go maksimum 128 entri `peers` per kebijakan | Batas parser, bukan jaminan 128 router dapat dilayani. Batas byte dapat tercapai lebih dahulu. |
| `max-sessions` per proses Accel-PPP | Batas tunnel layanan itu, terpisah dari ukuran registry dan pelanggan PPPoE pada MikroTik. |
| Satu proses pembacaan untuk satu permintaan, dengan batas waktu | Banyaknya pekerjaan/pekerja perlu diukur; menambah gateway tidak otomatis memperbanyak pekerja antrean. |

Tidak ada batas khusus satu/dua entri gateway pada `TunnelRegistry`, tetapi bukan berarti tanpa batas. Memecah gateway perlu mempertimbangkan letak jaringan, gangguan dan beban nyata; panduan tidak menetapkan angka pelanggan universal untuk membeli server.

## 7. Mengapa pilihan gateway kosong atau hanya satu?

Popup hanya menampilkan gateway yang memiliki ikatan **operator + ID profil + peer** yang cocok pada kebijakannya. Tiga entri registry tidak berarti semua profil melihat tiga pilihan. Ini pembatasan yang disengaja agar penyiapan tidak meminjam target operator lain.

Periksa berurutan: lokasi registry dari konfigurasi Laravel → hak baca proses → JSON `version: 1` → entri gateway → lokasi kebijakan → kecocokan tiga ID → IP privat/port/CA/nama/sidik sah. Hak baca aplikasi harus cukup, tanpa membuka hak tulis konfigurasi kepada aplikasi. Pada Linux hindari berkas yang dapat ditulis grup/umum; pada Windows pakai ACL sesuai akun layanan.

Jika hanya satu server dipetakan ke profil itu, satu pilihan adalah hasil yang benar. Jika sengaja menyiapkan beberapa calon server bagi profil yang sama, masing-masing memerlukan pemetaan/perangkat/tunnel yang benar dan pembuktian sendiri. Menyimpan pilihan baru tetap mengganti satu penyiapan profil; aplikasi tidak menjalankan seluruh calon bersamaan.

## 8. Jika gateway gagal atau router dipindahkan

Kegagalan gateway tidak otomatis memindahkan trafik/beban. Hasil tidak terjangkau berarti belum diketahui, bukan alasan mengubah tagihan atau menganggap pelanggan mati. Jalur ini adalah pengelolaan/pembacaan API, bukan jalur internet bawaan pelanggan.

Pemindahan masih berupa pekerjaan teknisi: catat profil yang terdampak, nonaktifkan sesuai alur pusat, siapkan akun/sertifikat/peer/firewall di server tujuan serta ubah endpoint klien SSTP MikroTik secara terarah. Daftarkan binding tujuan yang benar, pilih melalui popup, simpan penyiapan baru, verifikasi dan aktifkan kembali. Jangan mengubah `gateway_key` langsung di database, sekadar mengganti DNS atau memakai hasil verifikasi lama.

Satu penyiapan profil hanya boleh menyimpan satu `gateway_key` dan `peer_id`; kombinasi yang sama tidak boleh dipakai profil lain. Menghapus entri gateway lama sebelum memindahkan seluruh profil akan membuat pemeriksaan gagal. Simpan cadangan konfigurasi, daftar profil dan rencana pemulihan sebelum perubahan nyata; panduan ini tidak menjalankan pemindahan.

## 9. Apa yang sudah terbukti?

26 Desember 2026: [lab virtual dua CHR](../../tasks/plans/TASK-NN-LAB-004/REPORT.md) lulus dengan **satu** gateway Ubuntu salinan, **dua** tunnel dan sesi PPPoE berisi data pada kedua CHR. Isolasi API dua arah, TLS dan pembacaan Laravel lulus. [Integrasi aplikasi](../../tasks/plans/TASK-NN-021/REPORT.md) sudah diterima pada cakupannya. Belum ada hasil uji tiga server gateway hidup, failover, beban produksi, boot daemon lab salinan baru atau sesi pelanggan fisik.

Status router tetap LIMITED, Ubuntu 12.04 LAB_ONLY dan produk belum mendapat penerimaan produksi penuh. Gunakan [panduan instalasi lengkap/PDF](../installation/README.md) untuk pemasangan umum dan [penyiapan Secure Tunnel](SECURE_TUNNEL_SETUP.md) untuk langkah aplikasi lebih rinci. Panduan lab lama adalah riwayat/perawatan perangkat tertentu, bukan pembatas jumlah server produk.
