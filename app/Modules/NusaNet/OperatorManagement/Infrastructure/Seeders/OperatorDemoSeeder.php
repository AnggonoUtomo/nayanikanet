<?php

namespace App\Modules\NusaNet\OperatorManagement\Infrastructure\Seeders;

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OperatorDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \LogicException('Data contoh operator hanya untuk lingkungan lokal atau pengujian.');
        }
        DB::transaction(function (): void {
            $operator = Operator::firstOrCreate(['code' => 'DEMO-NUSANET'], ['name' => 'Operator Contoh NusaNet', 'status' => 'DRAFT', 'timezone' => 'Asia/Jakarta']);
            foreach (['billing.issue_day' => 1, 'billing.due_day' => 10, 'billing.grace_days' => 0] as $key => $value) {
                OperatorSetting::firstOrCreate(['operator_id' => $operator->id, 'key' => $key], ['type' => 'integer', 'value' => $value]);
            }
        });
    }
}
