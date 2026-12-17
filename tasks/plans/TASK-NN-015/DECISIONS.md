# Catatan penerapan VS-015

Label: NUSANET-DOMAIN; NUSACORE-DELTA

Nama izin `tenant.network-connections.*` dan `platform.network-connections.*` mengikuti kontrak WS-T11/WS-P04. Validasi NusaCore sebelumnya hanya menerima garis bawah dalam tiap komponen izin. Alfabet diperluas menerima tanda hubung; struktur bertitik dan penolakan karakter tidak aman tetap diuji. Ini tidak memberikan izin tambahan di luar registrasi dan Policy. Jumlah modul aktual pada tes katalog/kesehatan diperbarui sesuai modul baru.

Urutan kunci objek JSONB PostgreSQL tidak menjadi identitas konfigurasi. Sidik konfigurasi mengurutkan kunci metadata/daftar periksa; pembandingan daftar periksa memeriksa himpunan kunci dan nilai. Hash pengulangan permintaan juga menstabilkan urutan kolom.

Waktu bukti disimpan dengan zona waktu eksplisit. Pengujian menemukan waktu tanpa offset ditafsirkan menurut zona sesi PostgreSQL yang berbeda dari aplikasi, sehingga bukti lulus tampak kedaluwarsa. Penyimpanan ISO dengan offset dan format tanggal model memperbaiki batas lima menit tanpa mengubah konfigurasi waktu global.

Pemeriksa bawaan menghasilkan UNKNOWN ketika pelaksanaan jalur belum tersedia. Daftar periksa dan persetujuan manusia tidak menggantikan bukti hanya baca. Aktivasi diuji melalui pemeriksa khusus pengujian; aplikasi tidak mengklaim router nyata terverifikasi. Batas ini mengikuti VS-015 yang mengecualikan rincian implementasi jalur koneksi.

## Penyesuaian tampilan

Daftar rute Ziggy diperluas hanya dengan `platform.network-connections.*` setelah penerimaan browser menemukan rute pusat belum tersedia pada klien. Regresi HTTP memeriksa nama rute tersebut pada props Ziggy. Textarea popup memakai kelas bersama `catalog-textarea` karena kelas khusus pengaturan hanya berlaku di dalam tata letak pengaturan.

## Penyimpangan cadangan migrasi

Perintah awal `php artisan migrate --env=testing --force` ternyata memakai database aplikasi karena `.env.testing` tidak tersedia. Migrasi aditif skema 25 terpasang lebih awal dan **cadangan sebelum migrasi VS-015 tidak dibuat**. Jangan menyebut cadangan sesudahnya sebagai cadangan pra-migrasi.

Kesalahan disampaikan kepada pengguna. Pemeriksaan memastikan empat tagihan/empat pembayaran dan nilai/status pembayaran/tagihan contoh tetap sesuai. Cadangan privat kondisi sesudah migrasi berhasil dibuat dan belum diuji pemulihan; buktinya [migration-deviation.json](evidence/migration-deviation.json). Tidak ada rollback/reset/penghapusan data. Migrasi pengujian selanjutnya menggunakan koneksi bernama database pengujian dan memeriksa `current_database()` sebelum migrasi. Sinkronisasi/contoh kemudian mempertahankan hash data bisnis lama.
