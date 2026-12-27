# Protokol tugas jaringan per pelanggan

Versi aplikasi: VS-023; Local Connector **0.5.x**, protokol pemasangan 1. Protokol ini terpisah dari diagnostik dan tugas baca. Seri 0.4.x tidak menerima kemampuan tulis melalui pergantian rute atau payload.

## Tujuan dan kewenangan

Hanya pemetaan MANAGED dengan target operator/router/nama PPPoE tepat dan kolom kelolaan `disabled`. Admin Jaringan atau Super System dalam konteks yang sah meminta keputusan. Tidak ada perintah bebas, akun PPP baru, perubahan profil/sandi, operasi massal atau pemulihan otomatis karena pembayaran.

Pembaca tetap memakai akun baca. Penulis memakai akses read,write,api yang terpisah. Akses connector tersimpan terenkripsi lokal melalui `writer-put`; jalur server memakai `network_write_access` terenkripsi dan registry host tepercaya. Rahasia tidak menjadi bagian antrean, penawaran tugas, hasil, props atau audit.

## Rute connector

Semua POST di bawah `api/connector/v1/network-jobs`: `lease`, `{id}/ack`, `{id}/result`. Amplop mengikuti identitas connector yang sudah ada: operator, profil, instalasi, versi, protokol, ID permintaan, waktu, connector dan tanda tangan. Gunakan bearer privat serta HTTPS.

Domain tanda tangan adalah `jobs/network-lease`, `jobs/network-ack` atau `jobs/network-result`, ditambah SHA256 JSON payload kanonis. Kunci objek diurutkan rekursif; string mengikuti pengodean Go untuk karakter `<`, `>` dan `&`. Daftar mempertahankan urutan. Isi yang diubah, identitas/profil lain, versi tidak dikenal dan replay isi berbeda ditolak.

| Operasi | Payload | Respons khusus |
|---|---|---|
| lease | objek kosong | `job` atau null; job memuat binding, revisi, account_id, referensi lokal, phase, target stabil, UUID lease dan batas waktu. Tidak memuat rahasia atau `.id` target. |
| ack | job_id, lease_id | accepted, job_id, state dan permit_until. Izin berlaku paling lama 15 detik; pemeriksaan keputusan/otorisasi dilakukan ulang. |
| result | job_id, lease_id, result | accepted, job_id, state. result hanya code, before, after dan write_attempted. |

Izin ack yang telah diberikan tidak diterbitkan lagi pada replay. Amplop respons tetap lengkap, tetapi accepted false. Pengiriman hasil identik tidak membuat perubahan tahap kedua kali. Hasil berbeda untuk percobaan yang sudah ditutup ditolak.

## Tahap dan hasil

- PREPARE membaca dan memvalidasi identitas, profil/service, hak serta akun/sesi.
- DISABLE hanya mengubah disabled menjadi yes pada ID akun yang baru dibaca.
- DISCONNECT membaca ulang dan mengakhiri hanya sesi bernama sama, service pppoe, pada router yang sama; akun harus sudah nonaktif.
- ENABLE hanya mengubah disabled menjadi no pada akun tepat.
- VERIFY hanya membaca, termasuk setelah hasil tidak pasti. Tahap ini tidak dapat berubah menjadi mutasi secara otomatis.

Setiap tahap memerlukan lease dan ack baru. `before`/`after` berisi disabled boolean, sessions bilangan bulat 0-16, version dan model; bukan kata sandi/profil mentah. SUCCEEDED memerlukan after yang cocok dan waktu verifikasi. Akun aktif dengan nol sesi tetap berbeda dari pelanggan tersambung.

Lease yang pada catatan server belum pernah mendapat ack dapat ditutup melalui hasil EXECUTION_UNKNOWN tanpa pengamatan. Server menutup lease tersebut dan menolak ack terlambat sebelum memberi lease baru; belum ada izin mutasi yang pernah diterbitkan.

Jurnal terenkripsi ditulis sebelum ack dan sebelum pelaksanaan. Setelah crash, hasil yang telah tersimpan dikirim ulang; percobaan yang mungkin telah berjalan menghasilkan EXECUTION_UNKNOWN. Cloud tidak meminjamkan mutasi yang telah mendapat ack untuk diulang. Setelah izin kedaluwarsa, tugas menjadi perlu diperiksa; pengguna membuat keputusan VERIFY baru. Izin lama yang masih mungkin berjalan menahan keputusan tulis baru meskipun tugas lama sudah SUPERSEDED.

## Pelaksana server

`cmd/network-job` menerima satu JSON melalui stdin dan argumen tetap `--policy <jalur-absolut>`. Identitas operator/profil/router/tugas/akun/peer, tiga revisi, lease, target dan permit_until diperiksa; izin kedaluwarsa atau lebih dari 30 detik ditolak sebelum jaringan. Kredensial hanya melalui stdin.

Respons `network-job/1` menggemakan binding/revisi/phase, waktu pengamatan, code, before, after, write_attempted dan source_restricted. Laravel memeriksa ulang binding serta batas hasil. Direct API-SSL juga memerlukan bukti pembatasan sumber; DNS dan IP publik yang ditetapkan tidak boleh berubah diam-diam.

Adapter Go yang sama dipakai connector dan CLI server. Koneksi TLS, pembacaan sebelum, operasi tetap dan pembacaan sesudah berada dalam batas waktu yang sama. Kesalahan setelah perintah dikirim tidak memicu pengiriman ulang. Hasil yang tidak dapat dipastikan tetap tidak diketahui sampai dibaca kembali.

## Revisi dan batas operasional

Setiap keputusan memiliki revisi; satu tugas aktif per akun dijaga database. Otorisasi pelaku, status pelanggan/langganan, pemetaan, fingerprint, binding, registry akses dan sidik penagihan diperiksa pada lease/ack/penerimaan hasil. Pembayaran tetap sah ketika jaringan gagal. Keputusan lebih baru tidak ditimpa hasil lama.

Penahanan pusat menolak penghentian baru dan tahap yang belum mendapat izin; pembacaan/pemulihan tetap mengikuti syarat. Izin singkat yang telah diterbitkan bisa sedang berjalan. Pemetaan dan binding tidak boleh dilepas/dipindah selama ada tugas aktif tanpa penanganan hasil.

Pengaman VS-024 mengikat snapshot tugas pada generasi pemulihan yang disimpan di luar arsip. Pemulihan menahan peminjaman/hasil, menunggu izin singkat lama berakhir, mencabut connector dan menghentikan tugas terbuka. Hasil generasi lama ditolak, termasuk setelah pengembalian database. Riwayat terminal tidak dihapus. Protokol connector tetap kompatibel dengan program 0.5.x; kredensial pemasangan lama dicabut dan pemasangan ulang serta pemeriksaan jalur/router diperlukan. Jangan menjalankan ulang antrean tulis lama. Prosedur ada pada [panduan operasi](../operations/PILOT_READINESS.md); bukti virtual dan batas produksi pada [matriks kesesuaian](../network/PRODUCTION_COMPATIBILITY.md).
