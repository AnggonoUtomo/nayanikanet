# Tinjauan komponen pembaca server

Status: PASS_COMPONENT_ONLY
Task-ID: TASK-NN-021
Tanggal: 23 Desember 2026

- **Kebenaran:** adapter menggunakan parser/login/perintah yang sama; kredensial connector lokal dipetakan ke tipe adapter tanpa mengubah protokol. Tes lama ikut dipindahkan dan regresi pemanggil connector lulus. CA dari memori tidak memberi pilihan melewati TLS.
- **Keterbacaan/arsitektur:** kode penyimpanan dan tugas tetap dimiliki connector. Adapter bersama hanya membaca; program pusat memeriksa masukan/kebijakan dan tidak mengimpor alur pairing atau rahasia lokal. Tidak membuat connector palsu untuk gateway.
- **Batas kepercayaan:** stdin berasal dari pemanggil server yang kelak harus memeriksa izin/revisi. Kebijakan berasal dari pengelola host, bukan pengguna/browser. Tuple operator/profil/peer dan tujuan tunggal memisahkan konteks, tetapi kebijakan bukan bukti firewall/rute atau pengganti verifikasi domain.
- **Kerahasiaan:** Result mempunyai kolom sendiri, tidak menyematkan request/kredensial. Input rahasia hanya di stdin/memori. Tidak ada raw error, tujuan, nama akun API atau kata sandi pada keluaran; konflik identitas membuang data. Lokasi CA kebijakan tidak berasal dari request.
- **Batas sumber daya:** input 4 KiB, kebijakan 128 KiB/128 peer, kedalaman JSON dibatasi, satu operasi tanpa pengulangan, deadline proses/adapter dan parser terbatas. Parent tetap wajib menetapkan timeout/ukuran keluaran saat integrasi.
- **Pemulihan:** belum ada migrasi atau perubahan layanan/perangkat. Binary pengujian berada pada direktori terpisah; paket rilis 0.4.1 tidak diganti. Menunda integrasi tidak mengaktifkan fitur yang belum diterima.

Keterbatasan terbuka: belum ada server/VPS, bukti ROS6/7 lewat tunnel, pelaksanaan Linux, penyimpanan pusat/verifier/UI atau penerimaan VS. Direktori kebijakan dan ACL/izin host tetap tanggung jawab pengelola deployment. Jangan menganggap hasil komponen sebagai persetujuan jaringan produksi.

## Pemeriksaan sebelum commit kemajuan - 24 Desember 2026

Catatan keterbatasan di atas adalah keadaan saat tinjauan komponen 23 Desember. Gateway Ubuntu, pembacaan Linux/RouterOS 7 dan profil SSTP otomatis kini mempunyai bukti terpisah pada laporan lab. ROS6, dua peer hidup, rute lawan semu dan integrasi Laravel masih terbuka.

Tinjauan ulang memeriksa kebenaran pemetaan tujuan dan hasil, keterbacaan pembungkus tipis, pemisahan adapter dari penyimpanan lokal, batas kredensial/TLS/JSON, serta batas masukan/deadline tanpa pengulangan. Hash sumber tetap cocok dengan bukti 26 tes utama/64 kasus; kasus regresi JSON mempunyai bukti merah sebelum perbaikan. Tes perangkat dan tes aplikasi yang tidak terdampak tidak diulang. Dua karakter tanda baca yang rusak pada perubahan dokumen diperbaiki sebelum staging.

Pengguna mengizinkan commit/push kemajuan. Adapter beserta tes pindahan dipisahkan dari commit pembaca baru dan commit dokumentasi/bukti lab. Tidak ada dependensi baru, perubahan aplikasi aktif atau penutupan VS. Berkas privat tidak masuk daftar staging.

Bukti disimpan dengan bita asli melalui .gitattributes agar normalisasi akhir baris Git tidak membatalkan SHA-256 pada manifest. Hanya build.log publik yang tercantum pada manifest ditambahkan secara eksplisit meskipun pola umum mengabaikan berkas log; pemindaian nilai rahasia mencakup berkas itu. Log privat lainnya tetap diabaikan.
