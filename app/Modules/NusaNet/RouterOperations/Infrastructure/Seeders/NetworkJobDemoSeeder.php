<?php

namespace App\Modules\NusaNet\RouterOperations\Infrastructure\Seeders;

use App\Modules\NusaNet\RouterOperations\Application\Actions\NetworkJobs;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkAccount;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkDecision;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJob;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NetworkJobDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        foreach (NetworkAccount::join('operators as op', 'op.id', '=', 'network_accounts.operator_id')->whereIn('op.code', ['DEMO-NUSANET', 'PEMBANDING-NUSANET'])->where('network_accounts.is_example', true)->select('network_accounts.*')->get() as $m) {
            DB::transaction(function () use ($m) {
                DB::table('operators')->where('id', $m->operator_id)->lockForUpdate()->firstOrFail();
                if (NetworkJob::where('network_account_id', $m->id)->exists()) {
                    return;
                }
                $actor = DB::table('operator_memberships')->where('operator_id', $m->operator_id)->where('role_key', 'owner')->where('status', 'ACTIVE')->orderBy('id')->value('user_id');
                if (! $actor) {
                    return;
                }
                $r = Router::findOrFail($m->router_id);
                $d = NetworkDecision::create(['operator_id' => $m->operator_id, 'network_account_id' => $m->id, 'revision' => 1, 'desired_disabled' => false]);
                $j = NetworkJob::create(['operator_id' => $m->operator_id, 'network_account_id' => $m->id, 'network_decision_id' => $d->id, 'router_id' => $r->id, 'network_connection_id' => $r->network_connection_id, 'connector_id' => $r->connector_id, 'requested_by' => $actor, 'transport' => $r->transport, 'operation' => 'VERIFY', 'phase' => 'VERIFY', 'status' => 'FAILED', 'decision_revision' => 1, 'desired_disabled' => false, 'snapshot' => ['is_example' => true, 'target' => ['ppp_username' => $m->ppp_username]], 'request_key' => (string) Str::uuid(), 'request_hash' => hash('sha256', 'example-'.$m->id), 'reason' => 'Contoh gagal aman; bukan hasil router dan tidak dapat dijalankan.', 'code' => 'EXAMPLE_ONLY', 'expires_at' => now(), 'created_at' => now(), 'finished_at' => now()]);
                $d->last_job_id = $j->id;
                $d->save();
                app(NetworkJobs::class)->event($j, 'example');
            });
        }
    }
}
