# Protokol Connector

Acuan VS-019: program terkini 0.4.0, pembacaan router terpisah tanpa penulisan. Lihat [protokol baca router](ROUTER_READ_PROTOCOL.md). Bagian VS-016/017/018 di bawah tetap menjelaskan cakupan tahapnya.
API HTTPS/TLS dengan versi yang jelas:

1. `pair` — gunakan token sekali pakai dan daftarkan identitas instalasi.
2. `heartbeat` — laporkan versi/platform/kondisi dan terima versi minimum yang kompatibel.
3. `jobs/lease` — pinjam tugas yang diizinkan selama batas waktu TTL.
4. `jobs/{id}/ack` — konfirmasikan penerimaan/mulai tugas.
5. `jobs/{id}/result` — kirim hasil yang telah diklasifikasikan dan pengamatan dari pembacaan ulang.

Setiap permintaan mengikat kredensial connector, operator, profil koneksi, ID instalasi, versi protokol, ID korelasi, dan penanda waktu. Data tugas hanya memuat kolom yang dinormalisasi dan diizinkan; dilarang membawa perintah bebas atau kata sandi PPP.

Pengiriman ganda harus diantisipasi. Kunci pencegah efek ganda, TTL peminjaman, pembacaan sebelum penulisan/pembacaan ulang, dan revisi terbaru mencegah dampak bisnis ganda atau usang.

## Pelaksanaan pemasangan VS-016

Pair dan identity tersedia pada /api/connector/v1. Protokol 1 mempertahankan pair/identity 0.1.0 dan menerima seri 0.2.x pada windows/amd64 dan linux/amd64. Heartbeat tersedia pada VS-017; jobs tersedia pada VS-018 untuk diagnostik lokal. Endpoint identity hanya memeriksa identitas, tidak memperbarui last_seen atau mengaktifkan profil/router.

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

## Sinyal berkala VS-017

POST /api/connector/v1/heartbeat membawa kolom identity ditambah health (READY atau DEGRADED). Tanda tangan memakai susunan identity, baris pertama diganti heartbeat, lalu ditambah LF dan nilai health setelah hash kredensial; tidak ada LF di akhir. Baris protokol berupa angka desimal dari protocol_version. Tidak ada kolom/pesan bebas. Authorization memakai kredensial instalasi yang sama. HTTPS/JSON maksimal 16.384 bita dan sepuluh permintaan per menit per IP.

Waktu laporan harus dalam batas lima menit lampau/30 detik mendatang dan meningkat ketat dibanding last_reported_at instalasi. UUID yang pernah dipakai ditolak; nonce disimpan sekurangnya sepuluh menit, kemudian dibersihkan hanya pada instalasi yang mengirim sinyal baru. Penguncian operator/profil/connector menolak hasil lama, akses dicabut atau operator/profil nonaktif. last_seen_at memakai waktu penerimaan cloud; health hanya kode aman, bukan hasil router. Revisi keputusan pengguna tidak bertambah karena sinyal.

Respons HTTP 200 menyertakan compatible, minimum_version 0.2.0, supported_protocol 1, interval_seconds 30, stale_after_seconds 90, offline_after_seconds 300, observed_at dan last_seen_at. Versi 0.2.x/0.3.x/protokol 1 kompatibel untuk sinyal. Instalasi sah yang melaporkan versi/protokol lain dicatat INCOMPATIBLE_VERSION dan compatible false, tetap HTTP 200 agar kondisi bisa ditampilkan. Program menghentikan loop pada respons tidak kompatibel. Versi program harus berbentuk tiga angka dan protokol 1?65535; bentuk lain HTTP 422. Laporan lama/pengulangan HTTP 409; waktu/tanda tangan/ikatan/kredensial salah HTTP 401. Modul/TLS HTTP 403, keadaan profil/operator HTTP 422, batas laju HTTP 429.

ONLINE sampai 90 detik, STALE setelah 90 sampai 300 detik, OFFLINE setelah 300 detik atau belum ada sinyal. REVOKED didahulukan; versi tidak kompatibel tetap ditandai sampai laporan kompatibel baru. UI dan penyaring menghitung kondisi saat baca tanpa penjadwal. Audit mencatat pergantian kondisi/versi/health, bukan setiap sinyal rutin. Tidak ada pesan mentah, token atau tanda tangan pada riwayat.

ConnectorCondition::requireWritable adalah pemeriksa publik untuk transaksi tugas mendatang: memeriksa operator/profil segar, profil ACTIVE, ikatan instalasi, sinyal ONLINE, versi/protokol kompatibel dan health READY. Belum ada endpoint tugas; writes_available selalu false dan router_state selalu UNKNOWN. API identity tetap memakai state PAIRED_NO_HEARTBEAT sebagai hasil pemeriksaan identitas saja, bukan status sinyal aktual.

## Pengiriman tugas VS-018

[Tugas connector](CONNECTOR_TASK_PROTOCOL.md) mengikat susunan tanda tangan payload, lease/ack/result, TTL, pemulihan dan batas rahasia lokal. API tugas aktif hanya untuk diagnostik lokal; operasi router belum tersedia.
