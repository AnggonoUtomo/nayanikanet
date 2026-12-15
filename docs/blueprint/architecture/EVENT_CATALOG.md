# Katalog Peristiwa

Peristiwa adalah fakta bisnis yang telah tersimpan; perintah menyatakan maksud tindakan. Data kiriman minimal, berversi, dan tidak memuat data rahasia.

| Peristiwa | Pemilik Domain | Pengguna Data / Kegunaan |
|---|---|---|
| OperatorCreated / Activated / Suspended / Closed | DOM-002 | audit, dasbor platform |
| TenantMemberInvited / RoleChanged | DOM-002 | notifikasi, audit |
| CustomerImported / SubscriptionChanged | DOM-003 | penagihan/model baca |
| InvoiceIssued / InvoiceVoided | DOM-004 | laporan, notifikasi |
| PaymentConfirmed / PaymentVoided | DOM-004 | laporan, tampilan kelayakan pemulihan |
| ConnectionSubmitted / Activated / Disabled | DOM-005 | pendaftaran awal connector/router |
| ConnectorPaired / HeartbeatReceived / Revoked | DOM-006 | kondisi/model baca |
| RouterProbed / DiscoveryCompleted | DOM-007 | kemampuan/pemetaan |
| PppMappingManaged / Released | DOM-007 | kelayakan penulisan jaringan |
| NetworkJobRequested / Verified / Failed / Superseded | DOM-007 | audit, kondisi, UI |
| BackupCompleted / RestoreCompleted | DOM-001 | operasi dan validasi ulang |

Outbox dapat ditambahkan bila pengiriman eksternal harus menjadi satu kesatuan transaksi. Penerbitan antrean saja tidak menjamin peristiwa bisnis tersimpan dan terkirim secara utuh.
