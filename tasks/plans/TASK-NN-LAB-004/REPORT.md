# Laporan - Dua CHR hidup dan sesi PPPoE nyata

Status: PASS
Task-ID: TASK-NN-LAB-004
VS: VS-021
Label: NUSANET-DOMAIN
Tanggal: 26 Desember 2026
Penerimaan: VIRTUAL_LAB_VERIFIED

## Hasil <!-- Result -->

Pengujian virtual yang diminta pengguna **sudah dijalankan dan lulus**. CHR adalah RouterOS resmi yang berjalan sebagai mesin virtual, bukan server API tiruan. Dua CHR hidup bersamaan di VirtualBox: RouterOS **6.49.24 long-term** dan **7.25.3**, arsitektur x86_64. Gateway memakai salinan Ubuntu lab pengguna. Setiap CHR melayani satu akun PPPoE dan menjadi klien pada CHR lain melalui dua jaringan internal terpisah.

Kedua SSTP aktif bersamaan, API-SSL terverifikasi dapat dibaca dari gateway, dan masing-masing menghasilkan satu akun serta satu sesi PPPoE aktif. Laravel memverifikasi/mengaktifkan dua profil operator terpisah, mendaftarkan dua router tanpa connector palsu, lalu menyimpan pengamatan nyata. Ketika satu klien PPPoE uji diputus, sesi yang bersangkutan berubah **1 → 0 → 1** setelah tersambung kembali; sesi milik operator lain tetap **1**.

Penyesuaian minimum pada adapter Go menambahkan pengenal CHR dari System ID RouterOS yang tervalidasi. Perangkat fisik tetap memakai nomor seri. Tidak menebak identitas dari nama/IP, menambahkan dependensi atau mengganti paket connector publik. [Keputusan](DECISIONS.md) menjelaskan konteks dan temuan penyiapan.

## Pengujian terarah <!-- Testing -->

| Pemeriksaan aktual | Hasil dan bukti |
|---|---|
| Image resmi dan checksum penerbit | Dua unduhan HTTPS serta `.sha256` cocok: [downloads.json](evidence/downloads.json). Tidak memakai mirror tidak resmi. |
| Dua tunnel hidup bersamaan | Peer `.6` dan `.7` active, maksimum sesi dua, forwarding nol: [gateway-final.json](evidence/gateway-final.json). |
| Pembacaan API-SSL akun read,api | Kedua versi COMPLETED, sidik berbeda, empat profil/satu akun/satu sesi per CHR: [reader-live.json](evidence/reader-live.json). Tidak membaca sandi PPP. |
| Trafik PPPoE sungguhan | Kedua klien mendapat alamat dan masing-masing ping server PPPoE 2/2: [sessions-final.json](evidence/sessions-final.json). |
| Laravel sampai dua router | Aktivasi/profil/inspect/discover, data tepat per operator, penolakan lintas operator serta sesi 1→0→1: [application-live.json](evidence/application-live.json). Database `nayanikanet_testing`, transaksi dibatalkan. Antrean difake dan job dipanggil langsung; bukan bukti pekerja antrean/browser baru. |
| API antarpeer ditolak dua arah | Dua probe API timeout dan ping 0/2. Header SYN kedua arah benar-benar terlihat masuk gateway saat tujuan hidup; forwarding nol/aturan FWD menolak: [network-isolation.json](evidence/network-isolation.json). Rute /32 sementara dihapus. |
| Tujuan/port dibatasi | Port 8291 kedua CHR timeout, default route hanya NAT dan tidak ada default route tunnel: [destination-boundaries.json](evidence/destination-boundaries.json). Tidak melakukan probe ke LAN fisik; batas LAN berdasarkan forwarding mati/aturan FWD. |
| 12 penolakan pada target hidup | Operator/profil/peer salah: TARGET_NOT_ALLOWED; CA/nama salah: TLS_FAILED; sidik salah: IDENTITY_CONFLICT. Seluruhnya tanpa pengamatan: [reader-negative.json](evidence/reader-negative.json). |
| Konfigurasi tidak berubah karena pembacaan/probe | Lima proyeksi per CHR sama sebelum/sesudah batch pembacaan/probe: [pembanding awal](evidence/configuration-before.json), [perbandingan](evidence/configuration-comparison.json). Mencakup akun tanpa sandi, profil, API, firewall dan rute statis; bukan hash seluruh disk. Pembanding dibuat sesudah penerimaan aplikasi, bukan sebelum penyiapan awal. |
| Regresi adapter dan connector | Tiga paket Go lulus, 28 tes utama/72 hasil kasus termasuk induk/subkasus; [hasil](evidence/go-tests.jsonl), [ringkasan](evidence/go-summary.json). Setelah fixture memakai ID sintetis dan kasus invalid ditambah, hanya tes CHR yang diulang: 10 subkasus lulus, [hasil akhir](evidence/chr-tests-final.jsonl). Kelompok tumpang tindih, jangan dijumlahkan. |
| Kualitas skrip | PHP lint/Pint dan kompilasi sintaks empat skrip Python lulus; [tinjauan](evidence/review.md). Helper binding/baca/guard UUID diperiksa lagi setelah dirapikan; bukti aplikasi yang masih berlaku digunakan kembali. |

