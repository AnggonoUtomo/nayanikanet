# Keputusan pelaksanaan VS-019

## Penerimaan dengan pengecualian disetujui 22 Desember 2026

Pengguna meminta menunda pengujian sesi PPPoE dan melanjutkan pekerjaan. [CHANGE_REQUEST](CHANGE_REQUEST.md) mengikat keputusan ini. VS-019 COMPLETE/ACCEPTED_WITH_EXCEPTION setelah bukti baca 6.49.24 dan 7.25.3 diterima; sesi DEFERRED_BY_USER dan baris akun/sesi berisi data tetap NOT_VERIFIED. Rencana VS-020 boleh disiapkan setelah check-report, dengan persetujuan implementasi sendiri. Catatan sebelum ini adalah riwayat, bukan pembatalan pengecualian terbaru.

## Dukungan login lama disetujui 22 Desember 2026

Pengguna meminta: "ok, kalo gitu tambahkan dukungan login versi lama pada connector agar router tersebut tetap bisa digunakan." [TASK-NN-CONN-001](../TASK-NN-CONN-001/PLAN.md) mencatat rencana konkret dan persetujuan perubahan terhadap batas login pada PLAN lama yang tetap beku. Connector 0.4.1 menambahkan satu balasan login lama atas tantangan sah setelah API-SSL terverifikasi, dengan login modern tetap didahulukan. Tidak ada perubahan router, pelemahan TLS, dukungan RouterOS 5 atau pembukaan VS-020. Pengujian perangkat nyata tetap terpisah; sertifikat dan akun baca privat masih diperlukan.

## Pengujian perangkat dilanjutkan 22 Desember 2026

Pengguna menyatakan, "bro, mikrotik sudah saya hubungkan. kamu bisa jalankan pengujian", menyebut model RB951Ui-2HnD dan mengonfirmasi sasaran sebagai router lab/uji. Ini melanjutkan pengujian baca pada PLAN yang sudah disetujui; bukan otorisasi penulisan konfigurasi, pengaktifan/penonaktifan PPP, pemasangan layanan OS, perpindahan versi RouterOS atau push.

