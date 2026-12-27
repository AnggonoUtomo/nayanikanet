# AGENTS — Instruksi wajib Codex untuk NusaNet Cloud

## ATURAN KERAS — Bahasa dokumen

**WAJIB: mulai sekarang, semua dokumen baru dan pembaruan dokumen harus menggunakan Bahasa Indonesia sederhana, jelas, dan mudah dipahami.** Aturan ini berlaku untuk seluruh dokumentasi proyek, termasuk PLAN, REPORT, catatan keputusan, panduan pengguna, dan catatan serah terima. Jangan menulis judul, penjelasan, atau instruksi dalam bahasa Inggris jika ada padanan Indonesia yang jelas.

Nama file tetap seperti semula. Identifier, enum, kode izin, nama rute, kode kesalahan, nama komponen, perintah, dan struktur yang dibaca alat tetap mengikuti bentuk teknis aslinya. Istilah teknis yang harus dipertahankan wajib dijelaskan secara singkat saat pertama digunakan.

Gunakan Bahasa Indonesia juga untuk komunikasi dan antarmuka pengguna (UI). Jangan memperluas cakupan pekerjaan. PLAN adalah rencana kerja, APPROVAL adalah persetujuan, dan REPORT adalah laporan hasil. ADR adalah catatan keputusan arsitektur. VS adalah bagian fitur yang diselesaikan dari awal sampai akhir (vertical slice).

## Sumber otoritas

1. Keputusan eksplisit pengguna terbaru.
2. `PROJECT-BLUEPRINT.md` untuk produk dan arsitektur.
3. File ini untuk alur kerja, keselamatan, dan perilaku agen.
4. ADR, kontrak, kebutuhan, ruang kerja, dan VS yang relevan.
5. PLAN tugas yang telah disetujui.

PLAN tidak boleh mengubah cetak biru proyek. Konflik makna memerlukan permintaan perubahan (Change Request).

## Mulai setiap sesi

- Baca `STATUS.md`, `NEXT_TASK.md`, `TASK_INDEX.md`, `SESSION_HANDOFF.md`.
- Baca `docs/blueprint/INDEX.md` dan kumpulan referensi tugas aktif.
- Periksa status Git, cabang, repositori tujuan, dan commit dasar tanpa merusak perubahan pengguna.
- Jangan membaca seluruh katalog bila kumpulan referensi tugas sudah cukup.
- Jangan menulis kredensial atau data rahasia dalam PLAN, REPORT, log, atau tangkapan layar.

## Alur kerja wajib

PLAN satu VS → APPROVAL eksplisit → `agent/scripts/check-plan` → implementasi → pengujian terarah → pemeriksaan penerimaan → REPORT → `agent/scripts/check-report` → perbarui status dan catatan serah terima → commit setelah bagian fitur/modul selesai → push hanya bila diotorisasi.

Tidak ada persetujuan otomatis. Jangan membuka VS berikutnya sebelum laporan lulus pemeriksaan. Bukti historis bukan pengganti pengujian yang dapat dijalankan.

Pengecualian yang disetujui 19 Desember 2026 melalui TASK-NN-API-001/CHANGE_REQUEST: pengujian perangkat VS-019 ditunda pengguna; VS-025 API Android pelanggan dikerjakan mandiri. VS-019 tetap IN_PROGRESS/NOT_VERIFIED dan VS-020 tidak otomatis dibuka. Pengecualian ini tidak berlaku bagi VS lain.

Pengecualian terbaru 22 Desember 2026 melalui TASK-NN-019/CHANGE_REQUEST: setelah pembacaan nyata RouterOS 6.49.24 dan 7.25.3 lulus, pengguna menunda pengujian sesi PPPoE dan meminta kelanjutan pekerjaan. VS-019 diterima COMPLETE dengan ACCEPTED_WITH_EXCEPTION; pengujian sesi DEFERRED_BY_USER dan baris akun/sesi nyata berisi data tetap NOT_VERIFIED. Jangan mengarang bukti atau menaikkan router LIMITED menjadi SUPPORTED. Setelah check-report VS-019 lulus, rencana VS-020 boleh dibuka; implementasinya tetap memerlukan PLAN dan APPROVAL sendiri. Pengecualian tidak mengizinkan operasi perangkat atau melewati keselamatan target/data.

Pengecualian 24 Desember 2026 melalui TASK-NN-021/CHANGE_REQUEST: pengguna menunda pengujian Secure Tunnel RouterOS 6 dan isolasi dua router hidup (`DEFERRED_BY_USER`, hasil perangkat `NOT_VERIFIED`). Fokuskan pekerjaan pada satu RouterOS 7.25.3 dan gateway Ubuntu yang tersedia; lanjutkan integrasi aplikasi sesuai PLAN yang telah disetujui tanpa menunggu perangkat kedua. Penundaan bukan hasil lulus, penetapan protokol final atau penutupan VS-021. Router tetap LIMITED; validasi target, isolasi dan keselamatan tetap wajib. Jangan mengulang pengujian lulus yang masih berlaku atau membuka VS-022 sebelum penerimaan VS-021 selesai.

