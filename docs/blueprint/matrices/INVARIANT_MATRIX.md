# Matriks Aturan Wajib

| ID | Aturan Wajib |
|---|---|
| INV-001 | Data operator A tidak dapat dibaca/diubah oleh operator B. |
| INV-002 | Setiap permintaan/tugas tenant memiliki konteks operator tervalidasi. |
| INV-003 | Satu operator memiliki minimal satu Owner aktif sebelum berstatus ACTIVE. |
| INV-004 | Peran platform tidak dapat diberikan melalui keanggotaan tenant. |
| INV-005 | Pengaturan Global tidak menyimpan pengaturan operator atau data rahasia jaringan. |
| INV-006 | Kunci kewajiban tagihan hanya diterbitkan sekali. |
| INV-007 | Salinan tagihan yang telah terbit tidak ditimpa. |
| INV-008 | Pembayaran terkonfirmasi tidak dihapus dan tidak dibatalkan karena router gagal. |
| INV-009 | Pembayaran tidak melebihi sisa tagihan pada MVP. |
| INV-010 | Pembayaran tidak otomatis mengirim perintah penulisan ke jaringan. |
| INV-011 | Satu router aktif terikat pada satu operator dan satu profil koneksi. |
| INV-012 | Token pemasangan connector dihash, sekali pakai, dan memiliki masa berlaku. |
| INV-013 | Connector hanya mengambil tugas operator/profilnya sendiri. |
| INV-014 | Kredensial RouterOS mode connector tidak meninggalkan komputer tempat connector berjalan. |
| INV-015 | Sinyal berkala connector bukan bukti bahwa router terjangkau. |
| INV-016 | Dukungan RouterOS dicatat untuk versi/model/jalur koneksi yang tepat. |
| INV-017 | Penemuan data PPP hanya membaca dan tidak menampilkan kata sandi. |
| INV-018 | Hanya pemetaan MANAGED dengan target tepat yang boleh ditulis. |
| INV-019 | Identitas PPP adalah router_id + username, bukan .id RouterOS. |
| INV-020 | Penghentian/pemulihan layanan hanya per pelanggan pada MVP. |
| INV-021 | Batas waktu habis setelah penulisan tidak boleh diikuti pengulangan tanpa mengetahui hasil sebelumnya. |
| INV-022 | Pembacaan ulang hasil diperlukan sebelum tugas jaringan berstatus SUCCEEDED. |
| INV-023 | Tugas/keputusan terbaru menjadi acuan; tugas lama digantikan. |
| INV-024 | Router tidak terjangkau menghasilkan UNKNOWN/PENDING_CONNECTION. |
| INV-025 | Pemulihan penuh hanya oleh Super System dan menahan penulisan sampai validasi ulang. |
| INV-026 | Tenant mendapat ekspor domain miliknya, bukan cadangan penuh basis data. |
| INV-027 | Audit menyimpan pelaku asli/efektif dan konteks operator. |
| INV-028 | Data rahasia tidak masuk log, peristiwa, laporan, tangkapan layar, atau pengisi data. |
