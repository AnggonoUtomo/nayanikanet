# Program Local Connector

Versi terkini **0.4.0/protokol 1**, Windows/Linux amd64, memakai pustaka standar Go tanpa dependensi eksternal. Pemasangan/identitas, sinyal berkala dan tugas diagnostik lokal tersedia. Tugas baca RouterOS melalui API-SSL tersedia; tidak ada penulisan perangkat. Matriks ROS6/7 nyata belum terverifikasi.

Perintah: init, pair, identity, heartbeat, jobs, secret-put, run, service, version. Pair membaca token sekali pakai melalui stdin; secret-put membaca JSON kredensial melalui stdin. Tidak ada kata sandi pada argumen atau keluaran. Run mengirim sinyal dan memproses tugas; service dipanggil Windows SCM. Linux memakai run melalui unit systemd.

[Pemasangan](../docs/user-guides/LOCAL_CONNECTOR_SETUP.md), [sinyal/layanan](../docs/user-guides/LOCAL_CONNECTOR_HEALTH.md), [tugas/penyimpanan lokal](../docs/user-guides/CONNECTOR_JOBS.md), dan [protokol teknis](../docs/connector/CONNECTOR_TASK_PROTOCOL.md) menjelaskan penggunaan dan batas bukti. Semua identitas/kredensial/jurnal tetap pada direktori privat. Windows memakai DPAPI; rahasia/jurnal Linux memakai AES-GCM standar dengan kunci lokal 0600. Jangan menyalin direktori privat ke cloud atau repositori.

Jalankan go test ./... pada direktori connector untuk pengujian terarah, termasuk proses anak yang berhenti setelah pelaksanaan dan pemulihan tanpa mengulang pekerjaan. Jalankan build.ps1 pada PowerShell untuk membangun dua program ke storage/app/private/connector-releases/0.4.0 beserta manifest checksum. Unduhan berizin memeriksa checksum. Checksum bukan tanda tangan penerbit.

Pemasangan/signature memakai crypto/ed25519 dan sodium PHP. Protokol mempertahankan pair/identity 0.1.0 dan sinyal 0.2.x/0.3.x/0.4.x; diagnostik mensyaratkan 0.3.x/0.4.x dan router 0.4.x. Perubahan versi harus diselaraskan dengan PairInstallation, ConnectorCondition, ConnectorRequests, API dan panduan. Tidak ada pembaruan otomatis.

Windows diuji langsung melalui HTTPS CA tervalidasi. Linux baru build; pelaksanaan Linux, SCM/systemd aktual dan mati listrik belum diuji. Riwayat VS-016/017 berada pada laporan masing-masing, bukan batas kemampuan rilis terkini.

Panduan terkini: [router hanya baca](../docs/user-guides/ROUTER_DISCOVERY.md) dan [protokol router](../docs/connector/ROUTER_READ_PROTOCOL.md). Rilis memakai TLS terverifikasi tanpa pilihan melewati sertifikat; pengujian sintetis bukan bukti perangkat nyata.
