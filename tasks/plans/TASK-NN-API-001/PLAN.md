# PLAN — REST API Android untuk pelanggan

Status: DRAFT
Task-ID: TASK-NN-API-001
VS: VS-025
Base-Commit: 0301eddb8a081e066d69a7c2bbced288a50bfab5
Label: NUSANET-DOMAIN; NUSACORE-DELTA

## Tujuan dan cakupan <!-- Goal and Scope -->

Sediakan API yang dapat dikonsumsi Android App oleh pelanggan akhir untuk melihat profil, langganan, tagihan, dan pembayaran miliknya sendiri. Pengguna telah mengonfirmasi pelakunya. API menggunakan HTTPS/JSON dan token Bearer, yaitu token pada header Authorization. Android App tidak dibuat pada tugas ini.

Usulan VS-025 adalah tambahan melalui [permintaan perubahan](CHANGE_REQUEST.md), bukan pengganti VS-019 atau VS-020. Pengujian router ditunda pengguna; status bukti tetap NOT_VERIFIED. Implementasi menunggu persetujuan rancangan ini. Acuan: DOM-003/004, ADR-004/005, CT-014–023, PROJECT-BLUEPRINT bagian 6–11/20.1, dan matriks akses API. Kontrak baru serta pengecualian cakupan akan dicatat sebelum kode ditulis.

## Dependensi dan kondisi repositori <!-- Dependencies -->

Cabang main, basis 0301edd, origin privat AnggonoUtomo/nayanikanet; workspace bersih sebelum penyiapan dokumen ini. Perubahan rencana/status pada sesi ini milik agen. NusaCore sumber tidak diubah.

CustomerService dan Billing menyediakan data persisten dan aturan domain. Laravel Sanctum sudah terpasang; tidak menambah dependensi. Customer saat ini belum memiliki akun login. Middleware, Policy, dan kemampuan token staf tidak boleh dianggap cukup untuk pelanggan. API baru tidak bergantung pada connector, pemetaan PPP, atau lab router.

## Rencana perubahan <!-- Planned Changes -->

### 1. Catat perluasan produk dan identitas

Setelah disetujui, perbarui acuan utama beserta salinannya, AGENTS, batas identitas/kontrak, matriks API, dan katalog dengan VS-025. Pemeriksa struktur harus menerima tambahan yang disebut eksplisit tanpa mengabaikan 24 VS atau 22 ADR lama. Satu akun pelanggan tidak memperoleh role staf ataupun operator_memberships. Super System tetap satu peran dengan semua izin sistem; peran tenant lama tetap empat.

### 2. Akun pelanggan dan pengelolaan akses yang dapat digunakan

Tambahkan modul CustomerAccess untuk autentikasi/otorisasi pelanggan dan adapter API. Data pelanggan/layanan tetap milik CustomerService; keuangan tetap Billing.

Migrasi aditif `customer_accounts` memakai ULID, `operator_id`, `customer_id`, hash kata sandi, status aktif, revisi, dan waktu perubahan kata sandi. Gunakan kunci unik satu akun per pelanggan dan kunci asing pasangan operator/pelanggan. Jangan mengubah nomor pelanggan menjadi identitas global. Simpan kata sandi hanya melalui fasilitas hash standar Laravel. Tidak menyimpan kata sandi mentah atau sandi awal dalam berkas contoh.

Owner/Admin dengan izin pengelolaan akses pelanggan dapat mengaktifkan, mengganti kata sandi, dan menonaktifkan akses melalui popup pada halaman rincian pelanggan. Daftar izin baru disinkronkan ke Super System. Kasir/Admin Jaringan tidak memperoleh kontrol; dukungan hanya membaca. Kontrol tanpa izin tidak dirender. Formulir kata sandi kosong saat dibuka; nilai tidak dipantulkan lewat props, old input, audit, atau log. Owner/Admin menyerahkan kredensial lewat saluran yang disepakati di luar aplikasi; tidak ada pengiriman email/SMS otomatis.

Contoh akun dibuat nonaktif tanpa kata sandi umum; akun uji aktif hanya pada database testing atau penerimaan lokal privat yang jelas diotorisasi. Pengulangan pengisi contoh tidak mengganti kata sandi atau mengaktifkan akun lama.

### 3. Login dan batas token

