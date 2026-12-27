<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Actions;

use App\Core\Support\ApplicationDataLock;
use App\Core\Support\RecoveryState;
use App\Modules\NusaNet\Billing\Application\Queries\BillingEligibility;
use App\Modules\NusaNet\CustomerService\Application\Queries\SubscriptionData;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;
use App\Modules\NusaNet\RouterOperations\Infrastructure\NetworkJobRunner;
use App\Modules\NusaNet\RouterOperations\Infrastructure\NetworkWriterRegistry;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkAccount;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkDecision;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJob;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJobAttempt;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkWriteAccess;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\NusaNet\RouterOperations\Jobs\RunNetworkJob;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class NetworkJobs
{
    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['operation' => $message]);
    }

    public function request(User $actor, OperatorContext $ctx, string $account, array $input): NetworkJob
    {
        app(RecoveryState::class)->generation();
        abort_unless(array_diff(array_keys($input), ['operation', 'reason', 'confirmed', 'request_key']) === [], 422);
        $d = Validator::make($input, ['operation' => 'required|in:SUSPEND,RESTORE,VERIFY', 'reason' => 'required|string|min:5|max:500|not_regex:/[\x00-\x1f\x7f]/', 'confirmed' => 'required|accepted', 'request_key' => 'required|uuid'])->validate();
        $ability = ['SUSPEND' => 'suspend', 'RESTORE' => 'restore', 'VERIFY' => 'reconcile'][$d['operation']];
        Gate::forUser($actor)->authorize($ability, [NetworkJob::class, $ctx]);
        ksort($d);
        $hash = hash('sha256', json_encode([$actor->id, $ctx->operatorId, $account, $d]));

        return DB::transaction(function () use ($actor, $ctx, $account, $d, $hash, $ability) {
            Operator::whereKey($ctx->operatorId)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize($ability, [NetworkJob::class, $ctx]);
            if ($old = NetworkJob::where('operator_id', $ctx->operatorId)->where('request_key', $d['request_key'])->first()) {
                if (! hash_equals($old->request_hash, $hash)) {
                    $this->invalid('Kunci permintaan sudah dipakai untuk isi berbeda.');
                }

                return $old;
            }
            $m = NetworkAccount::where('operator_id', $ctx->operatorId)->findOrFail($account);
            $r = Router::where('operator_id', $ctx->operatorId)->findOrFail($m->router_id);
            [$p,$c,$t] = app(RouterAccessGateway::class)->lock($ctx->operatorId, $r->network_connection_id, $r->connector_id);
            $r->refresh();
            $m = NetworkAccount::whereKey($m->id)->lockForUpdate()->firstOrFail();
            $snapshot = $this->snapshot($actor, $ctx, $m, $r, $p, $c, $t);
            if ($d['operation'] === 'SUSPEND' && $this->emergencyEnabled()) {
                $this->invalid('Penghentian baru sedang ditahan oleh pengelola pusat.');
            }
            if ($d['operation'] === 'RESTORE' && ! in_array($snapshot['billing']['state'], ['CLEAR', 'NO_INVOICE'], true)) {
                $this->invalid('Kelayakan penagihan belum mengizinkan pemulihan.');
            }
            $decision = NetworkDecision::where('operator_id', $ctx->operatorId)->where('network_account_id', $m->id)->lockForUpdate()->first();
            $uncertainUntil = null;
            // Tugas lama dapat sudah SUPERSEDED ketika izin singkatnya masih berjalan.
            // Jangan hanya memeriksa status tugas aktif untuk menemukan percobaan itu.
            $outstanding = NetworkJobAttempt::join('network_jobs as j', 'j.id', '=', 'network_job_attempts.network_job_id')->where('j.operator_id', $ctx->operatorId)->where('j.network_account_id', $m->id)->whereNotNull('network_job_attempts.acknowledged_at')->whereNull('network_job_attempts.finished_at')->when($decision?->observed_at, fn ($q) => $q->where('network_job_attempts.acknowledged_at', '>=', $decision->observed_at->toIso8601String()))->select('network_job_attempts.*')->get();
            foreach ($outstanding as $attempt) {
                $until = $attempt->permit_until?->addSeconds(10) ?? now()->addSeconds(40);
                if (! $uncertainUntil || $until->gt($uncertainUntil)) {
                    $uncertainUntil = $until;
                }
            }
            foreach (NetworkJob::where('network_account_id', $m->id)->whereIn('status', NetworkJob::OPEN)->lockForUpdate()->get() as $old) {
                $attempt = NetworkJobAttempt::where('network_job_id', $old->id)->whereNotNull('acknowledged_at')->whereNull('finished_at')->orderByDesc('created_at')->first();
                if ($attempt) {
                    $uncertainUntil = $attempt->permit_until?->addSeconds(10) ?? now()->addSeconds(40);
                }
                if (in_array($old->status, ['VERIFYING', 'PENDING_CONNECTION'], true)) {
                    $uncertainUntil ??= now();
                }
                $old->forceFill(['status' => 'SUPERSEDED', 'code' => 'DECISION_CHANGED', 'finished_at' => now()])->save();
                $this->event($old, 'superseded', $actor);
            }
            // Hasil lama harus diketahui sebelum keputusan baru boleh menulis lagi.
            if ($uncertainUntil && $d['operation'] !== 'VERIFY') {
                $this->invalid('Hasil sebelumnya belum pasti. Pilih Periksa hasil terlebih dahulu.');
            }
            $desired = $d['operation'] === 'VERIFY' ? ($decision?->desired_disabled ?? ($snapshot['target']['disabled'] === 'true')) : $d['operation'] === 'SUSPEND';
            if (! $decision) {
                $decision = NetworkDecision::create(['operator_id' => $ctx->operatorId, 'network_account_id' => $m->id, 'revision' => 1, 'desired_disabled' => $desired]);
            } else {
                $decision->revision++;
                $decision->desired_disabled = $desired;
                $decision->save();
            }
            $j = NetworkJob::create(['operator_id' => $ctx->operatorId, 'network_account_id' => $m->id, 'network_decision_id' => $decision->id, 'router_id' => $r->id, 'network_connection_id' => $p->id, 'connector_id' => $c?->id, 'requested_by' => $actor->id, 'transport' => $r->transport, 'operation' => $d['operation'], 'phase' => $d['operation'] === 'VERIFY' ? 'VERIFY' : 'PREPARE', 'status' => 'PENDING', 'decision_revision' => $decision->revision, 'desired_disabled' => $desired, 'snapshot' => $snapshot, 'request_key' => $d['request_key'], 'request_hash' => $hash, 'reason' => trim($d['reason']), 'not_before' => $uncertainUntil, 'expires_at' => now()->addMinutes(10), 'created_at' => now()]);
            $decision->last_job_id = $j->id;
            $decision->save();
            $this->event($j, 'requested', $actor);
            if ($j->transport !== 'local_connector') {
                RunNetworkJob::dispatch($j->id)->onConnection('database')->delay($uncertainUntil ?? now());
            }

            return $j;
        });
    }

    private function snapshot(User $u, OperatorContext $ctx, NetworkAccount $m, Router $r, $p, $c, $t): array
    {
        if (! $p || $p->status !== 'ACTIVE' || ($c && ($c->revoked_at || $c->status !== 'ONLINE'))) {
            $this->invalid('Profil dan pemasangan harus aktif sebelum tugas jaringan dijalankan.');
        }
        if ($m->status !== 'MANAGED' || $m->is_example || $m->managed_fields !== ['disabled'] || ! in_array($r->status, ['LIMITED', 'SUPPORTED'], true) || ! $r->fingerprint) {
            $this->invalid('Target harus terkelola dan identitas router harus terverifikasi.');
        }
        $s = app(SubscriptionData::class)->networkTarget($u, $ctx, $m->subscription_id, true);
        if (! $s['eligible'] || $s['revision'] !== $m->subscription_revision) {
            $this->invalid('Pelanggan atau langganan berubah. Tinjau pemetaan terlebih dahulu.');
        }
        $obs = DB::table('router_observations')->where('operator_id', $ctx->operatorId)->where('router_id', $r->id)->where('id', $m->observation_id)->first();
        $data = $obs?->data ? json_decode($obs->data, true) : [];
        $targets = array_values(array_filter($data['secrets'] ?? [], fn ($v) => ($v['name'] ?? null) === $m->ppp_username));
        $target = count($targets) === 1 ? $targets[0] : null;
        $expected = $target ? hash('sha256', json_encode([$r->fingerprint, $m->ppp_username, $target['profile'] ?? '', $target['service'] ?? '', $target['disabled'] ?? ''])) : '';
        if (! app(RecoveryState::class)->freshEvidence($obs?->observed_at) || ! $target || ($target['service'] ?? '') !== 'pppoe' || ($data['fingerprint'] ?? null) !== $r->fingerprint || ! hash_equals($m->evidence_hash, $expected)) {
            $this->invalid('Bukti identitas pemetaan tidak cocok. Jangan memilih akun pengganti.');
        }
        $writer = null;
        if ($c) {
            if (! preg_match('/^0[.]5[.](0|[1-9][0-9]*)$/D', $c->version) || ! $c->last_seen_at || $c->last_seen_at->lt(now()->subMinutes(5))) {
                $this->invalid('Perbarui dan sambungkan Local Connector 0.5.x untuk tugas jaringan.');
            }
        } else {
            $a = NetworkWriteAccess::where('operator_id', $ctx->operatorId)->where('router_id', $r->id)->first();
            if (! $a) {
                $this->invalid('Akses tulis terpisah belum disiapkan pengelola pusat.');
            }
            $entry = app(NetworkWriterRegistry::class)->target($a->writer_key, $r);
            if (! hash_equals($a->target_hash, $entry['hash'])) {
                $this->invalid('Daftar akses tulis berubah. Siapkan ulang akses.');
            }
            $writer = ['id' => $a->id, 'revision' => $a->revision, 'hash' => $a->target_hash];
        }

        return ['recovery_generation' => app(RecoveryState::class)->generation(), 'mapping_revision' => $m->revision, 'subscription_revision' => $s['revision'], 'router_revision' => $r->revision, 'profile_revision' => $p->revision, 'connector_revision' => $c?->revision, 'binding_id' => $t?->id, 'binding_revision' => $t?->binding_revision, 'writer' => $writer, 'billing' => app(BillingEligibility::class)->networkDecision($u, $ctx, $m->subscription_id), 'target' => ['ppp_username' => $m->ppp_username, 'ppp_profile' => $target['profile'], 'fingerprint' => $r->fingerprint, 'disabled' => $target['disabled']]];
    }

    private function current(NetworkJob $j, $p, $c, $t): bool
    {
        try {
            $u = User::findOrFail($j->requested_by);
            $ctx = app(ResolveOperatorContext::class)->resolve($u, $j->operator_id);
            Gate::forUser($u)->authorize(['SUSPEND' => 'suspend', 'RESTORE' => 'restore', 'VERIFY' => 'reconcile'][$j->operation], [NetworkJob::class, $ctx]);
            $m = NetworkAccount::where('operator_id', $j->operator_id)->findOrFail($j->network_account_id);
            $r = Router::where('operator_id', $j->operator_id)->findOrFail($j->router_id);
            $d = NetworkDecision::findOrFail($j->network_decision_id);

            return ! $j->expires_at->isPast() && $d->last_job_id === $j->id && $d->revision === $j->decision_revision && $r->network_connection_id === $j->network_connection_id && $r->connector_id === $j->connector_id && $r->transport === $j->transport && $this->snapshot($u, $ctx, $m, $r, $p, $c, $t) == $j->snapshot && ($j->operation !== 'SUSPEND' || ! $this->emergencyEnabled());
        } catch (\Throwable) {
            return false;
        }
    }

    /** Dipanggil di bawah kunci operator/profil yang sama, termasuk protokol connector. */
    public function lease(NetworkJob $j, $p, $c, $t): ?NetworkJobAttempt
    {
        $j->refresh();
        if (! in_array($j->status, NetworkJob::OPEN, true) || $j->not_before?->isFuture()) {
            return null;
        }
        if (! $this->current($j, $p, $c, $t)) {
            $this->finish($j, 'SUPERSEDED', 'DECISION_CHANGED');

            return null;
        }
        $old = NetworkJobAttempt::where('network_job_id', $j->id)->orderByDesc('created_at')->lockForUpdate()->first();
        if ($old && ! $old->finished_at) {
            if ($old->leased_until->isFuture() || $old->permit_until?->isFuture()) {
                return null;
            }
            if ($old->acknowledged_at) {
                $j->forceFill(['status' => 'VERIFYING', 'code' => 'EXECUTION_UNKNOWN'])->save();
                $this->event($j, 'uncertain');

                return null;
            }
            $old->finished_at = now();
            $old->save();
        }
        if (in_array($j->status, ['VERIFYING', 'PENDING_CONNECTION'], true)) {
            return null;
        }
        $a = NetworkJobAttempt::create(['operator_id' => $j->operator_id, 'network_job_id' => $j->id, 'phase' => $j->phase, 'lease_id' => (string) Str::uuid(), 'leased_until' => now()->addSeconds(40), 'created_at' => now()]);
        $j->status = 'VALIDATING';
        $j->save();
        $this->event($j, 'leased');

        return $a;
    }

    public function acknowledge(NetworkJob $j, NetworkJobAttempt $a, $p, $c, $t): bool
    {
        $j->refresh();
        $a->refresh();
        if ($a->network_job_id !== $j->id || $a->finished_at || $a->acknowledged_at || $a->leased_until->isPast() || $j->status !== 'VALIDATING' || $a->phase !== $j->phase || ! $this->current($j, $p, $c, $t)) {
            return false;
        }
        $a->forceFill(['acknowledged_at' => now(), 'permit_until' => now()->addSeconds(15)])->save();
        $j->status = 'RUNNING';
        $j->save();
        $this->event($j, 'acknowledged');

        return true;
    }

    public function accept(NetworkJob $j, NetworkJobAttempt $a, array $result, $p, $c, $t): void
    {
        abort_unless(($j->snapshot['recovery_generation'] ?? null) === app(RecoveryState::class)->generation(), 409);
        $hash = hash('sha256', json_encode($result, JSON_THROW_ON_ERROR));
        if ($a->finished_at) {
            abort_unless($a->result_hash && hash_equals($a->result_hash, $hash), 409);

            return;
        }
        abort_unless($a->network_job_id === $j->id, 409);
        if (! $a->acknowledged_at) {
            // Cloud belum pernah menerbitkan izin. Tutup lease ini agar ACK yang
            // terlambat tidak dapat menghidupkannya setelah pemulihan jurnal.
            abort_unless($result['code'] === 'EXECUTION_UNKNOWN' && $result['before'] === null && $result['after'] === null, 409);
            $a->forceFill(['result' => $result, 'result_hash' => $hash, 'finished_at' => now()])->save();
            if ($j->status === 'VALIDATING' && $j->phase === $a->phase) {
                $j->status = 'PENDING';
                $j->save();
            }
            $this->event($j, 'lease_abandoned', null, ['phase' => $a->phase, 'code' => 'ACK_NOT_ACCEPTED']);

            return;
        }
        $a->forceFill(['result' => $result, 'result_hash' => $hash, 'finished_at' => now()])->save();
        $this->event($j, 'result_received', null, ['phase' => $a->phase, 'code' => $result['code']]);
        if ($j->status !== 'RUNNING' || $a->phase !== $j->phase) {
            return;
        }
        if (! $this->current($j, $p, $c, $t)) {
            $this->finish($j, 'SUPERSEDED', 'DECISION_CHANGED');

            return;
        }
        $j->before ??= $result['before'];
        $j->after = $result['after'];
        if ($result['code'] !== 'COMPLETED' || ! $result['after']) {
            if (($result['write_attempted'] ?? false) || $result['code'] === 'EXECUTION_UNKNOWN') {
                $j->status = 'VERIFYING';
                $j->code = 'EXECUTION_UNKNOWN';
                $j->save();
                $this->event($j, 'uncertain');
            } elseif (in_array($result['code'], ['UNREACHABLE', 'CONNECTION_UNAVAILABLE', 'CONNECTION_FAILED'], true)) {
                $j->status = 'PENDING_CONNECTION';
                $j->code = $result['code'];
                $j->save();
                $this->event($j, 'unreachable');
            } else {
                $this->finish($j, 'FAILED', $result['code']);
            }

            return;
        }
        $state = $result['after'];
        NetworkDecision::whereKey($j->network_decision_id)->where('revision', $j->decision_revision)->update(['observed' => json_encode($state), 'observed_at' => now()->toIso8601String()]);
        $achieved = $state['disabled'] === $j->desired_disabled && (! $j->desired_disabled || $state['sessions'] === 0);
        if ($achieved) {
            $j->verified_at = now();
            $this->finish($j, 'SUCCEEDED', 'COMPLETED');

            return;
        }
        if ($j->phase === 'VERIFY') {
            $this->finish($j, 'FAILED', 'STATE_DIFFERS');

            return;
        }
        $next = $j->desired_disabled ? ($state['disabled'] ? 'DISCONNECT' : 'DISABLE') : 'ENABLE';
        if ($next === $j->phase || ($j->phase !== 'PREPARE' && $next !== 'DISCONNECT')) {
            $j->status = 'VERIFYING';
            $j->code = 'STATE_DIFFERS';
            $j->save();
            $this->event($j, 'uncertain');

            return;
        }
        $j->phase = $next;
        $j->status = 'PENDING';
        $j->save();
        $this->event($j, 'next_phase');
    }

    public function execute(string $id, bool $testLocal = false): void
    {
        $lock = app(ApplicationDataLock::class);
        $handle = $lock->acquire();
        try {
            $this->executeLocked($id, $testLocal);
        } finally {
            $lock->release($handle);
        }
    }

    private function executeLocked(string $id, bool $testLocal): void
    {
        abort_if($testLocal && ! app()->environment('testing'), 403);
        for ($step = 0; $step < 4; $step++) {
            $seed = NetworkJob::findOrFail($id);
            if ($seed->transport === 'local_connector' && ! $testLocal) {
                return;
            }
            if (! in_array($seed->status, ['PENDING', 'VALIDATING', 'RUNNING'], true)) {
                return;
            }
            try {
                $start = DB::transaction(function () use ($seed) {
                    [$p,$c,$t] = app(RouterAccessGateway::class)->lock($seed->operator_id, $seed->network_connection_id, $seed->connector_id);
                    $j = NetworkJob::lockForUpdate()->findOrFail($seed->id);
                    $a = $this->lease($j, $p, $c, $t);

                    return $a && $this->acknowledge($j, $a, $p, $c, $t) ? [$j->fresh(), $a->fresh()] : null;
                });
            } catch (HttpExceptionInterface|ValidationException|ModelNotFoundException) {
                DB::transaction(function () use ($seed) {
                    Operator::whereKey($seed->operator_id)->lockForUpdate()->firstOrFail();
                    $j = NetworkJob::lockForUpdate()->findOrFail($seed->id);
                    if (in_array($j->status, NetworkJob::OPEN, true)) {
                        $this->finish($j, 'SUPERSEDED', 'DECISION_CHANGED');
                    }
                });

                return;
            }
            if (! $start) {
                return;
            }
            [$j,$a] = $start;
            try {
                $result = app(NetworkJobRunner::class)->run($j, $a);
            } catch (\Throwable) {
                $result = ['code' => 'EXECUTION_UNKNOWN', 'before' => null, 'after' => null, 'write_attempted' => true];
            }
            DB::transaction(function () use ($j, $a, $result) {
                // Hasil tetap dicatat bila profil dicabut; keputusan terbaru tidak ditimpa.
                Operator::whereKey($j->operator_id)->lockForUpdate()->firstOrFail();
                $fresh = NetworkJob::lockForUpdate()->findOrFail($j->id);
                $attempt = NetworkJobAttempt::lockForUpdate()->findOrFail($a->id);
                try {
                    [$p,$c,$t] = app(RouterAccessGateway::class)->lock($j->operator_id, $j->network_connection_id, $j->connector_id);
                } catch (\Throwable) {
                    $p = $c = $t = null;
                }
                $this->accept($fresh, $attempt, $result, $p, $c, $t);
            });
        }
    }

    public function cancel(User $u, OperatorContext $ctx, string $id): void
    {
        Gate::forUser($u)->authorize('cancel', [NetworkJob::class, $ctx]);
        DB::transaction(function () use ($u, $ctx, $id) {
            Operator::whereKey($ctx->operatorId)->lockForUpdate()->firstOrFail();
            $j = NetworkJob::where('operator_id', $ctx->operatorId)->lockForUpdate()->findOrFail($id);
            if (! in_array($j->status, NetworkJob::OPEN, true)) {
                return;
            }
            if (NetworkJobAttempt::where('network_job_id', $id)->whereNotNull('acknowledged_at')->exists()) {
                $this->invalid('Tugas sudah mungkin menulis. Pilih Periksa hasil untuk membaca ulang.');
            }
            $this->finish($j, 'CANCELLED', 'CANCELLED_BY_USER', $u);
        });
    }

    public function emergencyEnabled(): bool
    {
        return (bool) DB::table('network_emergency_controls')->where('id', 1)->value('enabled');
    }

    public function emergency(User $u, array $d): void
    {
        Gate::forUser($u)->authorize('platform.network-emergency.manage');
        $v = Validator::make($d, ['enabled' => 'required|boolean', 'reason' => 'required|string|min:5|max:500|not_regex:/[\x00-\x1f\x7f]/'])->validate();
        DB::transaction(function () use ($u, $v) {
            DB::table('network_emergency_controls')->where('id', 1)->lockForUpdate()->first();
            DB::table('network_emergency_controls')->where('id', 1)->update(['enabled' => $v['enabled'], 'reason' => $v['reason'], 'actor_id' => $u->id, 'revision' => DB::raw('revision+1'), 'updated_at' => now()->toIso8601String()]);
            $this->audit('network.emergency', $u, 'network_emergency', '1', $v);
        });
    }

    private function finish(NetworkJob $j, string $status, string $code, ?User $u = null): void
    {
        $j->forceFill(['status' => $status, 'code' => $code, 'finished_at' => now()])->save();
        $this->event($j, strtolower($status), $u);
    }

    public function event(NetworkJob $j, string $event, ?User $u = null, array $extra = []): void
    {
        $details = ['phase' => $j->phase, 'decision_revision' => $j->decision_revision, 'code' => $j->code, ...$extra];
        DB::table('network_job_events')->insert(['id' => (string) Str::ulid(), 'operator_id' => $j->operator_id, 'network_job_id' => $j->id, 'actor_id' => $u?->id, 'event' => $event, 'status' => $j->status, 'details' => json_encode($details), 'created_at' => now()->toIso8601String()]);
        $this->audit('network_job.'.$event, $u, 'network_job', $j->id, ['operator_id' => $j->operator_id, 'status' => $j->status, ...$details]);
    }

    public function audit(string $event, ?User $u, string $type, string $id, array $data): void
    {
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $u?->id, 'effective_actor_id' => $u?->id, 'impersonation_session_id' => null, 'source' => $u ? 'web' : 'system', 'module' => 'RouterOperations', 'event' => $event, 'subject_type' => $type, 'subject_id' => $id, 'old_values' => '{}', 'new_values' => json_encode($data), 'context' => json_encode(['critical' => true]), 'created_at' => now()]);
    }
}
