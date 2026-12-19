<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Actions;

use App\Modules\NusaNet\LocalConnector\Application\Queries\ConnectorCondition;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\ConnectorJob;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\PairingProfiles;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageConnectorJobs
{
    public function example(string $operator, string $profile, User $owner): void
    {
        abort_unless(app()->environment('local', 'testing'), 403);
        DB::transaction(function () use ($operator, $profile, $owner) {
            $p = app(PairingProfiles::class)->lock($operator, $profile);
            $key = '00000000-0000-4000-8000-000000000018';
            if (ConnectorJob::where('operator_id', $operator)->where('request_key', $key)->exists()) {
                return;
            }
            $j = ConnectorJob::create(['operator_id' => $operator, 'network_connection_id' => $profile, 'type' => 'CONNECTOR_DIAGNOSTIC', 'status' => 'CANCELLED', 'requested_by' => $owner->id, 'requested_scope' => 'tenant', 'reason' => 'Contoh riwayat; tidak masuk antrean dan tidak pernah dieksekusi.', 'request_key' => $key, 'request_hash' => hash('sha256', $operator.'|contoh018'), 'profile_revision' => $p->revision, 'expires_at' => now()->subHour(), 'created_at' => now()->subHours(2), 'updated_at' => now(), 'finished_at' => now(), 'code' => 'DEMO_NO_EXECUTION']);
            $this->event($j, 'example', $owner);
        });
    }

    public function authorize(User $actor, ?OperatorContext $ctx, string $ability): void
    {
        Gate::forUser($actor)->authorize($ability, [ConnectorJob::class, $ctx]);
    }

    public function event(ConnectorJob $j, string $action, ?User $actor = null, ?string $key = null, ?string $hash = null, ?string $reason = null): void
    {
        app(ManageInstallations::class)->event($j->operator_id, $j->network_connection_id, $j->connector_id, $actor, 'job.'.$action, $j->id, $key ?? (string) Str::uuid(), $hash ?? hash('sha256', $j->id.'|'.$j->revision.'|'.$action), $reason, ['state' => $j->status, 'job_id' => $j->id, 'code' => $j->code, 'attempt' => $j->attempts]);
    }

    public function transition(ConnectorJob $j, string $status, string $code): void
    {
        $j->forceFill(['status' => $status, 'code' => $code, 'updated_at' => now(), 'revision' => $j->revision + 1, ...(! in_array($status, ConnectorJob::OPEN, true) ? ['finished_at' => now()] : [])])->save();
    }

    public function actorAllowed(ConnectorJob $j): bool
    {
        try {
            $actor = User::findOrFail($j->requested_by);
            $ctx = $j->requested_scope === 'tenant' ? app(ResolveOperatorContext::class)->resolve($actor, $j->operator_id) : null;

            return Gate::forUser($actor)->allows('create', [ConnectorJob::class, $ctx]);
        } catch (AuthorizationException|ModelNotFoundException) {
            return false;
        }
    }

    public function create(User $actor, ?OperatorContext $ctx, array $input): ConnectorJob
    {
        $this->authorize($actor, $ctx, 'create');
        if (is_string($input['reason'] ?? null)) {
            $input['reason'] = trim($input['reason']);
        }
        $d = app(ManageInstallations::class)->validate($input, ['connector_id', 'revision', 'reason', 'request_key'], ['connector_id' => 'required|ulid', 'revision' => 'required|integer|min:1', 'reason' => 'required|string|min:5|max:500', 'request_key' => 'required|uuid']);
        $candidate = Connector::when($ctx, fn ($q) => $q->where('operator_id', $ctx->operatorId))->findOrFail($d['connector_id']);

        return DB::transaction(function () use ($actor, $ctx, $candidate, $d) {
            $p = app(PairingProfiles::class)->lock($candidate->operator_id, $candidate->network_connection_id);
            $c = Connector::lockForUpdate()->findOrFail($candidate->id);
            $this->authorize($actor, $ctx, 'create');
            if ($c->revoked_at || $c->revision !== (int) $d['revision']) {
                throw ValidationException::withMessages(['revision' => 'Instalasi berubah atau dicabut. Muat ulang.']);
            }
            $hash = hash('sha256', json_encode([$actor->id, $ctx?->operatorId, $d['connector_id'], (int) $d['revision'], trim($d['reason'])]));
            $existing = ConnectorJob::where('operator_id', $c->operator_id)->where('request_key', $d['request_key'])->first();
            if ($existing) {
                if (! hash_equals($existing->request_hash, $hash)) {
                    throw ValidationException::withMessages(['request_key' => 'Kunci sudah dipakai untuk isi berbeda.']);
                }

                return $existing;
            }
            foreach (ConnectorJob::where('connector_id', $c->id)->whereIn('status', ConnectorJob::OPEN)->lockForUpdate()->get() as $old) {
                $this->transition($old, 'SUPERSEDED', 'NEWER_REQUEST');
                $this->event($old, 'superseded', $actor);
            }
            $j = ConnectorJob::create(['operator_id' => $c->operator_id, 'network_connection_id' => $c->network_connection_id, 'connector_id' => $c->id, 'type' => 'CONNECTOR_DIAGNOSTIC', 'status' => ConnectorCondition::allowsWrites($c) ? 'PENDING' : 'PENDING_CONNECTION', 'requested_by' => $actor->id, 'requested_scope' => $ctx ? 'tenant' : 'platform', 'reason' => trim($d['reason']), 'request_key' => $d['request_key'], 'request_hash' => $hash, 'profile_revision' => $p->revision, 'connector_revision' => $c->revision, 'expires_at' => now()->addMinutes(10), 'created_at' => now(), 'updated_at' => now()]);
            $this->event($j, 'created', $actor);

            return $j;
        });
    }

    public function cancel(User $actor, ?OperatorContext $ctx, string $id, array $input): void
    {
        $this->authorize($actor, $ctx, 'cancel');
        if (is_string($input['reason'] ?? null)) {
            $input['reason'] = trim($input['reason']);
        }
        $d = app(ManageInstallations::class)->validate($input, ['revision', 'reason', 'request_key'], ['revision' => 'required|integer|min:1', 'reason' => 'required|string|min:5|max:500', 'request_key' => 'required|uuid']);
        $candidate = ConnectorJob::when($ctx, fn ($q) => $q->where('operator_id', $ctx->operatorId))->findOrFail($id);
        DB::transaction(function () use ($actor, $ctx, $candidate, $d) {
            // Pencabutan/pembatalan tidak memerlukan profil yang masih aktif.
            Operator::whereKey($candidate->operator_id)->lockForUpdate()->firstOrFail();
            Connector::whereKey($candidate->connector_id)->lockForUpdate()->first();
            $j = ConnectorJob::lockForUpdate()->findOrFail($candidate->id);
            $this->authorize($actor, $ctx, 'cancel');
            $hash = hash('sha256', json_encode([$actor->id, $j->id, (int) $d['revision'], trim($d['reason'])]));
            $old = DB::table('connector_events')->where('operator_id', $j->operator_id)->where('request_key', $d['request_key'])->first();
            if ($old) {
                if ($old->subject_id !== $j->id || $old->action !== 'job.cancelled' || ! hash_equals($old->request_hash, $hash)) {
                    throw ValidationException::withMessages(['request_key' => 'Kunci permintaan sudah dipakai untuk isi berbeda.']);
                }

                return;
            }
            if ($j->revision !== (int) $d['revision'] || ! in_array($j->status, ['PENDING', 'PENDING_CONNECTION', 'VALIDATING'], true) || $j->acknowledged_at) {
                throw ValidationException::withMessages(['revision' => 'Tugas berubah atau sudah berjalan. Muat ulang.']);
            }
            $this->transition($j, 'CANCELLED', 'USER_CANCELLED');
            $this->event($j, 'cancelled', $actor, $d['request_key'], $hash, $d['reason']);
        });
    }

    public function revoke(string $connector): void
    {
        foreach (ConnectorJob::where('connector_id', $connector)->whereIn('status', ConnectorJob::OPEN)->lockForUpdate()->get() as $j) {
            $this->transition($j, 'CANCELLED', 'CONNECTOR_REVOKED');
            $this->event($j, 'cancelled');
        }
    }
}
