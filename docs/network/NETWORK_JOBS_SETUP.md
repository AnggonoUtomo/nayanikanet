# Penyiapan penghentian dan pemulihan layanan

Fitur ini mengubah satu akun PPPoE lokal yang telah berstatus MANAGED. Admin Jaringan meminta tindakan melalui **Operator → Operasi Pelanggan**. Owner membaca riwayat; Super System tetap memilih operator yang benar. Pembayaran tidak memulihkan jaringan secara otomatis.

## Sebelum digunakan

- Pastikan profil koneksi aktif, pelanggan aktif, langganan belum diakhiri dan pemetaan sudah dicocokkan, disetujui Owner, lalu dikelola.
- Gunakan akun baca lama untuk penemuan data. Buat akun API tulis **terpisah** dengan hak read,write,api dan sumber akses sempit. Jangan memberi policy, sensitive, reboot, akses umum internet atau akun administrator.
- API-SSL wajib menggunakan sertifikat, CA dan nama/IP yang benar serta TLS yang diverifikasi. Jam server, connector dan router harus tepat.
- Gunakan paket connector 0.5.x untuk tugas tulis. Paket 0.4.x tetap untuk pembacaan. Jangan menjalankan dua program dengan identitas instalasi yang sama.
- Hasil nyata yang tersedia terbatas pada dua CHR. Baca [matriks kesesuaian produksi](PRODUCTION_COMPATIBILITY.md) sebelum pemasangan.

## Local Connector

1. Unduh paket Windows/Linux amd64 dari aplikasi dengan izin yang sesuai. Cocokkan checksum, hentikan program lama dengan benar, lalu ganti programnya. Pertahankan direktori identitas privat yang sama.
2. Akun baca tetap tersimpan melalui `secret-put`. Simpan akun tulis melalui **`writer-put --dir <direktori-privat> --ref <referensi-router>`**. Referensi harus sama dengan pendaftaran router di aplikasi.
3. Isian JSON dikirim melalui stdin, yaitu masukan proses, bukan argumen kata sandi. Struktur isian sama dengan `secret-put`: `host`, `port`, `username`, `password`, `ca`, `server_name`. Gunakan berkas privat atau mekanisme masukan rahasia; jangan menuliskan rahasia pada riwayat terminal, dokumen atau tiket.
4. `writer-put` menyimpan ke bagian terenkripsi terpisah `router-writers`. Akun baca pada `router-secrets` tetap utuh. Tidak ada kredensial RouterOS yang dikirim ke cloud.
5. Jalankan layanan connector/`run` sesuai panduan pemasangan. Sinyal yang sehat membuat versi 0.5.x tercatat pada aplikasi. Sinyal ONLINE sendiri tidak membuktikan router sehat atau memberikan izin menulis tanpa tugas yang sah.

Jangan menghapus jurnal lokal ketika ada hasil belum pasti. Setelah proses mati, jurnal mengirim hasil yang tersedia atau EXECUTION_UNKNOWN; penulisan yang mungkin sudah terjadi tidak diulang. Cloud memerlukan permintaan **Periksa hasil** yang hanya membaca.

## Secure Tunnel dan Direct API-SSL

1. Pengelola server membangun `connector/build-network-job.ps1`. Hasil Windows/Linux amd64 berada secara privat di `storage/app/private/network-jobs/TASK-NN-023/build`. Program Go tidak dipasang di dalam RouterOS.
2. Tempatkan program pada mesin server yang dapat menjangkau API-SSL target. Untuk host/gateway terpisah, perintah tetap dapat memakai SSH dengan host key yang diverifikasi; stdin/keluaran diteruskan tanpa mencetak rahasia. Program dan perintah hanya ditetapkan pengelola host.
3. Buat kebijakan target privat dengan bentuk `version: 1` dan `peers` yang sama dengan pembaca server. Ikat `operator_id`, `connection_id`, `peer_id`, `fingerprint`, alamat, port, nama sertifikat dan CA. Pada Direct, gunakan `transport: direct_api_ssl`, host/IP publik, `source_cidrs` dan `service_port`. Program menolak penggantian dengan alamat privat atau sumber yang lebih luas. Pada tunnel gunakan alamat peer privat yang disetujui.
4. Buat registry JSON privat; contoh di bawah hanya bentuk struktur. Ganti seluruh nilai contoh dengan ID, kebijakan dan program pemasangan sendiri. Tidak berisi kata sandi.

```json
{
  "version": 1,
  "writers": {
    "gateway-utama": {
      "name": "Pelaksana jaringan utama",
      "operator_id": "ID_OPERATOR_DARI_APLIKASI",
      "router_id": "ID_ROUTER_DARI_APLIKASI",
      "connection_id": "ID_PROFIL_DARI_APLIKASI",
      "transport": "secure_tunnel",
      "peer_id": "peer-yang-disetujui",
      "policy": "/etc/nusanet/private/writer-policy.json",
      "command": ["/opt/nusanet/network-job", "--policy", "/etc/nusanet/private/writer-policy.json"]
    }
  }
}
```

