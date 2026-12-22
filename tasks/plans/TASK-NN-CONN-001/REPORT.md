# Laporan — Dukungan login API RouterOS lama

Status: PASS
Task-ID: TASK-NN-CONN-001
VS: VS-019
Base-Commit: 0930876d8f01b1a3fe302d867cd150153aa019b1
Label: NUSANET-DOMAIN

## Hasil <!-- Result -->

Connector 0.4.1 menambahkan login API lama RouterOS 6 agar skenario 6.42.3 dapat melewati autentikasi setelah API-SSL terverifikasi. Login modern tetap didahulukan. Satu tantangan 16 bita yang dikodekan sebagai 32 karakter heksadesimal boleh memicu satu balasan login lama sesuai protokol resmi MikroTik. Tantangan kosong, cacat, duplikat, tambahan properti, respons asing, penolakan akun dan tantangan kedua menghentikan autentikasi. Tidak ada kata sandi, tantangan atau balasan autentikasi pada hasil pengamatan/cloud.

Batas keluarga versi tetap RouterOS 6/7; RouterOS 5 ditolak. Verifikasi sertifikat/nama server, minimum TLS 1.2, batas waktu/ukuran, daftar operasi baca dan penyaringan kata sandi PPP tetap. Tidak ada perubahan kontrak native-read/1, izin, UI, skema, data bisnis, dependensi atau sumber nusacore. Penerimaan mengungkap baris baru literal pada pola fingerprint lama; satu baris dipulihkan agar sidik 64 karakter heksadesimal yang sah diterima dan masukan lain tetap ditolak. UI/audit/pengisi data memakai jalur yang sudah ada; tidak ada tindakan bisnis baru yang membutuhkan komponen tambahan.

Paket Windows/Linux 0.4.1 tersedia pada penyimpanan privat workspace, beserta manifest SHA-256. Paket 0.4.0 dipertahankan. Metadata unduhan/versi aplikasi diselaraskan dan resolver unduhan aplikasi menemukan kedua paket dengan checksum sesuai. Program Windows aktual melaporkan versi 0.4.1. Linux hanya dibangun, tidak dijalankan. Tidak ada pemasangan/pembaruan otomatis atau penggunaan ulang instalasi yang dicabut.

## Pengujian <!-- Testing -->

- Tes gagal awal membuktikan penolakan login lama dengan UNSUPPORTED_AUTH sebelum perubahan implementasi.
- Seluruh modul Go: 17 kasus utama dan 19 subkasus lulus. Cakupan mencakup login lama 6.42.3, login modern 6.43/6.49.18/7.18.2, penyaringan rahasia, tantangan salah/berulang, kata sandi salah, TLS tidak tepercaya/nama salah, RouterOS 5, jurnal/pemulihan proses dan transport HTTPS.
- Percobaan awal seluruh tes Go terhenti oleh akses cache Go di luar workspace. Pengulangan dengan akses cache yang sesuai lulus; tidak mengulang kasus yang sudah lulus tanpa sebab. go vet lulus tanpa keluaran, kode keluar 0.
- Regresi RouterReadOperationsTest pada nayanikanet_testing: 10 kasus/77 pemeriksaan lulus setelah perbaikan pola sidik. Mencakup connector 0.4.1/RouterOS 6.42.3, sidik sah/tidak sah, isolasi operator, izin, pengulangan hasil, pencabutan, audit dan props aman.
- Dua kasus pemasangan/identitas dan pemulihan sinyal versi pada bukti php-recovery telah lulus/21 pemeriksaan sebelum perbaikan sidik. Bukti dua kasus itu tetap dipakai; dua kasus router yang gagal pada percobaan yang sama sudah digantikan hasil akhir 10/77. Tidak menyebut seluruh percobaan pemulihan sebagai lulus.
- Percobaan artisan tanpa keluaran hasil dihentikan untuk diagnosis; sebab durasi belum dipastikan. Proses langsung mengungkap kesalahan waktu sinyal pada tes baru dan pola sidik lama. Tes sinyal dimajukan satu detik sesuai aturan server; log gagal dipertahankan. Pengujian berikutnya terkena interupsi dan tidak menghasilkan bukti selesai, sehingga regresi router dijalankan kembali. Tidak mengubah perlindungan waktu sinyal atau mengulang Go/build yang masih sah.
- Build Windows/Linux, versi Windows aktual dan resolver unduhan/checksum aplikasi lulus. Ini bukan login router nyata atau pelaksanaan Linux.
- Build UI/browser tidak diulang karena antarmuka dan kontraknya tidak berubah. Matriks perangkat keras tetap NOT_VERIFIED.

