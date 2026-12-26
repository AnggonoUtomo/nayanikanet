# Penyiapan Direct API-SSL dan perpindahan koneksi

Status: IMPLEMENTED_NOT_PUBLIC_ENDPOINT_VERIFIED
Tugas: TASK-NN-022
Tanggal: 26 Desember 2026

Direct API-SSL berarti server pembaca menyambung langsung ke alamat internet MikroTik melalui koneksi yang memeriksa sertifikat TLS. Mode ini berbeda dari Local Connector dan Secure Tunnel. Aplikasi diterima dengan pengecualian pada VS-022. Adapter yang sama sudah diuji pada dua CHR nyata RouterOS 6/7; endpoint publik belum tersedia dan pengujiannya DEFERRED_BY_USER/NOT_VERIFIED. Mode ini belum dinyatakan siap produksi. Lihat [batas kesesuaian virtual dan pemasangan nyata](DIRECT_API_SSL_COMPATIBILITY.md).

## Sebelum mulai

Pengelola server dan pusat harus mengetahui operator/profil yang tepat, host publik, IP tujuan yang disetujui, port luar, port API-SSL pada router, nama sertifikat, CA bila memakai sertifikat privat, sidik identitas perangkat dan alamat keluar server pembaca. CA adalah sertifikat otoritas penerbit; jangan menyalin kunci privat router ke aplikasi.

Gunakan akun MikroTik khusus dengan izin `read,api` saja. Daftar sumber layanan API-SSL harus sama persis dengan metadata profil, maksimal 16 rentang; IPv4 paling lebar `/24`, IPv6 `/64`. Utamakan satu alamat server `/32` atau `/128`. Aplikasi tidak membuka layanan, mengubah firewall, mengatur NAT atau memperluas izin akun secara otomatis. Penerapan pada router memerlukan penetapan target dan persetujuan operasi tersendiri.

## Menetapkan pembaca dan target

1. Owner/Admin Jaringan membuat profil **Direct API-SSL**, mengisi host, port dan daftar sumber, kemudian mengajukan ke pusat.
2. Pusat menyetujui pengajuan. Salin ID operator dan profil yang benar untuk konfigurasi privat. ID harus berasal dari aplikasi, bukan dibuat berdasarkan nama.
3. Pengelola server membangun pembaca versi yang menyertakan VS-022. Contoh Windows: `powershell -File connector/build-router-read.ps1 -OutputDirectory C:\laragon\www\nayanikabillingnet\storage\app\private\direct-api-ssl\TASK-NN-022\build`. Program tidak dipasang ke router. Pilih hasil Linux atau Windows sesuai server pembaca.
4. Simpan dua berkas JSON berikut di luar direktori Web. Ganti seluruh penanda `GANTI_...` dengan data sebenarnya. Contoh ini sengaja belum dapat dijalankan dan tidak menyimpan kata sandi.

Contoh registry, yaitu daftar pembaca tepercaya milik pengelola server:

```json
{
  "version": 1,
  "readers": {
    "server-utama": {
      "name": "Pembaca API-SSL utama",
      "policy": "/etc/nusanet/direct-policy.json",
      "read_command": ["/usr/local/bin/nusanet-router-read", "--policy", "/etc/nusanet/direct-policy.json"]
    }
  }
}
```

Contoh kebijakan tujuan:

```json
{
  "version": 1,
  "peers": [{
    "transport": "direct_api_ssl",
    "operator_id": "GANTI_ID_OPERATOR",
    "connection_id": "GANTI_ID_PROFIL",
    "peer_id": "router-utama-publik",
    "host": "GANTI_HOST_SESUAI_PROFIL",
    "address": "GANTI_IP_PUBLIK_YANG_DISETUJUI",
    "port": 8729,
    "service_port": 8729,
    "source_cidrs": ["GANTI_IP_KELUAR_SERVER/32"],
    "server_name": "GANTI_NAMA_PADA_SERTIFIKAT",
    "ca_pem": "GANTI_ISI_SERTIFIKAT_CA_PEM",
    "fingerprint": "GANTI_SIDIK_PERANGKAT_64_HEKSADESIMAL"
  }]
}
```

