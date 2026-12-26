<?php

namespace App\Modules\NusaNet\NetworkConnection\Application\Actions;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageInstallations;
use App\Modules\NusaNet\LocalConnector\Application\Queries\ConnectorCondition;
use App\Modules\NusaNet\NetworkConnection\Domain\ReadOnlyRouterPolicy;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\ConnectionSwitch;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\RouterOperations\Application\Actions\ManageRouters;
use App\Modules\NusaNet\RouterOperations\Application\Actions\RouterPayload;
use App\Modules\NusaNet\RouterOperations\Application\Queries\NetworkAccountEvidence;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Jobs\ReadDirectRouter;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Jobs\ReadTunnelRouter;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJob;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\RouterReadJob;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ConnectionSwitches
{
    public const BINDING = ['network_connection_id', 'connector_id', 'transport', 'tunnel_provision_id', 'tunnel_revision', 'direct_provision_id', 'direct_revision', 'reference'];

    public static function binding(Router $r): array
    {
        return array_replace(array_fill_keys(self::BINDING, null), $r->only(self::BINDING));
    }

    private static function targetBinding($p, $c, $t, string $reference): array
    {
        return ['network_connection_id' => $p->id, 'connector_id' => $c?->id, 'transport' => $p->mode, 'reference' => $reference,
            'tunnel_provision_id' => $p->mode === 'secure_tunnel' ? $t?->id : null, 'tunnel_revision' => $p->mode === 'secure_tunnel' ? $t?->binding_revision : null,
            'direct_provision_id' => $p->mode === 'direct_api_ssl' ? $t?->id : null, 'direct_revision' => $p->mode === 'direct_api_ssl' ? $t?->binding_revision : null];
    }

    private static function same(array $a, array $b): bool
    {
        ksort($a);
        ksort($b);

        return $a === $b;
    }

    public function request(User $actor, OperatorContext $ctx, string $router, array $input): ConnectionSwitch
    {
        abort_unless(app(ModuleAvailability::class)->active('nusanet.router-operations'), 403);
        Gate::forUser($actor)->authorize('tenantCreate', [NetworkConnection::class, $ctx]);
        $d = app(ManageInstallations::class)->validate($input, ['revision', 'network_connection_id', 'connector_id', 'reference', 'reason', 'request_key'], [
            'revision' => 'required|integer|min:1', 'network_connection_id' => 'required|ulid', 'connector_id' => 'present|nullable|ulid',
            'reference' => 'required|regex:/^[a-z0-9][a-z0-9_-]{0,63}$/D', 'reason' => 'required|string|min:5|max:500', 'request_key' => 'required|uuid']);
        if (mb_strlen(trim($d['reason'])) < 5) {
            throw ValidationException::withMessages(['reason' => 'Alasan minimal lima karakter.']);
        }
        $hash = hash('sha256', json_encode([$actor->id, $ctx->operatorId, $router, $d], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($actor, $ctx, $router, $d, $hash) {
            Operator::whereKey($ctx->operatorId)->lockForUpdate()->firstOrFail();
            abort_if(NetworkJob::where('operator_id', $ctx->operatorId)->where('router_id', $router)->whereIn('status', NetworkJob::OPEN)->exists(), 409, 'Selesaikan atau periksa tugas jaringan sebelum memindahkan koneksi.');
            Gate::forUser($actor)->authorize('tenantCreate', [NetworkConnection::class, $ctx]);
            if ($old = ConnectionSwitch::where('operator_id', $ctx->operatorId)->where('request_key', $d['request_key'])->first()) {
                abort_unless(hash_equals($old->request_hash, $hash), 409);

                return $old;
            }
            [$p, $c, $t] = app(RouterAccessGateway::class)->lock($ctx->operatorId, $d['network_connection_id'], $d['connector_id']);
            abort_if($c && ! ConnectorCondition::allowsWrites($c), 409);
            $r = Router::where('operator_id', $ctx->operatorId)->lockForUpdate()->findOrFail($router);
            abort_unless($r->revision === (int) $d['revision'] && $r->network_connection_id !== $p->id, 409);
            $duplicate = $t ? Router::where($p->mode === 'direct_api_ssl' ? 'direct_provision_id' : 'tunnel_provision_id', $t->id)->whereKeyNot($r->id)->exists()
                : Router::where('connector_id', $c->id)->where('reference', $d['reference'])->whereKeyNot($r->id)->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['network_connection_id' => 'Target sudah terikat pada router lain. Jangan mendaftarkan router duplikat untuk berpindah koneksi.']);
            }
            abort_if(RouterReadJob::where('router_id', $r->id)->whereIn('status', ['PENDING', 'VALIDATING', 'RUNNING'])->exists()
                || ConnectionSwitch::where('router_id', $r->id)->whereIn('status', ['PENDING_READ', 'READY', 'APPLYING'])->exists(), 409);
            $e = app(NetworkAccountEvidence::class)->read($r);
            if (! $e['ready']) {
                throw ValidationException::withMessages(['router' => 'Perbarui pembacaan data PPP pada koneksi lama terlebih dahulu.']);
            }
            $to = self::targetBinding($p, $c, $t, $d['reference']);
            $s = ConnectionSwitch::create(['operator_id' => $r->operator_id, 'router_id' => $r->id, 'from_binding' => self::binding($r), 'to_binding' => $to,
                'router_revision' => $r->revision, 'source_observation_id' => $e['observation_id'], 'requested_by' => $actor->id, 'reason' => $d['reason'],
                'request_key' => $d['request_key'], 'request_hash' => $hash, 'expires_at' => now()->addMinutes(5)]);
            $j = RouterReadJob::create(['operator_id' => $r->operator_id, 'router_id' => $r->id, 'connector_id' => $c?->id, 'network_connection_id' => $p->id,
                'type' => 'PPP_DISCOVER', 'requested_by' => $actor->id, 'reason' => $d['reason'], 'request_key' => (string) Str::uuid(), 'request_hash' => $hash,
                'router_revision' => $r->revision + 1, 'profile_revision' => $p->revision, 'connector_revision' => $c?->revision, 'expires_at' => $s->expires_at,
                'connection_switch_id' => $s->id, ...array_intersect_key($to, array_flip(['transport', 'tunnel_provision_id', 'tunnel_revision', 'direct_provision_id', 'direct_revision']))]);
            $s->candidate_job_id = $j->id;
            $s->save();
            $this->event($s, $actor, 'requested');
            if ($p->mode === 'direct_api_ssl') {
                ReadDirectRouter::dispatch($j->id)->onConnection('database')->afterCommit();
            }
            if ($p->mode === 'secure_tunnel') {
                ReadTunnelRouter::dispatch($j->id)->onConnection('database')->afterCommit();
            }

            return $s;
        });
    }

    /** Dipanggil sesudah operator/profil/router/tugas terkunci; tidak melakukan akses jaringan. */
    public function current(RouterReadJob $j, Router $r, $p, $c, $t): bool
    {
        $s = ConnectionSwitch::where('operator_id', $r->operator_id)->lockForUpdate()->find($j->connection_switch_id);

        return $s && $s->status === 'PENDING_READ' && ! $s->expires_at->isPast() && $s->router_id === $r->id && $s->candidate_job_id === $j->id
            && $j->transport === $p->mode && $j->network_connection_id === $p->id && $j->connector_id === $c?->id
            && self::same(array_intersect_key($j->toArray(), array_flip(['transport', 'tunnel_provision_id', 'tunnel_revision', 'direct_provision_id', 'direct_revision'])), array_intersect_key($s->to_binding, array_flip(['transport', 'tunnel_provision_id', 'tunnel_revision', 'direct_provision_id', 'direct_revision'])))
            && $s->router_revision === $r->revision && $j->router_revision === $r->revision + 1 && $r->observation_id === $s->source_observation_id
            && self::same($s->from_binding, self::binding($r)) && self::same($s->to_binding, self::targetBinding($p, $c, $t, $s->to_binding['reference']))
            && $j->profile_revision === $p->revision && $j->connector_revision === $c?->revision;
    }

    public function cancelPending(Router $r, ?User $actor = null): void
    {
        foreach (ConnectionSwitch::where('operator_id', $r->operator_id)->where('router_id', $r->id)->whereIn('status', ['PENDING_READ', 'READY'])->lockForUpdate()->get() as $s) {
            $s->status = 'CANCELLED';
            $s->save();
            $this->event($s, $actor, 'cancelled');
        }
    }

    public function cancel(User $actor, OperatorContext $ctx, string $id, string $reason): void
    {
        Gate::forUser($actor)->authorize('tenantCreate', [NetworkConnection::class, $ctx]);
        validator(['reason' => trim($reason)], ['reason' => 'required|string|min:5|max:500'])->validate();
        DB::transaction(function () use ($actor, $ctx, $id, $reason) {
            Operator::whereKey($ctx->operatorId)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('tenantCreate', [NetworkConnection::class, $ctx]);
            $seed = ConnectionSwitch::where('operator_id', $ctx->operatorId)->findOrFail($id);
            $r = Router::where('operator_id', $ctx->operatorId)->lockForUpdate()->findOrFail($seed->router_id);
            $s = ConnectionSwitch::where('operator_id', $ctx->operatorId)->lockForUpdate()->findOrFail($id);
            abort_unless(in_array($s->status, ['PENDING_READ', 'READY'], true), 409);
            RouterReadJob::whereKey($s->candidate_job_id)->whereIn('status', ['PENDING', 'VALIDATING', 'RUNNING'])->update(['status' => 'SUPERSEDED', 'code' => 'DECISION_CHANGED', 'finished_at' => now()]);
            $s->forceFill(['status' => 'CANCELLED', 'reviewed_by' => $actor->id, 'review_reason' => $reason])->save();
            $this->event($s, $actor, 'cancelled');
        });
    }

    private function equivalent(array $a, array $b): bool
    {
        $projection = function (array $o): array {
            $result = array_intersect_key($o, array_flip(['fingerprint', 'version', 'model', 'architecture', 'capabilities']));
            foreach (['profiles' => ['name'], 'secrets' => ['name', 'profile', 'service', 'disabled'], 'active' => ['name', 'service']] as $key => $fields) {
                $rows = array_map(function ($r) use ($fields) {
                    $v = array_intersect_key($r, array_flip($fields));
                    ksort($v);

                    return json_encode($v, JSON_THROW_ON_ERROR);
                }, $o[$key] ?? []);
                sort($rows);
                $result[$key] = $rows;
            }
            ksort($result);

            return RouterPayload::canonical($result);
        };

        return ! empty($a['fingerprint']) && ReadOnlyRouterPolicy::allows($a['permissions'] ?? '') && ReadOnlyRouterPolicy::allows($b['permissions'] ?? '')
            && $projection($a) === $projection($b);
    }

    private function observation(string $id, Router $r): ?object
    {
        return DB::table('router_observations')->where('operator_id', $r->operator_id)->where('router_id', $r->id)->where('id', $id)->first();
    }

    public function accept(Router $r, RouterReadJob $j, string $code, ?array $o, string $hash): void
    {
        $s = ConnectionSwitch::where('operator_id', $r->operator_id)->lockForUpdate()->findOrFail($j->connection_switch_id);
        abort_unless($s->status === 'PENDING_READ' && $s->candidate_job_id === $j->id && $s->router_revision === $r->revision, 409);
        $source = $this->observation($s->source_observation_id, $r);
        $ready = $code === 'COMPLETED' && $o && $source && CarbonImmutable::parse($source->observed_at)->between(now()->subMinutes(5), now()->addSeconds(30))
            && $this->equivalent(json_decode($source->data ?? '[]', true), $o);
        if (! $ready) {
            $code = $o && ($o['fingerprint'] ?? '') !== $r->fingerprint ? 'IDENTITY_CONFLICT' : 'EXECUTION_UNKNOWN';
            $o = null;
        }
        $oid = (string) Str::ulid();
        DB::table('router_observations')->insert(['id' => $oid, 'operator_id' => $r->operator_id, 'router_id' => $r->id, 'job_id' => $j->id, 'code' => $code, 'data' => $o ? json_encode($o, JSON_THROW_ON_ERROR) : null, 'observed_at' => now()->toIso8601String()]);
        $j->forceFill(['status' => $ready ? 'SUCCEEDED' : 'FAILED', 'code' => $code, 'result_hash' => $hash, 'finished_at' => now()])->save();
        $s->forceFill(['status' => $ready ? 'READY' : 'FAILED', 'candidate_observation_id' => $oid])->save();
        $this->event($s, null, $ready ? 'verified' : 'failed');
    }

    public function review(User $actor, string $id, array $input): ConnectionSwitch
    {
        abort_unless(app(ModuleAvailability::class)->active('nusanet.router-operations'), 403);
        Gate::forUser($actor)->authorize('review', NetworkConnection::class);
        $d = app(ManageInstallations::class)->validate($input, ['action', 'reason'], ['action' => 'required|in:apply,reject', 'reason' => 'required|string|min:5|max:500']);
        if (mb_strlen(trim($d['reason'])) < 5) {
            throw ValidationException::withMessages(['reason' => 'Alasan minimal lima karakter.']);
        }
        $seed = ConnectionSwitch::findOrFail($id);

        return DB::transaction(function () use ($actor, $seed, $d) {
            Operator::whereKey($seed->operator_id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('review', NetworkConnection::class);
            if ($d['action'] === 'apply') {
                [$p, $c, $t] = app(RouterAccessGateway::class)->lock($seed->operator_id, $seed->to_binding['network_connection_id'], $seed->to_binding['connector_id']);
            }
            if ($d['action'] === 'apply') {
                abort_if($c && ! ConnectorCondition::allowsWrites($c), 409);
            }
            $r = Router::where('operator_id', $seed->operator_id)->lockForUpdate()->findOrFail($seed->router_id);
            $s = ConnectionSwitch::lockForUpdate()->findOrFail($seed->id);
            abort_unless(in_array($s->status, ['PENDING_READ', 'READY'], true), 409);
            if ($d['action'] === 'reject') {
                RouterReadJob::whereKey($s->candidate_job_id)->whereIn('status', ['PENDING', 'VALIDATING', 'RUNNING'])->update(['status' => 'SUPERSEDED', 'code' => 'DECISION_CHANGED', 'finished_at' => now()]);
                $s->forceFill(['status' => 'CANCELLED', 'reviewed_by' => $actor->id, 'review_reason' => $d['reason']])->save();
                $this->event($s, $actor, 'rejected');

                return $s;
            }
            $j = RouterReadJob::lockForUpdate()->findOrFail($s->candidate_job_id);
            $source = $this->observation($s->source_observation_id, $r);
            $candidate = $s->candidate_observation_id ? $this->observation($s->candidate_observation_id, $r) : null;
            abort_unless($s->status === 'READY' && ! $s->expires_at->isPast() && $r->revision === $s->router_revision && self::same(self::binding($r), $s->from_binding)
                && self::same($s->to_binding, self::targetBinding($p, $c, $t, $s->to_binding['reference'])) && $r->observation_id === $s->source_observation_id
                && $j->status === 'SUCCEEDED' && $j->profile_revision === $p->revision && $j->connector_revision === $c?->revision
                && $source && $candidate && CarbonImmutable::parse($source->observed_at)->gte(now()->subMinutes(5)) && CarbonImmutable::parse($candidate->observed_at)->between(now()->subMinutes(5), now()->addSeconds(30))
                && $this->equivalent(json_decode($source->data ?? '[]', true), json_decode($candidate->data ?? '[]', true)), 409);
            $s->forceFill(['status' => 'APPLYING', 'reviewed_by' => $actor->id, 'review_reason' => $d['reason']])->save();
            DB::select("SELECT set_config('nusanet.connection_switch_id', ?, true)", [$s->id]);
            $r->forceFill([...$s->to_binding, 'revision' => $r->revision + 1, 'latest_job_id' => $j->id, 'observation_id' => $candidate->id, 'observed_at' => $candidate->observed_at, 'status' => 'LIMITED'])->save();
            $s->forceFill(['status' => 'APPLIED', 'applied_at' => now()])->save();
            $this->event($s, $actor, 'applied');
            app(ManageRouters::class)->event($r, 'connection_switched', $actor, $j->id);

            return $s;
        });
    }

    private function event(ConnectionSwitch $s, ?User $actor, string $event): void
    {
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor?->id, 'effective_actor_id' => $actor?->id, 'impersonation_session_id' => null, 'source' => $actor ? 'web' : 'api', 'module' => 'NetworkConnection', 'event' => 'connection.switch_'.$event, 'subject_type' => 'connection_switch', 'subject_id' => $s->id, 'old_values' => '{}', 'new_values' => json_encode(['status' => $s->status, 'router_id' => $s->router_id]), 'context' => json_encode(['operator_id' => $s->operator_id, 'critical' => true]), 'created_at' => now()->toIso8601String()]);
    }
}
