# Rencana — Satu alur contoh untuk pelatihan awal

Status: DRAFT
Task-ID: TASK-NN-DEMO-001
VS: VS-024
Base-Commit: a3165b7b9d1728bd77a720cdd2d0d815da7de072
Label: NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Menyediakan seeder, yaitu pengisi data contoh, untuk memperagakan satu perjalanan pelanggan dari pendaftaran sampai layanan diakhiri. Data tersimpan dapat dibaca melalui halaman aplikasi yang sudah tersedia. Sertakan panduan singkat bagi pembina tentang urutan menu, peran petugas, nominal, hasil tiap langkah, dan lokasi riwayatnya.

Ini tambahan bahan pelatihan pada VS-024 yang sudah diterima, bukan pembukaan VS baru atau perubahan penerimaan produksi. Permintaan pengguna: satu proses alur contoh untuk pemasangan awal; Role Permission dibiarkan seperti sekarang.

**Tidak mengubah akun staf, kata sandi, keanggotaan operator, role, permission, hubungan role/permission, Policy, atau aturan akses.** Jangan menjalankan DatabaseSeeder maupun pengisi izin/akun lain sebagai dependensi. Tidak membuat transaksi pelanggan nyata atau menjalankan operasi jaringan.

## Dependensi <!-- Dependencies -->

- AGENTS.md; PROJECT-BLUEPRINT.md; indeks cetak biru; DOM-003/004/007; kontrak pelanggan CT-014/016/017/018 dan penagihan CT-019/020/021/022; spesifikasi VS-024.
- Action pengelolaan pelanggan, lokasi, paket, langganan, tagihan dan pembayaran; ResolveOperatorContext, Policy, transaksi PostgreSQL dan pencatatan audit yang sudah ada.
- Temuan sumber: contoh lama tersebar pada beberapa seeder. ManageInvoices::generate membuat tagihan untuk seluruh layanan yang memenuhi syarat dalam satu operator. PaymentDemoSeeder memilih tagihan operator secara umum. Keduanya tidak boleh dipanggil sembarang pada operator berisi data nyata.
- Prasyarat pelatihan: operator khusus **LATIHAN-NUSANET** sudah dibuat dan diaktifkan melalui alur aplikasi biasa, dengan Owner aktif yang berhak menjalankan tindakan terkait. Penyiapan operator/akun melalui antarmuka dijelaskan pada panduan; seeder tidak mengubah akses untuk meloloskan prasyarat. Operator bisnis, router dan connector nyata tidak digunakan.

## Perubahan terencana <!-- Planned Changes -->

### 1. Pemeriksaan awal dan satu pintu pengisian

- Tambahkan satu seeder alur contoh pada modul NusaNet serta perintah Artisan tipis yang memanggilnya. Usulan penggunaan: `php artisan nusanet:seed-lifecycle --operator=LATIHAN-NUSANET --confirm-training`.
- Perintah hanya berlaku pada lingkungan `local`/`testing`, memerlukan penegasan pelatihan, serta menolak kode operator lain. Jangan otomatis dipanggil saat migrasi, pemasangan produksi atau DatabaseSeeder. Pada server nyata, jalankan pada salinan aplikasi/basis data pelatihan dengan lingkungan lokal yang terpisah dari layanan pelanggan.
- Pastikan operator aktif, Owner aktif/terverifikasi dan konteks/izin sah; jangan meniru identitas atau menonaktifkan Gate. Bila prasyarat belum lengkap, hentikan dengan petunjuk Bahasa Indonesia sebelum menulis.
- Pada pengisian pertama, operator tidak boleh berisi data pelanggan, paket, langganan, tagihan, pembayaran maupun konfigurasi operasional jaringan. Pengaturan awal dan keanggotaan yang disiapkan melalui aplikasi tetap dipertahankan. Periksa cakupan yang relevan dalam transaksi dengan kunci operator sebelum tindakan bisnis.

### 2. Satu cerita pelanggan dengan data yang mudah dijelaskan

