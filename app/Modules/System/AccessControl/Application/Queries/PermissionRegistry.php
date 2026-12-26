<?php

namespace App\Modules\System\AccessControl\Application\Queries;

use App\Core\Features\ModuleAvailability;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;

class PermissionRegistry
{
    public function definitions(): array
    {
        $result = [];
        $availability = app(ModuleAvailability::class);
        foreach ($availability->manifests() as $key => $manifest) {
            if ($availability->active($key)) {
                foreach ($manifest['permissions'] as $permission) {
                    $result[$permission] = $manifest['key'];
                }
            }
        }
        ksort($result);

        return $result;
    }

    public function metadata(Permission $permission): array
    {
        $parts = explode('.', $permission->name);
        $action = array_pop($parts);
        $resource = implode('.', $parts);
        $labels = ['suspend' => 'Hentikan layanan', 'reconcile' => 'Periksa hasil jaringan', 'match' => 'Cocokkan langganan', 'approve' => 'Setujui pemetaan', 'release' => 'Lepas pemetaan', 'inspect' => 'Periksa kemampuan', 'discover' => 'Temukan data', 'diagnose' => 'Kelola diagnostik connector', 'cancel' => 'Batalkan tugas', 'pair' => 'Pasangkan', 'issue' => 'Terbitkan token', 'download' => 'Unduh program', 'submit' => 'Ajukan', 'review' => 'Periksa', 'prepare' => 'Siapkan', 'verify' => 'Verifikasi', 'activate' => 'Aktifkan', 'disable' => 'Nonaktifkan', 'billing' => 'Baca laporan', 'eligibility' => 'Baca kelayakan', 'receipt' => 'Lihat dan cetak kuitansi', 'proof' => 'Unduh bukti privat', 'generate' => 'Buat tagihan bulanan', 'publish' => 'Terbitkan tagihan', 'void' => 'Batalkan', 'change_status' => 'Ubah status bisnis', 'import' => 'Impor CSV', 'update_settings' => 'Ubah pengaturan terbatas', 'stop_any' => 'Hentikan sesi lain', 'manage' => 'Kelola', 'update_payment_methods' => 'Ubah metode pembayaran', 'view_sensitive' => 'Lihat rincian sensitif', 'view' => 'Lihat', 'create' => 'Buat', 'update' => 'Ubah', 'delete' => 'Hapus', 'restore' => 'Pulihkan', 'assign' => 'Tetapkan peran',
            'export' => 'Ekspor', 'bulk_update' => 'Ubah massal', 'bulk_read' => 'Tandai dibaca massal', 'revoke' => 'Cabut'];
        $resources = ['tenant.network-jobs' => 'Operasi pelanggan', 'platform.network-emergency' => 'Penahanan jaringan pusat', 'tenant.customer-access' => 'Akses pelanggan Android', 'tenant.routers' => 'Router', 'tenant.network-accounts' => 'Akun PPPoE', 'tenant.connector-jobs' => 'Tugas jaringan (diagnostik connector)', 'tenant.connectors' => 'Pemasangan Connector operator', 'platform.connectors' => 'Connector pusat', 'tenant.network-connections' => 'Koneksi jaringan operator', 'platform.network-connections' => 'Koneksi jaringan pusat', 'tenant.reports' => 'Laporan penagihan', 'tenant.billing' => 'Indikator penagihan', 'tenant.payments' => 'Pembayaran', 'tenant.invoices' => 'Tagihan', 'tenant.subscriptions' => 'Langganan', 'tenant.locations' => 'Lokasi pemasangan', 'tenant.packages' => 'Paket internet', 'tenant.customers' => 'Pelanggan', 'platform.support' => 'Dukungan operator', 'system.impersonation' => 'Impersonasi', 'tenant.members' => 'Pengguna Operator', 'platform.operators' => 'Operator platform', 'tenant.workspace' => 'Ruang Operator', 'tenant.settings' => 'Pengaturan Operator', 'system.login_logs' => 'Log Masuk', 'system.settings' => 'Pengaturan Global', 'system.features' => 'Penanda fitur', 'system.users' => 'Pengguna', 'system.roles' => 'Peran', 'system.permissions' => 'Izin', 'system.tokens' => 'Token API', 'system.audit' => 'Log audit', 'system.notifications' => 'Notifikasi'];

        return ['id' => $permission->id, 'name' => $permission->name, 'label' => $labels[$action] ?? $action,
            'group' => $resources[$resource] ?? $resource, 'module' => $this->definitions()[$permission->name] ?? null,
            'registered' => isset($this->definitions()[$permission->name])];
    }

    public function registeredIds(): array
    {
        return Permission::where('guard_name', 'web')->whereIn('name', array_keys($this->definitions()))->pluck('id')->all();
    }
}
