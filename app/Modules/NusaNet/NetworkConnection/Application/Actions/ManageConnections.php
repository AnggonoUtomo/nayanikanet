<?php

namespace App\Modules\NusaNet\NetworkConnection\Application\Actions;

use App\Modules\NusaNet\NetworkConnection\Application\Queries\ConnectionEvidence;
use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionTarget;
use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionVerifier;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Jobs\VerifyDirectConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Jobs\VerifyTunnelConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\DirectProvision;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\TunnelProvision;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageConnections
{
    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function keys(array $input, array $allowed): void
    {
        if (array_diff(array_keys($input), $allowed)) {
            $this->invalid('form', 'Kolom profil tidak dikenal. Jangan mengirim rahasia atau hasil verifikasi.');
        }
    }

    private function authorize(User $actor, ?OperatorContext $ctx, string $action): void
    {
        $ability = match ($action) {
            'create' => 'tenantCreate','update' => 'tenantUpdate','submit' => 'tenantSubmit','approve','reject' => 'review',default => $action
        };
        Gate::forUser($actor)->authorize($ability, $ctx ? [NetworkConnection::class, $ctx] : NetworkConnection::class);
    }

    private function config(array $input, ?string $fixedMode = null): array
    {
        if (is_string($input['name'] ?? null)) {
            $input['name'] = trim($input['name']);
        }
        $data = validator($input, ['name' => ['required', 'string', 'min:2', 'max:100', 'not_regex:/[\x00-\x1f\x7f]/'], 'mode' => 'required|in:local_connector,secure_tunnel,direct_api_ssl', 'requirements' => 'present|array'], ['*' => 'Periksa nama, mode dan persyaratan profil.'])->validate();
        if ($fixedMode !== null && $data['mode'] !== $fixedMode) {
            $this->invalid('mode', 'Mode profil tetap. Gunakan permintaan migrasi untuk perubahan mode.');
        }
        $data['requirements'] = app(ConnectionRequirements::class)->validate($data['mode'], $data['requirements']);

        return $data;
    }

    private function hash(User $actor, string $action, ?string $id, array $data): string
    {
        $canonical = function ($value) use (&$canonical) {
            if (! is_array($value)) {
                return $value;
            }if (! array_is_list($value)) {
                ksort($value);
            }foreach ($value as $key => $item) {
                $value[$key] = $canonical($item);
            }

            return $value;
        };

        return hash('sha256', json_encode([$actor->id, $action, $id, $canonical($data)], JSON_THROW_ON_ERROR));
    }

    private function replay(string $operator, string $key, string $hash): ?NetworkConnection
    {
        $event = DB::table('connection_events')->where('operator_id', $operator)->where('request_key', $key)->first();
        if (! $event) {
            return null;
        }
        if (! hash_equals($event->request_hash, $hash)) {
            $this->invalid('request_key', 'Kunci permintaan telah dipakai untuk isi berbeda. Muat ulang.');
        }

        return NetworkConnection::where('operator_id', $operator)->findOrFail($event->connection_id);
    }

    public function create(User $actor, OperatorContext $ctx, array $input): NetworkConnection
    {
        $this->authorize($actor, $ctx, 'create');
        $this->keys($input, ['name', 'mode', 'requirements', 'request_key']);
        validator($input, ['request_key' => 'required|uuid'], ['*' => 'Kunci permintaan tidak sah. Muat ulang.'])->validate();
        $data = $this->config($input);
        $hash = $this->hash($actor, 'created', null, $data);

        return DB::transaction(function () use ($actor, $ctx, $input, $data, $hash) {
            Operator::whereKey($ctx->operatorId)->lockForUpdate()->firstOrFail();
            $this->authorize($actor, $ctx, 'create');
            if ($prior = $this->replay($ctx->operatorId, $input['request_key'], $hash)) {
                return $prior;
            }
            $nameKey = hash('sha256', mb_strtolower($data['name'], 'UTF-8'));
            if (NetworkConnection::where('operator_id', $ctx->operatorId)->where('name_key', $nameKey)->exists()) {
                $this->invalid('name', 'Nama profil sudah digunakan pada operator ini.');
            }
            $p = new NetworkConnection;
            $p->forceFill(['operator_id' => $ctx->operatorId, ...$data, 'name_key' => $nameKey, 'checklist' => [], 'status' => 'DRAFT', 'revision' => 1])->save();
            $this->event($actor, $p, 'created', null, $input['request_key'], $hash, null);

            return $p;
        });
    }

    public function transition(User $actor, ?OperatorContext $ctx, string $id, array $input): NetworkConnection
    {
        $this->authorize($actor, $ctx, $ctx ? 'submit' : 'platformView');
        $action = $input['action'] ?? null;
        if (! is_string($action) || ! in_array($action, ['update', 'submit', 'approve', 'reject', 'prepare', 'verify', 'activate', 'disable'], true)) {
            $this->invalid('action', 'Tindakan profil tidak tersedia.');
        }
        if ($ctx === null && in_array($action, ['update', 'submit'], true)) {
            abort(403);
        }
        if ($ctx !== null && ! in_array($action, ['update', 'submit'], true)) {
            abort(403);
        }
        $this->authorize($actor, $ctx, $action);
        $this->keys($input, ['action', 'revision', 'reason', 'request_key', ...($action === 'update' ? ['name', 'mode', 'requirements'] : []), ...($action === 'prepare' ? ['checklist'] : [])]);
        if (is_string($input['reason'] ?? null)) {
            $input['reason'] = trim($input['reason']);
        }
        validator($input, ['revision' => 'required|integer|min:1', 'reason' => 'required|string|min:5|max:500', 'request_key' => 'required|uuid'], ['*' => 'Periksa versi, kunci permintaan dan alasan 5-500 karakter.'])->validate();
        $input['revision'] = (int) $input['revision'];
        $seed = NetworkConnection::when($ctx, fn ($q) => $q->where('operator_id', $ctx->operatorId))->findOrFail($id);
        $hash = $this->hash($actor, $action, $id, $input);
        $started = false;
        $p = DB::transaction(function () use ($actor, $ctx, $id, $input, $action, $seed, $hash, &$started) {
            $op = Operator::whereKey($seed->operator_id)->lockForUpdate()->firstOrFail();
            $this->authorize($actor, $ctx, $action);
            $p = NetworkConnection::where('operator_id', $op->id)->lockForUpdate()->findOrFail($id);
            if ($prior = $this->replay($op->id, $input['request_key'], $hash)) {
                return $prior;
            }
            if ($action !== 'disable' && $op->status !== 'ACTIVE') {
                $this->invalid('operator', 'Operator belum aktif.');
            }
            if ($p->revision !== (int) $input['revision']) {
                $this->invalid('revision', 'Profil telah berubah. Muat ulang rincian.');
            }
            $from = $p->status;
            $allowed = match ($action) {
                'update','submit' => ['DRAFT', 'REJECTED'],'approve','reject' => ['PENDING_REVIEW'],'prepare' => ['PROVISIONING', 'PAIRING', 'VERIFYING', 'DEGRADED', 'OFFLINE', 'DISABLED'],'verify' => ['PAIRING', 'VERIFYING', 'DEGRADED', 'OFFLINE', 'ACTIVE'],'activate' => ['VERIFYING'],'disable' => array_diff(array_keys(NetworkConnection::STATUSES), ['DISABLED'])
            };
            if (! in_array($from, $allowed, true)) {
                $this->invalid('action', 'Tindakan tidak sesuai status terbaru.');
            }
            if ($action === 'update') {
                $data = $this->config($input, $p->mode);
                $nameKey = hash('sha256', mb_strtolower($data['name'], 'UTF-8'));
                if (NetworkConnection::where('operator_id', $op->id)->where('name_key', $nameKey)->where('id', '<>', $id)->exists()) {
                    $this->invalid('name', 'Nama profil sudah digunakan.');
                }
                $p->forceFill([...$data, 'name_key' => $nameKey, 'checklist' => [], 'status' => 'DRAFT']);
            } elseif ($action === 'submit') {
                $this->config(['name' => $p->name, 'mode' => $p->mode, 'requirements' => $p->requirements]);
                $p->status = 'PENDING_REVIEW';
            } elseif ($action === 'approve') {
                $p->status = 'PROVISIONING';
            } elseif ($action === 'reject') {
                $p->status = 'REJECTED';
            } elseif ($action === 'prepare') {
                $keys = NetworkConnection::CHECKLISTS[$p->mode];
                $checklist = $input['checklist'] ?? [];
                if (! is_array($checklist) || array_diff(array_keys($checklist), $keys) || array_diff($keys, array_keys($checklist)) || collect($checklist)->contains(fn ($v) => ! in_array($v, [true, 1, '1'], true))) {
                    $this->invalid('checklist', 'Seluruh daftar periksa mode wajib ditinjau.');
                }
                $p->checklist = array_fill_keys($keys, true);
                $p->status = $p->mode === 'local_connector' ? 'PAIRING' : 'VERIFYING';
            } elseif ($action === 'verify') {
                if (array_diff(NetworkConnection::CHECKLISTS[$p->mode], array_keys($p->checklist)) || array_diff(array_keys($p->checklist), NetworkConnection::CHECKLISTS[$p->mode]) || in_array(false, $p->checklist, true)) {
                    $this->invalid('checklist', 'Lengkapi penyiapan sebelum verifikasi.');
                }
                $p->status = 'VERIFYING';
                $p->attempt_id = (string) Str::ulid();
                $started = true;
            } elseif ($action === 'activate') {
                if (! app(ConnectionEvidence::class)->ready($p)) {
                    $this->invalid('verification', 'Aktivasi memerlukan verifikasi hanya baca yang sah, sesuai profil dan belum kedaluwarsa.');
                }
                $p->status = 'ACTIVE';
            } else {
                $p->status = 'DISABLED';
            }
            if (! in_array($action, ['verify', 'activate'], true)) {
                $p->verification_id = null;
                $p->verified_at = null;
                $p->attempt_id = null;
            }
            if ($action === 'verify') {
                $p->verification_id = null;
                $p->verified_at = null;
            }
            $p->revision++;
            $p->save();
            $this->event($actor, $p, $action, $from, $input['request_key'], $hash, $input['reason']);

            return $p;
        });
        if ($action !== 'verify' || ! $started) {
            return $p;
        }
        if ($p->mode === 'direct_api_ssl' && DirectProvision::where('operator_id', $p->operator_id)->where('network_connection_id', $p->id)->exists()) {
            VerifyDirectConnection::dispatch($actor->id, $p->id, $p->revision, $p->attempt_id)->onConnection('database')->afterCommit();

            return $p;
        }
        if ($p->mode === 'secure_tunnel' && TunnelProvision::where('operator_id', $p->operator_id)->where('network_connection_id', $p->id)->exists()) {
            VerifyTunnelConnection::dispatch($actor->id, $p->id, $p->revision, $p->attempt_id)->onConnection('database')->afterCommit();

            return $p;
        }

        return $this->finishVerification($actor, $p);
    }

    public function finishVerification(User $actor, NetworkConnection $start): NetworkConnection
    {
        $target = new ConnectionTarget($start->operator_id, $start->id, $start->mode, $start->fingerprint(), $start->requirements, $start->revision);
        $outcome = 'UNKNOWN';
        $code = 'VERIFIER_ERROR';
        $checks = [];
        $observed = CarbonImmutable::now();
        try {
            $r = app(ConnectionVerifier::class)->inspect($target);
            $observed = $r->observedAt;
            $bound = $r->operatorId === $target->operatorId && $r->connectionId === $target->connectionId && hash_equals($target->fingerprint, $r->fingerprint);
            $fresh = $observed->gte(now()->subMinutes(5)) && $observed->lte(now()->addSeconds(30));
            foreach (NetworkConnection::CHECKS[$start->mode] as $key) {
                $checks[$key] = ($r->checks[$key] ?? null) === true;
            }
            if (! $bound) {
                $code = 'IDENTITY_MISMATCH';
            } elseif (! $fresh) {
                $code = 'STALE_OBSERVATION';
            } elseif ($r->outcome === 'PASSED' && ! in_array(false, $checks, true)) {
                $outcome = 'PASSED';
                $code = 'VERIFIED_READ_ONLY';
            } elseif ($r->outcome === 'FAILED' || $r->outcome === 'PASSED') {
                $outcome = 'FAILED';
                $code = 'CHECKS_FAILED';
            } else {
                $code = 'ADAPTER_UNAVAILABLE';
            }
        } catch (\Throwable) {
            $observed = CarbonImmutable::now();
        }

        return DB::transaction(function () use ($actor, $start, $target, $outcome, $code, $checks, $observed) {
            $op = Operator::whereKey($start->operator_id)->lockForUpdate()->firstOrFail();
            $this->authorize($actor, null, 'verify');
            $p = NetworkConnection::where('operator_id', $op->id)->lockForUpdate()->findOrFail($start->id);
            if ($p->revision !== $start->revision || $p->attempt_id !== $start->attempt_id || $op->status !== 'ACTIVE') {
                return $p;
            }
            $from = $p->status;
            $id = (string) Str::ulid();
            $p->revision++;
            DB::table('connection_verifications')->insert(['id' => $id, 'operator_id' => $p->operator_id, 'connection_id' => $p->id, 'profile_revision' => $p->revision, 'fingerprint' => $target->fingerprint, 'outcome' => $outcome, 'code' => $code, 'checks' => json_encode($checks, JSON_THROW_ON_ERROR), 'observed_at' => $observed->toIso8601String(), 'expires_at' => $outcome === 'PASSED' ? $observed->addMinutes(5)->toIso8601String() : null, 'created_at' => now()->toIso8601String()]);
            $p->verification_id = $id;
            $p->attempt_id = null;
            $p->verified_at = $outcome === 'PASSED' ? $observed : null;
            $p->status = $outcome === 'FAILED' ? 'DEGRADED' : ($outcome === 'UNKNOWN' && $p->mode === 'local_connector' ? 'PAIRING' : 'VERIFYING');
            $p->save();
            $key = (string) Str::uuid();
            $this->event($actor, $p, 'verification_finished', $from, $key, $this->hash($actor, 'verification_finished', $p->id, ['attempt' => $start->attempt_id]), null);

            return $p;
        });
    }

    private function event(User $actor, NetworkConnection $p, string $action, ?string $from, string $key, string $hash, ?string $reason): void
    {
        $id = (string) Str::ulid();
        DB::table('connection_events')->insert(['id' => $id, 'operator_id' => $p->operator_id, 'connection_id' => $p->id, 'actor_id' => $actor->id, 'request_key' => $key, 'request_hash' => $hash, 'action' => $action, 'from_status' => $from, 'to_status' => $p->status, 'revision' => $p->revision, 'reason' => $reason, 'created_at' => now()->toIso8601String()]);
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'impersonation_session_id' => null, 'source' => 'web', 'module' => 'NetworkConnection', 'event' => 'connection.'.$action, 'subject_type' => 'network_connection', 'subject_id' => $p->id, 'old_values' => json_encode(['status' => $from], JSON_THROW_ON_ERROR), 'new_values' => json_encode(['status' => $p->status, 'mode' => $p->mode, 'revision' => $p->revision], JSON_THROW_ON_ERROR), 'context' => json_encode(['operator_id' => $p->operator_id, 'event_id' => $id, 'critical' => true], JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
