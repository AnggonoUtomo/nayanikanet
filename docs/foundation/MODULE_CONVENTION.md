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

## Pendaftaran namespace

Namespace kelas modul adalah `App\Modules\NusaNet\<Module>`. Pemetaan PSR-4 `App\\` → `app/` sudah tersedia; tidak perlu menambah provider/kelas induk kosong. Penemuan manifest menggunakan pola `app/Modules/*/*/module.php`. Simpan `module.php` setelah semua rujukannya tersedia. Provider dimuat oleh fondasi dan tetap bertanggung jawab memuat berkas rute.

Halaman berada di `resources/js/Pages/NusaNet/<Module>/...` dan memakai layout/komponen bersama. `Inertia::render()` menggunakan nama relatif terhadap `Pages`. Folder `Tests` dapat dipakai sesuai konvensi runner yang benar-benar didaftarkan; pengujian fitur fondasi saat ini ditemukan melalui `tests/Feature`. Jangan membuat test yang tidak masuk penemuan runner.

`Database\Seeders` memerlukan pemetaan autoload eksplisit ke `database/seeders` saat seeder modul dibuat, karena perbedaan kapitalisasi path. Jangan mendaftarkan folder kosong. Izin, Policy, menu, grup/ikon, palet, panduan, tabel, audit dan kemampuan API mempunyai titik integrasi masing-masing; rincian ada dalam [panduan integrasi](DERIVATIVE_INTEGRATION_GUIDE.md).

## Skema dan batas modul

Migrasi ditemukan melalui `app/Modules/*/*/database/migrations`. Tambahkan migrasi baru dengan nama unik, jangan menyunting migrasi fondasi yang telah dijalankan. Total metadata `ApplicationVersion::SCHEMA`/`nusacore.json.schema_version` harus mengikuti seluruh migrasi yang benar-benar dirilis. Kondisi setelah VS-002 tetap 15 migrasi dan 11 modul fondasi; belum ada modul domain runtime.

`users` tetap global; data tenant penting kelak memakai `operator_id` dan pengujian lintas operator. Pengaturan Operator tidak dimasukkan ke Pengaturan Global. Implementasi kontrak domain pertama mengikuti PLAN/APPROVAL VS pemiliknya setelah persetujuan visual.
