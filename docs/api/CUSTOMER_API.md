# REST API Android pelanggan

API versi pertama tersedia pada **`https://nayanikabillingnet.test/api/customer/v1`** untuk lingkungan lokal. Untuk penerapan lain, gunakan alamat HTTPS aplikasi yang dapat dijangkau perangkat. Kontrak yang dapat diimpor ke alat pengembang tersedia pada [customer-openapi.json](customer-openapi.json).

API ini untuk pelanggan akhir yang melihat datanya sendiri. Akun staf, sesi browser staf, token API staf, dan kredensial connector tidak dapat menggantikan token pelanggan. Aplikasi Android belum termasuk hasil pekerjaan ini.

## Menyiapkan akun

Owner/Admin membuka rincian pelanggan, memilih **Aktifkan akses Android**, lalu menetapkan kata sandi khusus aplikasi. Login menggunakan **kode operator + nomor pelanggan + kata sandi**, bukan kata sandi PPPoE. Akun pelanggan tidak diberi peran staf. Lihat [panduan operator](../user-guides/CUSTOMER_ANDROID_ACCESS.md).

Kode operator dan nomor pelanggan dinormalkan menjadi huruf besar. Nama perangkat hanya penanda agar perangkat mudah dikenali; bukan bukti autentikasi. Pelanggan, akses akun, dan operator harus aktif.

## Login dan token

Kirim `Content-Type: application/json` dan `Accept: application/json`.

```http
POST /api/customer/v1/auth/login
Content-Type: application/json

{
  "operator_code": "DEMO-NUSANET",
  "customer_number": "CONTOH-001",
  "password": "<KATA_SANDI_PRIVAT>",
  "device_name": "Android pelanggan"
}
```

Respons berhasil HTTP 200 berisi `data.token`, `data.token_type` bernilai `Bearer`, dan `data.expires_at`. Token hanya ditampilkan saat diterbitkan dan berlaku maksimal 24 jam. Tidak ada endpoint penyegaran token; lakukan login kembali setelah kedaluwarsa. Jangan mencatat isi respons login ke log, analitik, tangkapan layar, atau repositori.

Permintaan berikutnya memakai header `Authorization: Bearer <TOKEN_PRIVAT>`. Kemampuan token adalah `customer:self:read`; cakupannya pembacaan bisnis sendiri serta pengelolaan autentikasi diri yang disebut di bawah. Token tidak dapat menerbitkan token staf, mengubah transaksi, atau mengoperasikan router.

Contoh curl pada Windows menyimpan masukan/keluaran autentikasi di direktori privat. Isi berkas masukan sendiri; jangan gunakan placeholder sebagai kata sandi nyata.

```powershell
curl.exe --cacert "C:/laragon/etc/ssl/laragon.crt" --header "Content-Type: application/json" --header "Accept: application/json" --data-binary "@storage/app/private/android-login.json" --output "storage/app/private/android-token.json" "https://nayanikabillingnet.test/api/customer/v1/auth/login"
curl.exe --cacert "C:/laragon/etc/ssl/laragon.crt" --header "@storage/app/private/android-headers.txt" "https://nayanikabillingnet.test/api/customer/v1/me"
```

Berkas `android-login.json` mengikuti struktur login di atas. Berkas privat `android-headers.txt` memuat header Authorization dan Accept. Jangan memasukkan nilai token/kata sandi langsung pada argumen perintah atau menyimpan berkas tersebut ke Git. CA Laragon hanya untuk contoh lingkungan lokal ini; penerapan memakai sertifikat tepercaya sesuai alamatnya, tanpa melewati verifikasi TLS.

## Endpoint

Semua jalur berikut relatif terhadap `/api/customer/v1`.

| Metode | Jalur | Hasil |
|---|---|---|
| POST | `/auth/login` | Token perangkat, HTTP 200 |
| POST | `/auth/logout` | Cabut token perangkat saat ini, HTTP 204; kirim objek JSON kosong |
| PUT | `/auth/password` | Ganti kata sandi dan cabut semua token, HTTP 204 |
| GET | `/me` | `data.operator` dan `data.customer` milik sendiri |
| GET | `/subscriptions` | Daftar langganan sendiri |
| GET | `/subscriptions/{subscription}` | Rincian langganan sendiri |
| GET | `/invoices` | Daftar tagihan sendiri yang sudah diterbitkan |
| GET | `/invoices/{invoice}` | Rincian tagihan dan itemnya |
| GET | `/payments` | Daftar pembayaran terkonfirmasi sendiri |
| GET | `/payments/{payment}` | Rincian pembayaran terkonfirmasi sendiri |

