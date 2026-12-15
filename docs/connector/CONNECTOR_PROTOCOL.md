# Protokol Connector

API HTTPS/TLS dengan versi yang jelas:

1. `pair` — gunakan token sekali pakai dan daftarkan identitas instalasi.
2. `heartbeat` — laporkan versi/platform/kondisi dan terima versi minimum yang kompatibel.
3. `jobs/lease` — pinjam tugas yang diizinkan selama batas waktu TTL.
4. `jobs/{id}/ack` — konfirmasikan penerimaan/mulai tugas.
5. `jobs/{id}/result` — kirim hasil yang telah diklasifikasikan dan pengamatan dari pembacaan ulang.

Setiap permintaan mengikat kredensial connector, operator, profil koneksi, ID instalasi, versi protokol, ID korelasi, dan penanda waktu. Data tugas hanya memuat kolom yang dinormalisasi dan diizinkan; dilarang membawa perintah bebas atau kata sandi PPP.

Pengiriman ganda harus diantisipasi. Kunci pencegah efek ganda, TTL peminjaman, pembacaan sebelum penulisan/pembacaan ulang, dan revisi terbaru mencegah dampak bisnis ganda atau usang.
