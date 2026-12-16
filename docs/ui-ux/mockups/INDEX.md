# Peta pratinjau UI/UX NusaNet

**Status: rancangan diterima; persetujuan visual APPROVED melalui TASK-NN-003.**

[Paket tinjauan VS-003](../../../tasks/plans/TASK-NN-003/REVIEW.md), [persetujuan](../../../tasks/plans/TASK-NN-003/APPROVAL.md) dan [laporan](../../../tasks/plans/TASK-NN-003/REPORT.md) mencatat keputusan akhir. [Snapshot rancangan](../../../tasks/plans/TASK-NN-003/DESIGN_SNAPSHOT.json) mengikat persetujuan pada enam berkas statis yang sama. [Catatan Super System/impersonasi](../../../tasks/plans/TASK-NN-003/DECISIONS.md) menjadi pegangan implementasi tanpa mengubah mockup yang diterima.

Buka [mockup lokal](http://nayanikabillingnet.test/mockups/nusanet/). Gunakan **Tinjau sebagai** atau **29 ruang kerja** di bilah atas. Peta di dalam mockup mengganti peran bila diperlukan; tautan langsung di bawah memakai peran yang sedang dipilih. [Panduan penggunaan](../../../mockups/nusanet/README.md) menjelaskan alur contoh dan batas simulasi.

Tanggal data contoh tetap 15 Desember 2026. Rancangan ini belum terhubung ke basis data atau router.

## Ruang kerja operator

| Kode | Halaman | Peran contoh |
|---|---|---|
| WS-T01 | [Dasbor](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/dashboard) | Owner, Admin, Kasir, Admin Jaringan |
| WS-T02 | [Pelanggan](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/customers) | Owner, Admin |
| WS-T03 | [Rincian pelanggan](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/customer) | Owner, Admin, Kasir, Admin Jaringan |
| WS-T04 | [Impor pelanggan](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/import) | Owner, Admin |
| WS-T05 | [Paket internet](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/packages) | Owner, Admin |
| WS-T06 | [Langganan](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/subscriptions) | Owner, Admin, Admin Jaringan |
| WS-T07 | [Tagihan](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/invoices) | Owner, Admin, Kasir |
| WS-T08 | [Rincian tagihan](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/invoice) | Owner, Admin, Kasir |
| WS-T09 | [Pembayaran](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/payments) | Owner, Kasir |
| WS-T10 | [Laporan penagihan](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/billing-report) | Owner, Admin, Kasir |
| WS-T11 | [Koneksi jaringan](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/connections) | Owner, Admin Jaringan |
| WS-T12 | [Pemasangan connector](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/connector) | Owner, Admin Jaringan |
| WS-T13 | [Router](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/routers) | Owner, Admin Jaringan |
| WS-T14 | [Akun PPPoE](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/pppoe) | Admin Jaringan |
| WS-T15 | [Tugas jaringan](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/jobs) | Owner, Admin Jaringan |
| WS-T16 | [Pengaturan operator](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/settings) | Owner, Admin |
| WS-T17 | [Pengguna tenant](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/members) | Owner, Admin |
| WS-T18 | [Laporan dan ekspor](http://nayanikabillingnet.test/mockups/nusanet/#/tenant/exports) | Owner, Admin, Kasir, Admin Jaringan |

## Ruang kerja pusat

| Kode | Halaman | Peran contoh |
|---|---|---|
| WS-P01 | [Dasbor platform](http://nayanikabillingnet.test/mockups/nusanet/#/platform/dashboard) | Super Admin, Super System |
| WS-P02 | [Operator](http://nayanikabillingnet.test/mockups/nusanet/#/platform/operators) | Super Admin, Super System |
| WS-P03 | [Rincian operator](http://nayanikabillingnet.test/mockups/nusanet/#/platform/operator) | Super Admin, Super System |
| WS-P04 | [Koneksi jaringan](http://nayanikabillingnet.test/mockups/nusanet/#/platform/connections) | Super Admin, Super System |
| WS-P05 | [Daftar connector](http://nayanikabillingnet.test/mockups/nusanet/#/platform/connectors) | Super Admin, Super System |
| WS-P06 | [Pengguna platform](http://nayanikabillingnet.test/mockups/nusanet/#/platform/users) | Super Admin, Super System |
| WS-P07 | [Kontrol akses](http://nayanikabillingnet.test/mockups/nusanet/#/platform/access) | Super System |
| WS-P08 | [Pengaturan global & email](http://nayanikabillingnet.test/mockups/nusanet/#/platform/settings) | Super Admin, Super System |
| WS-P09 | [Pencadangan dan pemulihan](http://nayanikabillingnet.test/mockups/nusanet/#/platform/backups) | Super System |
| WS-P10 | [Catatan audit dan login](http://nayanikabillingnet.test/mockups/nusanet/#/platform/audit) | Super Admin, Super System |
| WS-P11 | [Kondisi sistem](http://nayanikabillingnet.test/mockups/nusanet/#/platform/health) | Super Admin, Super System |

## Tampilan tambahan di dalam alur

Formulir tambah/ubah pelanggan, tab lokasi/langganan/tagihan/jaringan, impor CSV, formulir pembayaran dan kuitansi, penetapan pemetaan PPPoE, konfirmasi suspend/restore, hasil pembacaan ulang, pendaftaran operator, aktivasi Owner, serta akses dukungan tersedia dari halaman terkait. Semua tindakan hanya simulasi lokal.

## Tangkapan layar hasil akhir

| Tampilan | Bukti |
|---|---|
| Dasbor operator, desktop | [Lihat gambar](evidence/dasbor-operator.png) |
| Pelanggan, desktop | [Lihat gambar](evidence/pelanggan.png) |
| Koneksi jaringan, desktop | [Lihat gambar](evidence/koneksi-jaringan.png) |
| Operator pusat, desktop | [Lihat gambar](evidence/operator-pusat.png) |
| Tagihan, mode gelap/ruby | [Lihat gambar](evidence/tagihan-gelap.png) |
| Dasbor, layar 320 px | [Lihat gambar](evidence/dasbor-seluler.png) |

## Daftar tinjauan pengguna

- [x] Susunan menu dan pembagian peran diterima, dengan penegasan hak Super System.
- [x] Dasbor diterima mengikuti mockup.
- [x] Alur pelanggan, tagihan, pembayaran, dan kuitansi diterima mengikuti mockup.
- [x] Status jaringan, tugas tertunda, dan hasil tidak diketahui diterima.
- [x] Perbedaan pusat, operator, dan akses dukungan diterima.
- [x] Tampilan desktop/seluler, tema, formulir, dan istilah diterima.
- [x] Persetujuan visual akhir dan penegasan pengguna dicatat.

Pemeriksaan teknis pembuatan ada di [REPORT mockup](../../../tasks/plans/TASK-NN-MOCKUP-001/REPORT.md); keputusan akhir ada di [REPORT VS-003](../../../tasks/plans/TASK-NN-003/REPORT.md). Laporan lama tetap mencatat keadaan saat mockup dibuat.
