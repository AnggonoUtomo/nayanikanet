# Isolasi Tenant

Lapisan Isolasi:

1. Tentukan pengguna terautentikasi/sesi dukungan.
2. Tentukan operator saat ini hanya dari keanggotaan/sesi aktif.
3. Teruskan konteks operator ke Action/Query.
4. Batasi setiap kueri dan perubahan data pada tenant terkait.
5. Policy/Gate menegakkan peran pelaku dan operator pemilik sumber daya.
6. Batasan gabungan mencegah relasi lintas operator.
7. Tugas antrean/connector memvalidasi ulang operator saat dijalankan.
8. Audit menyimpan operator_id.
9. Pengujian penolakan mencoba tebakan ULID, masukan palsu, serta akses API/ekspor/antrean lintas cakupan.

Pembatasan global Eloquent saja tidak cukup. PostgreSQL RLS tidak diwajibkan pada kondisi awal; penambahannya memerlukan ADR khusus, model peran basis data, strategi migrasi, dan pengujian pada PostgreSQL aktual.
