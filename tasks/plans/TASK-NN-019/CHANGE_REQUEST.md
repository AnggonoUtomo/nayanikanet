# Permintaan perubahan - Penundaan pengujian sesi PPPoE

Status: APPROVED
Requested-By: Pengguna proyek
Date: 2026-12-22
Affected-BR/CT/ADR/VS: CT-032; VS-019; dependensi VS-020

## Keputusan pengguna

Setelah diberi tahu bahwa pembacaan akun/sesi PPPoE lab berisi data masih tersisa, pengguna menginstruksikan: "sesi PPPoE. abaikan saja dulu bro. kita lanjut seakan-akan itu sudah selesai".

Keputusan ini menerima VS-019 untuk kelanjutan pengembangan dengan pengecualian pengujian lab yang tersisa. Pengujian sesi PPPoE ditunda atas keputusan pengguna, bukan dilaporkan berhasil. Data akun/sesi pada perangkat tetap nol; bukti pembacaan baris akun/sesi nyata berisi data juga tetap NOT_VERIFIED. Kekosongan data itu tidak dijadikan penghalang administratif untuk menyiapkan tahap berikutnya.

## Bukti yang sudah ada

- Pembacaan nyata RouterOS 6.49.24 dan 7.25.3 pada RB951Ui-2HnD/mipsbe yang sama: TLS/login read,api, pemeriksaan perangkat, dua profil dan hasil kosong akun/sesi lulus.
- Program rilis Windows 0.4.1 dan aplikasi aktual menyelesaikan lease/ack/hasil serta audit; proyeksi sebelum/sesudah dan data bisnis tetap.
- Pengujian perangkat lunak sintetis untuk baris profil/akun/sesi, konflik, isolasi operator, hasil usang serta multi-router tersedia pada laporan sebelumnya. Bukti sintetis tidak diubah menjadi bukti perangkat.

## Dampak pada penerimaan

1. VS-019 berstatus COMPLETE untuk alur proyek, dengan penerimaan ACCEPTED_WITH_EXCEPTION. REPORT PASS berarti pekerjaan yang tersedia diterima berdasarkan bukti dan pengecualian ini; bukan klaim seluruh pengujian perangkat telah lulus.
2. Catatan pengujian sesi memakai DEFERRED_BY_USER. Verifikasi baris akun/sesi nyata berisi data tetap terbuka dan disebut pada matriks/serah terima. Berkas bukti lama tidak diubah atau dihapus.
3. Setelah check-report VS-019 lulus, rencana VS-020 boleh disiapkan. Implementasi VS-020 tetap mengikuti rencana dan persetujuannya sendiri.
4. Tidak ada perubahan status router menjadi SUPPORTED, pemetaan otomatis, pembuatan akun PPP, pemutusan sesi, operasi perangkat, perubahan hak akses atau otorisasi push baru.
5. Pengecualian ini tidak menghapus validasi target, data segar, konflik, isolasi operator atau kewajiban membaca ulang hasil pada pekerjaan berikutnya. Pengujian yang ditunda perlu dijalankan ketika data/klien PPPoE lab tersedia, sebelum klaim penerimaan sesi nyata atau kesiapan operasi produksi dibuat.

## Acuan

[Laporan VS-019](REPORT.md), [penerimaan v6](../TASK-NN-LAB-001/REPORT.md), [penerimaan v7](../TASK-NN-LAB-003/REPORT.md), dan [matriks kompatibilitas](../../../docs/network/ROUTEROS_COMPATIBILITY.md).
