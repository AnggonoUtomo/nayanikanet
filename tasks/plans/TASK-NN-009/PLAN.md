# PLAN — Pelanggan dan impor CSV

Status: DRAFT
Task-ID: TASK-NN-009
VS: VS-009
Base-Commit: fe32c29
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Tujuan dan cakupan <!-- Goal and Scope -->

Selesaikan CT-014/015, BR-027–030 dan WS-T02/03/04 sesuai VS-009: data pelanggan tenant yang dapat digunakan, tabel server, formulir/rincian, arsip/hapus dan impor CSV (berkas teks bertabel) dengan pratinjau serta hasil per baris. Pengguna mengotorisasi push hasil sebelumnya lalu pengerjaan langkah berikutnya. Push hasil sebelumnya sudah terverifikasi pada fe32c29; perubahan VS-009 disimpan sebagai commit lokal setelah selesai.

## Dependensi <!-- Dependencies -->

VS-005/007/008 dan perbaikan visibilitas selesai. Gunakan konteks/keanggotaan aktual, komponen tabel/formulir, NusaPermissionGuard, panduan, audit dan aturan dukungan. Acuan DOM-003, ADR-004, CUSTOMER_CONTRACTS, model data, mockup yang telah disetujui. Sumber nusacore tidak diubah. Paket/lokasi/langganan tetap VS-010/011; tidak membuat tabel atau akun jaringan tersebut pada tahap ini.

## Perubahan terencana <!-- Planned Changes -->

1. Modul CustomerService, migrasi aditif skema 20: customers dengan ULID, operator_id, nomor unik per operator, nama, telepon, catatan, ACTIVE/ARCHIVED, revision dan penghapusan lunak; customer_imports menyimpan kunci impor unik per operator dan hasil ringkas. Nomor terhapus tetap dicadangkan. Cadangan basis data tujuan dibuat sebelum migrasi; tanpa reset atau penghapusan fisik.
2. Policy/Action/Query memeriksa konteks dan keanggotaan segar serta modul aktif. Owner/Admin mengelola pelanggan; Kasir/Admin Jaringan belum memperoleh akses pengelolaan. Akun pusat hanya melalui dukungan: baca sesuai target; semua perubahan pelanggan/impor dilarang selama dukungan. UI menyembunyikan tindakan di luar izin. Kueri/rute/penyimpanan tampilan dibatasi operator. Perubahan mengunci operator dan pelanggan, memeriksa revision serta audit dalam transaksi. Arsip menolak langganan aktif; hapus menolak referensi layanan bila sudah tersedia pada tahap selanjutnya.
3. Format CSV resmi number,name,phone,notes,status,package_code; maksimal 1 MiB/1.000 baris, UTF-8, nomor/telepon/status/duplikasi divalidasi per baris. Pratinjau tidak menulis basis data atau menyimpan berkas. Token terenkripsi terikat aktor/operator, isi, kunci impor dan masa berlaku 15 menit. Simpan memvalidasi ulang akses/data di bawah kunci operator. Baris sah dibuat; baris tidak sah dilaporkan. Kunci unik dan transaksi mencegah duplikasi ketika dicoba ulang/bersamaan; hasil tersimpan dipakai ulang. Paket belum tersedia: package_code harus kosong dan nilai terisi ditolak terang-terangan, tanpa pembuatan paket/langganan/pemetaan.
4. UI daftar/pencarian/penyaring/paginasi, rincian pelanggan dengan informasi tahap yang sudah tersedia, formulir NusaCore, konfirmasi arsip/hapus, unduh contoh, unggah/pratinjau/konfirmasi impor/hasil. Gunakan Sonner dan panduan. Pengisi contoh hanya pada operator contoh yang sudah ada, tanpa mengubah akun. Tambahkan label izin/audit dan jembatan registri tabel secukupnya.
5. REPORT/status/serah terima/manifest, pemeriksaan rahasia dan commit lokal. Tidak membuka VS-010 atau push hasil baru otomatis.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes gagal dahulu untuk CRUD/duplikat/versi/arsip/hapus, empat peran/dukungan, lintas operator pada ID/body/tampilan, audit gagal membatalkan transaksi. CSV: format/ukuran/baris/UTF-8/duplikat/paket, pratinjau tanpa penulisan, sebagian gagal, token rusak/kedaluwarsa/aktor atau operator lain, akses dicabut, data berubah setelah pratinjau dan percobaan ulang. Basis data mempunyai batasan unik; semua penulis memakai kunci operator yang sama. Jalankan pengujian terarah, Pint, TypeScript, build klien/SSR serta browser Owner/Admin untuk perubahan tersimpan dan impor, batas peran, 1440/320 serta konsol. Jangan mengulang seluruh bukti fondasi yang tidak terdampak.

## Risiko <!-- Risks -->

Jangan menyimpan CSV mentah/token/kredensial/catatan bebas dalam audit atau bukti. Jangan mempercayai operator/peran dari masukan atau hasil pratinjau klien. Hasil impor dicatat ringkas dan terikat operator. Penghapusan lunak mempertahankan riwayat; referensi layanan diperiksa sebelum arsip/hapus. Cadangan bukan klaim pemulihan sudah diuji. Tidak ada dependensi baru, penulisan router atau data sumber NusaCore.
