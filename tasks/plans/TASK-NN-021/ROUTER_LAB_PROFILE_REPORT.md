# Laporan profil khusus SSTP lab

Status: PASS
Task-ID: TASK-NN-021
Tanggal: 24 Desember 2026
Cakupan: penambahan satu profil SSTP lab dan satu pengujian sambung ulang tambahan

## Hasil

Profil PPP khusus **`nn-vs021-lab`** sudah dibuat dan diikat hanya ke klien SSTP lab dengan nama yang sama. Sesudah satu siklus putus/sambung tambahan yang dikirim agen, pembaca Linux di Ubuntu berhasil menjalankan `PPP_DISCOVER` melalui SSTP/API-SSL **tanpa ping atau paket pemicu manual**. Sidik perangkat tetap cocok dengan jalur langsung dan IP tunnel tetap `10.203.21.3`.

Pemantauan 45 detik pada antarmuka TAP gateway merekam metadata tepat **satu permintaan ICMP** dari `10.203.21.3` ke `10.203.21.1`. TAP adalah antarmuka jaringan virtual penghubung hub VPN dengan host gateway. Payload tidak direkam. Ini sesuai tindakan `on-up` yang sudah diperiksa; balasan ping tetap ditolak firewall. Bukti keberhasilan adalah pembacaan API, bukan balasan ping.

## Persetujuan dan cadangan

Pengguna menyetujui secara eksplisit: **"ok, tambahkan profil khusus SSTP diijinkan"**. [APPROVAL](APPROVAL.md) mencatat izin untuk objek PPP tambahan yang sebelumnya ditolak peninjauan izin otomatis. Tidak menerapkan sebelum persetujuan baru tersebut. Hash PLAN tetap sama dan check-plan lulus.

Identitas, versi RouterOS 7.25.3, hak akun baca, nama profil yang belum dipakai, serta tidak adanya rujukan PPPoE diperiksa ulang. Cadangan biner terenkripsi dan ekspor kondisi terbaru dibuat serta diunduh sebelum profil ditambahkan. [Ukuran dan hash](evidence/router-lab/profile-backup-verified.json) dicatat; kata sandi memakai referensi privat cadangan yang sudah ada. Cadangan lama tidak ditimpa. Pemulihan cadangan belum diuji.

## Konfigurasi yang diterapkan

| Bagian | Nilai |
|---|---|
| Profil dan komentar | `nn-vs021-lab`, `NN-VS021 SSTP only` |
| `on-up` | Menunggu satu detik, lalu satu ping ukuran 32 ke `10.203.21.1` melalui `nn-vs021-lab` |
| Enkripsi | `use-encryption=yes` |
| Kompresi, IPv6, MPLS | `no` |
| Penyesuaian MSS | `change-tcp-mss=yes`; menyesuaikan ukuran segmen TCP pada tunnel |
| `on-down` | Kosong |
| Ikatan | Hanya properti `profile` klien SSTP lab, sebelumnya `default-encryption` |

Tidak ada penjadwal berkala, akun baru, perubahan izin akun baca, penulisan PPPoE pelanggan atau perubahan data aplikasi. Skrip penyiapan memeriksa nomor seri/versi secara privat sebelum menulis. Salinan tanpa nomor seri/rahasia lulus pemeriksaan sintaks `dry-run` pada router aktual. Skrip membuat profil terlebih dahulu; isinya dibaca ulang sebelum pengikatan dan koneksi ulang.

## Pemeriksaan penerimaan

- [Pemeriksaan profil dibuat](evidence/router-lab/profile-created.json): satu profil tambahan, tindakan tetap satu paket, IPv6/MPLS/kompresi mati, dua profil lama sama persis, dan belum dirujuk akun PPPoE.
- [Pemeriksaan otomatis](evidence/router-lab/profile-auto-reconnect.json): **23 pemeriksaan lulus**. Identitas, dua profil lama, pengguna/izin, sumber/sertifikat API, DNS, aturan firewall, alamat/rute statis serta rute default tetap sama.
- Sesi gateway sebelum dan sesudah berbeda: `SID-LAB-ROUTER7-[SSTP]-4` menjadi `SID-LAB-ROUTER7-[SSTP]-6`. Nomor sesi tidak dipakai untuk menyimpulkan jumlah percobaan internal; yang dikirim agen adalah satu siklus disable/enable tambahan. Total siklus sengaja yang diuji kini dua: satu manual sebelumnya, satu memakai profil otomatis.
- [Metadata paket otomatis](evidence/router-lab/profile-auto-icmp.json): satu paket pemicu terlihat selama jendela pengamatan, tanpa payload.
- [Pembaca Linux melalui tunnel](evidence/router-lab/tunnel-final.json): `COMPLETED`, exit 0, stderr kosong, sidik perangkat cocok, akun tetap hanya `read,api`. Nol akun/sesi PPPoE tidak membuktikan pengujian pelanggan berisi data selesai.
- Verifikasi CA serta nama/IP server tetap aktif dan SSTP tetap TLS 1.2. Port/sumber akses tidak diperluas. Bukti penolakan TLS dan isolasi yang tidak berubah dipakai kembali; tidak mengulang seluruh tes komponen/aplikasi.
- Berkas sementara cadangan/pembuatan/pengikatan menghapus diri setelah berhasil; salinan sintaks juga dibersihkan. Snapshot sebelum dan sesudah serta hasil lengkap tetap privat.

![SSTP terhubung setelah profil khusus](evidence/router-lab/profile-connected.png)

## Pemulihan dan batas hasil

Jika perlu melepas profil ini, nonaktifkan hanya SSTP lab, kembalikan `profile=default-encryption`, lalu aktifkan kembali sesuai kebutuhan lab. Setelah tidak dirujuk, profil baru dapat dihapus. Profil bawaan dan akun/profil PPPoE pelanggan tidak boleh diubah. Tanpa profil khusus, pengujian sebelumnya memerlukan pemicu manual. Prosedur pemulihan ini belum dijalankan karena hasil penerapan lulus.

**PASS hanya untuk tambahan profil dan satu pengujian otomatis tersebut.** VS-021 tetap IN_PROGRESS, 21/25. Target ROS6 terpisah, dua peer hidup, efek rute lawan semu SoftEther `1.0.0.1/32` serta integrasi/verifier/UI Laravel masih terbuka. Router tetap LIMITED; tidak ada klaim kesiapan produksi, pengujian reboot/pemadaman listrik baru, penutupan VS atau push.

Rujukan: [profil PPP dan peristiwa on-up MikroTik](https://help.mikrotik.com/docs/spaces/ROS/pages/132350049/PPP%2BAAA). Bukti perangkat di atas menjadi dasar hasil, terpisah dari contoh dokumentasi.
