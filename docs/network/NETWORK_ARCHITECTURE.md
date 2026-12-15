# Arsitektur Jaringan

```text
NusaNet Cloud modul jaringan
  └─ RouterAccessGateway
       ├─ LocalConnectorGateway → HTTPS keluar → Connector → API asli RouterOS
       ├─ SecureTunnelGateway   → pengelolaan tunnel → API asli RouterOS
       └─ DirectApiSslGateway   → publik/FQDN sesuai daftar izin → API-SSL
```

Proses bisnis tetap dijalankan Laravel/PostgreSQL. Lalu lintas internet pelanggan tetap ditangani MikroTik tenant. Gangguan cloud tidak boleh sengaja memutus sesi PPPoE yang aktif.

Satu tenant dapat memiliki beberapa profil koneksi dan router. Satu router memiliki satu profil aktif. Rincian jalur koneksi tidak masuk ke modul Penagihan.