Gunakan nama yang jelas bertanda latihan, nomor pelanggan **LATIHAN-001**, satu lokasi fiktif, dan satu paket **LATIHAN-20**, 20 Mbps, **Rp150.000 per bulan**. Jalankan tindakan melalui Action domain yang sudah ada, dengan konteks operator yang sama:

1. Daftarkan pelanggan dan lokasi, lalu buat paket serta langganan berstatus Tertunda.
2. Aktifkan langganan secara administratif. Jelaskan bahwa status aplikasi tidak membuktikan PPPoE atau internet sudah aktif pada perangkat.
3. Buat satu tagihan bulanan Draf, lalu terbitkan. Gunakan bulan yang sudah berjalan dan tanggal pembayaran yang tidak melewati hari ini pada zona waktu operator. Tanggal contoh dipertahankan pada pengulangan; jangan menggeser periode atau memalsukan waktu sistem/audit.
4. Catat pembayaran tunai **Rp100.000**: tagihan menjadi Sebagian, sisa **Rp50.000**, kuitansi pertama tersedia.
5. Tangguhkan langganan secara administratif dengan alasan latihan jeda layanan. Ini tindakan manual petugas, bukan akibat otomatis dari sisa tagihan dan bukan perintah ke MikroTik.
6. Catat pelunasan **Rp50.000** saat langganan masih Ditangguhkan: tagihan Lunas dan kuitansi kedua tersedia; pembayaran tidak mengaktifkan kembali layanan.
7. Aktifkan kembali langganan secara manual, kemudian akhiri langganan atas permintaan pelanggan fiktif. Arsipkan pelanggan setelah semua layanannya berakhir. Riwayat, tagihan dan kuitansi tetap tersimpan.

Hasil akhir: **satu pelanggan Diarsipkan, satu langganan Diakhiri, satu tagihan Lunas Rp150.000, dua pembayaran terkonfirmasi dengan total Rp150.000, sisa Rp0**, beserta audit perubahan yang benar-benar dijalankan. Panduan mengarahkan pembina ke filter arsip/diakhiri dan rentang tanggal terkait agar data akhir dapat ditemukan.

### 3. Pengulangan aman dan batas perangkat

- Seluruh penulisan dalam satu transaksi. Kegagalan tahap mana pun membatalkan penulisan alur tersebut; tidak meninggalkan contoh setengah jadi. Kunci operator juga menghindari dua proses membuat cerita yang sama.
- Gunakan identitas contoh dan kunci permintaan yang tetap. Pengulangan pada cerita lengkap yang masih cocok tidak menambah pelanggan, tagihan, pembayaran, nomor urut, atau audit.
- Benturan kode dengan data yang bukan hasil skenario ini, perubahan data oleh pengguna, dan hasil yang tidak cocok harus menghasilkan penolakan yang jelas; jangan menimpa, menghapus atau menyetel ulang data untuk memaksa contoh berhasil.
- Tidak membuat router/connector, kredensial, observasi, pemetaan MANAGED, pekerjaan jaringan, antrean pekerjaan, notifikasi keluar atau bukti berhasil pada perangkat. Gunakan pengamanan pengujian untuk membuktikan tidak ada pemanggilan transport jaringan.

### 4. Panduan pembina dan penutupan

- Tambahkan panduan repositori, misalnya `docs/training/LIFECYCLE_EXAMPLE.md`: prasyarat pemasangan pelatihan, satu perintah, data hasil, urutan demonstrasi, menu/filter, tugas Owner/Admin/Kasir/Admin Jaringan sesuai hak yang sudah ada, serta masalah yang lazim dijumpai. Owner yang sudah berhak menjadi pelaksana pengisian; uraian peran pada panduan tidak berarti audit dibuat atas nama petugas lain.
- Bedakan contoh administratif dari pemasangan internet sebenarnya. Bab jaringan merujuk panduan Local Connector/MikroTik yang ada; penghentian/pemulihan PPP harus dilakukan melalui alur jaringan yang sah pada target uji tersendiri. Keberhasilan seeder tidak menjadi bukti pengujian perangkat atau penerimaan lokasi produksi.
- Tidak menambah layar, tombol, endpoint, PDF, atau mengubah desain antarmuka. Panduan baru ditautkan dari indeks panduan/pemasangan yang relevan, dengan Bahasa Indonesia sederhana dan rupiah/tanggal yang mudah dibaca.
- Setelah pengujian dan tinjauan, tulis REPORT, jalankan check-report, perbarui status/serah terima dan buat commit lokal. Push menunggu instruksi pengguna berikutnya.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

