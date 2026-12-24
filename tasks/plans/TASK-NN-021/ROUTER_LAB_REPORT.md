# Laporan penerapan SSTP uji pada router lab

## Keadaan terbaru setelah perbaikan gateway

24 Desember 2026: perbaikan gateway Ubuntu lulus. Accel-PPP 1.15.0 menggantikan SoftEther pada VM yang sama; rute publik `1.0.0.1/32` hilang dan pengelola PPP kini `10.203.21.1`. TLS 1.2/1.3 serta penolakan CA/nama salah, pembacaan RouterOS 7, 13 perbandingan router, satu boot Ubuntu dan isolasi tujuan lulus. Tidak ada image baru, perintah tulis/reboot MikroTik atau perubahan data aplikasi. Lihat [laporan perbaikan](GATEWAY_REVIEW_REPORT.md). Isi sebelumnya pada dokumen ini merekam tahap SoftEther sebelum pergantian; jangan menjalankan startup lamanya pada keadaan sekarang.

Bagian berikut adalah riwayat sebelum perbaikan gateway ini.

Status: IN_PROGRESS
Task-ID: TASK-NN-021
Tanggal: 24 Desember 2026

## Hasil utama dan batas penerimaan

**Penerapan router, pembacaan API melalui tunnel dan sambung ulang dengan pemicu otomatis lulus pada RouterOS 7.25.3.** Setelah uji manual sebelumnya, pengguna menyetujui satu profil PPP khusus SSTP. Profil `nn-vs021-lab` sudah diikat hanya ke klien SSTP yang sama; on-up mengirim satu paket awal tetap. Satu putus/sambung tambahan menghasilkan pembacaan API berhasil tanpa ping manual. [Laporan profil](ROUTER_LAB_PROFILE_REPORT.md) PASS, termasuk 23 pemeriksaan serta pengamatan satu paket otomatis.

Penolakan izin otomatis sebelumnya terjadi sebelum perintah profil dijalankan. Pengguna kemudian memberikan persetujuan eksplisit; penerapan dilakukan setelah izin terbaru, cadangan baru serta pemeriksaan identitas/keadaan. Dua profil PPP lama tidak diubah. Bukti manual terdahulu tetap disimpan sebagai riwayat, tidak ditulis ulang menjadi bukti otomatis.

Laporan gabungan dan seluruh VS-021 tetap IN_PROGRESS, 21/25: target ROS6, dua peer hidup, efek rute lawan semu SoftEther serta verifier/integrasi Laravel/UI belum selesai. Router tetap LIMITED; hasil lab terbatas tidak berarti siap produksi atau protokol final.

## Persetujuan dan pencadangan

[Persetujuan](APPROVAL.md) mengizinkan penerapan [usulan SSTP lab](ROUTER_LAB_PREVIEW.md). Pengguna kemudian menyiapkan akses Winbox dan menjawab "sudah". Agen menghubungkan akun admin yang sudah diisikan melalui Winbox 4.5; tidak membaca atau membongkar kata sandi tersimpan. Identitas router kembali cocok sebelum penulisan.

Skrip pencadangan memeriksa nomor seri/versi, membuat cadangan biner AES-SHA256 dengan kata sandi acak serta ekspor konfigurasi. Keduanya dibuat sekitar 18.54 WIB, diunduh ke direktori privat, diperiksa tidak kosong dan dicatat SHA-256 sebelum penerapan. Nama berkas memuat waktu penyiapan skrip, bukan waktu pembuatan cadangan. [Bukti cadangan](evidence/router-lab/backup-verified.json) hanya berisi nama, ukuran dan hash. Pemulihan cadangan belum diuji.

RouterOS juga mencatat regenerasi otomatis kunci host SSH pada waktu pencadangan. Agen tidak mengirim perintah mengganti kunci SSH atau menggunakan SSH router. Jalur Winbox dan API-SSL tetap tersedia.

## Perubahan aktual

