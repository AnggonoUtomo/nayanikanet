# Rencana — Dukungan login API RouterOS lama

Status: DRAFT
Task-ID: TASK-NN-CONN-001
VS: VS-019
Base-Commit: 0930876d8f01b1a3fe302d867cd150153aa019b1
Label: NUSANET-DOMAIN

## Tujuan dan cakupan <!-- Goal and Scope -->

Laksanakan instruksi langsung pengguna 22 Desember 2026: "ok, kalo gitu tambahkan dukungan login versi lama pada connector agar router tersebut tetap bisa digunakan." Tambahkan interoperabilitas autentikasi RouterOS 6.42.3 pada connector, pertahankan login modern RouterOS 6.43+/7 dan API-SSL yang memverifikasi sertifikat. Ini penyempurnaan terbatas VS-019, bukan pembukaan VS-020 atau penerimaan perangkat nyata.

## Dependensi <!-- Dependencies -->

Gunakan connector Go dan pustaka standar yang sudah ada, kontrak native-read/1, ADR-015/016, DOM-007 dan protokol baca router. PLAN/APPROVAL TASK-NN-019 tetap beku. Keterangan model/versi router berasal dari pengguna; pemeriksaan awal sebelumnya hanya membuktikan TCP terjangkau, sedangkan TLS belum berhasil. Nilai Certificate, akun baca dan CA privat belum tersedia.

## Perubahan terencana <!-- Planned Changes -->

1. Catat permintaan perubahan dan persetujuan eksplisit pengguna. Pertahankan larangan penulisan perangkat, rahasia pada keluaran dan akses non-TLS.
2. Mulai dengan tes gagal untuk login lama melalui server TLS sintetis. Kirim login modern terlebih dahulu; hanya balasan tantangan yang sah pada login pertama yang boleh memicu satu balasan login lama menurut dokumentasi resmi MikroTik. Penolakan akun tidak memicu percobaan ulang. Tantangan rusak/berulang atau respons tidak sah menghentikan autentikasi.
3. Sesuaikan batas versi agar RouterOS 6.42.3 dapat dibaca; RouterOS 5 dan versi di luar 6/7 tetap ditolak. Pertahankan batas waktu, ukuran, daftar operasi baca dan penyaringan rahasia. Tidak mengubah kontrak data cloud, izin, UI atau basis data.
4. Sediakan rilis connector 0.4.1 Windows/Linux beserta checksum privat, selaraskan versi unduhan aplikasi dan metadata rilis. Jangan menimpa paket 0.4.0. Tidak memasang layanan, mengaktifkan instalasi lama atau memperbarui program di perangkat lain otomatis.
5. Perbarui panduan connector/router, matriks kompatibilitas, laporan, status dan catatan serah terima. Pisahkan tes sintetis dari hasil perangkat nyata. Buat commit lokal setelah perubahan terbatas ini lulus; push tidak diotorisasi.

## Pengujian dan penerimaan <!-- Testing and Acceptance -->

Tes Go membuktikan login lama 6.42.3 dan login modern 6.43+/7, hasil baca dan penyamaran rahasia, penolakan kata sandi, tantangan cacat/duplikat/berulang, respons tak sah, sertifikat tidak tepercaya/nama sertifikat salah dan RouterOS 5. Jalankan seluruh tes modul connector setelah perubahan serta go vet, lalu bangun Windows/Linux. Verifikasi versi, checksum dan resolusi unduhan rilis baru melalui aplikasi. Gunakan tes PHP terarah bila metadata unduhan berubah; tidak mengulang seluruh aplikasi atau build UI yang tidak berubah. Tinjau diff dan jalankan check-report. TLS dan akses privat belum tersedia berarti pengujian perangkat nyata tetap NOT_VERIFIED.

## Risiko <!-- Risks -->

Login lama adalah interoperabilitas protokol resmi, bukan pelemahan TLS atau pemecahan autentikasi. Verifikasi sertifikat dan minimum TLS 1.2 tetap wajib. Dukungan login tidak menyelesaikan kegagalan TLS yang terpisah. Tidak mengklaim semua model/versi RouterOS 6 lulus hanya karena satu contoh sintetis. Pemulihan perubahan mengembalikan kode/metadata ke rilis sebelumnya; paket lama dan semua data pengguna tetap tersedia. Sumber nusacore tidak disentuh.
