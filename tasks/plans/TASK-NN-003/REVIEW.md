# Paket tinjauan rancangan NusaNet — VS-003

Status: APPROVED
Persetujuan visual: APPROVED
Tanggal: 16 Desember 2026

## Hasil yang ditinjau

**[Buka mockup NusaNet](http://nayanikabillingnet.test/mockups/nusanet/)**. Tidak perlu login aplikasi. Ini rancangan yang dapat diklik dengan data contoh, bukan transaksi tersimpan. Muat ulang mengembalikan isian/transaksi awal; peran/tema/aksen pratinjau tetap tersimpan di browser.

Ada **29 ruang kerja: 18 operator dan 11 pusat**, dengan Owner, Admin, Kasir, Admin Jaringan, Super Admin dan Super System. [Peta lengkap beserta enam tangkapan layar](../../../docs/ui-ux/mockups/INDEX.md) menghubungkan setiap halaman dengan peran contohnya. Gunakan **29 ruang kerja** di bilah atas untuk berpindah: peta otomatis memilih peran yang bisa membuka halaman. Tautan langsung tetap mengikuti peran yang sedang dipilih.

Enam berkas hasil statis sama dengan commit mockup `bb8b733`. Identitas gabungannya `78f8574dd5610a86978a353571dda9b0fb3e2746a46504e0df1782f2b668798c`; rincian teknis ada pada [snapshot](DESIGN_SNAPSHOT.json). Persetujuan berlaku untuk versi ini, bukan untuk perubahan berikutnya yang belum ditinjau.

## Urutan peninjauan yang disarankan

| Bagian | Yang diperiksa |
|---|---|
| Dasbor dan pelanggan | Pilih Owner. Periksa ringkasan tindak lanjut, daftar/rincian pelanggan, lokasi, paket dan langganan; coba formulir tambah/ubah. |
| Penagihan dan kuitansi | Sebagai Owner/Kasir, buka tagihan Budi `INV/NN/202612/0001` Rp150.000. Rp200.000 ditolak; Rp50.000 menyisakan Rp100.000; pelunasan menghasilkan kuitansi. Admin tidak mendapat formulir penerimaan pembayaran. |
| Jaringan | Pilih Admin Jaringan. Periksa Local Connector sebagai jalur uji coba pertama, RouterOS 6/7, PPPoE, target MANAGED dan tindakan manual per pelanggan. Sesudah pembayaran, layanan tetap menunggu tindakan pemulihan manual. |
| Keadaan tidak pasti | Pada tugas jaringan, tinjau batas waktu setelah penulisan dan pembacaan ulang. Hasil UNKNOWN/PENDING_CONNECTION tidak boleh tampak sebagai berhasil; pembayaran yang sudah terkonfirmasi tetap lunas. |
| Pusat dan operator | Pilih Super Admin untuk pendaftaran operator/Owner, aktivasi, koneksi dan dukungan. Pilih Super System untuk kontrol akses/cadangan. Bedakan Pengaturan Global dari Pengaturan Operator; dua operator contoh dapat ditukar. |
| Tampilan dan bantuan | Periksa desktop/seluler, terang/gelap, 11 aksen, palet Ctrl/Cmd+K, panduan ?, penutupan Esc/fokus, serta contoh memuat/kosong/gagal/usang/akses ditolak. |

[Panduan penggunaan mockup](../../../mockups/nusanet/README.md) memberikan langkah alur dan batas simulasi lebih rinci.

## Keputusan pengguna

- [x] Susunan menu dan pembagian kewenangan enam peran sesuai pekerjaan harian, dengan penegasan hak Super System di bawah.
- [x] Ruang pusat, operator, pengaturan dan sesi dukungan mudah dibedakan.
- [x] Isi dasbor, kepadatan tabel, rincian dan tindakan utama diterima mengikuti mockup.
- [x] Alur pelanggan, paket/layanan, tagihan, pembayaran sebagian/pelunasan dan kuitansi diterima mengikuti mockup.
- [x] Penjelasan koneksi/status jaringan, larangan pemulihan otomatis dan konfirmasi tindakan manual diterima.
- [x] Keadaan memuat/kosong/gagal/usang/tertunda/ditolak diterima mengikuti mockup.
- [x] Tampilan desktop/seluler, tema, istilah, formulir, keyboard dan panduan diterima mengikuti mockup.

Pengguna menyatakan mengikuti VS-003 yang direncanakan sesuai mockup, kemudian menegaskan **satu peran Super System dengan seluruh izin sistem**. Akses sebagai Owner, Admin, Kasir atau Admin Jaringan melalui impersonasi terhadap akun pengguna operator; tidak menempelkan empat peran itu pada Super System. [APPROVAL](APPROVAL.md) menyimpan kutipan keputusan dan hash PLAN. [Catatan keputusan](DECISIONS.md) menjelaskan makna izin penuh dan batas contoh dukungan hanya baca; implementasi lengkap tetap VS-008. Penjelasan ini tidak mengubah enam berkas statis yang diterima.

## Bukti dan batas

[REPORT mockup](../TASK-NN-MOCKUP-001/REPORT.md) memuat bukti pengujian sebelumnya: 58 pemeriksaan halaman desktop/320 px, sepuluh tablet, 22 kombinasi tema, enam peran dan alur pembayaran/jaringan. Artefak yang ditinjau tetap sama sehingga pengujian tersebut digunakan kembali. Pembukaan lokal/peta pada sesi persiapan ini hanya memeriksa ketersediaan tinjauan; bukan menjalankan ulang seluruh penerimaan.

Fondasi aplikasi nyata VS-001/VS-002 sudah diterima dan di-push sampai `4dc8cca`. Persetujuan ini menetapkan arah tampilan/navigasi. Policy server, isolasi operator, penyimpanan transaksi, penagihan dan keselamatan router tetap harus diimplementasikan/diuji pada VS masing-masing. Tidak ada operasi router, DB, email atau kode domain pada paket peninjauan ini.
