# REPORT — Pelanggan dan impor CSV

Status: PASS
Task-ID: TASK-NN-009
VS: VS-009
Date: 2026-12-17
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Hasil <!-- Result -->

VS-009 dapat digunakan oleh Owner/Admin: daftar pelanggan dengan tabel/pencarian/penyaring/paginasi bersama, formulir tambah/ubah, rincian, arsip dan hapus lunak dengan konfirmasi. Nomor dinormalisasi menjadi huruf besar dan unik per operator, termasuk pelanggan terhapus. Versi perubahan menolak formulir lama. Policy/Gate dan Action (pemeriksa kewenangan serta aturan perubahan) memeriksa konteks/keanggotaan segar, status operator dan modul. Kueri, ID rute, masukan serta tampilan tersimpan dibatasi operator. Kasir/Admin Jaringan tidak mendapat akses pengelolaan; dukungan hanya membaca pelanggan. Menu, tombol dan pintasan yang tidak diizinkan disembunyikan.

Impor mempunyai format resmi, validasi judul/UTF-8/batas 1 MiB/1.000 baris, pratinjau tanpa penulisan, konfirmasi terenkripsi terikat aktor/operator/isi/masa berlaku, validasi ulang dan hasil per baris. Token hanya berada di memori halaman, bukan riwayat Inertia atau penyimpanan browser. Permintaan JSON memakai perlindungan CSRF (pencegahan permintaan palsu dari situs lain) dan hasil tidak boleh disimpan pada cache. Berkas mentah tidak disimpan aplikasi. Paket terisi ditolak secara jelas; tahap ini hanya membuat pelanggan.

Seluruh penulis pelanggan/impor mengunci baris operator dalam transaksi; basis data juga mempunyai batasan unik. Percobaan ulang dan proses bersamaan memakai satu hasil impor. Mengunggah ulang berkas yang sudah diproses langsung memperlihatkan hasil sebelumnya, termasuk setelah halaman dimuat ulang. Audit wajib tersimpan bersama perubahan; catatan bebas, telepon, berkas mentah dan token tidak masuk audit pelanggan. Empat pelanggan contoh pada dua operator diisi melalui Action yang sama; pengisi contoh tidak mengubah akun atau menimpa pelanggan.

Migrasi aditif menambah customers/customer_imports setelah cadangan dibuat. Skema aktual/metadata 20, modul 13, izin 45. Super System tetap satu peran dengan seluruh 45 izin. Akun tetap delapan, peran global dua. Tidak ada tabel paket/lokasi/langganan atau operasi jaringan baru.

## Pengujian <!-- Testing -->

Tes awal gagal sebelum implementasi. Kelompok tambah/baca/ubah/hapus (CRUD) dan impor setelah perbaikan: 10 tes/57 pemeriksaan lulus. Konkurensi dua proses nyata serta dukungan: 10 tes/174 pemeriksaan lulus. Dua proses memakai operator/kunci yang sama dan menghasilkan satu pelanggan, satu catatan impor, serta hasil identik; data uji proses dibersihkan hanya pada basis data pengujian yang namanya diperiksa terlebih dahulu.

Transport unggah JSON dan pembatalan transaksi karena audit diuji. Satu harapan awal pada Cache-Control terlalu ketat; middleware memberi perlindungan tambahan yang lebih kuat. Harapan diperbaiki untuk memastikan no-store tanpa melemahkan aplikasi. Regresi batas Unicode mereproduksi token yang membesar melampaui batas masukan. Serialisasi mempertahankan UTF-8 dan batas token mengakomodasi pembungkus enkripsi; pratinjau 800 baris mendekati batas berkas kini valid. Kelompok impor/konkurensi terdampak diulang: 8 tes/40 pemeriksaan lulus. Setelah temuan hasil unggah ulang, hanya tes terkait diulang: 1 tes/12 pemeriksaan lulus.

Integrasi registri modul, kewenangan UI dan peran sistem: 29 tes/467 pemeriksaan lulus. Harapan jumlah modul diperbarui 12 menjadi 13; aturan keamanan tetap. Komponen pelanggan/panduan: 10 tes lulus. Pint, TypeScript dan build klien/SSR (aset browser dan render server) akhir lulus. Build diulang hanya setelah perubahan tampilan seluler dan hasil unggah ulang. Angka kelompok saling tumpang tindih, bukan jumlah unik atau klaim seluruh suite.

