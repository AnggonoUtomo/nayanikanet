# Kesesuaian uji virtual dan pemasangan Direct API-SSL nyata

Tanggal: 26 Desember 2026
Label: NUSANET-DOMAIN

Direct API-SSL adalah sambungan langsung dari server pembaca ke alamat publik MikroTik dengan pemeriksaan sertifikat. CHR adalah RouterOS resmi dalam mesin virtual. CHR menggunakan API RouterOS sungguhan; ini berbeda dari server API tiruan untuk tes perangkat lunak.

## Bagian yang harus sama

| Bagian | Bukti dan batas pemakaiannya |
|---|---|
| Adapter API | Lab menjalankan kode `connector/internal/routeros` yang juga dipakai pembaca produksi. Tidak membuat adapter khusus yang selalu mengembalikan sukses. |
| TLS | Koneksi tetap memeriksa CA tepercaya, nama server, masa berlaku dan minimum TLS 1.2. Tidak ada opsi untuk menerima sertifikat sembarang. |
| Pembatasan sumber | Adapter membaca konfigurasi layanan API-SSL dan membandingkan daftar sumber secara tepat. Alamat privat sumber lab menguji cabang adapter; kebijakan mode publik tetap hanya menerima sumber/tujuan publik yang ditetapkan server. |
| Sertifikat dalam respons API | CHR dengan akun baca dapat tidak mengembalikan kolom nama sertifikat. Bukti sertifikat tetap berasal dari sambungan TLS yang telah diverifikasi. Jika kolom dikirim dengan nilai kosong/none, hasil ditolak. Tidak menambah hak akun untuk membaca data sensitif. |
| Baris layanan RouterOS 7 | API dapat menyertakan baris sambungan aktif yang bertanda dynamic=true. Baris itu dibedakan dari definisi layanan; tetap wajib tepat satu definisi statis dengan sumber yang sesuai. Definisi statis ganda atau penanda tidak dikenal ditolak. |
| Identitas dan data | Sidik perangkat, versi, model/arsitektur, profil, akun dan sesi dibaca dari perangkat. `.id` adalah nomor sementara perangkat, bukan pengganti identitas bisnis. |
| Aplikasi/perpindahan | Tes aplikasi mencakup izin, isolasi operator, revisi, kesetaraan dan pemulihan binding memakai data sintetis. Bukti ini tidak diubah menjadi perpindahan endpoint publik nyata. |
| Program pembaca | Binary Linux yang diuji disimpan dengan hash pada bukti tugas. Hasil Windows dibangun dari sumber yang sama, tetapi membangun program bukan bukti layanan Windows telah diuji pada setiap instalasi. |

Hasil pemeriksaan aktual terdapat pada [bukti kompatibilitas](../../tasks/plans/TASK-NN-022/evidence/virtual-compatibility.json). Ruang lingkupnya **SHARED_ADAPTER_REAL_CHR_PRIVATE_LAB**: adapter yang sama, perangkat CHR sungguhan dan jaringan privat lab. Lihat juga [laporan VS-022](../../tasks/plans/TASK-NN-022/REPORT.md) untuk status penerimaan akhir dan batas kesimpulan.

## Bagian yang masih harus diperiksa saat pemasangan nyata

Pengguna menyatakan endpoint publik belum tersedia. Pengujiannya `DEFERRED_BY_USER`, hasil jaringan publik tetap `NOT_VERIFIED`. Keadaan berikut tidak dapat dipastikan hanya dari VM:

1. Server produksi benar-benar dapat mencapai host/port publik router. ISP bisa memakai CGNAT, yaitu berbagi alamat publik sehingga koneksi dari luar belum tentu dapat diteruskan.
2. DNS mengarah tepat ke IP publik yang disetujui dan tidak berubah menjadi alamat lain. Periksa kembali ketika IP berubah.
3. NAT dan firewall meneruskan port yang benar serta hanya menerima alamat keluar server yang diizinkan. Pembatas layanan API-SSL bukan audit seluruh firewall.
4. CA, nama/IP pada sertifikat dan waktu server/router benar pada lokasi pemasangan.
5. Versi/model/arsitektur router tersebut cocok dengan kemampuan yang benar-benar diuji. Hasil CHR/x86_64 tidak otomatis berlaku untuk seluruh model fisik atau seluruh RouterOS 6/7.
6. Pekerja antrean, izin berkas privat, kunci aplikasi, registry dan layanan pembaca bekerja sebagai layanan sistem pada server tujuan.
7. Perpindahan dan pemulihan koneksi router yang sama dibaca ulang dari kedua jalur yang nyata. Jangan menonaktifkan jalur lama sebelum bukti tujuan diterima.

Gunakan [panduan penyiapan](DIRECT_API_SSL_SETUP.md) untuk urutannya. Jangan mengganti alamat lab menjadi seolah-olah publik atau melonggarkan pemeriksa alamat/TLS untuk melewati validasi.

## Temuan ketika gateway lab dinyalakan ulang

Gateway salinan Ubuntu menyalakan konfigurasi lama setelah reboot, bukan konfigurasi LAB-004 dua peer. Pengujian ini memulihkan daemon dan aturan sempit yang sebelumnya disetujui; hash aturan kembali sama dengan bukti LAB-004. Forwarding tetap mati dan tidak ada perubahan router fisik/VM asal.

Ini pengingat bahwa pemasangan nyata memerlukan layanan dan konfigurasi yang persisten serta uji reboot. Ubuntu lama tetap **LAB_ONLY**, bukan gateway produksi siap pakai. Pemulihan konfigurasi lab secara manual tidak diberi label pengujian boot otomatis yang lulus.

## Batas kesimpulan

Kesamaan kode/protokol dan pengujian CHR membuktikan bagian yang tercantum dalam bukti. Hasil tersebut tidak menjamin kondisi seluruh pemasangan nyata, tidak menaikkan router LIMITED menjadi SUPPORTED dan tidak menggantikan uji endpoint publik atau uji coba produksi.

Rujukan protokol: [dokumentasi API resmi MikroTik](https://manual.mikrotik.com/docs/developer-guides/api/). Pembatasan target dan alur aplikasi tetap mengikuti kontrak NusaNet yang disetujui.
