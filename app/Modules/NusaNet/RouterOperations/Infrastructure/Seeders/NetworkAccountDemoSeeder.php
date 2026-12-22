<?php

namespace App\Modules\NusaNet\RouterOperations\Infrastructure\Seeders;

use App\Modules\NusaNet\RouterOperations\Application\Actions\ManageNetworkAccounts;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NetworkAccountDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        // Hanya router CONTOH yang belum diuji dan langganan CONTOH, tanpa pengamatan palsu.
        $targets = DB::table('routers as r')->join('operators as op', 'op.id', '=', 'r.operator_id')
            ->join('customers as c', 'c.operator_id', '=', 'op.id')->join('subscriptions as s', fn ($j) => $j->on('s.operator_id', '=', 'op.id')->on('s.customer_id', '=', 'c.id'))
            ->whereIn('op.code', ['DEMO-NUSANET', 'PEMBANDING-NUSANET'])->where('r.reference', 'contoh-belum-diuji')->where('r.name', 'Contoh router - belum diuji')->whereNull('r.observation_id')->where('c.customer_number', 'CONTOH-001')
            ->orderBy('s.id')->get(['r.id as router_id', 'r.operator_id', 's.id as subscription_id', 's.revision']);
        foreach ($targets->unique('operator_id') as $t) {
            DB::transaction(function () use ($t) {
                DB::table('operators')->where('id', $t->operator_id)->lockForUpdate()->first();
                if (NetworkAccount::where('operator_id', $t->operator_id)->where('is_example', true)->exists()) {
                    return;
                }
                $m = NetworkAccount::create(['operator_id' => $t->operator_id, 'router_id' => $t->router_id, 'subscription_id' => $t->subscription_id, 'subscription_revision' => $t->revision, 'ppp_username' => 'contoh-pemetaan-dilepas', 'status' => 'RELEASED', 'evidence_hash' => hash('sha256', 'contoh-tanpa-pengamatan'), 'managed_fields' => ['disabled'], 'is_example' => true, 'reason' => 'Contoh riwayat dilepas; bukan hasil perangkat dan tidak pernah dikelola.']);
                app(ManageNetworkAccounts::class)->event($m, null, ['action' => 'example', 'request_key' => (string) Str::uuid()], hash('sha256', 'contoh-'.$t->operator_id));
            });
        }
    }
}
