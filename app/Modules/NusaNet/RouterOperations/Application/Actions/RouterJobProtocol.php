<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Actions;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\LocalConnector\Application\Actions\ConnectorRequests;
use App\Modules\NusaNet\LocalConnector\Application\Queries\ConnectorCondition;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\RouterReadJob;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class RouterJobProtocol
{
    private function actorAllowed(RouterReadJob $j): bool
    {
        try {
            $u = User::find($j->requested_by);
            if (! $u) {
                return false;
            }
            $ctx = app(ResolveOperatorContext::class)->resolve($u, $j->operator_id);

            return Gate::forUser($u)->allows($j->type === 'PPP_DISCOVER' ? 'discover' : 'inspect', [Router::class, $ctx]);
        } catch (AuthorizationException) {
            return false;
        }
    }

    private function offer(RouterReadJob $j, Router $r): array
    {
        return $j->only('id', 'type', 'operator_id', 'network_connection_id', 'connector_id', 'profile_revision', 'connector_revision', 'router_id', 'router_revision', 'lease_id') + ['reference' => $r->reference, 'expires_at' => $j->expires_at->toIso8601String(), 'leased_until' => $j->leased_until->toIso8601String(), 'acknowledged' => $j->acknowledged_at !== null];
    }

    public function execute(string $op, array $input, string $credential): array
    {
        abort_unless(app(ModuleAvailability::class)->active('nusanet.router-operations'), 403);

        return app(ConnectorRequests::class)->execute('router-'.$op, $input, $credential, function ($c, $p, $d, $cached) use ($op) {
            $query = RouterReadJob::where('connector_id', $c->id)->where('operator_id', $c->operator_id)->where('network_connection_id', $p->id);
            $j = $op === 'lease' ? ($cached ? ($cached['job'] ? $query->find($cached['job']['id']) : null) : $query->whereIn('status', ['PENDING', 'VALIDATING', 'RUNNING'])->orderBy('created_at')->orderBy('id')->first()) : $query->findOrFail($d['job_id']);
            if (! $j) {
                return ['job' => null];
            }
            abort_unless($p->status === 'ACTIVE', 409);
            // Transport mengunci operator/profil/connector sebelum router/tugas.
            $r = Router::where('operator_id', $c->operator_id)->lockForUpdate()->findOrFail($j->router_id);
            $j = RouterReadJob::lockForUpdate()->findOrFail($j->id);
            $current = $j->connector_revision === $c->revision && $j->profile_revision === $p->revision && $j->router_revision === $r->revision && $r->latest_job_id === $j->id && $this->actorAllowed($j);
            if (! $current) {
                if (in_array($j->status, ['PENDING', 'VALIDATING', 'RUNNING'], true)) {
                    $j->status = 'SUPERSEDED';
                    $j->code = 'DECISION_CHANGED';
                    $j->finished_at = now();
                    $j->save();
                    app(ManageRouters::class)->event($r, 'superseded', null, $j->id);
                }
                if ($op === 'lease') {
                    return ['job' => null];
                }
                abort(409);
            }
            $hash = hash('sha256', ConnectorRequests::json($d));
            if ($op === 'result' && $j->result_hash) {
                abort_unless($j->lease_id === $d['lease_id'] && hash_equals($j->result_hash, $hash), 409);

                return $cached ?? ['accepted' => true, 'job_id' => $j->id, 'state' => $j->status, 'code' => $j->code];
            }
            if (! in_array($j->status, ['PENDING', 'VALIDATING', 'RUNNING'], true)) {
                if ($op === 'lease') {
                    return ['job' => null];
                }
                abort(409);
            }
            if ($j->expires_at->isPast() || $j->leased_until?->isPast()) {
                if ($j->acknowledged_at || $j->expires_at->isPast()) {
                    $j->status = $j->acknowledged_at ? 'VERIFYING' : 'FAILED';
                    $j->code = $j->acknowledged_at ? 'EXECUTION_UNKNOWN' : 'JOB_EXPIRED';
                    $j->finished_at = now();
                    $j->save();
                    app(ManageRouters::class)->event($r, 'expired', null, $j->id);

                    return $op === 'lease' ? ['job' => null] : ['accepted' => false, 'job_id' => $j->id, 'state' => $j->status, 'code' => $j->code];
                }
                $j->lease_id = null;
                $j->leased_until = null;
                $j->status = 'PENDING';
                $j->save();
            }
            abort_unless(ConnectorCondition::allowsWrites($c), 409);
            if ($op === 'lease') {
                if ($cached) {
                    abort_unless($cached['job']['lease_id'] === $j->lease_id, 409);

                    return $cached;
                }
                if (! $j->lease_id) {
                    $j->lease_id = (string) Str::uuid();
                    $j->leased_until = now()->addSeconds(60)->min($j->expires_at);
                    $j->status = 'VALIDATING';
                    $j->attempts++;
                    $j->save();
                    app(ManageRouters::class)->event($r, 'leased', null, $j->id);
                }

                return ['job' => $this->offer($j, $r)];
            }
            abort_unless($j->lease_id === $d['lease_id'], 409);
            if ($cached) {
                return $cached;
            }
            if ($op === 'ack') {
                if (! $j->acknowledged_at) {
                    $j->acknowledged_at = now();
                    $j->status = 'RUNNING';
                    $j->save();
                    app(ManageRouters::class)->event($r, 'acknowledged', null, $j->id);
                }
            } else {
                abort_unless($j->status === 'RUNNING' && $j->acknowledged_at, 409);
                $code = $d['code'];
                $obs = $d['observation'];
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

            return ['accepted' => true, 'job_id' => $j->id, 'state' => $j->status, 'code' => $j->code];
        }, fn ($raw) => app(RouterPayload::class)->normalize($op, $raw));
    }
}