Tes identitas CHR gagal sebelum adapter diperbaiki: [bukti awal](evidence/chr-identity-red.txt). Diagnosis TLS CHR6 terpisah membuktikan TLS 1.2; hambatan peer kedua ternyata batas satu sesi pada salinan gateway. Opsi fetch ROS6 yang tidak tersedia diperbaiki hanya pada probe yang gagal. Harapan kode sidik pada helper sempat salah nama; hasil perangkat sudah IDENTITY_CONFLICT dan harapan diperbaiki mengikuti kontrak tanpa mengulang panggilan yang lulus. Bukti Go dinormalkan dari keluaran PowerShell ke UTF-8; hash sebelum/sesudah dicatat pada ringkasan.

## Pemeriksaan penerimaan <!-- Acceptance -->

Seluruh penerimaan pada [PLAN](PLAN.md) terpenuhi untuk **lab virtual**: dua versi tepat hidup bersamaan, sesi PPPoE benar-benar aktif, alur aplikasi membaca data masing-masing, akses silang ditolak, perubahan sesi teramati dan dipulihkan. API hanya membaca; perubahan penyiapan dan klien PPPoE terbatas pada VM baru. Tidak ada operasi ke MikroTik fisik, VM asal atau database produksi.

Kegiatan ini bukan fitur penghentian/pemulihan pelanggan VS-023: tidak menonaktifkan secret server atau menghapus sesi melalui API. Tidak ada uji beban/kecepatan internet, kabel/OLT/ONT, arsitektur MIPS, perpindahan mode VS-022 atau pemulihan cadangan. Ubuntu 12.04 tetap **LAB_ONLY**, konfigurasi daemon baru belum diuji boot dan SSTP belum ditetapkan sebagai protokol final produksi. Router tetap **LIMITED**. Penundaan dua router/PPPoE kini terselesaikan pada jalur CHR virtual; bukti sesi fisik tetap NOT_VERIFIED.

## Bukti dan tangkapan layar <!-- Evidence -->

Tangkapan layar berikut diambil langsung dari framebuffer VirtualBox setelah login konsol lokal, bukan mockup atau gambar hasil generasi:

| CHR6: versi, SSTP dan sesi aktif | CHR7: versi, SSTP dan sesi aktif |
|---|---|
| ![Konsol CHR6](evidence/router6-console.png) | ![Konsol CHR7](evidence/router7-console.png) |

Keduanya telah dilihat; versi/alamat peer/sesi uji terbaca dan tidak ada sandi/kunci privat. Login konsol ditutup sesudah pengambilan. [Manifest](evidence/manifest.json) mencatat hash bukti serta sumber yang diperiksa. Disk/image, kredensial, kunci dan registry privat tidak masuk repositori.

Pemeriksaan lima aspek meliputi kebenaran, keterbacaan, arsitektur, keamanan dan kinerja. Adapter fisik mempertahankan rumus sidik lama; operasi lisensi hanya untuk model CHR dan gagal tertutup jika ID tidak sah. Pembaca hanya dipasang pada gateway salinan. Tidak ada perubahan Laravel domain/UI sehingga tes UI, build/PDF serta antrean database pada laporan VS-021 sebelumnya dipakai kembali secara eksplisit.

## Serah terima <!-- Handoff -->

Lihat [panduan lab](README.md) untuk nama VM, port, jalur privat dan pengujian ulang yang relevan. Ketiga VM baru dibiarkan hidup; total RAM konfigurasi 1.792 MB. VM Ubuntu asal tetap mati. Jangan mengulang penyiapan atau memperlakukan salinan ini sebagai gateway produksi; sertifikat lab hanya 14 hari dan konfigurasi daemon tidak otomatis dipulihkan saat boot baru.

Kemajuan produk tetap **22/25**. VS-021 tetap COMPLETE/ACCEPTED_WITH_EXCEPTION dengan bukti virtual tambahan ini. **VS-022 masih DRAFT/PENDING**, VS-023 operasi manual dan VS-024 penerimaan produksi belum selesai. Tidak ada promosi SUPPORTED atau klaim seluruh aplikasi siap produksi.

Simpan perubahan dan bukti melalui commit lokal setelah check-report lulus. **Push tidak diotorisasi pada tugas ini.** PLAN/hash persetujuan tetap sama.