1. Setelah persetujuan tercatat dan check-plan lulus, tulis tes awal yang menunjukkan alur belum tersedia. Gunakan basis data `testing` terjaga dan transaksi, bukan data bisnis aktif.
2. Buktikan hubungan operator/pelanggan/lokasi/langganan/tagihan/pembayaran, status akhir, nominal bilangan bulat, dua kuitansi dan jejak perubahan status. Periksa pembayaran saat Ditangguhkan tidak memulihkan langganan sebelum tindakan manual.
3. Jalankan ulang pengisi data dan bandingkan jumlah/identitas/nomor urut/audit. Uji pembatalan transaksi pada kegagalan tengah alur dan penolakan benturan/data yang telah diubah. Verifikasi penguncian/proses bersamaan sesuai jalur pengujian PostgreSQL yang sudah tersedia.
4. Ambil salinan data tabel akun, keanggotaan, role, permission dan tabel penghubung sebelum/sesudah; isinya wajib sama. Data operator lain dan pengaturan yang sudah ada juga wajib tetap sama.
5. Uji penolakan lingkungan produksi, penegasan yang tidak diberikan, operator salah/tidak aktif, prasyarat Owner/izin tidak sah, data bisnis awal, dan jaringan yang sudah dikonfigurasi. Penolakan tidak boleh meninggalkan penulisan parsial.
6. Pastikan data dapat dibaca dengan kueri/halaman daftar dan rincian yang sudah tersedia sesuai peran; pelanggan arsip tidak diasumsikan muncul pada filter aktif. Verifikasi keluaran perintah serta panduan cocok dengan data sebenarnya. Bukti antarmuka yang tidak berubah dipakai kembali; tidak perlu membangun ulang klien/SSR atau seluruh PDF bila sumbernya tidak berubah.
7. Jalankan pengujian terarah yang terdampak, pemeriksaan sintaks/gaya yang berlaku, tinjauan diff, pemeriksaan dokumen dan check-report. Hasil runtime dicatat sesuai yang benar-benar diuji; jangan mengklaim alur jaringan telah dijalankan.

## Risiko dan pemulihan <!-- Risks -->

Risiko utama adalah contoh mengotori laporan bisnis, menyentuh pelanggan lain saat pembangkitan tagihan, mengubah izin agar contoh berhasil, atau dianggap sebagai keberhasilan jaringan nyata. Pembatas operator khusus, lingkungan pelatihan, pemeriksaan data awal, konteks/Policy asli, transaksi tunggal, pembandingan akses dan larangan transport jaringan menjadi pengaman.

Pengisi data tidak dijalankan pada basis data aktif workspace sebelum target pelatihan tersedia dan lolos pemeriksaan; pengujian otomatis hanya pada basis data testing. Jika operator latihan belum disiapkan, berikan petunjuk penyiapannya tanpa membuat akun atau mengubah hak secara diam-diam. Tidak ada migrasi, dependensi baru, reset basis data, penghapusan data, penerapan server/VM, perubahan router, sumber NusaCore, atau perluasan fitur.

Pembatalan patch kode tidak menghapus riwayat keuangan yang sudah dibuat. Untuk mengulang demonstrasi dari awal, gunakan instalasi/basis data pelatihan terpisah yang baru, bukan menghapus transaksi dari aplikasi bisnis. Status penerimaan 25/25 VS dan pengecualian produksi terdahulu tetap berlaku.
