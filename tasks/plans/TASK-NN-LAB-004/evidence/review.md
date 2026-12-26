# Tinjauan perubahan dan bukti

Tanggal: 26 Desember 2026
Hasil: PASS pada cakupan lab virtual.

| Aspek | Pemeriksaan |
|---|---|
| Kebenaran | Dua versi CHR dibaca nyata. Sidik CHR memakai satu System ID tervalidasi; fisik memakai nomor seri lama. Data operator terpisah; putus/sambung hanya klien uji. Nilai kosong, ganda, pendek dan karakter tidak sah ditolak pada tes. |
| Keterbacaan | Perubahan produk hanya cabang identitas di adapter bersama dan tesnya. Skrip lab terpisah dari produk. Prototipe serial/perintah perbaikan sekali tidak menjadi alur pemeliharaan. Panduan menjelaskan mana penyiapan awal dan mana pengujian ulang. |
| Arsitektur | Tidak menambah skema, dependensi, protokol atau jalur terminal bebas. Pembaca server memakai adapter yang sama; izin/tenant/kebijakan target tetap berlaku. Antrean/browser lama tidak diklaim sebagai hasil baru. |
| Keamanan | TLS ≥1.2, CA/nama diverifikasi. System ID asli/kunci lisensi/sandi tidak masuk pengamatan. Operator/profil/peer/CA/nama/sidik salah ditolak. SSH host dipin; gateway diperiksa UUID/port loopback. Input privat melalui stdin/berkas privat; sumber API hanya gateway, positif izin read,api. Tidak menonaktifkan firewall atau sertifikat. |
| Kinerja | Tambahan hanya satu print lisensi untuk CHR menggantikan print RouterBOARD, dengan batas waktu dan hasil lama tetap berlaku. Tiga VM memakai satu CPU masing-masing, RAM 512+512+768 MB; tidak ada klaim kapasitas produksi. |

Verifikasi statis: Pint `--test` dan `php -l` pada skrip penerimaan PASS. `python -m py_compile` pada helper lab, bukti, gateway dan diagnosis TLS PASS. Gofmt diterapkan pada dua berkas Go. Hasil Go tiga paket serta uji CHR akhir tersedia terpisah.

Verifikasi runtime: aplikasi sampai dua CHR PASS, 12 negatif PASS, dua arah isolasi API PASS, dua port di luar daftar timeout, 10 perbandingan konfigurasi sama. Helper yang dirapikan diperiksa melalui binding kebijakan tetap, pembacaan kedua versi dan guard gateway. Perapian Pint hanya format; penerimaan aplikasi tidak diulang tanpa perubahan perilaku.

Keterbatasan yang diterima: kode bootstrap/gateway khusus lab bukan pemasang produksi; daemon salinan belum diuji boot; Ubuntu lama LAB_ONLY. Pemeriksaan LAN berdasarkan aturan/forwarding, bukan memindai LAN pengguna. Penulisan akun server/pengakhiran sesi serta perpindahan mode belum dibuktikan dan tetap pekerjaan VS-023/022.
