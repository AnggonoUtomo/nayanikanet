<?php

namespace App\Modules\NusaNet\NetworkConnection\Application\Actions;

use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\TunnelProvision;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\TunnelRegistry;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class TunnelProvisioning
{
    public function save(User $actor, string $id, #[\SensitiveParameter] array $input): TunnelProvision
    {
        Gate::forUser($actor)->authorize('prepare', NetworkConnection::class);
        abort_if(array_diff(array_keys($input), ['revision', 'gateway_key', 'peer_id', 'username', 'password']), 422);
        $d = validator($input, ['revision' => 'required|integer|min:1', 'gateway_key' => 'required|string|max:100|regex:/^[a-zA-Z0-9._-]+$/D', 'peer_id' => 'required|string|max:100|regex:/^[a-zA-Z0-9][a-zA-Z0-9._-]*$/D',
            'username' => 'required|string|max:128|not_regex:/[\x00-\x1f\x7f]/', 'password' => 'required|string|max:512|not_regex:/[\x00-\x1f\x7f]/'], ['*' => 'Periksa gateway, peer, versi profil dan kredensial akun baca.'])->validate();
        $seed = NetworkConnection::findOrFail($id);

        return DB::transaction(function () use ($actor, $id, $seed, $d) {
            $op = Operator::whereKey($seed->operator_id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('prepare', NetworkConnection::class);
            $p = NetworkConnection::where('operator_id', $op->id)->lockForUpdate()->findOrFail($id);
            abort_unless($op->status === 'ACTIVE' && $p->mode === 'secure_tunnel' && $p->revision === (int) $d['revision']
                && in_array($p->status, ['PROVISIONING', 'VERIFYING', 'DEGRADED', 'OFFLINE', 'DISABLED'], true), 409);
            abort_unless(($p->requirements['peer_identity'] ?? null) === $d['peer_id'], 422);
            $peer = app(TunnelRegistry::class)->peer($d['gateway_key'], $d['peer_id'], $op->id, $p->id);
            // Pemeriksaan ganda sesudah batas registry: binding tidak boleh dipinjam.
            abort_unless(($peer['operator_id'] ?? null) === $op->id && ($peer['connection_id'] ?? null) === $p->id && ($peer['peer_id'] ?? null) === $d['peer_id'], 422);
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?,0))', ['tunnel:'.$d['gateway_key'].':'.$d['peer_id']]);
            abort_if(TunnelProvision::where('gateway_key', $d['gateway_key'])->where('peer_id', $d['peer_id'])->where('network_connection_id', '<>', $p->id)->exists(), 409);
            $provision = TunnelProvision::firstOrNew(['operator_id' => $op->id, 'network_connection_id' => $p->id]);
            $provision->fill(['gateway_key' => $d['gateway_key'], 'peer_id' => $d['peer_id'], 'target_hash' => TunnelRegistry::digest($peer), 'binding_revision' => ($provision->binding_revision ?? 0) + 1, 'username' => $d['username'], 'password' => $d['password']])->save();
            $from = $p->status;
            $p->forceFill(['revision' => $p->revision + 1, 'status' => 'PROVISIONING', 'checklist' => [], 'verification_id' => null, 'verified_at' => null, 'attempt_id' => null])->save();
            $event = (string) Str::ulid();
            DB::table('connection_events')->insert(['id' => $event, 'operator_id' => $op->id, 'connection_id' => $p->id, 'actor_id' => $actor->id, 'request_key' => (string) Str::uuid(), 'request_hash' => hash('sha256', $event), 'action' => 'tunnel_prepared', 'from_status' => $from, 'to_status' => $p->status, 'revision' => $p->revision, 'reason' => null, 'created_at' => now()->toIso8601String()]);
            app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'impersonation_session_id' => null, 'source' => 'web', 'module' => 'NetworkConnection', 'event' => 'connection.tunnel_prepared', 'subject_type' => 'network_connection', 'subject_id' => $p->id, 'old_values' => '{}', 'new_values' => json_encode(['revision' => $p->revision, 'binding_revision' => $provision->binding_revision]), 'context' => json_encode(['operator_id' => $op->id, 'critical' => true]), 'created_at' => now()->toIso8601String()]);

            return $provision;
        });
    }
}
