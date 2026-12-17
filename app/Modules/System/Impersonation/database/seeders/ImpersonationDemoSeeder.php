<?php

namespace App\Modules\System\Impersonation\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class ImpersonationDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Pengisi contoh impersonasi hanya untuk lokal/pengujian.');
        }
        $this->call(ImpersonationPermissionSeeder::class);
        // Akun contoh tenant disiapkan melalui OperatorOnboardingSeeder/OperatorStaffSeeder.
        // Riwayat dukungan hanya dibuat melalui sesi nyata dengan alasan dan operator tujuan.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        // Jangan membuat sesi keamanan palsu; riwayat muncul dari penerimaan/alur nyata.
    }
}
