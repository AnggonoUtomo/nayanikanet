# Katalog ADR

| ID | Judul | Keputusan Ringkas |
|---|---|---|
| [ADR-001](ADR-001.md) | NusaCore sebagai fondasi proyek turunan | NusaNet dibuat dari commit NusaCore yang teridentifikasi; fondasi tidak dibangun ulang. |
| [ADR-002](ADR-002.md) | Teknologi Laravel/Inertia/PostgreSQL/Ziggy | Pertahankan teknologi aktual NusaCore: Laravel 13, Inertia React TypeScript SSR, PostgreSQL, ULID, Ziggy. |
| [ADR-003](ADR-003.md) | DDD-lite modular monolith | Cloud memakai satu aplikasi Laravel bermodul; Local Connector adalah program pendamping, bukan sumber kebenaran bisnis. |
| [ADR-004](ADR-004.md) | Pengelolaan Tenant dengan Basis Data dan Skema Bersama | Gunakan operator_id, middleware konteks, Policy, kueri terbatas, batasan data, audit, dan pengujian penolakan akses tanpa izin. |
| [ADR-005](ADR-005.md) | Identitas Global, Keanggotaan, dan Batas Peran | users bersifat global; operator_memberships memberi akses tenant. Super System/Super Admin platform terpisah dari peran tenant. |
| [ADR-006](ADR-006.md) | Pengaturan Sistem, Operator, dan Pengguna | Pengaturan Global tetap berlaku untuk platform; Pengaturan Operator memiliki operator_id; preferensi pengguna dimiliki pengguna. |
| [ADR-007](ADR-007.md) | Warisan UI dan operasi NusaCore | Gunakan kerangka antarmuka, 15 komponen UI, 11 tema, audit, aktivasi email, pemeriksaan kondisi, dan pencadangan/pemulihan NusaCore. |
| [ADR-008](ADR-008.md) | Penagihan bulanan tetap sederhana | MVP hanya memakai siklus bulanan tetap dengan salinan data tagihan dan status DRAFT/UNPAID/PARTIAL/PAID/VOID. |
| [ADR-009](ADR-009.md) | Pembayaran manual satu tagihan | Satu pembayaran terkait satu tagihan; pembayaran sebagian diizinkan; kelebihan pembayaran/saldo kredit pelanggan tidak didukung. |
| [ADR-010](ADR-010.md) | Pembayaran dan jaringan terpisah | Pembayaran terkonfirmasi tidak otomatis menjalankan pemulihan dan tidak dibatalkan ketika router gagal. |
| [ADR-011](ADR-011.md) | Profil Koneksi Jaringan | Tenant dapat memiliki beberapa profil Local Connector/Secure Tunnel/Direct API-SSL; satu router satu profil aktif. |
| [ADR-012](ADR-012.md) | Local Connector sebagai uji coba pertama | Local Connector termasuk MVP, keluar dari jaringan tenant, dan menjadi jalur uji RouterOS 6/7 pertama. |
| [ADR-013](ADR-013.md) | Protokol Pengambilan/Peminjaman Tugas Connector | Pemasangan, sinyal berkala, peminjaman, konfirmasi penerimaan, dan hasil dikirim melalui TLS dengan versi protokol, TTL, serta pencegahan efek ganda. |
| [ADR-014](ADR-014.md) | Kredensial RouterOS lokal pada connector | Kredensial RouterOS terenkripsi pada komputer connector; cloud hanya menyimpan sidik digital/referensi. |
| [ADR-015](ADR-015.md) | API Asli RouterOS sebagai Adapter Bersama | Asli API dipakai untuk RouterOS 6 dan 7; REST v7 bukan adapter utama. |
| [ADR-016](ADR-016.md) | Matriks Kompatibilitas RouterOS 6/7 | Dukungan dinyatakan untuk versi/model/jalur koneksi yang tepat dengan pemeriksaan kemampuan dan bukti laboratorium. |
| [ADR-017](ADR-017.md) | Secure Tunnel sebagai mode alternatif | Tunnel keluar ke gateway NusaNet didukung setelah pemeriksaan kompatibilitas RouterOS 6/7. |
| [ADR-018](ADR-018.md) | Direct API-SSL sebagai mode alternatif | Endpoint publik memakai validasi sertifikat, daftar sumber yang diizinkan, hak minimum, dan kredensial cloud terenkripsi. |
| [ADR-019](ADR-019.md) | Kepemilikan PPP Terkelola dan Penulisan Manual | DISCOVERED→MATCHED→APPROVED→MANAGED; hanya pemetaan dengan target tepat yang boleh ditulis. |
| [ADR-020](ADR-020.md) | Pencadangan/Pemulihan penuh adalah operasi platform | Cadangan penuh aplikasi layanan cloud hanya untuk Super System; tenant mendapat ekspor domain miliknya. |
| [ADR-021](ADR-021.md) | REST/API berbasis daftar yang diizinkan | Inertia memanggil Action/Query langsung; REST hanya untuk alamat akses yang tercatat. API connector memakai versi terpisah. |
| [ADR-022](ADR-022.md) | Alur kerja Codex satu bagian fitur aktif | PLAN→APPROVAL→check-plan→implementasi→pengujian→REPORT→check-report; kumpulan referensi tugas selektif. |
