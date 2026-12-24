# Program Local Connector

## Persiapan pembaca server Secure Tunnel

VS-021 memisahkan adapter baca ke `internal/routeros` untuk dipakai bersama Local Connector dan program pusat `cmd/router-read`. Kredensial connector tetap lokal; protokol/rilis yang dipublikasikan tidak diubah. [Kontrak pembaca server](../docs/connector/SERVER_ROUTER_READ_PROTOCOL.md) menjelaskan masukan privat proses serta kebijakan tujuan. Program Linux sudah membaca RouterOS 7.25.3 melalui gateway Ubuntu/SSTP/API-SSL, termasuk sambung ulang dengan pemicu otomatis dari profil khusus; lihat [laporan lab](../tasks/plans/TASK-NN-021/ROUTER_LAB_REPORT.md). Program belum terhubung ke alur Laravel atau mengaktifkan profil aplikasi. Target ROS6 dan penerimaan lengkap belum selesai.

Versi terkini **0.4.1/protokol 1**, Windows/Linux amd64, memakai pustaka standar Go tanpa dependensi eksternal. Pemasangan/identitas, sinyal berkala dan tugas diagnostik lokal tersedia. Tugas baca RouterOS melalui API-SSL tersedia; tidak ada penulisan perangkat. Matriks ROS6/7 nyata belum terverifikasi.

Perintah: init, pair, identity, heartbeat, jobs, secret-put, run, service, version. Pair membaca token sekali pakai melalui stdin; secret-put membaca JSON kredensial melalui stdin. Tidak ada kata sandi pada argumen atau keluaran. Run mengirim sinyal dan memproses tugas; service dipanggil Windows SCM. Linux memakai run melalui unit systemd.

[Pemasangan](../docs/user-guides/LOCAL_CONNECTOR_SETUP.md), [sinyal/layanan](../docs/user-guides/LOCAL_CONNECTOR_HEALTH.md), [tugas/penyimpanan lokal](../docs/user-guides/CONNECTOR_JOBS.md), dan [protokol teknis](../docs/connector/CONNECTOR_TASK_PROTOCOL.md) menjelaskan penggunaan dan batas bukti. Semua identitas/kredensial/jurnal tetap pada direktori privat. Windows memakai DPAPI; rahasia/jurnal Linux memakai AES-GCM standar dengan kunci lokal 0600. Jangan menyalin direktori privat ke cloud atau repositori.

Jalankan go test ./... pada direktori connector untuk pengujian terarah, termasuk proses anak yang berhenti setelah pelaksanaan dan pemulihan tanpa mengulang pekerjaan. Jalankan build.ps1 pada PowerShell untuk membangun dua program ke storage/app/private/connector-releases/0.4.1 beserta manifest checksum. Unduhan berizin memeriksa checksum. Checksum bukan tanda tangan penerbit.

Pemasangan/signature memakai crypto/ed25519 dan sodium PHP. Protokol mempertahankan pair/identity 0.1.0 dan sinyal 0.2.x/0.3.x/0.4.x; diagnostik mensyaratkan 0.3.x/0.4.x dan router 0.4.x. Perubahan versi harus diselaraskan dengan PairInstallation, ConnectorCondition, ConnectorRequests, API dan panduan. Tidak ada pembaruan otomatis.

Windows diuji langsung melalui HTTPS CA tervalidasi. Linux baru build; pelaksanaan Linux, SCM/systemd aktual dan mati listrik belum diuji. Riwayat VS-016/017 berada pada laporan masing-masing, bukan batas kemampuan rilis terkini.

Panduan terkini: [router hanya baca](../docs/user-guides/ROUTER_DISCOVERY.md) dan [protokol router](../docs/connector/ROUTER_READ_PROTOCOL.md). Rilis memakai TLS terverifikasi tanpa pilihan melewati sertifikat; pengujian sintetis bukan bukti perangkat nyata.

## Dukungan login RouterOS

Rilis 0.4.1 menambahkan login lama RouterOS 6, termasuk skenario sintetis 6.42.3. Login modern didahulukan. Hanya tantangan server yang sah pada login pertama yang memicu satu balasan login lama; kata sandi salah, tantangan rusak atau berulang menghentikan autentikasi. RouterOS 5 tetap ditolak. Kedua metode selalu melalui API-SSL dengan sertifikat tepercaya dan minimum TLS 1.2; tidak ada pilihan melewati verifikasi.

Paket 0.4.0 tetap tersedia sebagai riwayat; paket baru berada pada direktori 0.4.1 dan dapat diunduh melalui aplikasi dengan hak akses yang sama. Tidak ada pembaruan otomatis. Sebelum mengganti program yang sedang berjalan, hentikan connector terkait dengan benar lalu gunakan paket baru pada komputer operator; direktori identitas/rahasia tetap privat. Jangan mengaktifkan kembali identitas yang telah dicabut.

Dukungan protokol ini diuji memakai server TLS sintetis, belum membuktikan pembacaan pada RB951Ui-2HnD nyata. Pada pemeriksaan awal lab, port API-SSL terjangkau tetapi TLS belum berhasil; sertifikat tepercaya dan akun baca tetap diperlukan. Lihat [laporan perubahan](../tasks/plans/TASK-NN-CONN-001/REPORT.md) dan [matriks kompatibilitas](../docs/network/ROUTEROS_COMPATIBILITY.md).

## Perbaikan gateway lab 24 Desember 2026

Gateway Ubuntu kini memakai Accel-PPP 1.15.0 dengan pasangan alamat PPP privat; SoftEther sudah berhenti dan rute publik lawan semu tidak ada lagi. Pembaca Linux dengan hash yang sama lulus sebelum/sesudah satu boot VM; sumber/protokol pembaca dan Local Connector tidak berubah. [Laporan komponen](../tasks/plans/TASK-NN-021/GATEWAY_REVIEW_REPORT.md) tetap membedakan lab satu RouterOS 7 dari ROS6/dua peer yang belum tersedia dan integrasi Laravel yang belum selesai.
