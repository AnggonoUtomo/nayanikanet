# Model Data Fisik

## Fondasi yang Diwarisi

`users`, Spatie peran/izin akses pivots, `global_settings`, `user_preferences`, `saved_table_views`, `audit_logs`, `login_logs`, notifikasi, token, media, cadangan operasi catatan.

## Tabel Domain NusaNet

| Tabel | Pemilik Domain | Tujuan |
|---|---|---|
| operators | DOM-002 | identitas/siklus hidup tenant |
| operator_memberships | DOM-002 | akses pengguna global dan peran tenant tetap |
| operator_settings | DOM-002 | pengaturan tenant bertipe |
| customers | DOM-003 | data utama pelanggan |
| service_locations | DOM-003 | alamat pemasangan |
| internet_packages | DOM-003 | katalog paket tenant |
| subscriptions | DOM-003 | siklus hidup layanan bisnis |
| invoices / invoice_items | DOM-004 | salinan tetap kewajiban bulanan |
| payments | DOM-004 | pembayaran manual untuk satu tagihan |
| network_connections | DOM-005 | profil Local Connector/Tunnel/Direct |
| connectors / connector_pairing_tokens | DOM-006 | identitas instalasi dan pemasangan |
| routers / router_credentials | DOM-007 | identitas router dan referensi data rahasia |
| network_accounts | DOM-007 | pemetaan langganan↔router+nama pengguna |
| network_jobs / network_observations | DOM-007 | operasi tersimpan andal dan pembacaan ulang hasil |

Semua data tenant menyimpan `operator_id` secara langsung. Batasan kunci asing/unik harus memastikan kesesuaian operator bila dapat diterapkan.

## Pelaksanaan pengiriman lokal VS-018

connector_jobs dan connector_job_attempts milik DOM-006 menyimpan tugas diagnostik lokal, lease, revisi/TTL serta hasil aman. Keduanya bukan network_jobs/keputusan router DOM-007. Skema 28 menambah metadata nonce/respons pada connector_requests; kredensial tidak dimasukkan ke kiriman atau hasil. [Protokol pengiriman](../../connector/CONNECTOR_TASK_PROTOCOL.md) menjelaskan batas domain dan makna hasil.

## Pelaksanaan pembacaan router VS-019

Skema 29 menambah routers, router_read_jobs dan router_observations milik DOM-007. Router menyimpan referensi lokal dan sidik identitas unik; tidak menyimpan kata sandi atau alamat lokal. Tugas/hasil dibatasi operator, profil, connector, router, revisi dan masa berlaku. Pengamatan serta hasil terminal dilindungi sebagai riwayat tetap. Tidak ada router_credentials berisi rahasia cloud, network_accounts/MANAGED atau network_jobs penulisan pada tahap ini. [Protokol baca](../../connector/ROUTER_READ_PROTOCOL.md) menjelaskan batasnya. Matriks perangkat nyata belum terverifikasi.