Kasus meliputi CRUD, duplikat, versi lama, empat peran, pembacaan dukungan dan penolakan tulis, operator asing pada rute/masukan/tampilan, keanggotaan dicabut, validasi telepon/karakter NUL, judul/ukuran/UTF-8/baris/paket/duplikasi CSV, sebagian gagal, token rusak/kedaluwarsa/aktor atau operator berbeda, perubahan data setelah pratinjau, audit gagal dan percobaan ulang. Penghalang arsip layanan aktif diuji dengan simulasi pemeriksa referensi; layanan nyata baru tersedia pada VS-011. Tidak mengklaim uji layanan aktif nyata pada tahap ini.

Browser nyata Owner: tambah pelanggan uji, ubah nama/telepon, muat ulang, arsip dan hapus lunak; semua sesuai data tersimpan/audit. Pratinjau dua baris tidak menambah pelanggan/impor; simpan membuat satu pelanggan dan melaporkan satu telepon salah. Periksa ulang serta unggah ulang setelah muat ulang tetap satu pelanggan/satu catatan impor. Kasir tidak melihat menu/tautan pelanggan. Desktop 1440 dan seluler 320 diperiksa; pelebaran judul kolom CSV ditemukan dan diperbaiki, ukuran dokumen akhir tepat 320. Konsol akhir bersih. Unggah alat MCP menolak jalur workspace; pemilih Windows pada anak proses Chrome khusus pengujian digunakan setelah identitas/fokus proses diverifikasi. Chrome pengguna tidak disentuh. Dialog perlindungan draf saat perubahan emulasi ditutup dengan Batal dan draf berhasil disimpan.

## Penerimaan <!-- Acceptance -->

- [x] Pelanggan tersimpan dan tampil kembali setelah halaman dimuat ulang.
- [x] Isolasi tenant serta batas peran/sesi dukungan berlaku di UI dan server.
- [x] Pratinjau tidak menulis; baris salah dilaporkan; ulang/bersamaan tidak menggandakan pelanggan.
- [x] Tidak membuat paket, langganan atau pemetaan jaringan.
- [x] Audit, pengisi contoh, panduan, pengujian terarah dan pemeriksaan tampilan tersedia.
- [x] Skema 20 dan empat pemeriksaan kompatibilitas aktual lulus; Super System satu peran/45 izin.

Penutupan lokal: lima pelanggan terlihat, enam dipertahankan termasuk satu pelanggan uji yang dihapus lunak; satu hasil impor. Dua pelanggan operator pembanding tetap sama. Empat kejadian audit pelanggan uji dan satu audit impor terbukti, tanpa penggandaan saat diulang. Sesi dukungan aktif nol. Cadangan tersedia tetapi belum diuji pemulihannya. Paket/lokasi/langganan/penagihan/jaringan tetap tahap berikutnya; pengujian ini bukan penerimaan produksi.

## Bukti <!-- Evidence -->

[CRUD/impor](evidence/domain-final.txt), [konkurensi/dukungan](evidence/concurrency-support.txt), [impor/konkurensi akhir](evidence/import-final.txt), [unggah ulang akhir](evidence/reupload-final.txt), [regresi UTF-8](evidence/utf8-red.txt), [transport](evidence/import-transport-final.txt), [integrasi](evidence/integration.txt), [komponen](evidence/components.txt), [TypeScript akhir](evidence/typescript-reupload.txt), [build akhir](evidence/build-reupload.txt), [Pint](evidence/pint-last.txt), [migrasi/cadangan](evidence/application-migration.json), [aplikasi/audit aktual](evidence/runtime.json), [browser](evidence/browser.json), [gambar desktop](evidence/customers-desktop.png), [gambar seluler](evidence/import-320.png), [dokumen](evidence/document-checks.txt), [rahasia](evidence/secret-scan.json), [panduan](../../../docs/user-guides/CUSTOMERS.md).

## Serah terima <!-- Handoff -->

Push pekerjaan sebelumnya sampai fe32c29 sudah berhasil dan lokal/remote terverifikasi sama sebelum implementasi. Hasil VS-009 menjadi commit lokal setelah pemeriksaan laporan/manifest/rahasia; belum di-push. Sumber nusacore tidak diedit dan Git sumber tetap bersih. Tidak ada reset, penghapusan fisik data aplikasi, dependensi baru atau router. SSR lokal memakai build terakhir, PID/log tetap privat through-vs008; kredensial operator tidak berubah. Langkah berikutnya VS-010, menunggu instruksi baru.
