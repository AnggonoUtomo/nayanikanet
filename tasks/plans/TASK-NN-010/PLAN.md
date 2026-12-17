# PLAN — Lokasi layanan dan paket internet

Status: DRAFT
Task-ID: TASK-NN-010
VS: VS-010
Base-Commit: c286702
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Tujuan dan cakupan <!-- Goal and Scope -->

Selesaikan CT-016/017, BR-031–034, WS-T03/05 dan VS-010: beberapa lokasi pemasangan per pelanggan serta katalog paket internet yang tersimpan dan dapat digunakan Owner/Admin. Instruksi pengguna "lanjutkan ke step berikutnya." mengotorisasi tahap berikut yang tercatat pada NEXT_TASK. Dua commit sebelumnya sudah di-push sampai c286702; hasil baru disimpan sebagai commit lokal.

## Dependensi <!-- Dependencies -->

VS-009 dan koreksi popup selesai. Acuan: PROJECT-BLUEPRINT bagian 10, DOM-003, ADR-004/008, CUSTOMER_CONTRACTS, model/batasan basis data serta mockup yang disetujui. Gunakan modul CustomerService, konteks operator, Policy, audit, tabel bersama, dialog NusaCore, Sonner dan panduan. Sumber nusacore asal tetap tidak diubah.

## Perubahan terencana <!-- Planned Changes -->

1. Migrasi aditif skema 21 untuk service_locations dan internet_packages: ULID, operator_id, versi dan waktu perubahan. Lokasi mempunyai customer_id, alamat, catatan dan penghapusan lunak. Kunci asing gabungan operator/pelanggan mencegah referensi lintas operator di basis data. Paket mempunyai kode unik per operator, nama, label kecepatan, harga bulanan bilangan bulat rupiah, deskripsi dan active. Tambahkan batasan harga 0–999999999999 rupiah; jangan membulatkan masukan pecahan. Buat cadangan privat sebelum migrasi aplikasi, tanpa reset.
2. Action/Query/Policy untuk baca/tambah/edit/hapus lunak lokasi dan baca/tambah/edit/status paket. Semua penulis mengunci operator, memeriksa akses segar, versi, validasi dan mencatat audit dalam transaksi. Lokasi melekat pada pelanggan operator yang sama, tidak dapat dipindahkan; pelanggan arsip tidak menerima lokasi baru/perubahan. Lokasi yang dipakai langganan tidak dapat dihapus. Paket tidak dihapus; kode tetap unik. Penonaktifan ditolak bila ada langganan selain TERMINATED; pemeriksa referensi dipersiapkan dan diuji dengan simulasi sampai VS-011 tersedia.
3. Kontrak salinan harga mengembalikan nilai paket saat dipilih, tanpa referensi objek yang dapat berubah. Mengubah paket tidak menulis data tagihan/langganan. Belum membuat langganan atau tagihan; bukti salinan bersifat kontrak teruji, bukan klaim tagihan nyata. CSV pelanggan tetap tidak membuat langganan dan package_code harus kosong sampai alur langganan tersedia; perjelas pesan/panduan ini.
4. Owner/Admin mengelola; Kasir/Admin Jaringan tidak memperoleh izin pengelolaan. Pusat hanya melalui dukungan dengan baca sesuai target, tanpa penulisan lokasi/paket. Registri izin, sidebar/palet/tabel mengikuti izin efektif; tindakan tanpa izin tidak dirender. Super System tetap satu peran dengan seluruh izin yang terdaftar.
5. Panel lokasi pada rincian pelanggan, popup tambah/edit dan konfirmasi hapus. Halaman paket dengan tabel server/pencarian/penyaring/paginasi, popup tambah/edit, aktif/nonaktif serta informasi pemakaian. Pengisi contoh idempoten untuk dua operator contoh, panduan pengguna dan mengambang, laporan/status/serah terima/manifest, pemeriksaan rahasia dan commit lokal. Tidak membuka VS-011 atau push otomatis.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes gagal dahulu untuk beberapa lokasi, referensi lintas operator termasuk batasan DB, versi, validasi, arsip/hapus lokasi, kode unik dan harga integer termasuk pecahan/negatif/batas, salinan harga serta penonaktifan saat digunakan. Uji empat peran, dukungan baca saja, akses dicabut, audit gagal membatalkan perubahan, tabel/tampilan terikat operator. Jalankan hanya kelompok server/integrasi/komponen terdampak, Pint, TypeScript dan build klien/SSR. Browser nyata membuktikan simpan/muat ulang lokasi dan paket, popup serta 1440/320 piksel, navigasi peran dan konsol. Bukti VS-009 yang tidak terdampak digunakan kembali.

## Risiko <!-- Risks -->

Jangan memasukkan alamat, catatan, deskripsi bebas atau kredensial ke audit/bukti; audit menyimpan identitas teknis, status dan nama kolom berubah. Cadangan belum berarti pemulihan teruji. Kunci operator harus digunakan kembali oleh penulis langganan VS-011 agar pemeriksaan referensi tetap konsisten. Kueri pelanggan mengabaikan lokasi terhapus saat tampil, tetapi riwayat lokasi tetap menghalangi hapus pelanggan. Tidak ada penulisan router, dependensi baru, penghapusan fisik data atau perubahan cakupan produk.
