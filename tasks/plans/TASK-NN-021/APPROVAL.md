# Persetujuan - Secure Tunnel

Status: APPROVED
Task-ID: TASK-NN-021
VS: VS-021
Plan-SHA256: cba2255276b71b8459585a843ac61433a472c6c42bf75f6f31b132326d940e71
Approver: Pengguna melalui percakapan
Date: 2026-12-23

Pengguna menyetujui PLAN konkret yang ditautkan pada tanggapan sebelumnya: 'ok, setuju bro'. Persetujuan mencakup implementasi aplikasi, migrasi aditif setelah cadangan, pengujian terarah serta commit lokal sesuai PLAN yang dibekukan.

Pada persetujuan awal, server/gateway dan target lab RouterOS 6/7 belum dikonfirmasi. Bagian yang tidak bergantung lab boleh dikerjakan; penerimaan tunnel nyata tidak boleh direkayasa. Perubahan perangkat/gateway memerlukan target, daftar perubahan dan otorisasi penerapan khusus sesuai PLAN. Tidak ada izin membeli infrastruktur atau dependensi aplikasi baru, reset/upgrade/downgrade perangkat, penulisan PPP, pembukaan VS berikutnya atau push baru.

## Persetujuan penundaan pengujian - 24 Desember 2026

Pengguna menginstruksikan **"commit/push dulu bro, sementara tinggalkan pengujian RouterOS 6 dan 2 Router. fokuskan yang ada saja."** [CHANGE_REQUEST](CHANGE_REQUEST.md) mencatat pengujian Secure Tunnel RouterOS 6 dan isolasi dua router hidup sebagai `DEFERRED_BY_USER`; hasil perangkat tetap `NOT_VERIFIED`. Fokus pekerjaan memakai satu RouterOS 7.25.3 dan gateway Ubuntu yang tersedia. PLAN serta hash-nya tetap sama. VS-021 belum diterima selesai, router tetap LIMITED dan keselamatan target/isolasi tetap wajib. Push kemajuan saat ini diotorisasi; push implementasi berikutnya memerlukan instruksi tersendiri.

## Otorisasi tambahan lab

23 Desember 2026: pengguna mengizinkan penggunaan VM Windows/Linux VirtualBox miliknya untuk lab, dengan batas **tidak memasang image baru**, lalu memberikan akses masuk akun lab. Penyiapan perangkat lunak pada VM yang sudah ada termasuk penggunaan lab yang diotorisasi. [Catatan lab](LAB_AUTHORIZATION.md) mencatat target dan snapshot. PLAN tidak diubah; penerapan pada MikroTik fisik, pembelian dan push tetap memerlukan otorisasi yang sesuai.

## Persetujuan penerapan SSTP uji pada router fisik

24 Desember 2026: pengguna menyetujui secara eksplisit: **"ok, boleh lanjutkan penerapan konfigurasi sstp uji"**, menjawab permintaan penerapan [usulan router lab](ROUTER_LAB_PREVIEW.md). Otorisasi mencakup sasaran lab `192.168.88.1`/RB951Ui-2HnD, pembacaan ulang identitas dan konfigurasi, cadangan baru, penerusan port/aturan host yang terbatas, impor CA publik, satu klien SSTP uji, rute pengelolaan bila diperlukan, penambahan sumber akun baca/API-SSL dan firewall sesuai usulan, serta pengujian baca dan satu sambung ulang klien uji.

Pengguna tidak perlu dimintai ulang izin untuk perubahan tersebut pada target yang cocok. Jika identitas berbeda, perangkat sudah produksi, atau akses admin tidak tersedia, hentikan bagian yang bergantung kondisi itu. Persetujuan bukan izin mengetahui/mengganti kata sandi admin, memperluas hak akun baca, reset, upgrade/downgrade, penulisan PPP pelanggan, image baru, pembukaan VS berikutnya atau push. Hash PLAN tetap sama.

## Persetujuan profil khusus SSTP lab

24 Desember 2026: pengguna menyetujui secara eksplisit **"ok, tambahkan profil khusus SSTP diijinkan"**, menjawab [usulan profil khusus](ROUTER_LAB_PROFILE_PREVIEW.md). Persetujuan ini mengizinkan satu profil PPP persisten `nn-vs021-lab`, tindakan `on-up` tetap berupa satu ping kecil ke gateway `10.203.21.1` melalui SSTP lab, pengikatan hanya klien SSTP yang sama, serta satu putus/sambung tambahan untuk membuktikan pembacaan tanpa pemicu manual. Profil bawaan dan profil/akun PPPoE pelanggan tetap tidak boleh diubah.

Persetujuan terbaru ini mencakup objek tambahan yang sebelumnya ditolak peninjauan izin otomatis; bukan pengulangan izin penerapan utama. Pastikan identitas, keadaan awal, cadangan dan tidak ada pemakaian nama profil oleh objek lain sebelum menulis. Tidak ada izin push, perubahan versi perangkat, image baru, perluasan akses jaringan atau penutupan VS-021. Hash PLAN tetap sama.