## Penerimaan <!-- Acceptance -->

Login lama dan modern lulus secara sintetis. Jalur login tidak memiliki akses non-TLS dan hanya berjalan setelah koneksi terverifikasi. Parser umum tetap menolak ret pada hasil perintah baca; hanya parser login menerima tantangan sah. Tidak ada operasi tulis perangkat atau perubahan data cloud saat pengembangan ini. Integrasi aplikasi lulus. Tes sidik menolak panjang 63/65, huruf kapital/nonheksadesimal, spasi dan baris baru. Dua metode login, hasil baca dan pembatasan data telah diperiksa dengan tes terarah; ini penerimaan perubahan perangkat lunak terbatas, bukan penerimaan lab VS-019.

## Bukti <!-- Evidence -->

[Rencana](PLAN.md), [persetujuan](APPROVAL.md), [permintaan perubahan](CHANGE_REQUEST.md), [tes gagal awal](evidence/go-red.txt), [hambatan cache](evidence/go-tests.txt), [seluruh tes Go](evidence/go-tests-recovery.txt), [go vet](evidence/go-vet.txt), [percobaan PHP dihentikan](evidence/php-interrupted.json), [diagnosis awal](evidence/php-focused.txt), [pemulihan awal](evidence/php-recovery.txt), [sidik gagal awal](evidence/php-fingerprint-red.txt), [regresi PHP akhir](evidence/php-final.txt), [build](evidence/build-connector.txt), [rilis/unduhan](evidence/release.json), [tinjauan kode](evidence/review.json), [pemeriksaan dokumen](evidence/document-checks.txt), [pemindaian rahasia](evidence/secret-scan.json), [manifest](evidence/manifest.json), dan [matriks perangkat](../../../docs/network/ROUTEROS_COMPATIBILITY.md).

## Serah terima <!-- Handoff -->

Pengembangan dukungan login lama terpisah dari penerimaan perangkat VS-019. Target lab dan uji baca sudah diotorisasi; jangan meminta otorisasi baca yang sama lagi. Model RB951Ui-2HnD/versi 6.42.3 berdasarkan keterangan pengguna. Pemeriksaan awal TCP port 8729 berhasil, tetapi TLS belum berhasil dan belum ada sertifikat server yang diterima. Nilai Certificate layanan api-ssl, CA tepercaya dan akun baca pada berkas privat masih dibutuhkan. Perubahan login tidak otomatis mengatasi masalah TLS.

Tidak melakukan pembaruan RouterOS, konfigurasi/sertifikat router, login/pembacaan router atau perubahan data aplikasi nyata pada tugas ini. Tidak membuka VS-020 dan tidak menyatakan SUPPORTED. VS-019 tetap IN_PROGRESS/NOT_VERIFIED, jumlah selesai tetap 19/25. Hasil disimpan sebagai commit lokal setelah pemeriksaan akhir; push tidak diotorisasi. Komit tugas dapat ditemukan dalam riwayat Git dengan ID tugas TASK-NN-CONN-001. Pemulihan perubahan dapat memakai kode/metadata rilis sebelumnya dan paket lama yang tetap tersedia; direktori identitas/rahasia tidak dihapus.
