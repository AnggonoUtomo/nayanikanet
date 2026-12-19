<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Actions;

use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\PairingProfiles;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageInstallations
{
    public function authorize(User $actor, ?OperatorContext $ctx, string $action): void
    {
        $ability = $ctx ? ($action === 'view' ? 'tenantView' : ($action === 'download' ? 'tenantDownload' : ($action === 'issue' ? 'tenantPair' : 'tenantRevoke'))) : ($action === 'view' ? 'platformView' : ($action === 'download' ? 'platformDownload' : ($action === 'issue' ? 'platformIssue' : 'platformRevoke')));
        Gate::forUser($actor)->authorize($ability, $ctx ? [Connector::class, $ctx] : Connector::class);
    }

    public function validate(array $input, array $allowed, array $rules): array
    {
        if (array_diff(array_keys($input), $allowed)) {
            throw ValidationException::withMessages(['form' => 'Kolom tidak dikenal. Jangan mengirim rahasia atau perintah router.']);
        }

        return validator($input, $rules, ['*' => 'Periksa isian, versi dan alasan 5–500 karakter.'])->validate();
    }

    private function replay(string $operator, string $key, string $hash): ?object
    {
        $e = DB::table('connector_events')->where('operator_id', $operator)->where('request_key', $key)->first();
        if ($e && ! hash_equals($e->request_hash, $hash)) {
            throw ValidationException::withMessages(['request_key' => 'Kunci permintaan sudah digunakan untuk isi berbeda.']);
        }

        return $e;
    }

    private function hash(User $actor, string $action, array $input): string
    {
        ksort($input);

        return hash('sha256', json_encode([$actor->id, $action, $input], JSON_THROW_ON_ERROR));
    }

    public function issue(User $actor, ?OperatorContext $ctx, array $input): array
    {
        $this->authorize($actor, $ctx, 'issue');
        foreach (['name', 'reason'] as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = trim($input[$field]);
            }
        }
        $d = $this->validate($input, ['connection_id', 'operator_id', 'revision', 'name', 'reason', 'request_key'], ['connection_id' => 'required|ulid', 'operator_id' => 'sometimes|ulid', 'revision' => 'required|integer|min:1', 'name' => 'required|string|min:2|max:100|not_regex:/[\x00-\x1f\x7f]/', 'reason' => 'required|string|min:5|max:500', 'request_key' => 'required|uuid']);
        $operator = $ctx?->operatorId ?? ($d['operator_id'] ?? '');
        abort_if($ctx && isset($d['operator_id']) && $d['operator_id'] !== $operator, 403);
        $d['name'] = trim($d['name']);
        $d['reason'] = trim($d['reason']);
        $d['revision'] = (int) $d['revision'];
        $hash = $this->hash($actor, 'issued', $d);

        return DB::transaction(function () use ($actor, $ctx, $d, $operator, $hash) {
            $p = app(PairingProfiles::class)->lock($operator, $d['connection_id']);
            $this->authorize($actor, $ctx, 'issue');
            if ($e = $this->replay($operator, $d['request_key'], $hash)) {
                return ['id' => $e->subject_id, 'token' => null, 'replayed' => true];
            }
            if ($p->revision !== $d['revision']) {
                throw ValidationException::withMessages(['revision' => 'Profil berubah. Muat ulang.']);
            }
            if (Connector::where('operator_id', $operator)->where('network_connection_id', $p->id)->whereNull('revoked_at')->exists()) {
                throw ValidationException::withMessages(['connection_id' => 'Cabut instalasi sebelumnya sebelum memasang pengganti.']);
            }
            DB::table('connector_pairing_tokens')->where('operator_id', $operator)->where('network_connection_id', $p->id)->whereNull('used_at')->whereNull('revoked_at')->update(['revoked_at' => now()->toIso8601String(), 'revision' => DB::raw('revision+1')]);
            $id = (string) Str::ulid();
            $token = 'nnp_'.bin2hex(random_bytes(32));
            $expires = now()->addMinutes(10)->toImmutable();
            DB::table('connector_pairing_tokens')->insert(['id' => $id, 'operator_id' => $operator, 'network_connection_id' => $p->id, 'name' => $d['name'], 'token_hash' => hash('sha256', $token), 'issued_by' => $actor->id, 'expires_at' => $expires->toIso8601String(), 'created_at' => now()->toIso8601String()]);
            $this->event($operator, $p->id, null, $actor, 'issued', $id, $d['request_key'], $hash, $d['reason']);

            return ['id' => $id, 'token' => $token, 'expires_at' => $expires->toIso8601String(), 'operator_id' => $operator, 'network_connection_id' => $p->id];
        });
    }

    public function revoke(User $actor, ?OperatorContext $ctx, string $type, string $id, array $input): void
    {
        $this->authorize($actor, $ctx, 'revoke');
        abort_unless(in_array($type, ['tokens', 'installations'], true), 404);
        $d = $this->validate($input, ['revision', 'reason', 'request_key'], ['revision' => 'required|integer|min:1', 'reason' => 'required|string|min:5|max:500', 'request_key' => 'required|uuid']);
        $d['revision'] = (int) $d['revision'];
        $table = $type === 'tokens' ? 'connector_pairing_tokens' : 'connectors';
        $q = DB::table($table)->when($ctx, fn ($q) => $q->where('operator_id', $ctx->operatorId))->find($id);
        abort_unless($q, 404);
        $hash = $this->hash($actor, 'revoke.'.$type, ['id' => $id, ...$d]);
        DB::transaction(function () use ($actor, $ctx, $type, $id, $d, $q, $table, $hash) {
            // Pencabutan tetap diizinkan ketika operator/profil dinonaktifkan.
            Operator::whereKey($q->operator_id)->lockForUpdate()->firstOrFail();
            $this->authorize($actor, $ctx, 'revoke');
            $row = DB::table($table)->lockForUpdate()->find($id);
            if ($this->replay($q->operator_id, $d['request_key'], $hash)) {
                return;
            }
            if ((int) $row->revision !== $d['revision']) {
                throw ValidationException::withMessages(['revision' => 'Data berubah. Muat ulang.']);
            }
            if ($row->revoked_at !== null || ($type === 'tokens' && $row->used_at !== null)) {
                throw ValidationException::withMessages(['form' => 'Akses sudah dicabut atau token telah digunakan.']);
            }
            DB::table($table)->where('id', $id)->update(['revoked_at' => now()->toIso8601String(), 'revision' => $row->revision + 1, ...($type === 'installations' ? ['status' => 'REVOKED'] : [])]);
            if ($type === 'installations') {
                app(ManageConnectorJobs::class)->revoke($id);
                DB::table('connector_pairing_tokens')->where('operator_id', $q->operator_id)->where('network_connection_id', $q->network_connection_id)->whereNull('used_at')->whereNull('revoked_at')->update(['revoked_at' => now()->toIso8601String(), 'revision' => DB::raw('revision+1')]);
            }
            $this->event($q->operator_id, $q->network_connection_id, $type === 'installations' ? $id : null, $actor, 'revoked.'.$type, $id, $d['request_key'], $hash, $d['reason']);
        });
    }

    public function event(string $operator, string $profile, ?string $connector, ?User $actor, string $action, string $subject, string $key, string $hash, ?string $reason, array $condition = []): void
    {
        $id = (string) Str::ulid();
        DB::table('connector_events')->insert(['id' => $id, 'operator_id' => $operator, 'network_connection_id' => $profile, 'connector_id' => $connector, 'actor_id' => $actor?->id, 'request_key' => $key, 'request_hash' => $hash, 'action' => $action, 'subject_id' => $subject, 'reason' => $reason, 'created_at' => now()->toIso8601String()]);
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor?->id, 'effective_actor_id' => $actor?->id, 'impersonation_session_id' => null, 'source' => $actor ? 'web' : 'api', 'module' => 'LocalConnector', 'event' => 'connector.'.$action, 'subject_type' => 'connector', 'subject_id' => $subject, 'old_values' => '{}', 'new_values' => json_encode(['action' => $action, ...array_intersect_key($condition, array_flip(['state', 'version', 'protocol_version', 'health', 'job_id', 'code', 'attempt']))]), 'context' => json_encode(['operator_id' => $operator, 'connection_id' => $profile, 'event_id' => $id, 'critical' => true]), 'created_at' => now()]);
    }
}
