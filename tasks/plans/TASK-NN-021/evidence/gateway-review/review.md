# Tinjauan perbaikan gateway lab

Status: PASS_COMPONENT_ONLY
Tanggal: 24 Desember 2026

- **Kebenaran:** sumber resmi dan tautan internal dibandingkan dengan arsip. TLS, autentikasi PPP nyata, rute privat serta identitas/API diuji; hasil boot diperiksa kembali. Kegagalan sebelum handshake tidak disamakan dengan penolakan sertifikat.
- **Keterbacaan:** laporan memisahkan persiapan, kegagalan awal, pergantian, boot dan bukti historis. Startup aktif, lokasi cadangan dan larangan menjalankan helper lama ditulis pada serah terima/panduan.
- **Arsitektur:** perubahan hanya gerbang jaringan lab dan dokumentasi. Parser/API, Local Connector, pemanggil Laravel, hak akses dan skema tetap sama. Tidak mengunci protokol final atau menganggap program lab sebagai integrasi produk.
- **Keamanan:** sumber/port dibatasi; hanya satu akun peer; TLS/CA/nama tetap diverifikasi. Rahasia memakai berkas privat dan pemeriksaan aktual; akun baca tidak diperluas. Tidak membuka forwarding SSH atau memasang rute LAN/default. Penerusan IPv4 mati dan firewall peer diperiksa.
- **Kinerja dan pemulihan:** pembangunan memakai satu pekerjaan dan compiler/pustaka privat. Tidak mengganti sistem atau image. Startup pulih setelah boot; cadangan lama tersedia. Tidak mengklaim kapasitas, ketersediaan produksi atau pemulihan cadangan penuh telah diuji.

Bukti Go tetap cocok dengan hash sumber, sehingga pengujian lama yang masih sah tidak diulang. Pembacaan/isolasi/boot yang diulang mempunyai alasan perubahan gateway atau lingkungan boot. Hasil TLS awal dan kasus CA yang dibatasi laju tetap disimpan. Tidak ada percobaan berulang pada penulisan router; jumlah perintah tulis RouterOS tetap nol.

Batas terbuka: Ubuntu lama/build khusus hanya lab; peringatan compiler tercatat; target ROS6 dan dua router belum tersedia; alur aplikasi/penerimaan lengkap belum selesai. Laporan keseluruhan tetap IN_PROGRESS dan check-report tidak boleh dipaksa lulus.

Spasi dan akhir baris metadata JSON baru dinormalisasi sebelum staging; nilai hasil parsing dibandingkan dan tetap sama. Manifest memakai bita berkas repositori tersebut. Sumber startup/probe dan hash artefak program tidak diubah.
