# Program Local Connector

Versi terkini **0.5.0/protokol 1**, Windows/Linux amd64, memakai pustaka standar Go. Diagnostik, pembacaan RouterOS dan tugas jaringan per pelanggan tersedia. Program menerima tugas tulis hanya melalui protokol 0.5.x yang terikat keputusan/izin singkat, bukan perintah bebas.

## Pemakaian

Perintah: `init`, `pair`, `identity`, `heartbeat`, `jobs`, `secret-put`, `writer-put`, `run`, `service`, `version`. Pair membaca token melalui stdin. Secret-put menyimpan akun baca; writer-put menyimpan akun tulis terpisah secara lokal dengan referensi router yang sama. JSON rahasia hanya melalui stdin, tanpa argumen kata sandi atau keluaran rahasia.

Identitas, kredensial dan jurnal berada pada direktori privat. Windows memakai DPAPI; Linux memakai AES-GCM standar dengan kunci lokal 0600. Jangan menyalin direktori privat ke cloud/Git atau menjalankan dua proses dengan identitas sama. Jurnal percobaan yang sudah mulai tidak dihapus untuk memaksa penulisan ulang.

- [Pemasangan](../docs/user-guides/LOCAL_CONNECTOR_SETUP.md) dan [sinyal/layanan](../docs/user-guides/LOCAL_CONNECTOR_HEALTH.md).
- [Tugas diagnostik](../docs/user-guides/CONNECTOR_JOBS.md), [pembacaan router](../docs/user-guides/ROUTER_DISCOVERY.md) dan [protokol pembaca server](../docs/connector/SERVER_ROUTER_READ_PROTOCOL.md).
- [Penyiapan operasi pelanggan](../docs/network/NETWORK_JOBS_SETUP.md) dan [protokol tugas jaringan](../docs/connector/NETWORK_JOB_PROTOCOL.md).

## Versi dan build

Sinyal menerima seri 0.2.x/0.3.x/0.4.x/0.5.x; diagnostik seri 0.3.x/0.4.x/0.5.x; pembacaan router 0.4.x/0.5.x; tugas tulis hanya 0.5.x. Protokol pemasangan tetap 1. Server tidak menerima semua versi masa depan secara bebas.

Jalankan `go test ./...` dan `go vet ./...` pada direktori connector. `build.ps1` menghasilkan paket 0.5.0 Windows/Linux beserta manifest pada penyimpanan privat connector-releases. `build-router-read.ps1` membangun pembaca server dan `build-network-job.ps1` membangun pelaksana tugas server. Periksa SHA256 setiap paket; checksum bukan tanda tangan penerbit.

Tidak ada pembaruan otomatis. Hentikan connector lama dengan benar, cocokkan paket/manifest lalu pertahankan direktori identitas privat. Paket 0.4.0/0.4.1 yang lama tetap menjadi riwayat pembaca; tidak boleh diberi kemampuan tulis dengan mengganti versi pada database.

## RouterOS dan batas bukti

Login modern didahulukan; tantangan lama yang sah dapat memakai satu balasan autentikasi lama yang tersedia sejak 0.4.1. RouterOS 5 ditolak. Semua akses menggunakan API-SSL dengan CA/nama yang diverifikasi dan minimum TLS 1.2; tidak ada pilihan melewati sertifikat.

Adapter baca produksi telah diuji pada CHR 6.49.24/7.25.3. VS-023 juga menguji binary pelaksana Linux: baca awal, target salah ditolak, nonaktifkan akun tepat, akhiri sesi tepat, aktifkan dan pastikan sambungan ulang. Akun/router lain tidak diubah dan proyeksi konfigurasi kembali sama. Tes aplikasi tiga transport dan gangguan proses dipisahkan dari bukti perangkat.

Ini bukan hasil endpoint publik atau semua modem/perangkat fisik. Router LIMITED, Ubuntu salinan LAB_ONLY. SCM/systemd produksi, pemulihan cadangan dan penerimaan operasional tetap perlu bukti. [Matriks kesesuaian produksi](../docs/network/PRODUCTION_COMPATIBILITY.md) menjelaskan perbedaannya; laporan historis tetap mencatat keadaan pada saat masing-masing pengujian dilakukan.
