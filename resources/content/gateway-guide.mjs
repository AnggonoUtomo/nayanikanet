// Bab tambahan buku instalasi; contoh dibaca dari berkas yang sama dengan panduan teknis.
import { readFileSync } from 'node:fs';

export const gatewayExampleFiles = [
    'docs/network/examples/tunnel-registry.example.json',
    'docs/network/examples/peer-policy-pusat.example.json',
    'docs/network/examples/probe-config-pusat.example.json',
];
const example = index => readFileSync(new URL(`../../${gatewayExampleFiles[index]}`, import.meta.url), 'utf8');

export function gatewayPages({ page, p, h, list, box, table, pre, flow, image }) {
    return [
        page('gateway-jumlah', 'H / Pemeliharaan dan bantuan', 'Gateway, router dan pelanggan: beda hitungan',
            'Angka dua pada pengujian terakhir adalah dua tunnel pada satu gateway lab, bukan batas jumlah gateway aplikasi.',
            flow('Contoh pembagian tiga gateway - ilustrasi, belum diuji tiga server hidup', [
                ['Laravel → Gateway Pusat', 'Dapat membaca Router Pusat 01 dan 02 melalui dua peer berbeda.'],
                ['Laravel → Gateway Timur', 'Memakai server, alamat peer dan kebijakan milik wilayah Timur.'],
                ['Laravel → Gateway Barat', 'Memakai server, alamat peer dan kebijakan milik wilayah Barat.'],
            ]) + table(['Yang dihitung', 'Makna'], [
                ['Server gateway', 'Banyaknya entri pada objek gateways di registry server. Tidak ada GATEWAY_COUNT.'],
                ['Peer/tunnel SSTP', 'Sambungan router ke satu gateway. max-sessions membatasi sesi layanan gateway tersebut.'],
                ['Sesi PPPoE', 'Sambungan modem pelanggan ke MikroTik. Tidak menambah tunnel gateway untuk setiap pelanggan.'],
                ['Default gateway WAN', 'Pintu keluar internet dari DHCP/IP router; berbeda dari gateway pengelolaan aplikasi.'],
            ]) + box('Satu profil memilih satu gateway', 'Satu operator boleh mempunyai beberapa profil/router. Aplikasi belum membagi beban atau memindahkan profil otomatis ketika gateway gagal.'),
            'Anda dapat membedakan jumlah server, router/peer dan sesi pelanggan.', ['repo']),

        page('gateway-registry', 'H / Pemeliharaan dan bantuan', 'Di mana menambahkan tiga gateway?',
            'Pengelola server mengedit registry JSON privat. Aplikasi belum menyediakan menu Tambah gateway.',
            pre('Contoh struktur: /etc/nusanet/tunnel-registry.json', example(0)) +
            p('Jalur <code>policy</code> berada pada server Laravel. Dua perintah SSH menjangkau alias yang sama pada server gateway. Seluruh jalur, host, akun dan berkas privat harus disiapkan terlebih dahulu; menambah JSON tidak membuat server.') +
            p('Contoh lengkap tersedia sebagai berkas <code>docs/network/examples/tunnel-registry.example.json</code>. Jangan menyalin nilai contoh menjadi konfigurasi aktif tanpa penyesuaian.'),
            'Tiga kunci gateway berbeda tercatat pada struktur yang benar, dengan perintah tetap milik pengelola.', ['repo']),

        page('gateway-peer', 'H / Pemeliharaan dan bantuan', 'Dua router pada satu gateway',
            'Kebijakan peer disalin sama pada Laravel dan gateway yang bersangkutan. Gateway lain memiliki kebijakan sendiri.',
            pre('Contoh: gateways/pusat/peer-policy.json pada server Laravel', example(1)) +
            box('Semua nilai di atas adalah contoh', 'Ganti operator_id dan connection_id dengan ID aktual aplikasi; alamat/nama dengan data target. ca_pem harus berisi sertifikat CA publik PEM yang dipercaya. fingerprint adalah sidik identitas router dari pembaca, bukan sidik sertifikat TLS.') +
            p('Pada gateway, simpan isi yang sama pada <code>/etc/nusanet/peer-policy.json</code>. Tambahkan akun/alamat SSTP serta pemetaan pemeriksa untuk kedua peer. Contoh <code>probe-config-pusat.example.json</code> memisahkan akun SSTP dari akun API router.'),
            'Setiap router mempunyai satu binding operator, profil dan peer yang cocok.', ['repo']),

        page('gateway-kapasitas', 'H / Pemeliharaan dan bantuan', 'Mengatur kapasitas tiap gateway',
            'Jumlah server dan kapasitas sambungan di setiap server diatur di tempat berbeda.',
            table(['Pengaturan', 'Tempat'], [
                ['Daftar gateway aplikasi', 'Objek gateways pada berkas yang ditunjuk SECURE_TUNNEL_REGISTRY.'],
                ['Batas tunnel', '[common] → max-sessions pada konfigurasi daemon Accel-PPP yang benar-benar berjalan.'],
                ['Router yang diizinkan', 'peers pada kebijakan, akun SSTP, aturan IP/port API dan konfigurasi pemeriksa gateway.'],
                ['Kapasitas pelanggan', 'MikroTik, bandwidth dan jaringan akses; perlu pengukuran tersendiri.'],
            ]) + pre('Potongan contoh Accel-PPP, bukan konfigurasi lengkap', '[common]\nmax-sessions=10') +
            p('Sepuluh hanya angka contoh, bukan hasil uji kapasitas. Jangan mengganti seluruh konfigurasi dengan potongan ini. Pengubahan layanan harus mengikuti prosedur versi terpasang; mulai ulang dapat memutus tunnel.') +
            list('Tentukan target router/tunnel aktif dan ukur CPU, RAM, antrean, disk serta koneksi proses.',
                'Sediakan akun, alamat peer unik, sertifikat dan aturan API untuk setiap router. Menaikkan batas sesi saja belum cukup.',
                'Tolak penerusan antarpeer, LAN pelanggan dan default route tunnel. Batasi API-SSL pada gateway dan akun read,api.',
                'Sesudah aturan berubah, tinjau ulang lalu perbarui hash firewall pemeriksa. Jangan mengganti hash untuk melewati aturan yang salah.') +
            box('Dua catatan batas', 'max-sessions=0 menonaktifkan batas menurut manual Accel-PPP; itu bukan saran pemasangan. client-ip-range membatasi sumber koneksi masuk, bukan pool alamat peer atau jumlah gateway. Nilai NAT VirtualBox tidak boleh disalin begitu saja ke VPS.'),
            'Anda mengetahui berkas layanan yang benar serta batas yang berbeda dari jumlah gateway.', ['repo','accel-common']),

        page('gateway-pilihan', 'H / Pemeliharaan dan bantuan', 'Dari registry menuju pilihan pada popup',
            'Penyiapan dilakukan pusat dengan izin yang sesuai. Operator mengajukan profil beserta identitas peer terlebih dahulu.',
            pre('Lingkungan Laravel Linux; Windows memakai jalur absolut privat yang sesuai', 'SECURE_TUNNEL_REGISTRY=/etc/nusanet/tunnel-registry.json') +
            list('Pengelola menyiapkan SSH berkunci, known_hosts terverifikasi dan jalur program pada setiap server. Jangan menonaktifkan verifikasi kunci host.',
                'Muat ulang cache konfigurasi bila .env berubah dan mulai ulang pekerja sesuai layanan. Jalankan pekerja database dengan registry/kunci yang sama.',
                'Pusat membuka Koneksi → rincian profil → Siapkan akses tunnel. Pilihan hanya muncul jika operator, ID profil dan peer cocok pada kebijakan gateway.',
                'Pilih satu gateway; isi akun API-SSL MikroTik. Simpan → Catat penyiapan → Verifikasi tanpa perubahan → Perbarui hasil → Aktivasi setelah lulus.') +
            image('tunnel-popup', 'Tangkapan layar VS-021 dengan data sintetis. Pilihan gateway disaring menurut binding profil, bukan seluruh server selalu muncul.') +
            box('Pilihan kosong atau hanya satu?', 'Periksa lokasi/hak baca registry, struktur JSON dan tiga ID. Tiga entri registry tidak berarti setiap profil memperoleh tiga pilihan. Satu gateway yang cocok berarti satu pilihan yang benar.'),
            'Profil memilih gateway yang benar dan tidak diaktifkan hanya karena JSON bisa dibaca.', ['repo']),

        page('gateway-tambah', 'H / Pemeliharaan dan bantuan', 'Menambah server dan menangani gangguan',
            'Daftar beberapa gateway sudah dapat dibaca kode. Tiga server hidup dan failover otomatis belum dibuktikan atau diterapkan.',
            list('Cadangkan konfigurasi dan catat router/profil yang terdampak. Siapkan server baru dengan OS didukung, TLS, akun, firewall, layanan boot dan akses pemulihan.',
                'Buat kebijakan hanya untuk peer server itu. Daftarkan entri gateway baru tanpa menghapus kunci lama yang masih dipakai profil.',
                'Uji API-SSL masing-masing target hidup, tolak akses antarpeer/port lain dan pastikan operator lain tidak menerima data.',
                'Jika memindahkan router, nonaktifkan profil melalui alur pusat; siapkan endpoint SSTP serta pemetaan tujuan secara terarah. Pilih gateway baru dan jalankan penyiapan/verifikasi ulang.',
                'Jangan mengganti gateway_key langsung di database, menganggap perubahan DNS cukup, memakai hasil lama atau membatalkan pembayaran karena gateway gagal.') +
            table(['Batas kode saat ini', 'Makna'], [
                ['131.072 byte per berkas', 'Registry dan kebijakan dibatasi ukuran; sertifikat juga memakai ruang.'],
                ['128 peer per kebijakan pembaca Go', 'Batas parser. Batas byte dapat tercapai lebih dahulu; bukan kapasitas server yang dijamin.'],
                ['Satu gateway per penyiapan profil', 'Belum ada pembagian beban atau pemulihan lintas gateway otomatis.'],
            ]) + p('Panduan terperinci: <code>docs/network/GATEWAY_MANAGEMENT.md</code>. Berkas contoh berada pada <code>docs/network/examples/</code>. Uji boot/pemulihan dan kapasitas calon server tetap diperlukan sebelum penerimaan produksi.'),
            'Perluasan dan pemindahan memiliki pemeriksaan serta pemulihan yang jelas.', ['repo']),
    ];
}