| Bagian | Hasil yang dibaca ulang |
|---|---|
| Host Windows | Aturan khusus Ethernet hanya menerima router `192.168.88.1` pada `192.168.88.254:24443`; sumber IPv4 lain ditolak. Bukti pemasangan sebelumnya tetap berlaku. |
| VirtualBox | Penerusan SSTP ke port 443 Ubuntu aktif dan tersimpan; SSH tetap loopback. |
| Sertifikat router | Hanya CA publik gateway diimpor, sidik cocok dan dipercaya. Tidak ada private key gateway yang dikirim. |
| Klien SSTP | Tepat satu `nn-vs021-lab`, tujuan `192.168.88.254:24443`, autentikasi MSCHAPv2, TLS hanya 1.2, kedua verifikasi sertifikat aktif, tanpa default route; profil kini khusus `nn-vs021-lab`; profil `default-encryption` tetap sama. |
| Alamat/rute | IP hasil negosiasi `10.203.21.3/32`. Hanya rute statis pengelola `10.203.21.1/32` ditambahkan. Alamat/rute lama dan default route tidak berubah. |
| Sumber API/akun baca | Sumber lama `192.168.88.254/32` dipertahankan dan `10.203.21.1/32` ditambahkan. Sertifikat API serta grup/hak akun baca tetap sama. Hanya baris layanan API-SSL statis diubah. |
| Firewall router | Empat aturan khusus tugas mendahului aturan lama: penolakan penerusan dua arah, izin input API-SSL 8729 dari gateway, lalu penolakan input tunnel lain. Semua aturan lama serta urutan relatifnya tetap sama. |
| DNS, PPP dan data aplikasi | DNS cocok dengan ekspor awal; dua profil PPP lama, nol akun PPPoE dan nol sesi pelanggan tetap sama. Satu profil SSTP khusus ditambahkan sesuai persetujuan terbaru. Tidak mengubah data/aktivasi mode aplikasi. |
| Berkas sementara router | Skrip cadangan/penerapan menghapus diri setelah sukses; salinan pemeriksaan sintaks dan CA unggahan juga sudah dibersihkan. Cadangan tetap tersedia privat. |

**Batas tambahan SoftEther:** negosiasi PPP memberikan alamat lawan semu `1.0.0.1`, sehingga RouterOS membuat rute dinamis `1.0.0.1/32` melalui SSTP. Itu bukan rute default atau alamat gateway pengelola sebenarnya. Jangan memakai rancangan ini di produksi sebelum efek rute tersebut dan interoperabilitas dituntaskan. Tidak mencoba menonaktifkan rute dinamis, mengganti versi perangkat atau memalsukan alamat peer.

## Pemeriksaan terarah dan temuan

1. Salinan konfigurasi tanpa kata sandi/nomor seri lulus `import verbose=yes dry-run` pada RouterOS aktual. Impor konfigurasi privat dijalankan sekali dan berhasil; tidak mengulang impor setelah penulisan.
2. `place-before=0` menghasilkan urutan baru yang belum sesuai. Dua percobaan pemindahan ditolak `cannot move builtin`; agen membaca ulang keadaan, lalu menukar isi dua aturan input khusus tugas melalui `set/unset`. Pembacaan API membuktikan izin API kini mendahului penolakan; aturan lama tidak diubah. Nomor tampilan terminal bukan dasar penilaian urutan.
3. Sambungan pertama terautentikasi dan memperoleh IP, tetapi ARP/API belum bekerja. Pengamatan terbatas pada metadata ARP menunjukkan permintaan belum dibalas. Percobaan tetangga statis sementara juga gagal dan langsung dihapus. Sesudah satu paket awal dari router, ARP dan API langsung bekerja. Tidak melonggarkan firewall atau verifikasi TLS.
4. Program Linux dengan hash yang sama seperti build sebelumnya membaca identitas melalui SSTP/API-SSL: `COMPLETED`, exit 0, stderr kosong, sidik cocok. Kredensial akun baca tetap pada vault lokal, diteruskan hanya di memori/stdin melalui SSH dengan kunci host yang dipercaya; tidak disimpan pada gateway atau argumen proses. Metadata ULID lab hanya pengikat proses uji, bukan rekaman operator/profil aplikasi.
5. Satu putus/sambung hanya antarmuka SSTP lab: ketika putus hasil `UNREACHABLE`, tanpa pengamatan atau kesimpulan keadaan pelanggan. Setelah sambung dan paket awal manual, `PPP_DISCOVER` berhasil. Nol akun/sesi bukan bukti pengujian pelanggan berisi data selesai. Setelah persetujuan profil khusus, satu sambung ulang tambahan juga lulus tanpa pemicu manual; lihat laporan profil terpisah.
6. Dari gateway: API peer 8729 berhasil; port peer 8291, alamat peer belum ditetapkan `.4:8729`, serta jalur LAN langsung ditolak. IPv4 forwarding tetap 0. Uji ini membuktikan daftar akses gateway; tidak mengklaim dua peer hidup atau seluruh jalur paket penerusan router sudah diuji. Penolakan input/forward router juga dibuktikan lewat pembacaan konfigurasi dan urutannya.
7. Melalui tunnel nyata, nama sertifikat salah dan CA tidak dipercaya masing-masing menghasilkan `TLS_FAILED`, tanpa pengamatan; tidak memasok kredensial asli pada pengujian negatif.
8. [Perbandingan akhir](evidence/router-lab/router-readback.json) lulus 25 pemeriksaan pada tahap manual sebelum penambahan profil. Bukti terbaru `profile-auto-reconnect.json` menambahkan 23 pemeriksaan khusus profil/sambung ulang otomatis; kedua tahap dibedakan. Bukti komponen Go yang tidak berubah dipakai kembali; tidak mengulang seluruh tes aplikasi/browser.

