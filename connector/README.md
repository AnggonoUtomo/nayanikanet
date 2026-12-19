# Program pemasangan Local Connector

Versi 0.1.0, protokol 1. Pustaka standar Go saja, tanpa dependensi eksternal. Windows menggunakan DPAPI akun berjalan; Linux membatasi direktori/berkas pada 0700/0600. Penjajakan VS-016 memilih Go karena lingkungan tersedia dan build satu program Windows/Linux dapat dibuat tanpa paket tambahan.

Program menyediakan init, pair, identity dan version. Perintah pair membaca token melalui stdin, yaitu masukan standar proses. Tidak ada argumen token, pengiriman sinyal berkala, perintah router atau layanan latar pada tahap ini. [Panduan pemasangan](../docs/user-guides/LOCAL_CONNECTOR_SETUP.md) menjelaskan penggunaan dan pemulihan respons yang hilang.

Jalankan go test ./... dari direktori ini untuk pengujian TLS lokal, tanda tangan standar dan penyimpanan privat. Jalankan build.ps1 dari PowerShell untuk membangun Windows/Linux amd64 ke storage/app/private/connector-releases/0.1.0. Program dan manifest rilis berada di penyimpanan privat dan tidak masuk Git. Aplikasi hanya menyediakan unduhan kepada akun berizin dan memeriksa checksum sebelum mengirim berkas.

Satu permintaan pemasangan memakai kunci Ed25519 lokal, ID instalasi acak dan tanda tangan atas urutan kolom dalam kontrak API. Identitas memakai kredensial instalasi terpisah dari akun pengguna. Pemeriksaan tanda tangan menggunakan crypto/ed25519 Go dan sodium PHP. Tidak ada algoritme kriptografi buatan sendiri.

Versi/protokol terpusat pada main.go dan PairInstallation.php. Perubahan kontrak wajib menyelaraskan keduanya serta dokumentasi API. Pelaksanaan layanan Windows/systemd dan sinyal berkala mengikuti VS-017; penyimpanan rahasia RouterOS lokal mengikuti VS-018. Build lintas sistem bukan bukti program telah berjalan pada Linux.

## Program 0.2.0 ? VS-017

Rilis privat terkini berada pada storage/app/private/connector-releases/0.2.0. Perintah heartbeat mengirim sekali, run mengirim berulang dengan pemulihan gangguan sementara, service berjalan melalui Windows SCM. [Panduan layanan](../docs/user-guides/LOCAL_CONNECTOR_HEALTH.md) dan [unit systemd](nusanet-connector.service) menjelaskan akun pemilik identitas, batas waktu, penghentian, pemasangan dan penghapusan layanan. Tidak ada tugas/router pada program ini. Catatan 0.1.0 di atas adalah riwayat pemasangan awal.