Usulan login: `operator_code`, `customer_number`, `password`, dan `device_name`. Kombinasi kode operator/nomor pelanggan mencegah nomor yang sama pada operator berbeda tertukar. Tidak menggunakan kata sandi PPPoE. Akun harus aktif, pelanggan belum diarsipkan/dihapus, dan operator ACTIVE.

Gunakan provider/guard khusus pelanggan dengan Sanctum terpasang, token maksimal 24 jam, kemampuan eksplisit `customer:self:read`, tanpa wildcard atau kemampuan menerbitkan token staf. Login mengeluarkan token sekali dalam JSON, selalu no-store. Token pelanggan harus ditolak pada API staf/connector dan sebaliknya, dengan 401/403 yang aman, bukan kesalahan 500 akibat jenis model berbeda. Sesi browser staf tidak dapat menggantikan token pelanggan.

Logout mencabut token perangkat saat ini. Perubahan kata sandi oleh pelanggan memerlukan sandi lama dan konfirmasi baru; seluruh token akun dicabut setelah perubahan sehingga login ulang diperlukan. Reset oleh Owner/Admin atau penonaktifan akses juga mencabut seluruh token akun. Periksa ulang status akun/pelanggan/operator setiap permintaan; token lama tidak mempertahankan akses sesudah status berubah.

Batasi login lima percobaan per menit per gabungan identitas/IP dan 60 per menit per IP; kunci pembatas tidak menyimpan identitas mentah. Pesan gagal login seragam. Batasi API terautentikasi 60 permintaan per menit per akun. Gunakan HTTPS tanpa perubahan CORS umum; aplikasi Android tidak memerlukan pembukaan CORS ke semua asal.

### 4. Kontrak API versi pertama

Prefix usulan: `/api/customer/v1`. Tabel ini adalah kontrak rencana, belum rute yang tersedia.

| Metode | Jalur | Fungsi |
|---|---|---|
| POST | `/auth/login` | Masuk dan terbitkan token perangkat |
| POST | `/auth/logout` | Cabut token perangkat saat ini |
| PUT | `/auth/password` | Ganti kata sandi sendiri lalu cabut semua token |
| GET | `/me` | Identitas operator dan profil pelanggan sendiri |
| GET | `/subscriptions` | Daftar langganan sendiri |
| GET | `/subscriptions/{subscription}` | Rincian langganan sendiri |
| GET | `/invoices` | Tagihan sendiri yang sudah diterbitkan |
| GET | `/invoices/{invoice}` | Rincian tagihan sendiri dan sisa pembayaran |
| GET | `/payments` | Riwayat pembayaran terkonfirmasi sendiri |
| GET | `/payments/{payment}` | Rincian pembayaran terkonfirmasi sendiri |

Jangan menerima customer_id/operator_id/role dari kiriman sebagai sumber kewenangan. Konteks berasal dari akun/token; Query tetap membatasi operator dan pelanggan pada semua join. ID pihak lain menghasilkan 404 tanpa membocorkan keberadaannya. Abaikan asumsi bahwa ULID sulit ditebak sudah cukup melindungi data.

Daftar memakai page/per_page, baku 20/maksimal 100, urutan stabil dengan ID sebagai pembeda. Penyaring status/periode sesuai resource divalidasi. Respons sukses memakai `data`; daftar menambahkan `meta` dan `links`. Kesalahan mengikuti fondasi: `message`, `code`, serta `errors` bila validasi gagal. Gunakan 401/403/404/409/422/429 dengan pesan Indonesia, waktu ISO 8601 beserta zona, periode tagihan YYYY-MM, uang integer rupiah, dan `Cache-Control: private, no-store`.

### 5. Batas pembacaan dan data pribadi

Gunakan Query publik milik domain, bukan mengekspor Resource Web staf. Daftar kolom API eksplisit; jangan mengirim catatan internal pelanggan/lokasi, rincian audit/pelaku staf, bukti transfer privat, IP/topologi/router, kredensial PPPoE, atau atribut model mentah.

Langganan menyampaikan status administratif dan rincian paket yang relevan, tanpa mengklaim koneksi router saat ini. Tagihan DRAFT/VOID tidak ditampilkan; pembayaran hanya CONFIRMED. Total/sisa mengikuti aturan domain yang sama dengan Web, termasuk pembayaran sebagian dan pembatalan pembayaran. Tidak menghitung uang menggunakan float atau mengambil harga paket terkini untuk mengganti nilai tagihan yang telah diterbitkan.