Pengecualian penerimaan VS-023, 26 Desember 2026 melalui TASK-NN-023/CHANGE_REQUEST dan PLAN yang disetujui: pengguna menyetujui implementasi serta pengujian dua CHR lab. Alur perangkat lunak tiga transport dan adapter produksi pada kedua CHR wajib diuji; endpoint Direct API-SSL publik nyata tetap DEFERRED_BY_USER/NOT_VERIFIED. Setelah penerimaan lain lulus, VS-023 boleh diterima ACCEPTED_WITH_EXCEPTION sesuai batas ini. Izin tulis hanya untuk akun API lab serta dua akun PPP LAB-004 yang tercantum pada PLAN; tidak untuk router fisik, akun pelanggan nyata, operasi massal atau perluasan jaringan.

Pengecualian penerimaan VS-024, 27 Desember 2026 melalui TASK-NN-024/ACCEPTANCE_ADDENDUM dan APPROVAL: pengguna menyatakan "Saya berwenang dan menerima bersyarat" atas hasil aplikasi/lab commit b372f0d untuk pemasangan nyata terbatas. Penanganan dependensi DEFERRED_BY_USER; temuan audit tidak dijadikan PASS. VS-024 boleh diterima COMPLETE/ACCEPTED_WITH_EXCEPTION setelah check-report lulus. Penerimaan manual melalui percakapan tidak membuat tanda tangan/riwayat popup akun lain. Pemeriksaan layanan server, startup/reboot, cadangan dan pelanggan uji dilakukan saat pemasangan sebelum penggunaan rutin; hasil lokasi tetap NOT_VERIFIED sampai diuji. Gateway tambahan hanya diperlukan untuk Secure Tunnel; Local Connector/Direct API-SSL tidak diwajibkan memakai gateway Secure Tunnel. Router LIMITED dan Ubuntu lama LAB_ONLY tetap berlaku. Pengecualian tidak mengizinkan operasi perangkat, pembukaan port, restore aktif atau penerapan ke target yang belum diketahui. PLAN/hash implementasi tetap beku.

## Fondasi dan arsitektur

Pengecualian penerimaan 26 Desember 2026 melalui TASK-NN-022/CHANGE_REQUEST: pengguna menyatakan endpoint API-SSL publik belum tersedia dan meminta pencatatan serta kesesuaian uji virtual dengan pemasangan nyata. Uji endpoint publik `DEFERRED_BY_USER` dengan hasil `NOT_VERIFIED`. Setelah bagian aplikasi dan pemeriksaan kompatibilitas virtual selesai, VS-022 boleh diterima COMPLETE/ACCEPTED_WITH_EXCEPTION; jangan mengklaim jalur publik sudah diuji atau menjamin seluruh instalasi nyata. Kebijakan alamat/TLS tetap ketat. Setelah check-report VS-022 lulus, rencana VS-023 boleh dibuka; implementasi dan penulisan PPP tetap memerlukan PLAN/persetujuan sendiri. Router LIMITED dan Ubuntu LAB_ONLY tetap berlaku.

Tambahan persetujuan 26 Desember 2026 melalui TASK-NN-LAB-004: pengguna membuka kembali uji isolasi dua router hidup dan sesi PPPoE **khusus dua CHR resmi VirtualBox** beserta gateway salinan Ubuntu. Dua image baru diizinkan pada cakupan ini. Hasil PASS/VIRTUAL_LAB_VERIFIED dicatat terpisah dari sesi pelanggan fisik yang tetap NOT_VERIFIED. Jangan mengubah router fisik/VM asal, menaikkan LIMITED menjadi SUPPORTED, menganggap gateway Ubuntu lama siap produksi atau mengimplementasikan VS-022 tanpa persetujuan sendiri.

- Gunakan kode sumber NusaCore aktual sebagai dasar.
- Laravel 13, Inertia React TypeScript SSR, PostgreSQL, ULID, Ziggy konvensional.
- Tanpa Wayfinder, Laravel Boost, atau kewajiban Docker.
- Gunakan DDD-lite modular monolith: satu aplikasi bermodul dengan aturan domain yang terpisah. Controller tetap tipis; Action/Query dan Policy menjadi acuan aturan dan kewenangan.
- Pengaturan Global (Global Settings) berbeda dari Pengaturan Operator (Operator Settings).
- `users` bersifat global; akses tenant (operator pengguna aplikasi) melalui `operator_memberships` dan konteks operator.
- Pengecualian disetujui 21 Desember 2026 melalui TASK-NN-UI-006/CHANGE_REQUEST: **Super System (`super-system`, akun developer)** memiliki seluruh menu/hak role dan permission. Akun aktif/terverifikasi dapat memilih operator aktif tanpa membership, dengan konteks khusus server dan audit pemilihan. Super Admin tidak mendapat pengecualian ini. Selama impersonasi, hak akun efektif/batas dukungan tetap berlaku. Konteks operator, validasi data/status dan keselamatan jaringan tetap wajib; jangan menerapkan bypass Gate universal yang melewati aturan objek/data.
- Pada VS-025, `users` tetap identitas staf/platform. Identitas pelanggan akhir terpisah pada `customer_accounts`, terikat operator/pelanggan, tanpa role staf atau operator_memberships. Token pelanggan dan token staf wajib saling ditolak.
- Entitas tenant penting menyimpan `operator_id` dan diuji lintas tenant.