Alamat awal ternyata IP komputer lokal. Sasaran router diperbaiki dari pemeriksaan tetangga lokal dan dikonfirmasi pengguna sebelum sambungan berikutnya. Alamat/MAC dan kredensial tidak dimasukkan ke bukti publik. TCP pada API-SSL port 8729 terjangkau, tetapi pemeriksaan TLS dengan validasi bawaan sistem gagal dan belum menerima sertifikat server. Ini belum membuktikan penyebab tertentu atau keberhasilan login/pembacaan RouterOS. Pengguna kemudian mengonfirmasi port 8729 dan melaporkan RouterOS 6.42.3 (stable). Versi belum dibaca langsung melalui API. Batas login connector pada dokumen kompatibilitas dan kode adalah 6.43, sehingga versi yang dilaporkan belum didukung. Ini terpisah dari kegagalan TLS yang penyebabnya belum dipastikan. Nilai Certificate pada IP > Services > api-ssl masih ditunggu. Tidak menambah mekanisme login lama atau mengubah versi router tanpa keputusan terpisah. [Dokumentasi API MikroTik](https://help.mikrotik.com/docs/spaces/ROS/pages/47579160/API) menjelaskan perubahan login mulai 6.43. Hasil awal ada pada [bukti sambungan](evidence/lab-preflight-20261222.json).

Belum ada login, perintah baca RouterOS, perubahan konfigurasi atau data cloud. Sertifikat tepercaya dan akun integrasi baca masih perlu disiapkan melalui penyimpanan privat lokal. Jangan melewati TLS, menebak kata sandi, mengaktifkan identitas connector lama yang sudah dicabut, atau menganggap satu model sudah membuktikan ROS6 dan ROS7. VS-019 tetap IN_PROGRESS/NOT_VERIFIED dan VS-020 belum dibuka.

## Penundaan lab atas keputusan pengguna

Pada 19 Desember 2026 pengguna menyatakan: "ok, baik bro. kalo gitu kita tunda dulu pengujian. buatkan Rest API untuk pelanggan internet. rencananya API tersebut untuk dikonsumsi Android App". Penerimaan perangkat ditunda; REPORT tetap IN_PROGRESS dan bukti nyata tetap NOT_VERIFIED. Fokus berpindah ke penyiapan TASK-NN-API-001 melalui permintaan perubahan terpisah. Ini bukan penerimaan VS-019 atau pembukaan VS-020. Tidak mengulang permintaan perangkat lab sampai pengguna ingin melanjutkannya.

## Riwayat pelaksanaan

- Instruksi pada awal implementasi mengotorisasi push dua commit yang sudah selesai, kemudian VS-019 yang telah disebut. Push awal berhasil ke origin/main e0c36af. Saat itu belum ada otorisasi push hasil baru atau akses router produksi.
- Router ditulis DOM-007; transport tanda tangan/nonce tetap DOM-006. Antrean baca berbeda dari diagnostik dan dari keputusan penulisan VS-023.
- Profil harus ACTIVE sebelum router didaftarkan. Prasyarat diselesaikan lewat diagnostik connector yang mutakhir/terikat revisi, kemudian verifikasi dan aktivasi pusat terpisah. Ini bukti jalur program, bukan bukti router sehat. Jalur alternatif tetap UNKNOWN.
- Owner membaca router tanpa daftar nama PPP pada props; Admin Jaringan mengelola pembacaan; Admin/Kasir tidak membaca. Dukungan mengikuti target dan hanya membaca. Ini mengikuti WS-T13 dan matriks otorisasi yang disetujui; tidak menambahkan peran tenant pada Super System.
- Klien API asli memakai pustaka standar, TLS terverifikasi dan login modern sejak 6.43; tanpa dependensi atau pilihan melewati sertifikat. Ketidaktersediaan nomor seri menghasilkan keterbatasan eksplisit; tidak menebak identitas dari host/nama yang dapat sama.
- Proplist minimum tetap dianggap tidak tepercaya. Kata sandi/kolom asing dibuang, hasil dibatasi, hanya akun PPPoE/any dan sesi PPPoE diteruskan. Hasil yang melebihi batas tidak dianggap lengkap.
- Pendaftaran contoh hanya pada satu operator yang memiliki connector historis. Pemeriksa awal keliru mengharapkan dua contoh; tidak membuat connector palsu untuk memenuhi angka. Pengujian isolasi/multi-router memakai fixture testing tersendiri.
- Uji aplikasi memakai profil/instalasi baru agar sembilan kelompok data lama utuh. Identitas baru dicabut dan profil dinonaktifkan setelah penerimaan. Tidak ada kredensial router; tugas aktual menghasilkan LOCAL_SECRET_UNAVAILABLE sebagaimana diharapkan.
- Browser memperlihatkan pola HTML versi baru dan crypto.randomUUID pada HTTP lokal yang harus diperbaiki. Gunakan pola referensi yang sah dan UUID dari server; pemeriksaan komponen/build/browser setelah perbaikan lulus. Verifikasi browser awal ditolak karena alasan kosong; percobaan berikutnya UNKNOWN saat sinyal sudah usang. Diagnostik/sinyal baru kemudian menghasilkan PASSED dan aktivasi melalui Action berizin. Bukti gagal tidak disebut lulus.
- Pengujian lab ROS6/7 belum tersedia. REPORT tetap IN_PROGRESS dan check-report harus menahan penutupan; VS-020 belum dibuka. Jangan memberi status COMPLETE, SUPPORTED atau klaim pengujian perangkat nyata berdasarkan simulator. Tidak membuat commit modul selesai selama gerbang penerimaan belum terpenuhi.

## Penyimpanan kemajuan atas instruksi berikutnya

Pengguna mengulangi "push dulu bro, kemudian lanjut ke proses berikutnya" setelah keterbatasan penerimaan dijelaskan. [Persetujuan penyimpanan](PUSH_APPROVAL.md) mencatat otorisasi commit/push kemajuan yang ada. Ini penyimpanan pekerjaan berjalan, bukan penerimaan modul selesai; REPORT, matriks perangkat, dan gerbang VS-020 tidak dilonggarkan. Bukti kode yang tidak berubah digunakan kembali. Proses berikutnya tetap memerlukan ketersediaan dan sasaran lab yang diotorisasi.
