# Aturan Penagihan MVP

- Siklus bulanan tetap per operator.
- Pengaturan operator: tanggal penerbitan tagihan, jatuh tempo, masa tenggang, awalan nomor tagihan/kuitansi, dan bagian bawah dokumen.
- Uang berupa bilangan bulat rupiah (IDR); tidak memakai float.
- Status tagihan: DRAFT, UNPAID, PARTIAL, PAID, VOID; OVERDUE merupakan atribut turunan.
- Kunci kewajiban unik berdasarkan operator, langganan, dan periode.
- Tagihan terbit menyimpan salinan tetap harga, periode, dan rincian; dilarang mengubahnya diam-diam.
- Metode pembayaran: tunai, transfer manual, dan metode manual terbatas yang dikonfigurasi.
- Satu pembayaran untuk satu tagihan; beberapa pembayaran sebagian diperbolehkan; nominal tidak boleh melebihi sisa tagihan.
- Tidak mencakup saldo kredit pelanggan, alokasi banyak tagihan, panggilan balik gerbang pembayaran, rekonsiliasi bank, buku besar, mesin pajak, penagihan tanggal mulai berlangganan, prabayar, atau prorata otomatis.
- Pembayaran terkonfirmasi terpisah dari pemulihan jaringan; UI boleh menampilkan kelayakan, sedangkan aktor menjalankan pemulihan manual.