5. Arahkan **`NETWORK_JOB_REGISTRY`** pada `.env` ke jalur absolut registry. Batasi pemilik/izin berkas; jangan simpan di `public`, repositori atau lokasi yang dapat ditulis pengguna umum. Kebijakan yang dibaca aplikasi harus sesuai kebijakan program remote. Jika mengganti program/kebijakan, periksa checksum lalu siapkan ulang akses karena sidik penetapannya berubah.
6. Pusat membuka **Koneksi jaringan → rincian profil → Akses tulis terpisah**, memilih target/program yang telah didaftarkan, lalu mengisi akun tulis. Isian disimpan terenkripsi; tidak dikirim kembali ke browser. Super System juga dapat menyiapkannya dari Operasi Pelanggan dalam konteks operator.
7. Jalankan pekerja antrean database dengan satu percobaan: `php artisan queue:work database --tries=1 --timeout=85`. Gunakan layanan sistem yang persisten, log privat dan prosedur restart yang terencana. Jangan memaksa ulang tugas tulis melalui `queue:retry` untuk mengatasi hasil tidak pasti; periksa riwayat dan minta pembacaan ulang dahulu.

Registry menerima beberapa entri sehingga setiap router/operator dapat memakai pelaksana yang sesuai. Entri tidak menentukan jumlah gateway global. Pengelolaan jumlah gateway tetap mengikuti [panduan gateway](GATEWAY_MANAGEMENT.md).

## Memakai popup pelanggan

1. Buka Operasi Pelanggan dari sidebar atau tautan pada pelanggan, langganan, tagihan dan akun PPPoE. Pilih pelanggan/router/nama akun yang tepat.
2. Periksa lokasi, indikator penagihan dan waktu hasil terakhir. **Hentikan layanan** menonaktifkan akun lalu mengakhiri hanya sesi PPPoE yang cocok. Isi alasan dan konfirmasi target.
3. **Pulihkan layanan** mengaktifkan akun; tidak membuat sesi atau mengubah pembayaran. Sisa tagihan atau saldo tidak konsisten menahan pemulihan. Jika belum ada tagihan, alasan/konfirmasi merupakan otorisasi manual yang harus jelas.
4. Tunggu riwayat. **Menunggu**, **Berjalan**, **Menunggu koneksi** dan **Perlu pembacaan ulang** belum berarti berhasil. **Terverifikasi** hanya diberikan sesudah hasil router membuktikan keadaan yang diminta.
5. Bila hasil tidak pasti, pilih **Periksa hasil**. Ini keputusan baru yang hanya membaca, menunggu izin lama berakhir bila perlu. Jika keadaan berbeda, tinjau lalu kirim permintaan manual baru; jangan mengedit status database.
6. **Batalkan tugas** hanya tersedia sebelum tugas pernah mendapat izin pelaksanaan. Pembatalan tidak membalik perubahan fisik. Pemetaan/koneksi yang memiliki tugas aktif harus diselesaikan terlebih dahulu.

Pusat dapat memakai **Tahan penghentian layanan** pada rincian koneksi atau Operasi Pelanggan. Penahanan menolak penghentian baru dan tahap yang belum menerima izin; izin singkat yang sudah diterbitkan mungkin sedang dijalankan. Pembacaan dan pemulihan yang memenuhi syarat tetap boleh. Tidak ada pemulihan massal otomatis.

## Bila ada kendala

| Gejala | Tindakan |
|---|---|
| Tombol tidak ada | Periksa peran/konteks, status pelanggan/pemetaan, kelayakan dan penahanan pusat. Kontrol tanpa hak memang tidak dirender. |
| Versi connector ditolak | Pasang 0.5.x dan tunggu sinyal sehat. Jangan mengubah versi pada database untuk menyamarkan program lama. |
| Program/target belum tersedia | Pengelola memeriksa registry privat, jalur program, kebijakan, fingerprint dan checksum. Browser tidak menerima perintah bebas. |
| TLS gagal | Periksa CA, nama/IP sertifikat, jam dan masa berlaku. Jangan melewati verifikasi sertifikat. |
| Hasil belum pasti | Jangan mengulang penulisan. Sambungkan jalur, minta Periksa hasil, tinjau hasil akun/sesi lalu putuskan manual. |
| Akun aktif tetapi belum tersambung | Periksa modem/ONT, kabel/VLAN, kredensial PPPoE, profil dan log melalui prosedur jaringan. Akun aktif tidak sama dengan sesi aktif. |
| Pembayaran baru masuk saat tugas berjalan | Pembayaran tetap sah. Keputusan lama perlu ditinjau ulang; tidak ada pemulihan otomatis. |
| Perlu memulihkan cadangan | Ikuti rencana pemulihan tersendiri dan hentikan worker. VS-024 belum diterima; jangan menyalakan tugas tulis lama setelah restore. |

Screenshot panduan menampilkan data sintetis. Bukti perangkat berada pada laporan/evidence tugas; keduanya tidak saling menggantikan.
