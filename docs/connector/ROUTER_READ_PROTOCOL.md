# Protokol tugas baca router

VS-019 memperkenalkan `ROUTER_INSPECT` dan `PPP_DISCOVER` untuk connector seri 0.4.x/protokol 1. Tugas disimpan DOM-007 pada `router_read_jobs`; hasil tetap pada `router_observations`. Ini belum `network_jobs` untuk keputusan penulisan VS-023. DOM-006 menyediakan autentikasi dan pengulangan transport melalui `ConnectorRequests`; domain router tidak menulis tabel connector secara langsung.

## Endpoint dan tanda tangan

Gunakan HTTPS POST `/api/connector/v1/router-jobs/lease`, `/{id}/ack`, `/{id}/result`. Kredensial, kolom identitas dan aturan waktu sama dengan [protokol tugas lokal](CONNECTOR_TASK_PROTOCOL.md). Operasi tanda tangan adalah `jobs/router-lease`, `jobs/router-ack`, `jobs/router-result`, kemudian LF dan SHA-256 JSON payload kanonis. JSON kanonis mengurutkan kunci objek secara rekursif menurut ASCII, mempertahankan urutan larik, tanpa spasi, tanpa pelolosan garis miring, serta meloloskan `<`, `>` dan `&` sebagai `\u003c`, `\u003e`, `\u0026` agar sama dengan `encoding/json` Go. Unicode lain mengikuti JSON UTF-8 standar; pemisah baris Unicode diloloskan. Diagnostik 0.3 tetap memakai urutan kolom protokolnya semula.

Payload lease adalah `{}`; ack memuat `job_id,lease_id`; result memuat `job_id,lease_id,code,observation`. Urutan sebelum kanonisasi bebas. Endpoint memeriksa ID jalur sama dengan payload. UUID permintaan mengikat operasi dan seluruh isi; respons identik hanya dipakai selama keadaan/revisi/lease masih sah. Batas 16.384 bita dan 60 permintaan per menit per IP dibagi dengan tugas diagnostik.

Respons memakai ikatan instalasi, `request_id`, waktu server, protokol dan amplop dasar yang sama. `minimum_job_version` dasar tetap 0.3.0; endpoint router sendiri menolak selain seri 0.4.x dengan 426. Amplop router menambah `router_id`, `router_revision`, `reference`. Tidak ada host, port, akun, kata sandi atau CA lokal.

## Keadaan dan hasil

Masa tugas sepuluh menit; lease paling lama 60 detik. Operator/profil/connector dikunci melalui transport publik, kemudian router/tugas. Permintaan memerlukan profil ACTIVE dan instalasi 0.4.x; peminjaman/ack/hasil memerlukan sinyal ONLINE/READY serta pelaku/revisi yang masih sah. Lease kosong pada profil penyiapan tidak melakukan pembacaan router. Kegagalan sesudah ack menghasilkan VERIFYING/EXECUTION_UNKNOWN, bukan penawaran ulang. Lease sebelum ack boleh diganti setelah habis. Hasil sama tidak menambah audit/pengamatan; hasil berbeda atau usang ditolak.

Jurnal router berada pada direktori privat `router-tasks`, terpisah dari diagnostik. Keduanya memakai mekanisme LEASED/STARTED/DONE/CLOSED dan kunci proses yang sama. STARTED sesudah proses kembali maupun penawaran acknowledged tanpa jurnal menghasilkan ketidakpastian, bukan pelaksanaan ulang. Jurnal rusak menghentikan program.

Pengamatan berisi tepat `identity,version,model,architecture,uptime,fingerprint,client,permissions,capabilities,profiles,secrets,active`. `client` adalah `native-read/1`; kemampuan memakai `profile,secret,active`. Daftar profil hanya `.id,name`; akun `.id,name,profile,service,disabled`; sesi `.id,name,service,uptime`. Boolean akun dinormalkan menjadi string `true`/`false`. `.id` adalah identitas pengamatan sementara, bukan identitas bisnis. Hasil inspeksi kemampuan tidak membawa daftar PPP; penemuan diminta terpisah.