Tidak ada endpoint perubahan paket, pembayaran baru, konfirmasi pembayaran, unggah bukti, reset kata sandi publik, OTP, pendaftaran publik, atau perintah router pada tahap ini.

### 6. Dokumentasi, contoh, dan penerimaan

Sediakan OpenAPI khusus API pelanggan dengan skema/payload/status dan contoh bebas data nyata, contoh permintaan curl tanpa token/sandi nyata, panduan login/lifecycle token bagi pengembang Android, serta panduan popup pengelolaan akses bagi operator. Android menyimpan token pada penyimpanan privat yang dilindungi sistem operasi; token tidak ditempel pada kode sumber/URL/log.

Audit keamanan mencatat pengaktifan/reset/penonaktifan akun, login berhasil, logout, perubahan kata sandi, dan penolakan yang relevan tanpa rahasia. Jangan menjadikan pembacaan tagihan sebagai audit dengan isi tagihan mentah. Buat REPORT berisi bukti aktual dan keterbatasan; perbarui status/handoff tanpa menyatakan uji router lulus.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

- Jalankan `python agent/scripts/check-plan tasks/plans/TASK-NN-API-001` sesudah APPROVAL dan hash cocok; jangan menjalankan implementasi saat gerbang belum lulus.
- Sebelum migrasi aplikasi, buat cadangan privat dan periksa skema/basis data aktual. Migrasi testing memakai nama database eksplisit, bukan mengandalkan --env=testing. Uji akun/login/isolasi lebih dulu melalui `php artisan test --filter=CustomerMobileApiTest`; lalu jalankan hanya regresi identitas/tenant/penagihan yang terdampak dengan database testing yang terverifikasi.
- Buktikan dua pelanggan operator sama, operator berbeda dengan nomor pelanggan sama, pertukaran ID semua rincian, pagination/validasi, token salah jenis/kedaluwarsa/dicabut, akun diarsipkan/operator dibekukan, dan penolakan enumerasi. Pastikan token pelanggan tidak membuka endpoint staf, connector, atau penerbitan token baru.
- Buktikan pembayaran sebagian, pembayaran dibatalkan, tagihan draf/batal tersembunyi, nilai integer dan daftar kosong yang sah. Tidak mengulang keseluruhan suite yang tidak terdampak.
- Buktikan pengelolaan akses lewat popup Owner/Admin; Kasir/Admin Jaringan/dukungan tidak dapat menulis; token lama ditolak setelah reset/penonaktifan. Periksa rahasia tidak muncul pada props/old input/audit/log atau contoh.
- Untuk UI yang berubah, jalankan TypeScript, build klien/SSR, komponen terkait dan penerimaan browser desktop/320 px/konsol. Gunakan Pint pada file PHP berubah. Buktikan alur API HTTPS aktual dengan token privat sebelum dicabut. Android App asli N/A karena tidak termasuk pekerjaan ini; jangan mengklaim pengujian Android asli.
- Jalankan `python agent/scripts/validate-blueprint`, `python agent/scripts/check-report tasks/plans/TASK-NN-API-001`, pemeriksaan manifest dan pemindaian rahasia setelah hasil benar-benar tersedia. Commit setelah fitur selesai; tidak push tanpa otorisasi baru.

## Risiko dan pemulihan perubahan <!-- Risks -->

Risiko terbesar ialah data antar-pelanggan/operator bocor dan token pelanggan memperoleh kewenangan staf. Pengamanan harus memeriksa jenis identitas, kemampuan, status segar, dan kepemilikan resource pada server; awalan URL atau UI bukan batas keamanan.

Tambahan akun adalah perubahan arsitektur yang memerlukan pengecualian tertulis melalui CHANGE_REQUEST sebelum implementasi. Pemulihan memakai penonaktifan modul/rute dan pencabutan token pelanggan; jangan menjatuhkan tabel atau menghapus tagihan. Akun/sesi staf yang ada harus tetap bisa digunakan. Tidak ada perubahan pada sumber nusacore, dependensi, router, data uang lama, atau identitas connector uji yang telah dicabut.

Sumber pendekatan autentikasi: [dokumentasi resmi Sanctum Laravel 13](https://laravel.com/php/docs/13.x/sanctum). Dokumentasi resmi bukan bukti endpoint proyek ini sudah diimplementasikan.