`host`, `port` dan `source_cidrs` harus sama dengan profil. `address` adalah IP literal yang telah disetujui; program selalu menyambung ke IP tersebut. `server_name` harus cocok dengan sertifikat. `port` adalah port tujuan dari server; `service_port` adalah port layanan pada MikroTik, yang dapat berbeda bila ada NAT yang disetujui. `fingerprint` adalah hasil normalisasi identitas perangkat oleh pembaca NusaNet, bukan sidik sertifikat TLS. Jangan menebaknya dari nama/alamat. Untuk CHR sumbernya System ID; untuk perangkat fisik sumbernya nomor seri. Nilai mentah tidak diterbitkan.

Untuk sertifikat dari CA privat, isi `ca_pem` dengan sertifikat CA publik dalam format PEM beserta baris barunya, bukan jalur berkas atau kunci privat. Bila sengaja memakai otoritas publik yang dipercaya sistem operasi, `ca_pem` dapat berupa string kosong; pemeriksaan nama, waktu dan rantai sertifikat tetap aktif. Bila CA khusus diberikan, pembaca hanya mempercayai CA khusus tersebut.

5. Atur `DIRECT_API_SSL_REGISTRY` ke jalur absolut registry pada lingkungan Laravel dan pekerja antrean. Contoh Linux: `/etc/nusanet/direct-readers.json`. Pada Windows gunakan jalur absolut lokal; sesuaikan semua jalur program/berkas pada JSON. Akun layanan harus bisa membaca berkas, sedangkan pengguna lain tidak boleh menulisnya. Jangan memakai lokasi jaringan UNC, symlink atau folder publik.
6. Bila konfigurasi Laravel dicache, buat ulang cache melalui prosedur penerapan proyek. Mulai ulang pekerja lama agar membaca konfigurasi baru. Kredensial tidak dimasukkan ke argumen program, variabel lingkungan atau JSON kebijakan.

## Menyiapkan akses melalui popup

1. Pusat membuka **Platform > Koneksi jaringan**, lalu rincian profil yang sudah disetujui.
2. Pada **Akses Direct API-SSL**, tekan **Siapkan akses langsung**. Pilih target yang telah ditetapkan server. Jika pilihan belum ada, pengelola server perlu memeriksa ID, host/port, sumber dan registry; browser tidak dapat menambah target sendiri.
3. Isi akun baca dan kata sandi. Simpan. Akses disimpan terenkripsi, tidak ditampilkan kembali, dan bukti lama dibatalkan.
4. Tekan **Catat penyiapan**, tinjau seluruh persyaratan, lalu **Verifikasi tanpa perubahan**. Pernyataan pada daftar periksa bukan bukti koneksi.
5. Jalankan pekerja aplikasi, misalnya `php artisan queue:work database --tries=1 --timeout=85`. Pekerjaan membawa ID/revisi, tanpa kata sandi.
6. Tekan **Perbarui hasil**. Aktivasi hanya tersedia bila bukti lulus, sesuai revisi dan belum melewati lima menit.

![Popup akses langsung pada data contoh](../../public/guides/manual/14-direct-api-ssl.png)

## Yang benar-benar diperiksa

- DNS diperiksa setiap pembacaan. Semua jawaban harus berupa alamat publik yang sama dengan IP yang dipatok. Jawaban campuran, alamat berubah, kosong, privat, loopback, link-local, metadata/cloud dan rentang khusus ditolak sebelum sambungan tidak sah dibuat. Beberapa jawaban IP berbeda harus ditinjau sebagai perubahan konfigurasi, bukan dipilih diam-diam.
- Daftar alamat IPv6 sengaja dibatasi pada alokasi yang didukung pembaca. Rentang baru memerlukan tinjauan kebijakan. Tidak ada pilihan melewati batas alamat atau TLS.
- TLS minimal 1.2 memeriksa CA/nama/masa berlaku; login dan sidik perangkat harus tepat. Identitas operator/profil/tugas/revisi dan waktu hasil wajib cocok.
- Pembaca membaca layanan `/ip/service` khusus `api-ssl`. Layanan harus aktif, memakai sertifikat, mempunyai port internal yang tepat dan daftar sumber persis. Kolom `address` RouterOS 6 atau `available-from` RouterOS 7 dibaca; hasil ambigu/tidak tersedia ditolak. Ini membuktikan pembatas layanan yang menerima koneksi, bukan audit seluruh aturan firewall atau bukti bahwa server lain telah dicoba menyerang router.
- Hanya `ROUTER_INSPECT` dan `PPP_DISCOVER` yang tersedia. Hasil tidak boleh membawa kata sandi. Perubahan DNS, CA, sumber, kredensial atau penetapan target mewajibkan bukti baru. Bila ada keraguan, hasil tetap **Belum diketahui**; profil tidak boleh diaktifkan.