Kode program: COMPLETED, UNREACHABLE, TLS_FAILED, AUTH_FAILED, PERMISSION_DENIED, PARSE_FAILED, RESULT_LIMIT, UNSUPPORTED_VERSION, UNSUPPORTED_AUTH, IDENTITY_UNAVAILABLE, LOCAL_SECRET_UNAVAILABLE, EXECUTION_UNKNOWN. Pengamatan null kecuali COMPLETED/UNSUPPORTED_VERSION/IDENTITY_UNAVAILABLE. Cloud dapat mencatat IDENTITY_CONFLICT setelah pemeriksaan sidik global. Nomor seri lokal dibentuk menjadi SHA-256 dengan awalan `routeros:`; alamat/nama router tidak dipakai untuk menebak identitas unik. Tambahan TASK-NN-LAB-004 pada sumber adapter: CHR memakai SHA-256 atas awalan `routeros-chr:` dan `system-id` asli yang tervalidasi. Aturan lengkap ada pada [kontrak pembaca server](SERVER_ROUTER_READ_PROTOCOL.md). Paket connector publik 0.4.1 belum dibangun ulang/diganti; dukungan CHR aktual pada tugas ini memakai pembaca server hasil build privat.

Kunci nasihat transaksi PostgreSQL dan indeks sidik unik menserialkan adopsi identitas lintas operator. Konflik tidak mengubah sidik yang sudah ada. Tidak ada pemetaan atau penulisan router. Daftar hasil dibatasi dan kolom asing dibuang di program, lalu daftar kolom diperiksa lagi cloud. Kata sandi PPP tidak diminta.

## Klien API asli

Pustaka standar Go menyediakan TCP/TLS terverifikasi, batas waktu dan penguraian panjang kata. Daftar tetap: `/login`, `/system/identity/print`, `/system/resource/print`, `/system/routerboard/print` untuk perangkat fisik atau `/system/license/print` untuk CHR, `/user/print`, `/user/group/print`, `/ppp/profile/print`, `/ppp/secret/print`, `/ppp/active/print`. Pembacaan pengguna/kelompok dibatasi akun integrasi; secret disaring PPPoE/any dan sesi disaring PPPoE. Semua print menentukan `.proplist` minimum; kata sandi/komentar/alamat/salinan mentah tidak diteruskan. Tidak ada fungsi terminal atau jalur cadangan non-TLS.

[Dokumentasi resmi API MikroTik](https://help.mikrotik.com/docs/spaces/ROS/pages/47579160/API) menjadi acuan framing, `.proplist`, login modern dan respons `!re/!done/!trap/!fatal/!empty`. Acuan protokol tidak menjadi bukti kompatibilitas perangkat. [Matriks](../network/ROUTEROS_COMPATIBILITY.md) tetap mencatat pengujian nyata yang belum dilakukan.

## Login lama dan modern pada connector 0.4.1

Login pertama tetap mengirim nama akun dan kata sandi melalui TLS yang sudah memverifikasi sertifikat server. Balasan berhasil tanpa tantangan menyelesaikan login modern. Hanya `!done` dengan satu `ret` berupa 32 karakter heksadesimal yang boleh memicu satu balasan login lama menurut [dokumentasi resmi MikroTik](https://manual.mikrotik.com/docs/developer-guides/api/#initial-login). Nilai tantangan, kata sandi dan balasan autentikasi tidak menjadi bagian pengamatan, audit, log atau payload cloud.

Penolakan `!trap`/`!fatal`, respons asing, tantangan kosong/cacat/duplikat dan tantangan kedua menghentikan login. Tidak ada pengulangan tanpa batas atau jalur non-TLS. `ret` pada hasil perintah baca tetap ditolak; dukungan tantangan hanya berada pada alur login. Minimum TLS 1.2, verifikasi nama/CA, batas 25 detik dan daftar perintah tetap sama.

Batas versi pembacaan menerima keluarga RouterOS 6/7 setelah autentikasi; RouterOS 5 tetap ditolak. Skenario 6.42.3, 6.43, 6.49.18 dan 7.18.2 diuji sintetis, bukan pengesahan seluruh keluarga versi. Kontrak native-read/1 dan protokol cloud 1 tidak berubah. Rilis 0.4.1 tetap kompatibel dengan endpoint seri 0.4.x.
