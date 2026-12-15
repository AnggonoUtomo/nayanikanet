# Konvensi Modul

```text
app/Modules/NusaNet/<Module>/
├── Application/{Actions,Queries,DTOs}
├── Domain/{Rules,Contracts}
├── Infrastructure/{Persistence,Integrations}
├── Http/{Web,Api/V1,Requests,Resources}
├── Policies
├── Providers
├── database/{migrations,factories,seeders}
├── Routes
├── Tests
└── module.php
```

Buat hanya folder yang digunakan bagian fitur aktif. Lapisan Presentasi bergantung pada Application; Application mengoordinasikan Domain; Infrastructure menerapkan antarmuka integrasi. Dilarang menulis langsung ke tabel domain lain. Manifest modul menyatakan kunci, provider, rute, navigasi, izin akses, fitur, kondisi, versi, dan dependensi.
