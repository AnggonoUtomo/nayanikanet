# PLAN — Siklus hidup layanan berlangganan

Status: DRAFT
Task-ID: TASK-NN-011
VS: VS-011
Base-Commit: 3c98ed3
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Tujuan dan cakupan <!-- Goal and Scope -->

Selesaikan CT-018, BR-035/036, WS-T06 sesuai VS-011: beberapa layanan per pelanggan/lokasi, paket, awal penagihan bulanan dan perpindahan status bisnis, tanpa operasi jaringan tersirat. Pengguna mengotorisasi perbaikan dokumentasi lalu pekerjaan tertunda; perbaikan TASK-NN-DOC-001 sudah ditutup. Hasil baru disimpan sebagai commit lokal tanpa push otomatis.

## Dependensi <!-- Dependencies -->

VS-010 selesai. Acuan PROJECT-BLUEPRINT bagian 10, DOM-003, CUSTOMER_CONTRACTS, ADR-008/010, spesifikasi VS-011 dan mockup pelanggan/langganan yang disetujui. Gunakan modul CustomerService, konteks operator, tabel, popup NusaCore, audit, panduan dan kontrak salinan harga yang sudah tersedia. Sumber nusacore asal tidak diedit.

## Perubahan terencana <!-- Planned Changes -->

1. Migrasi aditif skema 22: subscriptions dengan ULID, operator_id, customer_id, location_id, package_id, status, billing_start_at, salinan kode/nama/kecepatan/harga bulanan integer, revision, request_key dan alasan perubahan terakhir. Kunci asing gabungan memastikan lokasi milik pelanggan/operator yang tepat dan paket pada operator yang sama. Tambahkan kunci gabungan pada lokasi dan batas harga; larang penghapusan berantai. Cadangan privat dibuat sebelum migrasi aplikasi.
2. Action menciptakan PENDING memakai pelanggan aktif, lokasi belum terhapus dan paket aktif; menyalin harga sekali. Kunci permintaan unik per operator mencegah penciptaan ganda saat dicoba ulang dan menolak pemakaian ulang dengan masukan berbeda. Data lokasi/paket/awal penagihan dapat diperbaiki hanya selama PENDING dengan revision yang cocok. Jika paket tidak diganti, harga tersalin tetap; paket baru wajib aktif. Awal penagihan adalah hari pertama bulan yang dipilih; belum menerbitkan tagihan atau menghitung prorata.
3. Perpindahan valid: PENDING ke ACTIVE/TERMINATED; ACTIVE ke SUSPENDED/TERMINATED; SUSPENDED ke ACTIVE/TERMINATED; TERMINATED tidak dapat dibuka kembali. Alasan dan versi wajib. Aktivasi/pemulihan bisnis memerlukan pelanggan aktif; paket lama yang kemudian nonaktif tetap boleh dipertahankan. Pengulangan transisi dengan versi lama ditolak. Semua penulis mengunci operator/layanan dan memeriksa akses segar; audit wajib dalam transaksi. Pelanggan dengan layanan belum TERMINATED tidak dapat diarsipkan; riwayat layanan menghalangi hapus lokasi/pelanggan.
4. Owner/Admin membuat, memperbaiki dan mengubah status. Admin Jaringan hanya membaca identitas layanan/lokasi/paket/status tanpa harga atau telepon/catatan pelanggan. Kasir belum mendapat akses tahap ini. Izin baca nominal terpisah dan diterapkan pada Query serta UI. Pusat hanya membaca melalui dukungan sesuai peran target; penulisan ditolak. Tidak merender kontrol tanpa izin. Super System tetap satu peran dengan seluruh izin.
5. Halaman Langganan dengan tabel/pencarian/penyaring/paginasi/tampilan pribadi dan rincian. Pembuatan melalui rincian pelanggan: pelanggan terpilih, lokasi dan paket dipilih pada popup. Tombol tambah dari daftar langganan mengarahkan pemilihan pelanggan yang sudah memiliki pencarian server. Rincian menyediakan popup perbaikan awal serta konfirmasi status/alasan; menampilkan pemetaan belum tersedia dan keadaan jaringan belum diamati, tanpa status router palsu. Panel langganan pada pelanggan, panduan dan contoh dua operator tersedia. Impor CSV tetap khusus pelanggan; package_code harus kosong, pengaitan paket dilakukan eksplisit setelah lokasi dicatat.
6. Perbarui registri izin/navigasi/tabel, label audit, versi skema dan dokumen status/spesifikasi yang relevan. REPORT/check-report, manifest, pemindaian rahasia dan commit lokal. Tidak membuka VS-012 otomatis.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes gagal dahulu untuk penciptaan/multi-layanan/salinan harga, matriks perpindahan/versi/terminal, percobaan ulang, relasi asing termasuk batasan DB, paket nonaktif/lokasi terhapus/pelanggan arsip, audit gagal membatalkan transaksi, empat peran/dukungan serta penyamaran nominal pada payload dan tabel tersimpan. Sambungkan pemeriksa referensi VS-009/010 ke langganan nyata; sesuaikan tes tabel sementara yang sudah digantikan skema nyata. Jalankan kelompok server/komponen terkait, Pint, TypeScript/build klien/SSR. Browser Owner membuktikan pembuatan/perbaikan/aktivasi/tangguh/pulih/akhiri dan muat ulang, Admin Jaringan baca tanpa nominal/tombol tulis, serta 1440/320 piksel dan konsol. Tidak ada panggilan HTTP/perintah router/antrean jaringan dalam pengujian atau aplikasi tahap ini.

## Risiko <!-- Risks -->

Keadaan bisnis berbeda dari jaringan: SUSPENDED tidak berarti akun router sudah dinonaktifkan, ACTIVE tidak berarti pelanggan tersambung. Pemilihan/salinan harga harus berada di bawah kunci operator agar perubahan harga/paket tidak berlomba. Jangan menerima harga dari klien atau membocorkan nominal lewat opsi, data tabel, panduan, audit bebas teks atau halaman dukungan. Penagihan/pembayaran/pemetaan/router mengikuti tahap lain. Cadangan belum berarti pemulihan teruji; tanpa reset, dependensi baru atau penghapusan fisik data.
