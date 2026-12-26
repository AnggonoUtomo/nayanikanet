<?php

namespace App\Modules\NusaNet\NetworkConnection\Application\Actions;

use App\Modules\NusaNet\NetworkConnection\Infrastructure\DirectRegistry;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\DirectProvision;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class DirectProvisioning
{
    public function save(User $actor, string $id, #[\SensitiveParameter] array $input): DirectProvision
    {
        Gate::forUser($actor)->authorize('prepare', NetworkConnection::class);
        abort_if(array_diff(array_keys($input), ['revision', 'reader_key', 'target_key', 'username', 'password']), 422);
        $d = validator($input, ['revision' => 'required|integer|min:1', 'reader_key' => 'required|string|max:100|regex:/^[a-zA-Z0-9._-]+$/D', 'target_key' => 'required|string|max:100|regex:/^[a-zA-Z0-9][a-zA-Z0-9._-]*$/D',
            'username' => 'required|string|max:128|not_regex:/[\x00-\x1f\x7f]/', 'password' => 'required|string|max:512|not_regex:/[\x00-\x1f\x7f]/'], ['*' => 'Periksa pembaca, target, versi profil dan kredensial akun baca.'])->validate();
        $seed = NetworkConnection::findOrFail($id);

        return DB::transaction(function () use ($actor, $id, $seed, $d) {
            $op = Operator::whereKey($seed->operator_id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('prepare', NetworkConnection::class);
            $p = NetworkConnection::where('operator_id', $op->id)->lockForUpdate()->findOrFail($id);
            abort_unless($op->status === 'ACTIVE' && $p->mode === 'direct_api_ssl' && $p->revision === (int) $d['revision']
                && in_array($p->status, ['PROVISIONING', 'VERIFYING', 'DEGRADED', 'OFFLINE', 'DISABLED'], true), 409);
            $peer = app(DirectRegistry::class)->target($d['reader_key'], $d['target_key'], $op->id, $p->id);
            // Pemeriksaan ganda sesudah batas registry: binding tidak boleh dipinjam.
            abort_unless(($peer['operator_id'] ?? null) === $op->id && ($peer['connection_id'] ?? null) === $p->id && ($peer['peer_id'] ?? null) === $d['target_key'], 422);
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?,0))', ['direct:'.$d['reader_key'].':'.$d['target_key']]);
            abort_if(DirectProvision::where('reader_key', $d['reader_key'])->where('target_key', $d['target_key'])->where('network_connection_id', '<>', $p->id)->exists(), 409);
            $provision = DirectProvision::firstOrNew(['operator_id' => $op->id, 'network_connection_id' => $p->id]);
            $provision->fill(['reader_key' => $d['reader_key'], 'target_key' => $d['target_key'], 'target_hash' => DirectRegistry::digest($peer, app(DirectRegistry::class)->reader($d['reader_key'])), 'binding_revision' => ($provision->binding_revision ?? 0) + 1, 'username' => $d['username'], 'password' => $d['password']])->save();
            $from = $p->status;
            $p->forceFill(['revision' => $p->revision + 1, 'status' => 'PROVISIONING', 'checklist' => [], 'verification_id' => null, 'verified_at' => null, 'attempt_id' => null])->save();
            $event = (string) Str::ulid();
            DB::table('connection_events')->insert(['id' => $event, 'operator_id' => $op->id, 'connection_id' => $p->id, 'actor_id' => $actor->id, 'request_key' => (string) Str::uuid(), 'request_hash' => hash('sha256', $event), 'action' => 'direct_prepared', 'from_status' => $from, 'to_status' => $p->status, 'revision' => $p->revision, 'reason' => null, 'created_at' => now()->toIso8601String()]);
            app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'impersonation_session_id' => null, 'source' => 'web', 'module' => 'NetworkConnection', 'event' => 'connection.direct_prepared', 'subject_type' => 'network_connection', 'subject_id' => $p->id, 'old_values' => '{}', 'new_values' => json_encode(['revision' => $p->revision, 'binding_revision' => $provision->binding_revision]), 'context' => json_encode(['operator_id' => $op->id, 'critical' => true]), 'created_at' => now()->toIso8601String()]);

            return $provision;
        });
    }
}
