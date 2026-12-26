# Laporan kemajuan Direct API-SSL dan perpindahan mode

Status: IN_PROGRESS
Task-ID: TASK-NN-022
VS: VS-022
Label: NUSANET-DOMAIN
Tanggal: 26 Desember 2026

## Hasil aplikasi <!-- Result -->

Persetujuan eksplisit pengguna telah dicatat dan check-plan lulus. Aplikasi menyediakan penyiapan Direct API-SSL terenkripsi melalui popup pusat, target/program tepercaya, pembacaan DNS/IP publik yang dipatok, TLS wajib dan pemeriksaan daftar sumber layanan API-SSL. Verifikasi berjalan melalui antrean database tanpa rahasia pada payload pekerjaan. Pendaftaran dan pembacaan router memakai transport langsung tanpa connector palsu.

Owner/Admin Jaringan dapat mengajukan perpindahan satu router dari halaman Router. Tugas tujuan dibaca terpisah dan dibandingkan dengan sumber yang segar. Pusat meninjau nama profil, identitas dan ringkasan data sebelum mengganti binding. ID/pemetaan router dan riwayat pekerjaan/pengamatan tetap. Pembacaan normal yang lebih baru membatalkan permintaan lama. Pemulihan mengajukan jalur sebelumnya kembali memakai bukti baru; kegagalan mempertahankan jalur aktif. Profil lama tidak dinonaktifkan otomatis.

Pengujian lintas transport meliputi Local Connector → Direct API-SSL → Local Connector → Secure Tunnel pada satu identitas router, dengan hasil sintetis yang dinormalisasi. Tidak ada penulisan perangkat, penghentian/pemulihan pelanggan atau perubahan pembayaran.

## Pengujian terarah <!-- Testing -->

Tes akhir domain **44/44 lulus, 414 assertion**; hasil mesin pada [phpunit.json](evidence/phpunit.json). Tes aktivasi profil NetworkConnectionTest (7 skenario) yang tidak berubah dipakai kembali. Lima skenario panduan juga lulus: empat bukti yang tetap berlaku dan satu pemeriksaan jumlah bab yang diulang setelah koreksi menjadi 34.

- Pembaca Go: tes routerreader/routeros, regresi paket Local Connector (`go test .`) dan go vet lulus setelah perubahan terakhir; mencakup batas alamat, DNS campuran/berubah, IP dipatok, TLS, sumber dan pemisahan transport. Dua port NAT berbeda diperbolehkan, endpoint sama ganda ditolak. Tidak ada sambungan router pada tes sintetis ini.
- Aplikasi: penyiapan terenkripsi/old input/props/audit, target dan izin, aktivasi, pekerjaan ganda/usang, rotasi kredensial, kesetaraan/ketidakcocokan, pemulihan, lintas operator, kedaluwarsa dan pelindung database diperiksa melalui tes fitur terarah.
- Browser: popup desktop/320 piksel, fokus, penyimpanan akses, antrean UNKNOWN untuk target tanpa program, pengajuan Owner, penerapan pusat dan kontrol tersembunyi sudah lulus. Tambahan nama profil/ringkasan dan lebar riwayat 320 piksel juga lulus. Total 18 pemeriksaan browser, tanpa kesalahan konsol. Setelah perubahan tampilan, hanya pemeriksaan tampilan terkait yang diulang; hasil alur aksi sebelumnya yang masih berlaku dipakai kembali secara eksplisit. Data berasal dari database testing; target sintetis memakai program kosong, tanpa menghubungi IP contoh.
- Build klien/SSR dan TypeScript lulus setelah koreksi tampilan. Paket unduhan connector 0.4.1 serta binary historis LAB-004 tidak ditimpa. Build pembaca Windows/Linux baru disimpan privat terpisah.
- Panduan menjadi 34 bab/15 gambar. Tujuh PDF dibuat, dibuka dan seluruh 276 halaman dirender/tidak kosong. Lembar kontak panduan lengkap serta bab baru pada edisi Super System/Super Admin/Owner/Admin Jaringan ditinjau; pemeriksaan publikasi Node 3/3 lulus. Tes panduan lama yang mengikat jumlah 32 bab diperbarui menjadi 34; pemeriksaan yang terdampak lulus.

