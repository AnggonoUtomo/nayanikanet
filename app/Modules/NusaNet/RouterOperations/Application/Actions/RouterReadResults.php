<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Actions;

use App\Modules\NusaNet\NetworkConnection\Application\Actions\ConnectionSwitches;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\RouterReadJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RouterReadResults
{
    public function accept(Router $r, RouterReadJob $j, string $code, ?array $obs, string $hash): void
    {
        if ($j->connection_switch_id) {
            app(ConnectionSwitches::class)->accept($r, $j, $code, $obs, $hash);

            return;
        }
        if ($obs && $j->type === 'ROUTER_INSPECT') {
            abort_unless($obs['profiles'] === [] && $obs['secrets'] === [] && $obs['active'] === [], 422);
        }
        if ($obs && $obs['fingerprint'] !== '') {
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?,0))', [$obs['fingerprint']]);
            if (($r->fingerprint && ! hash_equals($r->fingerprint, $obs['fingerprint'])) || Router::where('fingerprint', $obs['fingerprint'])->whereKeyNot($r->id)->exists()) {
                $code = 'IDENTITY_CONFLICT';
                $obs = null;
            } else {
                $r->fingerprint = $obs['fingerprint'];
            }
        }
        // Matriks perangkat belum tervalidasi; pembacaan berhasil tetap LIMITED.
        $r->status = match ($code) {
            'COMPLETED','IDENTITY_UNAVAILABLE' => 'LIMITED','IDENTITY_CONFLICT' => 'CONFLICT','UNSUPPORTED_VERSION','UNSUPPORTED_AUTH' => 'UNSUPPORTED',default => 'UNREACHABLE'
        };
        $oid = (string) Str::ulid();
        DB::table('router_observations')->insert(['id' => $oid, 'operator_id' => $r->operator_id, 'router_id' => $r->id, 'job_id' => $j->id, 'code' => $code, 'data' => $obs ? json_encode($obs) : null, 'observed_at' => now()->toIso8601String()]);
        $r->observation_id = $oid;
        $r->observed_at = now();
        $r->save();
        $j->status = $code === 'COMPLETED' ? 'SUCCEEDED' : ($code === 'EXECUTION_UNKNOWN' ? 'VERIFYING' : 'FAILED');
        $j->code = $code;
        $j->result_hash = $hash;
        $j->finished_at = now();
        $j->save();
        app(ManageRouters::class)->event($r, 'observed', null, $j->id);
    }
}