Untuk mengganti kata sandi, kirim `current_password`, `password`, dan `password_confirmation`. Kata sandi baru minimal 12 karakter dengan huruf besar, huruf kecil, dan angka; maksimal 128 karakter. Setelah berhasil, hapus token pada aplikasi dan kembali ke layar login. Reset oleh operator atau penonaktifan akses juga mencabut seluruh token perangkat.

## Bentuk data dan daftar

Respons tunggal memakai `data`. Respons daftar memakai `data`, `meta`, dan `links`. `meta` berisi `current_page`, `per_page`, `total`, dan `last_page`; `links` berisi `first`, `last`, `prev`, dan `next`. Daftar kosong adalah hasil sah, bukan kegagalan.

Daftar menerima `page` mulai 1 dan `per_page` baku 20/maksimal 100. Langganan dapat disaring dengan status PENDING/ACTIVE/SUSPENDED/TERMINATED. Tagihan dapat disaring dengan status UNPAID/PARTIAL/PAID dan `period=YYYY-MM`. Tautan halaman mempertahankan penyaring dan jumlah baris. Urutan stabil memakai ID sebagai pembeda. Penyaring lain ditolak HTTP 422.

Semua ID berbentuk ULID dan diperlakukan sebagai teks. Jangan mengirim operator_id/customer_id/role untuk memilih cakupan. Server mengambil cakupan dari akun/token, termasuk ketika membaca rincian melalui ID. ID pelanggan lain, meskipun masih pada operator sama, menghasilkan HTTP 404.

Uang selalu **integer rupiah**, tanpa desimal. Tanggal memakai `YYYY-MM-DD`; periode memakai `YYYY-MM`; waktu lengkap memakai ISO 8601 beserta zona. Tagihan memakai nilai yang tersimpan saat diterbitkan, bukan harga paket terkini. `paid` hanya menjumlahkan pembayaran CONFIRMED; `outstanding` adalah sisanya. Tagihan DRAFT/VOID dan pembayaran VOIDED tidak ditampilkan. Ketidaksesuaian saldo menghasilkan HTTP 409 untuk diperiksa operator.

Status langganan adalah status administratif yang tersimpan. API tidak mengklaim pelanggan sedang tersambung atau terputus pada router. Catatan internal, sandi, nama akun PPPoE, IP/topologi, bukti transfer privat, isi audit, dan identitas staf tidak menjadi bagian respons.

## Kesalahan dan batas

Kesalahan berbentuk `message` dalam bahasa Indonesia dan `code` yang stabil; kegagalan validasi menambahkan `errors` per kolom. Jangan membuat keputusan aplikasi berdasarkan teks message.

| HTTP | Tindakan aplikasi |
|---|---|
| 401 | Login gagal atau token tidak sah/kedaluwarsa/dicabut; hapus token lama dan minta login kembali |
| 403 | Akun, pelanggan, operator, modul, atau kemampuan tidak mengizinkan akses; jangan mengulang otomatis |
| 404 | Data tidak ditemukan dalam cakupan akun sendiri |
| 409 | Saldo tagihan memerlukan pemeriksaan operator |
| 413 / 415 | Isi melebihi 16.384 bita atau operasi autentikasi tidak memakai JSON |
| 422 | Perbaiki isian/penyaring; jangan mengulang masukan yang sama |
| 429 | Tunggu sesuai header Retry-After sebelum mencoba kembali |
| 500 | Tampilkan pesan umum; jangan menampilkan rincian internal |

Login dibatasi lima permintaan per menit per gabungan identitas/IP, serta 60 per menit per IP. API terautentikasi dibatasi 60 permintaan per menit per akun. Respons memakai `Cache-Control: private, no-store`.

## Integrasi Android

Gunakan HTTPS dengan sertifikat/nama host yang benar. Domain `.test` lokal komputer belum tentu dapat dijangkau atau dikenali dari emulator/telepon; siapkan alamat/DNS dan kepercayaan sertifikat pada lingkungan pengembangan perangkat. Jangan menanam token, kata sandi, atau kunci pada APK.

Simpan token pada penyimpanan privat aplikasi yang dilindungi sistem operasi; bila mengenkripsi token, lindungi kunci enkripsinya dengan fasilitas Android Keystore. Keystore menyimpan kunci, bukan token sebagai teks. Acuan: [Android Keystore](https://developer.android.com/privacy-and-security/keystore) dan [autentikasi aplikasi seluler Sanctum](https://laravel.com/php/docs/13.x/sanctum).

Sertakan pengujian perangkat Android, jaringan nyata, serta konfigurasi penerapan sebelum rilis aplikasi. Bukti HTTPS lokal server bukan pengujian Android asli atau penerimaan produksi.
