# Protokol Connector

API HTTPS/TLS dengan versi yang jelas:

1. `pair` — gunakan token sekali pakai dan daftarkan identitas instalasi.
2. `heartbeat` — laporkan versi/platform/kondisi dan terima versi minimum yang kompatibel.
3. `jobs/lease` — pinjam tugas yang diizinkan selama batas waktu TTL.
4. `jobs/{id}/ack` — konfirmasikan penerimaan/mulai tugas.
5. `jobs/{id}/result` — kirim hasil yang telah diklasifikasikan dan pengamatan dari pembacaan ulang.

Setiap permintaan mengikat kredensial connector, operator, profil koneksi, ID instalasi, versi protokol, ID korelasi, dan penanda waktu. Data tugas hanya memuat kolom yang dinormalisasi dan diizinkan; dilarang membawa perintah bebas atau kata sandi PPP.

Pengiriman ganda harus diantisipasi. Kunci pencegah efek ganda, TTL peminjaman, pembacaan sebelum penulisan/pembacaan ulang, dan revisi terbaru mencegah dampak bisnis ganda atau usang.

## Pelaksanaan pemasangan VS-016

Pair dan identity tersedia pada /api/connector/v1. Protokol 1 mendukung program 0.1.0 pada windows/amd64 dan linux/amd64. Endpoint heartbeat serta jobs tetap rancangan VS-017/018. Endpoint identity hanya memeriksa identitas, tidak memperbarui last_seen atau mengaktifkan profil/router.

Permintaan pair membawa token, public_key dan signature. Kunci publik merupakan 32 bita Ed25519 dalam Base64; tanda tangan 64 bita dalam Base64. Tanda tangan dibuat memakai pustaka standar Go dan diperiksa sodium PHP. Pesan bertanda tangan berupa nilai berikut yang disambung satu karakter LF, yaitu baris baru, tanpa baris baru di akhir:

```text
pair
operator_id
network_connection_id
installation_id
platform
version
protocol_version
request_id
timestamp
public_key
sha256(token)
```

Untuk identity, nilai pertama menjadi identity, public_key diganti connector_id, dan baris terakhir sha256 dari kredensial instalasi pada Authorization: Bearer. Nama kolom dalam blok di atas berarti nilai kolom, bukan teks namanya. protocol_version ditulis sebagai angka desimal 1. timestamp memakai detik tanpa pecahan dan offset numerik, misalnya +00:00; batas pengamatan lima menit lampau/30 detik mendatang. UUID request_id tidak boleh dipakai ulang untuk identity.

Token pemasangan berlaku sepuluh menit dan disimpan sebagai hash. Pair mengonsumsi token dalam transaksi dengan pencatatan audit wajib dan hanya menghasilkan satu instalasi yang belum dicabut per profil. Respons mengembalikan kredensial instalasi sekali; cloud hanya menyimpan hash kredensial dan kunci publik/sidiknya. Kunci privat tidak dikirim ke cloud. Kehilangan respons setelah pair memerlukan pemeriksaan cloud, pencabutan instalasi bila sudah tercatat, dan pemasangan ulang dengan identitas baru.

HTTPS/JSON wajib, badan maksimal 16.384 bita, tanpa kolom bebas atau kata sandi router. Pair dibatasi sepuluh permintaan/menit per IP; identity enam puluh. Pencabutan, ikatan yang salah, tanda tangan tidak sah atau versi tidak didukung menutup akses. Rincian kolom/status tersedia pada [kontrak API](../api/connector-openapi.yaml).