## Penyimpanan dan pemulihan

Semua kredensial, nomor seri, ekspor mentah dan hasil lengkap berada di `storage/app/private/secure-tunnel/TASK-NN-021`, dengan akses Saka/SYSTEM. Kata sandi cadangan tetap pada `router-files/backup-secret.json`; jangan dicetak. [Bukti publik](evidence/router-lab/README.md) hanya ringkasan aman dan tangkapan layar yang diperiksa. Nilai aktual kata sandi akun baca/cadangan serta rahasia gateway diperiksa terhadap dokumen tanpa dicetak. Cara audit lama yang mengirim dokumen ke VM ditolak otomatis dan tidak dijalankan; penggantinya membandingkan secara lokal dengan nilai hanya di memori, tanpa mengirim dokumen atau turunannya ke VM. Audit pengganti lulus.

Pemulihan terarah: nonaktifkan hanya `nn-vs021-lab`, hapus empat aturan/rute statis berlabel tugas, dan kembalikan tepat sumber API/akun baca awal bila tunnel dilepas. Hapus antarmuka/CA tugas hanya setelah referensinya diperiksa; jangan menghapus CA API lama, firewall lama atau data pelanggan. Tidak memulihkan seluruh cadangan secara otomatis. Penerusan host khusus tugas dapat dicabut bila lab tidak dipakai.

## Kelanjutan

[Profil khusus SSTP](ROUTER_LAB_PROFILE_REPORT.md) sudah diterapkan dan diuji berdasarkan izin terbaru; tidak ada persetujuan profil yang masih ditunggu. Jangan mengulang pembuatan profil atau sambung ulang yang telah lulus.

Sisa VS-021 adalah batas gateway/alamat lawan semu, target ROS6 terpisah, dua peer hidup dan integrasi aplikasi sesuai PLAN. Tidak ada image baru, reset/upgrade/downgrade, penulisan PPP pelanggan, commit penutupan atau push baru.

## Acuan

[SSTP MikroTik](https://help.mikrotik.com/docs/spaces/ROS/pages/2031645/SSTP?src=contextnavpagetreemode), [pemeriksaan impor](https://manual.mikrotik.com/docs/cli-reference/import/), [profil PPP dan on-up](https://help.mikrotik.com/docs/spaces/ROS/pages/132350049/PPP%2BAAA), serta [catatan proyek SoftEther tentang alamat lawan semu PPP/SSTP](https://github.com/SoftEtherVPN/SoftEtherVPN/issues/114). Rujukan menjelaskan perilaku; hasil perangkat tetap dibuktikan terpisah.