## Memindahkan satu router atau kembali ke jalur lama

1. Siapkan dan aktifkan profil tujuan milik operator yang sama. Jangan membuat router duplikat untuk mencoba jalur baru.
2. Admin Jaringan memperbarui **Temukan data PPP** pada jalur lama. Pengamatan sumber harus berhasil, mempunyai identitas perangkat dan belum melewati lima menit.
3. Owner/Admin Jaringan membuka **Router > Pindahkan koneksi**, memilih tujuan dan menulis alasan. Bila tujuannya Local Connector, isi referensi kredensial yang benar pada connector tujuan. Ini bukan kata sandi.
4. Aplikasi membuat tugas baca tersendiri untuk tujuan. Jalur aktif dan pengamatan sumber tetap dipertahankan. Tugas tidak meminjam tugas aktif lain.
5. Buka rincian profil tujuan dan tekan **Perbarui hasil**. **Hasil setara; menunggu pusat** berarti identitas, versi/model, profil PPP, akun beserta statusnya dan daftar sesi setara. Waktu menyala dan nomor sementara tidak dibandingkan sebagai keputusan bisnis.
6. Pusat memeriksa nama profil, ringkasan kedua pengamatan, masa bukti dan alasan, kemudian membuka **Tinjau dan terapkan**. Konfirmasi beralasan memeriksa ulang semua revisi sebelum mengganti binding, yaitu ikatan router ke jalur aktif, dalam transaksi singkat.
7. Setelah selesai, ID router dan pemetaan pelanggan tetap, jalur baru dipakai dan riwayat pekerjaan/pengamatan lama tidak diedit. Tidak ada perintah tulis MikroTik atau perubahan pembayaran. Profil lama tidak dinonaktifkan otomatis karena dapat dipakai router lain atau dibutuhkan untuk pemulihan.
8. Untuk kembali, pastikan jalur sebelumnya masih aktif, perbarui pembacaan jalur kini, lalu ajukan perpindahan baru ke jalur sebelumnya. Pemeriksaan/persetujuan diulang memakai bukti baru. Pemulihan gagal mempertahankan jalur kini; tidak ada pengalihan otomatis.

![Pengajuan perpindahan melalui popup pada data contoh](../../public/guides/manual/15-connection-switch.png)

Bila bukti kedaluwarsa, pembacaan berbeda atau pekerjaan sudah digantikan, jangan memaksa status. Batalkan permintaan melalui rincian profil, perbarui sumber lalu ajukan ulang. Pembacaan normal yang lebih baru juga membatalkan permintaan sebelumnya. Owner/Admin Jaringan dapat membatalkan; peninjauan penerapan hanya untuk pusat berizin. Tautan/tombol yang tidak sesuai izin disembunyikan, dan URL langsung tetap diperiksa server.

## Batas penerimaan

Tes otomatis dan browser memakai data sintetis; tidak menghubungi IP contoh. Endpoint publik, aturan sumber aktual dan perpindahan melalui endpoint tersebut tetap **NOT_VERIFIED**. Hasil LAB-004 dan pengujian adapter tambahan VS-022 membuktikan cakupan virtual yang tercatat pada laporannya. VS-022 diterima ACCEPTED_WITH_EXCEPTION atas keputusan pengguna; hasil publik tetap NOT_VERIFIED. Router tetap LIMITED dan Ubuntu lama LAB_ONLY. VS-023 memerlukan rencana/persetujuan sendiri sebelum penulisan PPP.

Acuan kebijakan alamat: [registry IPv4 khusus IANA](https://www.iana.org/assignments/iana-ipv4-special-registry/iana-ipv4-special-registry.xhtml), [registry IPv6 khusus IANA](https://www.iana.org/assignments/iana-ipv6-special-registry/iana-ipv6-special-registry.xhtml), [alokasi unicast IPv6 IANA](https://www.iana.org/assignments/ipv6-unicast-address-assignments/ipv6-unicast-address-assignments.xhtml), serta [alamat platform Azure](https://learn.microsoft.com/en-us/azure/virtual-network/what-is-ip-address-168-63-129-16). Daftar aplikasi sengaja dapat lebih ketat daripada daftar alamat global.
