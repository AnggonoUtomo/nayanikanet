# Kamus Data

| Entitas | Kolom Penting | Aturan |
|---|---|---|
| operators | id ULID, code, name, status, timezone, activated_at | kode unik; siklus hidup DRAFT/PENDING_ACTIVATION/ACTIVE/SUSPENDED/CLOSED |
| operator_memberships | operator_id, user_id, role_key, status | pasangan unik; peran tetap; Owner terakhir dilindungi |
| operator_settings | operator_id, key, type, value jsonb | daftar pengaturan bertipe; tanpa data rahasia koneksi |
| customers | operator_id, customer_number, name, phone, status | nomor unik per operator |
| service_locations | operator_id, customer_id, address | pelanggan pada operator yang sama |
| internet_packages | operator_id, code, name, speed_label, monthly_price, active | bilangan bulat IDR; kode unik per operator |
| subscriptions | operator_id, customer/location/package, status, billing_start_at | perpindahan keadaan valid; tanpa penulisan jaringan tersirat |
| invoices | operator_id, subscription_id, number, obligation_key, period, due_at, total, outstanding, status | kewajiban unik; salinan tagihan terbit tidak dapat diubah |
| payments | operator_id, invoice_id, receipt_number, method, amount, paid_at, status, idempotency_key | nominal <= sisa tagihan; pembayaran terkonfirmasi tidak dihapus |
| network_connections | operator_id, name, mode, status, default flag | mode local_connector/secure_tunnel/direct_api_ssl |
| connectors | operator_id, connection_id, installation_id, fingerprint, platform, version, status, last_seen_at | satu operator/profil; kredensial dapat dicabut |
| connector_pairing_tokens | operator_id, connection_id, token_hash, expires_at, used_at | dihash, sekali pakai, memiliki masa berlaku |
| routers | operator_id, connection_id, connector_id nullable, identity, model, routeros_version, status | satu operator dan profil aktif |
| router_credentials | operator_id, router_id, storage_mode, encrypted_payload nullable, local_ref nullable | data rahasia connector lokal tidak pernah masuk kiriman cloud |
| network_accounts | operator_id, subscription_id, router_id, ppp_username, profile, managed_status | router+nama pengguna unik; .id bukan kunci bisnis |
| network_jobs | operator_id, connection/router/account, type, status, idempotency_key, lease_id, leased_until | target tepat; tersimpan andal; revisi terbaru menjadi acuan |
| network_observations | operator_id, router/account, observed_at, enabled, profile, session_state, quality | keadaan usang/tidak diketahui dinyatakan jelas |
