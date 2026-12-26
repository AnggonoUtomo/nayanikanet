# Pemasangan Local Connector

Pembaruan VS-023: paket terkini 0.5.0 menambah tugas tulis per pelanggan melalui akses terpisah. Bagian diagnostik/penemuan pada panduan ini tetap hanya membaca. Lihat [penyiapan operasi pelanggan](../network/NETWORK_JOBS_SETUP.md) dan [batas kesesuaian produksi](../network/PRODUCTION_COMPATIBILITY.md). Hasil lama yang disebutkan tetap bukti historis.


Acuan VS-019: program terkini 0.5.0, pembacaan router terpisah tanpa penulisan. Lihat [protokol baca router](../connector/ROUTER_READ_PROTOCOL.md). Bagian VS-016/017/018 di bawah tetap menjelaskan cakupan tahapnya.
Buka **Pemasangan Connector** sebagai Owner atau Admin Jaringan. Admin hanya membaca, Kasir tidak mendapat menu. Pusat membuka **Connector** untuk seluruh operator. Dukungan hanya membaca sesuai target. Profil Local Connector harus lebih dahulu disetujui pusat dan tidak dinonaktifkan.

## Menyiapkan perangkat

Gunakan Windows atau Linux amd64 yang stabil dan dapat mengakses cloud melalui HTTPS keluar. Unduh program resmi lewat halaman, kemudian cocokkan SHA-256, yaitu sidik isi berkas, dengan nilai di halaman. Rilis terkini 0.5.0 menyediakan pemasangan, sinyal, diagnostik lokal dan jalur pembacaan router terbatas. Uji perangkat nyata VS-019 telah dilanjutkan, tetapi TLS dan akses privat belum siap; tidak ada penulisan router atau pembaruan otomatis. Ikuti [panduan tugas](CONNECTOR_JOBS.md), [layanan](LOCAL_CONNECTOR_HEALTH.md) dan [panduan lengkap](USER_GUIDE.md#connector).

Pilih **Minta token pemasangan**, profil yang telah disetujui, nama perangkat, dan alasan. Token berlaku sepuluh menit serta hanya dapat dipakai sekali. Token baru mencabut token sebelumnya yang belum dipakai. Instalasi lama wajib dicabut sebelum memasang pengganti.

Popup memperlihatkan ID operator/profil, batas waktu dan token tersembunyi. Gunakan **Tampilkan token** untuk menyalin secara manual atau **Salin token** bila browser mendukung papan klip aman. Jangan masukkan token dalam URL, argumen proses, riwayat perintah, catatan atau tangkapan layar. Setelah popup ditutup token tidak dapat dibuka ulang. Bila respons terputus, periksa status lalu minta token baru.

## Windows

Jalankan dari PowerShell dengan akun Windows yang akan menjalankan connector. Ganti alamat serta ID contoh berikut dengan nilai operator/profil Anda.

```powershell
.\nusanet-connector-windows-amd64.exe init --cloud https://cloud.example.net --operator OPERATOR_ID --profile PROFILE_ID
$tokenPemasangan = Read-Host 'Token pemasangan' -AsSecureString
[System.Net.NetworkCredential]::new('', $tokenPemasangan).Password | .\nusanet-connector-windows-amd64.exe pair
Remove-Variable tokenPemasangan
.\nusanet-connector-windows-amd64.exe identity
```

Identitas tersimpan pada direktori konfigurasi akun NusaNetConnector. Kunci privat dan kredensial instalasi dilindungi DPAPI, yaitu fasilitas Windows yang mengikat data terenkripsi pada akun Windows berjalan. Gunakan akun yang sama untuk membaca kembali identitas. Tidak perlu memasukkan kata sandi router ke cloud.

## Linux

```bash
chmod 700 ./nusanet-connector-linux-amd64
./nusanet-connector-linux-amd64 init --cloud https://cloud.example.net --operator OPERATOR_ID --profile PROFILE_ID
read -r -s -p 'Token pemasangan: ' token_pemasangan
printf '%s\n' "$token_pemasangan" | ./nusanet-connector-linux-amd64 pair
unset token_pemasangan
./nusanet-connector-linux-amd64 identity
```

Identitas memakai direktori konfigurasi akun NusaNetConnector dengan izin direktori 0700/berkas 0600, artinya hanya pemilik boleh mengaksesnya. Berkas berisi kunci instalasi dan harus tetap privat. Jangan memindahkannya ke akun lain. Penyimpanan terenkripsi kredensial router lokal diputuskan pada VS-018; program tahap ini tidak menerima kredensial router.

## Memeriksa hasil dan mengganti perangkat

Sesudah pair berhasil, muat ulang halaman cloud dan buka nama instalasi. Cocokkan ID instalasi serta sidik publik SHA-256 dengan keluaran init. **Terpasang; belum ada sinyal** hanya membuktikan identitas sudah didaftarkan. Perintah identity membuktikan kredensial/ikatan masih sah; perintah itu tidak memperbarui sinyal berkala, tidak membuktikan router sehat, dan tidak mengaktifkan profil jaringan.

Gunakan **Cabut akses instalasi** dengan alasan sebelum mengganti perangkat. Kredensial lama segera ditolak; pembayaran dan router tidak diubah. Instalasi yang dicabut tidak diaktifkan ulang. Gunakan direktori identitas baru melalui --state-dir saat memasang ulang, atau akun/perangkat baru. Jangan menimpa identitas lama. Token yang belum dipakai dapat dicabut terpisah. Riwayat tetap disimpan.

Kegagalan sesudah server menerima pair dapat berarti token sudah digunakan meskipun program belum menyimpan kredensial. Periksa daftar cloud; bila instalasi sudah ada, cabut lalu buat token/identitas baru. Jangan mengulang tanpa memeriksa keadaan sebelumnya.

HTTPS dan pemeriksaan sertifikat wajib. --ca menunjuk berkas CA tambahan yang dipercaya, yaitu penerbit sertifikat untuk lingkungan privat; opsi ini tidak mematikan pemeriksaan sertifikat. Nama cloud tidak boleh berisi akun, jalur atau parameter. Program menolak pengalihan alamat. Protokol saat ini 1 dan versi program 0.1.0; versi yang tidak didukung ditolak server. Pembaruan masih manual.

Checksum membantu memeriksa isi unduhan; belum ada tanda tangan penerbit program. Build Linux tersedia, tetapi pelaksanaan Linux harus diverifikasi di perangkat Linux sebelum dianggap siap operasional. Gunakan panduan tombol **?** untuk langkah singkat sesuai izin.

## Lanjutan VS-017

Unduhan terkini versi 0.2.0 menyediakan heartbeat dan run. Setelah pemasangan, ikuti [sinyal berkala dan layanan](LOCAL_CONNECTOR_HEALTH.md). Bagian riwayat VS-016 yang menyebut sinyal belum tersedia adalah batas bukti pada tahap itu; sekarang UI menampilkan sinyal dan versi minimum, sedangkan router tetap Belum diketahui.

## Lanjutan VS-018

Rilis terkini 0.3.0 menambahkan tugas diagnostik dan penyimpanan kredensial lokal terenkripsi melalui stdin. [Panduan tugas](CONNECTOR_JOBS.md) menjelaskan alur dan batas rahasia. Catatan VS-016/017 sebelumnya adalah riwayat.
