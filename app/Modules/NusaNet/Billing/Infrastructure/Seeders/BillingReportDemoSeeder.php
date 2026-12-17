<?php

namespace App\Modules\NusaNet\Billing\Infrastructure\Seeders;

use Illuminate\Database\Seeder;

class BillingReportDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \LogicException('Contoh laporan hanya untuk lokal atau pengujian.');
        }
        $this->call(PaymentDemoSeeder::class);
    }
}