## Cakupan akhir

- Platform: Super System dan Super Admin pusat.
- Tenant: Owner, Admin, Kasir, Admin Jaringan.
- Pelanggan, lokasi, paket, layanan berlangganan, tagihan bulanan, pembayaran manual, kuitansi.
- Local Connector, Secure Tunnel, Direct API-SSL.
- RouterOS 6/7 dan PPPoE lokal `/ppp/secret`, `/ppp/profile`, `/ppp/active`.
- Penghentian/pemulihan layanan secara manual per pelanggan dengan pembacaan ulang hasil pada router.

Dilarang menambahkan RouterOS 5, Hotspot, FreeRADIUS, OLT/ONT, gerbang pembayaran, portal pelanggan, penagih lapangan, perintah kerja, inventaris, buku besar (GL), saldo kredit pelanggan, penghentian layanan otomatis/massal, perintah RouterOS bebas, atau fitur lain di luar cakupan.

Pengecualian portal pelanggan yang disetujui melalui TASK-NN-API-001 terbatas pada REST API Android pelanggan untuk autentikasi dan pembacaan data sendiri. Termasuk pengelolaan akses oleh Owner/Admin melalui popup. Kode Android, portal Web pelanggan, pendaftaran publik, pembayaran oleh pelanggan, OTP/SMS, dan operasi router tetap di luar tugas ini.

## Keselamatan jaringan

- Penemuan data perangkat hanya boleh membaca dan tidak boleh mengubah router.
- Hanya pemetaan berstatus `MANAGED` dengan target yang tepat yang boleh ditulis.
- Kredensial RouterOS pada mode connector tetap disimpan lokal.
- Connector hanya menjalankan operasi dalam daftar yang diizinkan.
- Direct API wajib memverifikasi TLS dan membatasi sumber akses sesuai daftar yang diizinkan.
- Jika batas waktu habis setelah penulisan, wajib membaca ulang hasil; jangan mengulang tanpa mengetahui hasil sebelumnya.
- Router tidak terjangkau berarti `UNKNOWN`/`PENDING_CONNECTION`.
- Tugas latar lama tidak boleh mengalahkan keputusan terbaru.
- Pengujian otomatis tidak boleh menulis ke router produksi.

## Integritas penagihan

- Uang disimpan sebagai bilangan bulat rupiah; tidak memakai float.
- Hanya siklus bulanan tetap.
- Percobaan ulang atau proses bersamaan tidak boleh menggandakan tagihan.
- Satu pembayaran untuk satu tagihan; pembayaran sebagian diizinkan, kelebihan pembayaran dilarang.
- Pembayaran terkonfirmasi tidak dibatalkan karena router gagal.
- Pembayaran tidak otomatis memulihkan layanan.

## Antarmuka, pengalaman pengguna, dan penyelesaian

- Rancangan tampilan seluruh aplikasi disetujui sebelum penulisan kode domain.
- Gunakan komponen NusaCore, 11 tema, palet perintah, Sonner, tabel/paginasi bersama, dan panduan mengambang.
- Bagian fitur yang selesai mencakup sisi server, UI, izin akses, audit, pengisi data contoh, panduan pengguna, pengujian terarah, dan REPORT.
- Pembatasan pada antarmuka tidak menggantikan Policy/Gate.
- Menu, tombol, pintasan, dan komponen tindakan yang tidak diizinkan bagi akun/konteks aktif wajib disembunyikan dengan tidak merendernya. Jangan hanya menonaktifkan kontrol karena kekurangan hak akses. Informasi yang boleh dibaca tetap ditampilkan sebagai teks; kontrol boleh nonaktif selama proses atau ketika isian belum valid.

## Git

- Dilarang melakukan force push, reset/migrasi yang merusak, menghapus data, atau menambah dependensi tanpa persetujuan.
- Perubahan fondasi diberi label `NUSACORE-DELTA`; perubahan domain diberi label `NUSANET-DOMAIN`.
- Buat commit setelah bagian fitur/modul selesai; push hanya jika tugas memberi otorisasi.
