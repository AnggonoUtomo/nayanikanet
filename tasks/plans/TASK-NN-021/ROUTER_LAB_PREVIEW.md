# Usulan pengujian tunnel pada router lab

Status: APPROVED
Task-ID: TASK-NN-021
Tanggal: 24 Desember 2026

Pengguna menyetujui penerapan usulan ini pada 24 Desember 2026 melalui pesan **"ok, boleh lanjutkan penerapan konfigurasi sstp uji"**; lihat [persetujuan](APPROVAL.md). Status APPROVED berarti izin penerapan tersedia, bukan bukti perubahan berhasil. Identitas, cadangan, akses admin dan hasil aktual tetap harus diperiksa. PLAN menyatakan: "Perubahan router/gateway nyata hanya setelah identitas lab, konfigurasi yang akan diubah, cadangan dan otorisasi penerapan spesifik diketahui."

## Sasaran dan pemeriksaan sebelum penerapan

Sasaran yang diusulkan adalah RB951Ui-2HnD di `192.168.88.1`, dengan RouterOS 7.25.3 berdasarkan pengujian sebelumnya. Versi/model, status tetap perangkat lab, jam, konfigurasi yang akan disentuh, subnet `10.203.21.0/29` yang tidak berbenturan, serta akses admin harus dibaca ulang sebelum penerapan. Hentikan penerapan jika sasaran berbeda atau sudah digunakan produksi.

Buat cadangan/export konfigurasi terbaru secara privat dan catat hash. Simpan nilai awal pembatasan layanan API-SSL, sumber akun baca dan urutan firewall. Jangan mencatat rahasia atau keluaran export mentah dalam bukti publik.

## Perubahan yang disetujui

1. Tambahkan penerusan port NAT VirtualBox dari **`192.168.88.254:24443`** ke port 443 Ubuntu. Port SSH tetap hanya loopback. Bila diperlukan, tambahkan aturan masuk Windows khusus port ini dari sumber **`192.168.88.1`** pada adapter Ethernet; tidak membuka Wi-Fi atau sumber umum.
2. Impor **sertifikat CA publik** gateway lab ke router. Private key CA/server tidak pernah dikirim. Cocokkan hash sebelum impor dan nama/IP sertifikat saat klien menyambung.
3. Tambahkan tepat satu klien SSTP **`nn-vs021-lab`** ke `192.168.88.254:24443`, akun unik `lab-router7@NN_LAB001`, autentikasi MSCHAPv2 serta verifikasi sertifikat/nama server aktif. Kata sandi diambil dari penyimpanan privat melalui kanal pengelolaan yang terverifikasi. Sintaks properti wajib dicocokkan dengan bantuan RouterOS aktual sebelum dibuat; jangan mengimpor templat dengan placeholder.
4. Jangan menambah default route atau DNS dari peer. Tambahkan hanya rute pengelolaan **`10.203.21.1/32`** melalui antarmuka SSTP jika hasil negosiasi memang memerlukannya. IP peer yang diharapkan **`10.203.21.3`** harus dibaca ulang, bukan diasumsikan dari konfigurasi DHCP.
5. Untuk uji baca, tambahkan sumber **`10.203.21.1/32`** ke daftar yang sudah ada pada API-SSL dan akun **`nusanet-lab-read`**, tanpa menghapus sumber admin lama atau memperluas hak akun. Firewall hanya mengizinkan API-SSL `8729` dari sumber itu pada antarmuka SSTP; akses masuk lainnya dan penerusan dari/ke SSTP ditolak. Posisi aturan harus mendahului penolakan yang relevan dan diperiksa agar tetap berlaku terhadap aturan lama.

Tidak ada reset, upgrade/downgrade, pengubahan akun/profil PPPoE pelanggan, pemutusan sesi pelanggan, perubahan WAN/LAN/OLT, pemindahan mode koneksi aplikasi, atau pemberian izin tulis kepada akun baca.

## Urutan pemeriksaan dan pemulihan

Sesudah penerapan yang disetujui: periksa sertifikat, autentikasi peer, IP yang dinegosiasikan, tidak adanya default route/DNS baru, aturan isolasi, serta API-SSL dan identitas perangkat. Gunakan nama verifikasi sertifikat router yang sah meskipun alamat transport adalah IP peer. Lalu lakukan pembacaan yang diizinkan dan satu putus/sambung ulang hanya pada klien SSTP uji. Jangan menyebut sesi hub internal sebagai koneksi RouterOS.

Jika gagal, baca ulang keadaan sebelum mencoba lagi. Pemulihan menonaktifkan/menghapus hanya objek `nn-vs021-lab` dan aturan/rute baru berlabel tugas, lalu mengembalikan tepat daftar sumber awal API/akun. Hapus penerusan port/aturan Windows khusus tugas bila tidak dipakai. Jangan menghapus seluruh firewall, memulihkan cadangan penuh atau mengubah jalur admin yang sudah ada.

Target RouterOS 6 terpisah belum tersedia. Persetujuan usulan ini tidak mengizinkan image baru, downgrade router yang sama, atau klaim penerimaan seluruh VS-021. Alur aplikasi Laravel tetap belum selesai.

## Posisi penerapan

Penerapan router utama, uji manual serta [tambahan profil khusus](ROUTER_LAB_PROFILE_REPORT.md) sudah dilaksanakan berdasarkan persetujuan masing-masing. Sambung ulang tambahan lulus tanpa pemicu manual. [Laporan perangkat](ROUTER_LAB_REPORT.md) tetap membedakan hasil lab dengan sisa penerimaan seluruh VS-021.
