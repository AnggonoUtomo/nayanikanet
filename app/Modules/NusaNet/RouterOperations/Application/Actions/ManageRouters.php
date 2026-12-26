<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Actions;

use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageInstallations;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\ConnectionSwitches;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Jobs\ReadDirectRouter;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Jobs\ReadTunnelRouter;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\RouterReadJob;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageRouters
{
    public function example(array $target): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        DB::transaction(function () use ($target) {
            Operator::whereKey($target['operator_id'])->lockForUpdate()->firstOrFail();
            if (Router::where('operator_id', $target['operator_id'])->where('name', 'Contoh router - belum diuji')->exists()) {
                return;
            }
            $r = Router::create([...$target, 'name' => 'Contoh router - belum diuji', 'reference' => 'contoh-belum-diuji', 'request_key' => (string) Str::uuid(), 'request_hash' => hash('sha256', 'contoh-router-'.$target['operator_id'])]);
            $this->event($r, 'example_created');
        });
    }

    public function authorize(User $actor, OperatorContext $ctx, string $ability): void
    {
        Gate::forUser($actor)->authorize($ability, [Router::class, $ctx]);
    }

    public function event(Router $r, string $action, ?User $actor = null, ?string $job = null): void
    {
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor?->id, 'effective_actor_id' => $actor?->id, 'impersonation_session_id' => null, 'source' => $actor ? 'web' : 'api', 'module' => 'RouterOperations', 'event' => 'router.'.$action, 'subject_type' => 'router', 'subject_id' => $r->id, 'old_values' => '{}', 'new_values' => json_encode(['status' => $r->status, 'job_id' => $job]), 'context' => json_encode(['operator_id' => $r->operator_id, 'critical' => true]), 'created_at' => now()]);
    }

    private function hash(User $u, OperatorContext $ctx, array $d): string
    {
        return hash('sha256', json_encode([$u->id, $ctx->operatorId, $d]));
    }

    public function create(User $actor, OperatorContext $ctx, array $input): Router
    {
        $this->authorize($actor, $ctx, 'create');
        $d = app(ManageInstallations::class)->validate($input, ['name', 'connector_id', 'network_connection_id', 'reference', 'request_key'], ['name' => 'required|string|max:100', 'connector_id' => 'present|nullable|ulid', 'network_connection_id' => 'required|ulid', 'reference' => 'required|regex:/^[a-z0-9][a-z0-9_-]{0,63}$/D', 'request_key' => 'required|uuid']);
        $d['name'] = trim($d['name']);
        if ($d['name'] === '') {
            throw ValidationException::withMessages(['name' => 'Nama wajib diisi.']);
        }
        $hash = $this->hash($actor, $ctx, $d);

        return DB::transaction(function () use ($actor, $ctx, $d, $hash) {
            [$p, $c, $t] = app(RouterAccessGateway::class)->lock($ctx->operatorId, $d['network_connection_id'], $d['connector_id']);
            $this->authorize($actor, $ctx, 'create');
            $old = Router::where('operator_id', $ctx->operatorId)->where('request_key', $d['request_key'])->first();
            if ($old) {
                abort_unless(hash_equals($old->request_hash, $hash), 409);

                return $old;
            }
            if ($t && Router::where($p->mode === 'direct_api_ssl' ? 'direct_provision_id' : 'tunnel_provision_id', $t->id)->exists()) {
                throw ValidationException::withMessages(['network_connection_id' => 'Target koneksi ini sudah memiliki router terdaftar.']);
            }
            if ($c && Router::where('connector_id', $c->id)->where('reference', $d['reference'])->exists()) {
                throw ValidationException::withMessages(['reference' => 'Referensi sudah terdaftar pada connector ini.']);
            }
            $r = Router::create(['operator_id' => $ctx->operatorId, 'name' => $d['name'], 'network_connection_id' => $d['network_connection_id'], 'connector_id' => $d['connector_id'], 'reference' => $d['reference'], 'request_key' => $d['request_key'], 'request_hash' => $hash, 'transport' => $p->mode, 'tunnel_provision_id' => $p->mode === 'secure_tunnel' ? $t?->id : null, 'tunnel_revision' => $p->mode === 'secure_tunnel' ? $t?->binding_revision : null, 'direct_provision_id' => $p->mode === 'direct_api_ssl' ? $t?->id : null, 'direct_revision' => $p->mode === 'direct_api_ssl' ? $t?->binding_revision : null]);
            $this->event($r, 'registered', $actor);

            return $r;
        });
    }

    public function request(User $actor, OperatorContext $ctx, string $id, array $input): RouterReadJob
    {
        $this->authorize($actor, $ctx, 'inspect');
        $d = app(ManageInstallations::class)->validate($input, ['type', 'revision', 'reason', 'request_key'], ['type' => 'required|in:ROUTER_INSPECT,PPP_DISCOVER', 'revision' => 'required|integer|min:1', 'reason' => 'required|string|min:5|max:500', 'request_key' => 'required|uuid']);
        $d['reason'] = trim($d['reason']);
        if (strlen($d['reason']) < 5) {
            throw ValidationException::withMessages(['reason' => 'Alasan minimal lima karakter.']);
        }
        $r = Router::where('operator_id', $ctx->operatorId)->findOrFail($id);
        $hash = $this->hash($actor, $ctx, [$id, $d]);

        return DB::transaction(function () use ($actor, $ctx, $r, $d, $hash) {
            [$p,$c,$t] = app(RouterAccessGateway::class)->lock($ctx->operatorId, $r->network_connection_id, $r->connector_id);
            $this->authorize($actor, $ctx, $d['type'] === 'PPP_DISCOVER' ? 'discover' : 'inspect');
            $r = Router::lockForUpdate()->findOrFail($r->id);
            $old = RouterReadJob::where('operator_id', $ctx->operatorId)->where('request_key', $d['request_key'])->first();
            if ($old) {
                abort_unless(hash_equals($old->request_hash, $hash), 409);

                return $old;
            }
            abort_unless($r->revision === (int) $d['revision'], 409);
            app(ConnectionSwitches::class)->cancelPending($r, $actor);
            RouterReadJob::where('router_id', $r->id)->whereIn('status', ['PENDING', 'VALIDATING', 'RUNNING'])->update(['status' => 'SUPERSEDED', 'code' => 'NEWER_REQUEST', 'finished_at' => now()]);
            $r->revision++;
            $r->save();
            $j = RouterReadJob::create(['operator_id' => $ctx->operatorId, 'router_id' => $r->id, 'connector_id' => $c?->id, 'network_connection_id' => $p->id, 'type' => $d['type'], 'requested_by' => $actor->id, 'reason' => $d['reason'], 'request_key' => $d['request_key'], 'request_hash' => $hash, 'router_revision' => $r->revision, 'profile_revision' => $p->revision, 'connector_revision' => $c?->revision, 'expires_at' => now()->addMinutes(10), 'transport' => $p->mode, 'tunnel_provision_id' => $p->mode === 'secure_tunnel' ? $t?->id : null, 'tunnel_revision' => $p->mode === 'secure_tunnel' ? $t?->binding_revision : null, 'direct_provision_id' => $p->mode === 'direct_api_ssl' ? $t?->id : null, 'direct_revision' => $p->mode === 'direct_api_ssl' ? $t?->binding_revision : null]);
            $r->latest_job_id = $j->id;
            $r->save();
            $this->event($r, 'requested', $actor, $j->id);
            if ($p->mode === 'direct_api_ssl') {
                ReadDirectRouter::dispatch($j->id)->onConnection('database')->afterCommit();
            } elseif ($t) {
                ReadTunnelRouter::dispatch($j->id)->onConnection('database')->afterCommit();
            }

            return $j;
        });
    }
}
