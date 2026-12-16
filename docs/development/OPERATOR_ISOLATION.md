# Konvensi isolasi operator

Setiap jalur tenant memakai ResolveOperatorContext dan Policy sebelum membaca/mengubah data. OperatorSettingsQuery menyediakan daftar/pencarian ID dengan operator_id eksplisit; ID pengaturan milik tenant lain menghasilkan tidak ditemukan. Jangan memakai OperatorSetting::find pada jalur tenant.

RequireOperatorContext memeriksa kandidat sesi/rute dan kesesuaian ID rute/query/badan JSON. ID bukan bukti akses. Jalur tanpa sesi harus mempunyai kandidat rute dan tetap melewati pemeriksa akses server. API produk tetap sesuai daftar kontrak; rute probe hanya berada di pengujian.

Pekerjaan yang kelak memakai OperatorScopedJob menjalankan OperatorJobMiddleware sebelum handler. Middleware memuat ulang pelaku dan konteks, sehingga pencabutan akses/status terbaru berlaku. Peran lama dalam kiriman pekerjaan bukan sumber kewenangan. Konteks dibersihkan setelah sukses/gagal; Action domain tetap menjalankan Policy di dalam handler. Belum ada pekerjaan bisnis baru pada VS-005.

Pembacaan untuk ekspor memakai Query yang sama, bukan query bebas. Batasan PostgreSQL operator_settings adalah kunci asing operator/updated_by global dan unik (operator_id,key). Belum ada relasi dua tabel tenant yang memerlukan kunci asing gabungan tambahan. Tambahkan batasan gabungan pada VS yang benar-benar memperkenalkan relasi tersebut.

VS-005 menggunakan pengganti akses khusus pengujian untuk A/B; keanggotaan nyata dan uji alur akun menyusul VS-006–008 sesuai otorisasi pengguna. Tidak membuka sakelar demo atau akses tenant langsung bagi akun pusat.