## Penerimaan yang belum dipenuhi <!-- Acceptance -->

**Endpoint API-SSL publik lab beserta sumber keluar server belum dikonfirmasi pengguna. Hasil perangkat langsung tetap NOT_VERIFIED.** Pertanyaan telah diajukan tanpa meminta kata sandi di chat. Target LAN/SSTP dan fixture bukan pengganti bukti publik.

Masih diperlukan target/port/nama sertifikat/CA serta referensi akses privat yang sah, bukti sumber sempit aktual, pembacaan ROUTER_INSPECT/PPP_DISCOVER dan perpindahan dengan pembacaan ulang melalui endpoint tersebut. Tidak ada izin membuka port internet, membeli server atau mengubah router/firewall yang ditafsirkan otomatis dari persetujuan aplikasi.

REPORT tidak diubah menjadi PASS dan VS-022 tidak ditutup sebelum syarat terpenuhi atau ada perubahan cakupan yang eksplisit. VS-023 belum diimplementasikan; sesuai rencana/AGENTS, bagian berikutnya menunggu penerimaan VS-022 dan rencana konkretnya sendiri. Kemajuan tetap 22/25. Router LIMITED; Ubuntu lama LAB_ONLY.

## Bukti dan migrasi <!-- Evidence -->

- Migrasi 35-37 dipasang setelah cadangan terenkripsi dan pemeriksaan 44 tabel lama tetap sama; hash cadangan `9bf5ca33c789800efdf8c7109ecaad134c779b0b6bb125ab7fcd113841adeab1`.
- Migrasi 38 memperkuat siklus status, didahului cadangan baru dan pemeriksaan 46 tabel lama tetap sama; hash cadangan `bb35c24386a001783b2a7897035d2816971129a74d819a5b5b990bb0a7b107e4`.
- Basis data testing juga dicadangkan sebelum migrasi. Tidak ada reset, penghapusan riwayat atau migrasi balik. Pemulihan database dari cadangan **belum diuji**; jangan menyamakan pemeriksaan hash dengan uji pemulihan.
- [Pemeriksaan perubahan](REVIEW.md), [bukti browser](evidence/browser-acceptance.json), gambar pada direktori evidence, [panduan pengelola](../../../docs/network/DIRECT_API_SSL_SETUP.md), [panduan pengguna](../../../docs/user-guides/USER_GUIDE.md) dan tujuh PDF.
- Binary, registry/kredensial fixture, cadangan dan log rinci berada pada storage privat/framework testing; tidak dimasukkan ke Git. Dua screenshot panduan menangkap formulir kosong/data sintetis, tanpa kata sandi.

## Serah terima <!-- Handoff -->

Sumber dan skema aplikasi sudah diperbarui. Registry produksi bawaan tetap kosong; tidak ada profil langsung produksi yang diaktifkan otomatis. Untuk penyiapan nyata ikuti panduan dan pekerja `queue:work database --tries=1 --timeout=85`. Tiga VM LAB-004 serta MikroTik fisik tidak diubah pada tugas ini.

Lanjutkan dari [TODO](TODO.md) setelah rincian endpoint publik tersedia. Pemeriksaan aplikasi/dokumen telah diselesaikan; laporan tetap IN_PROGRESS karena penerimaan nyata belum terpenuhi. Jangan mengulang tes lulus yang sumber/lingkungannya masih berlaku, menganggap PLAN berstatus historis DRAFT sebagai persetujuan PENDING, memaksa check-report lulus atau menganggap VS-023 sudah selesai. Pengguna kemudian mengotorisasi commit/push kemajuan ini pada 26 Desember 2026 dan meminta VS-024. Commit kemajuan diperbolehkan atas instruksi tersebut; laporan tetap IN_PROGRESS dan bukan commit penutupan. Rencana VS-024 harus mempertahankan dependensi/penerimaan yang belum dipenuhi.
