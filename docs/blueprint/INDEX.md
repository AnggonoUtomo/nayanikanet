# Indeks Cetak Biru dan Kumpulan Referensi Tugas Codex

## Acuan utama

- `../../PROJECT-BLUEPRINT.md` — sumber kebenaran produk dan arsitektur.
- `MASTER_BLUEPRINT.md` — salinan acuan utama untuk navigasi dokumentasi.
- `PRODUCT_SCOPE.md` — ringkasan bagian yang masuk dan di luar cakupan.
- `DECISION_REGISTER.md` — keputusan dan ADR.
- `requirements/REQUIREMENT_REGISTER.md` — kebutuhan yang dapat diuji.
- `vertical-slices/VS_CATALOG.md` — urutan pelaksanaan.

## Kumpulan referensi tugas

| Tugas | Bacaan minimum |
|---|---|
| Fondasi/NusaCore | AGENTS, bagian 4–5 cetak biru utama, dokumentasi fondasi, ADR-001/002/007/020/022, kontrak fondasi, VS-001/002 |
| Pengelolaan tenant | bagian 3/6/7/8 cetak biru utama, DOM-002, ADR-004/005/006, kontrak operator, VS-004–008 |
| Pelanggan | DOM-003, kontrak pelanggan, tabel pelanggan pada dokumentasi basis data, VS-009–011 |
| Penagihan | bagian 11 cetak biru utama, DOM-004, ADR-008/009/010, kontrak penagihan, VS-012–014 |
| Connector | bagian 12 cetak biru utama, DOM-005/006, ADR-011–014, dokumentasi connector, VS-015–018 |
| Router/PPPoE | bagian 13–14 cetak biru utama, DOM-007, ADR-015/016/019, dokumentasi jaringan, VS-019/020/023 |
| Jalur koneksi alternatif | ADR-017/018, kontrak koneksi, VS-021/022 |
| Penguatan keamanan/uji coba | penerimaan, pengujian, operasi, DOM-008, VS-024 |
| API Android pelanggan | tambahan cetak biru TASK-NN-API-001, DOM-003/004/009, ADR-004/005, VS-025, [panduan API](../api/CUSTOMER_API.md), [OpenAPI](../api/customer-openapi.json) |

Jangan membaca semua file pada satu tugas bila kumpulan referensi tugas sudah cukup.

## Panduan penyiapan perangkat

[Panduan instalasi lengkap bergambar](../installation/README.md) mencakup server lokal/VPS, Laravel, connector dan jaringan sampai perangkat pelanggan, dengan PDF 85 halaman edisi 27 Desember 2026. Enam bab tambahan menjelaskan jumlah server gateway, kapasitas tunnel, contoh registry tiga gateway dan pemilihan pada popup. [Panduan gateway terperinci](../network/GATEWAY_MANAGEMENT.md) memuat contoh JSON dan batas yang sesuai kode. Ini petunjuk pemasangan, bukan pengujian tiga gateway nyata atau penerimaan produksi.

[Panduan konfigurasi MikroTik, OLT dan modem pelanggan](../network/README.md) menyediakan PDF khusus dan sumber yang dapat diedit. Panduan menjelaskan topologi ISP DHCP dengan pelanggan PPPoE melalui jaringan optik. Ini dokumentasi penyiapan manual, bukan perluasan fitur pengelolaan OLT/ONT dalam aplikasi. VLAN serta alamat contoh wajib disesuaikan; sesi PPPoE berisi data sudah diuji pada dua CHR virtual, sedangkan sesi pelanggan fisik tetap belum diverifikasi.
