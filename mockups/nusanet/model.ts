export const roles = ['Owner', 'Admin', 'Kasir', 'Admin Jaringan', 'Super Admin', 'Super System'] as const;
export type Role = typeof roles[number];
export const tenantRoles: Role[] = ['Owner', 'Admin', 'Kasir', 'Admin Jaringan'];
export const platformRoles: Role[] = ['Super Admin', 'Super System'];
export const accents = ['default', 'clean-default', 'grey', 'stone', 'forest', 'ruby', 'quartz', 'aurora', 'cooper', 'safron', 'plum'] as const;
export type Accent = typeof accents[number];
export type Screen = { id: string; path: string; title: string; short: string; group: string; icon: string; roles: Role[]; nav?: boolean; description: string };
const ownerAdmin: Role[] = ['Owner', 'Admin'];
const finance: Role[] = ['Owner', 'Admin', 'Kasir'];
const network: Role[] = ['Owner', 'Admin Jaringan'];
export const screens: Screen[] = [
    { id: 'WS-T01', path: '/tenant/dashboard', title: 'Dasbor', short: 'Dasbor', group: 'Ruang kerja', icon: 'home', roles: tenantRoles, description: 'Ringkasan pelanggan, penagihan, dan kondisi jaringan operator Anda.' },
    { id: 'WS-T02', path: '/tenant/customers', title: 'Pelanggan', short: 'Pelanggan', group: 'Layanan', icon: 'users', roles: ownerAdmin, description: 'Kelola pelanggan dan temukan informasi layanan dalam satu tempat.' },
    { id: 'WS-T03', path: '/tenant/customer', title: 'Rincian pelanggan', short: 'Rincian pelanggan', group: 'Layanan', icon: 'user', roles: tenantRoles, nav: false, description: 'Profil, lokasi layanan, tagihan, dan keadaan jaringan pelanggan.' },
    { id: 'WS-T04', path: '/tenant/import', title: 'Impor pelanggan', short: 'Impor pelanggan', group: 'Layanan', icon: 'users', roles: ownerAdmin, nav: false, description: 'Periksa isi CSV dan selesaikan kesalahan sebelum menyimpan pelanggan.' },
    { id: 'WS-T05', path: '/tenant/packages', title: 'Paket internet', short: 'Paket internet', group: 'Layanan', icon: 'modules', roles: ownerAdmin, description: 'Paket bulanan tetap untuk setiap kebutuhan pelanggan.' },
    { id: 'WS-T06', path: '/tenant/subscriptions', title: 'Langganan', short: 'Langganan', group: 'Layanan', icon: 'modules', roles: [...ownerAdmin, 'Admin Jaringan'], description: 'Kelola layanan, paket, dan awal penagihan setiap lokasi.' },
    { id: 'WS-T07', path: '/tenant/invoices', title: 'Tagihan', short: 'Tagihan', group: 'Penagihan', icon: 'audit', roles: finance, description: 'Terbitkan tagihan bulanan dan pantau sisa yang perlu ditagih.' },
    { id: 'WS-T08', path: '/tenant/invoice', title: 'Rincian tagihan', short: 'Rincian tagihan', group: 'Penagihan', icon: 'audit', roles: finance, nav: false, description: 'Rincian tetap tagihan, riwayat pembayaran, dan kuitansi.' },
    { id: 'WS-T09', path: '/tenant/payments', title: 'Pembayaran', short: 'Pembayaran', group: 'Penagihan', icon: 'shield', roles: ['Owner', 'Kasir'], description: 'Penerimaan tunai dan transfer manual untuk satu tagihan.' },
    { id: 'WS-T10', path: '/tenant/billing-report', title: 'Laporan penagihan', short: 'Laporan penagihan', group: 'Penagihan', icon: 'health', roles: finance, description: 'Lihat penerimaan, sisa tagihan, dan umur tunggakan pada periode terpilih.' },
    { id: 'WS-T11', path: '/tenant/connections', title: 'Koneksi jaringan', short: 'Koneksi jaringan', group: 'Jaringan', icon: 'modules', roles: network, description: 'Pilih dan siapkan jalur koneksi yang sesuai untuk operator Anda.' },
    { id: 'WS-T12', path: '/tenant/connector', title: 'Pemasangan connector', short: 'Local Connector', group: 'Jaringan', icon: 'key', roles: network, description: 'Pasangkan connector lokal dan pantau koneksinya ke NusaNet.' },
    { id: 'WS-T13', path: '/tenant/routers', title: 'Router', short: 'Router', group: 'Jaringan', icon: 'modules', roles: network, description: 'Pantau RouterOS 6/7 dan hasil pemeriksaan terakhir.' },
    { id: 'WS-T14', path: '/tenant/pppoe', title: 'Akun PPPoE', short: 'Akun PPPoE', group: 'Jaringan', icon: 'key', roles: ['Admin Jaringan'], description: 'Temukan akun, periksa kecocokan, dan setujui pemetaan yang tepat.' },
    { id: 'WS-T15', path: '/tenant/jobs', title: 'Tugas jaringan', short: 'Tugas jaringan', group: 'Jaringan', icon: 'health', roles: network, description: 'Tinjau permintaan manual dan hasil pembacaan ulang dari router.' },
    { id: 'WS-T16', path: '/tenant/settings', title: 'Pengaturan operator', short: 'Pengaturan operator', group: 'Pengelolaan', icon: 'settings', roles: ownerAdmin, description: 'Profil usaha dan aturan penagihan khusus operator ini.' },
    { id: 'WS-T17', path: '/tenant/members', title: 'Pengguna tenant', short: 'Pengguna tenant', group: 'Pengelolaan', icon: 'users', roles: ownerAdmin, description: 'Kelola keanggotaan dengan empat peran tenant yang tetap.' },
    { id: 'WS-T18', path: '/tenant/exports', title: 'Laporan dan ekspor', short: 'Laporan dan ekspor', group: 'Pengelolaan', icon: 'audit', roles: tenantRoles, description: 'Siapkan dan unduh laporan sesuai cakupan peran Anda.' },
    { id: 'WS-P01', path: '/platform/dashboard', title: 'Dasbor platform', short: 'Dasbor platform', group: 'Platform', icon: 'home', roles: platformRoles, description: 'Gambaran operator, konektivitas, dan hal yang perlu diperhatikan pusat.' },
    { id: 'WS-P02', path: '/platform/operators', title: 'Operator', short: 'Operator', group: 'Platform', icon: 'modules', roles: platformRoles, description: 'Pendaftaran awal dan pengelolaan operator NusaNet.' },
    { id: 'WS-P03', path: '/platform/operator', title: 'Rincian operator', short: 'Rincian operator', group: 'Platform', icon: 'modules', roles: platformRoles, nav: false, description: 'Kesiapan aktivasi, profil, koneksi, dan dukungan terkontrol.' },
    { id: 'WS-P04', path: '/platform/connections', title: 'Koneksi jaringan', short: 'Koneksi jaringan', group: 'Platform', icon: 'health', roles: platformRoles, description: 'Tinjau pengajuan, verifikasi, dan aktivasi koneksi operator.' },
    { id: 'WS-P05', path: '/platform/connectors', title: 'Daftar connector', short: 'Daftar connector', group: 'Platform', icon: 'key', roles: platformRoles, description: 'Pantau instalasi, versi, dan sinyal berkala connector lintas operator.' },
    { id: 'WS-P06', path: '/platform/users', title: 'Pengguna platform', short: 'Pengguna platform', group: 'Sistem', icon: 'users', roles: platformRoles, description: 'Akun internal pusat, terpisah dari keanggotaan operator.' },
    { id: 'WS-P07', path: '/platform/access', title: 'Kontrol akses', short: 'Kontrol akses', group: 'Sistem', icon: 'shield', roles: ['Super System'], description: 'Peran platform yang dilindungi dan pratinjau hak efektif.' },
    { id: 'WS-P08', path: '/platform/settings', title: 'Pengaturan global & email', short: 'Pengaturan global', group: 'Sistem', icon: 'settings', roles: platformRoles, description: 'Pengaturan sistem bersama dan pengiriman email platform.' },
    { id: 'WS-P09', path: '/platform/backups', title: 'Pencadangan dan pemulihan', short: 'Cadangan & pemulihan', group: 'Sistem', icon: 'shield', roles: ['Super System'], description: 'Arsip platform, pemeriksaan integritas, dan pemulihan terkontrol.' },
    { id: 'WS-P10', path: '/platform/audit', title: 'Catatan audit dan login', short: 'Audit & login', group: 'Sistem', icon: 'audit', roles: platformRoles, description: 'Jejak pelaku asli, pelaku efektif, dan konteks operator.' },
    { id: 'WS-P11', path: '/platform/health', title: 'Kondisi sistem', short: 'Kondisi sistem', group: 'Sistem', icon: 'health', roles: platformRoles, description: 'Pantau komponen aplikasi dan jalur jaringan tanpa menebak keadaan router.' },
];
export type Operator = { id: string; code: string; name: string; area: string; owner: string; email: string; status: string };
export type Package = { id: string; operatorId: string; name: string; speed: string; price: number; status: string };
export type Customer = { id: string; operatorId: string; name: string; phone: string; address: string; area: string; packageId: string; status: string; service: string; username: string; mapping: string; router: string; network: string; session?: string; billingStart?: string; locations?: { id: string; label: string; address: string }[] };
export type Invoice = { id: string; operatorId: string; customerId: string; period: string; due: string; total: number; item: string; state: 'PUBLISHED' | 'DRAFT' | 'VOID' };
export type Payment = { id: string; operatorId: string; invoiceId: string; customerId: string; amount: number; method: string; date: string; status: 'CONFIRMED' | 'VOIDED'; note: string; actor: string };
export type Job = { id: string; operatorId: string; customerId: string; username: string; router: string; operation: string; status: string; reason: string; revision: number; observed: string; created: string };
export type Connection = { id: string; operatorId: string; name: string; mode: string; status: string; observed: string; routers: number };
export type Member = { id: string; operatorId: string; name: string; email: string; role: string; status: string };
export type ExportRecord = { id: string; operatorId: string; name: string; status: string; date: string; rows: number };
export type Audit = { id: string; operatorId: string; actor: string; effective: string; event: string; target: string; date: string; result: string };
export type Connector = { id:string; operatorId:string; connectionId:string; host:string; version:string; platform:string; status:string; observed:string; token:string };
export type RouterDevice = { id:string; operatorId:string; name:string; model:string; version:string; endpoint:string; connectionId:string; status:string; observed:string };
export type PlatformUser={id:string;name:string;email:string;role:string;status:string;lastLogin:string};
export type Backup={id:string;name:string;size:string;status:string;integrity:string;date:string;actor:string};
export type AccessRole={id:string;name:string;protected:boolean;permissions:string[]};
export type DemoData = { operators: Operator[]; packages: Package[]; customers: Customer[]; invoices: Invoice[]; payments: Payment[]; jobs: Job[]; connections: Connection[]; members: Member[]; exports: ExportRecord[]; audit: Audit[]; settings: Record<string, Record<string,string>>; connectors:Connector[]; routers:RouterDevice[];platformUsers:PlatformUser[];backups:Backup[];accessRoles:AccessRole[];globalSettings:Record<string,string> };
export const today = '2026-12-15';
export const money = (n: number) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(n);
export const date = (value: string) => new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(`${value.slice(0, 10)}T12:00:00`));
export const periodLabel = (value: string) => new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(new Date(`${value}-01T12:00:00`));
export const sum = (numbers: number[]) => numbers.reduce((total, n) => total + n, 0);
export const demoId = (prefix: string) => `${prefix}-${Date.now().toString(36).toUpperCase()}-${Math.random().toString(36).slice(2, 5).toUpperCase()}`;
export function paid(invoice: Invoice, payments: Payment[]) { return sum(payments.filter(p => p.invoiceId === invoice.id && p.status === 'CONFIRMED').map(p => p.amount)); }
export function outstanding(invoice: Invoice, payments: Payment[]) { return invoice.state === 'VOID' ? 0 : invoice.total - paid(invoice, payments); }
export function invoiceStatus(invoice: Invoice, payments: Payment[]) {
    if (invoice.state === 'VOID') return 'Dibatalkan';
    if (invoice.state === 'DRAFT') return 'Draf';
    const received = paid(invoice, payments);
    return received === invoice.total ? 'Lunas' : received > 0 ? 'Sebagian' : 'Belum dibayar';
}
export function initialData(): DemoData {
    const operators: Operator[] = [
        { id: 'NN', code: 'NN-001', name: 'NayanikaNet', area: 'Sukamaju, Yogyakarta', owner: 'Arif Pratama', email: 'arif@example.test', status: 'Aktif' },
        { id: 'BN', code: 'BN-002', name: 'BumiNet', area: 'Tegalrejo, Yogyakarta', owner: 'Dina Maharani', email: 'dina@example.test', status: 'Aktif' },
        { id: 'SN', code: 'SN-003', name: 'SagaraNet', area: 'Bantul, Yogyakarta', owner: 'Hendra Saputra', email: 'hendra@example.test', status: 'Menunggu aktivasi' },
    ];
    const names = ['Budi Santoso', 'Siti Aminah', 'Agus Setiawan', 'Rina Wulandari', 'Dedi Kurniawan', 'Lina Marlina', 'Ahmad Fauzi', 'Dewi Lestari', 'Bambang Wijaya', 'Nur Aisyah', 'Eko Prasetyo', 'Wati Handayani', 'Rizky Ramadhan', 'Putri Anggraini', 'Dwi Saputra', 'Sri Wahyuni', 'Andi Nugroho', 'Maya Sari', 'Fajar Hidayat', 'Ratna Dewi', 'Yudi Hartono', 'Fitri Amelia', 'Gilang Permana', 'Tika Puspita'];
    const packages = operators.flatMap(o => [
        { id: `${o.id}-PK01`, operatorId: o.id, name: 'Rumah Hemat', speed: '20 Mbps', price: 150000, status: 'Aktif' },
        { id: `${o.id}-PK02`, operatorId: o.id, name: 'Keluarga Nyaman', speed: '35 Mbps', price: 200000, status: 'Aktif' },
        { id: `${o.id}-PK03`, operatorId: o.id, name: 'Rumah Prima', speed: '50 Mbps', price: 250000, status: 'Aktif' },
    ]);
    const customers: Customer[] = operators.slice(0, 2).flatMap(o => names.map((name, i) => ({
        id: `${o.id}-${String(i + 1).padStart(4, '0')}`, operatorId: o.id, name: o.id === 'BN' ? `${names[(i + 9) % names.length]}` : name,
        phone: `08xx-xxxx-${String(i + 1001)}`, address: `Jl. Melati No. ${i + 1}, RT ${i % 3 + 1}/RW 04`, area: i % 3 === 0 ? 'Melati' : i % 3 === 1 ? 'Kenanga' : 'Mawar', packageId: `${o.id}-PK0${i % 3 + 1}`, status: i === 23 ? 'Diarsipkan' : 'Aktif',
        service: i === 23 ? 'Diakhiri' : i === 21 ? 'Tertunda' : i % 8 === 0 ? 'Dihentikan sementara' : 'Aktif', username: `${name.toLowerCase().split(' ')[0]}.${i + 1}`, mapping: i === 21 ? 'Belum dipetakan' : i === 22 ? 'Konflik' : 'MANAGED', router: i === 19 ? 'RTR-02' : 'RTR-01', network: i === 19 ? 'Tidak diketahui' : i % 8 === 0 ? 'Akun dinonaktifkan' : 'Akun aktif',
    })));
    const invoices: Invoice[] = customers.filter(c => c.service !== 'Diakhiri' && c.service !== 'Tertunda').map(c => ({ id: `INV/${c.operatorId}/202612/${c.id.split('-')[1]}`, operatorId: c.operatorId, customerId: c.id, period: '2026-12', due: '2026-12-10', total: packages.find(p => p.id === c.packageId)!.price, item: packages.find(p => p.id === c.packageId)!.name, state: 'PUBLISHED' }));
    const payments: Payment[] = invoices.flatMap((invoice, i) => i % 3 === 0 ? [] : [{ id: `KWT/${invoice.operatorId}/202612/${String(i + 1).padStart(4, '0')}`, operatorId: invoice.operatorId, invoiceId: invoice.id, customerId: invoice.customerId, amount: i % 3 === 1 ? invoice.total : 50000, method: i % 2 === 0 ? 'Tunai' : 'Transfer manual', date: '2026-12-12', status: 'CONFIRMED' as const, note: 'Pembayaran contoh periode Desember', actor: 'Nadia Putri · Kasir' }]);
    const jobs: Job[] = [
        { id: 'JOB-NN-0142', operatorId: 'NN', customerId: 'NN-0001', username: 'budi.1', router: 'RTR-01', operation: 'Suspend', status: 'Terverifikasi', reason: 'Permintaan penghentian manual pelanggan', revision: 3, observed: 'disabled=yes; sesi aktif=0 · 15 Des, 08.14', created: today },
        { id: 'JOB-NN-0143', operatorId: 'NN', customerId: 'NN-0020', username: 'ratna.20', router: 'RTR-02', operation: 'Restore', status: 'Menunggu koneksi', reason: 'Pelunasan telah diperiksa, menunggu router terjangkau', revision: 4, observed: 'UNKNOWN · router tidak terjangkau; belum ada read-back', created: today },
        { id: 'JOB-BN-0081', operatorId: 'BN', customerId: 'BN-0001', username: 'budi.1', router: 'RTR-01', operation: 'Suspend', status: 'Terverifikasi', reason: 'Permintaan pelanggan', revision: 2, observed: 'disabled=yes; sesi aktif=0', created: today },
    ];
    const connections: Connection[] = [
        { id: 'CON-NN-01', operatorId: 'NN', name: 'Koneksi utama Sukamaju', mode: 'Local Connector', status: 'Aktif', observed: '15 Des 2026, 09.42 WIB', routers: 2 },
        { id: 'CON-BN-01', operatorId: 'BN', name: 'Koneksi utama Tegalrejo', mode: 'Local Connector', status: 'Menurun', observed: '15 Des 2026, 09.35 WIB', routers: 1 },
        { id: 'CON-SN-01', operatorId: 'SN', name: 'Pengajuan SagaraNet', mode: 'Secure Tunnel', status: 'Menunggu persetujuan', observed: 'Belum diverifikasi', routers: 0 },
    ];
    const members: Member[] = operators.flatMap(o => [
        { id: `${o.id}-M01`, operatorId: o.id, name: o.owner, email: o.email, role: 'Owner', status: 'Aktif' },
        { id: `${o.id}-M02`, operatorId: o.id, name: 'Nadia Putri', email: `nadia.${o.id.toLowerCase()}@example.test`, role: 'Kasir', status: 'Aktif' },
        { id: `${o.id}-M03`, operatorId: o.id, name: 'Raka Saputra', email: `raka.${o.id.toLowerCase()}@example.test`, role: 'Admin Jaringan', status: 'Aktif' },
        { id: `${o.id}-M04`, operatorId: o.id, name: 'Intan Permata', email: `intan.${o.id.toLowerCase()}@example.test`, role: 'Admin', status: 'Menunggu aktivasi' },
    ]);
    const exports: ExportRecord[] = [{ id: 'EXP-NN-012', operatorId: 'NN', name: 'Tagihan Desember 2026', status: 'Siap', date: today, rows: invoices.filter(i => i.operatorId === 'NN').length }, { id: 'EXP-NN-011', operatorId: 'NN', name: 'Pelanggan November 2026', status: 'Kedaluwarsa', date: '2026-11-30', rows: 24 }];
    const audit: Audit[] = [{ id: 'AUD-0182', operatorId: 'NN', actor: 'Raka Saputra', effective: 'Raka Saputra', event: 'network.suspend_verified', target: 'JOB-NN-0142', date: '15 Des, 08.14', result: 'Terverifikasi' }, { id: 'AUD-0181', operatorId: 'NN', actor: 'Nadia Putri', effective: 'Nadia Putri', event: 'payment.confirmed', target: payments[0].id, date: '12 Des, 14.22', result: 'Terkonfirmasi' }];
    const settings=Object.fromEntries(operators.map(o=>[o.id,{name:o.name,address:o.area,phone:'08xx-xxxx-xxxx',timezone:'Asia/Jakarta',issueDay:'1',dueDay:'10',grace:'3',invoicePrefix:'INV',receiptPrefix:'KWT',footer:'Terima kasih telah menggunakan layanan kami.',cash:'Tunai',transfer:'Transfer manual',bank:'Bank contoh · informasi rekening belum diisi',defaultMode:'Local Connector'}]));
    const connectors:Connector[]=operators.slice(0,2).map(o=>({id:'INS-'+o.id+'-01',operatorId:o.id,connectionId:'CON-'+o.id+'-01',host:o.id==='NN'?'gateway-sukamaju':'gateway-tegalrejo',version:'1.0.0',platform:'Linux x64',status:o.id==='NN'?'Terhubung':'Usang',observed:o.id==='NN'?'15 Des 2026, 09.42 WIB':'15 Des 2026, 09.35 WIB',token:''}));
    const routers:RouterDevice[]=operators.slice(0,2).flatMap(o=>[{id:o.id+'-RTR-01',operatorId:o.id,name:'RTR-01',model:'MikroTik hEX',version:'7.20.6',endpoint:'Referensi lokal: router-utama',connectionId:'CON-'+o.id+'-01',status:'Didukung',observed:'15 Des, 09.42 WIB'},{id:o.id+'-RTR-02',operatorId:o.id,name:'RTR-02',model:'MikroTik RB750Gr3',version:'6.49.19',endpoint:'Referensi lokal: router-timur',connectionId:'CON-'+o.id+'-01',status:'Tidak diketahui',observed:'15 Des, 08.10 WIB'}]);
    const platformUsers:PlatformUser[]=[{id:'USR-P01',name:'Admin NusaNet',email:'pusat@example.test',role:'Super System',status:'Aktif',lastLogin:'15 Des, 09.00'},{id:'USR-P02',name:'Aulia Rahma',email:'aulia@example.test',role:'Super Admin',status:'Aktif',lastLogin:'15 Des, 09.12'},{id:'USR-P03',name:'Farhan Akbar',email:'farhan@example.test',role:'Super Admin',status:'Menunggu aktivasi',lastLogin:'Belum masuk'}];
    const backups:Backup[]=[{id:'BKP-015',name:'nusanet-2026-12-15-0200',size:'128 MB',status:'Selesai',integrity:'Terverifikasi',date:today,actor:'Penjadwal contoh'},{id:'BKP-014',name:'nusanet-2026-12-14-0200',size:'126 MB',status:'Selesai',integrity:'Terverifikasi',date:'2026-12-14',actor:'Penjadwal contoh'}];
    const accessRoles:AccessRole[]=[{id:'super-system',name:'Super System',protected:true,permissions:['platform.operators.manage','platform.connections.manage','system.users.manage','system.access.manage','system.settings.manage','system.backups.manage','system.audit.view','system.health.view']},{id:'super-admin',name:'Super Admin',protected:true,permissions:['platform.operators.manage','platform.connections.manage','system.users.manage','system.audit.view','system.health.view']}];
    const globalSettings={name:'NusaNet Cloud',timezone:'Asia/Jakarta',searchMin:'3',pageSize:'10',emailSender:'NusaNet Cloud',emailAddress:'noreply@example.test',emailHost:'127.0.0.1',emailPort:'1025',emailActivation:'Aktif'};
    return { operators, packages, customers, invoices, payments, jobs, connections, members, exports, audit, settings, connectors, routers, platformUsers, backups, accessRoles, globalSettings };
}
