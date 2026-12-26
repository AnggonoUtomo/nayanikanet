<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Actions;

use App\Modules\NusaNet\CustomerService\Application\Queries\SubscriptionData;
use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageInstallations;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\RouterOperations\Application\Queries\NetworkAccountEvidence;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkAccount;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJob;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageNetworkAccounts
{
    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function validate(array $input, bool $match): array
    {
        if (is_string($input['reason'] ?? null)) {
            $input['reason'] = trim($input['reason']);
        }
        $rules = ['action' => $match ? 'required|in:match' : 'required|in:approve,manage,release', 'reason' => 'required|string|min:5|max:500|not_regex:/[\x00-\x1f\x7f]/', 'request_key' => 'required|uuid'];
        $rules += $match ? ['router_id' => 'required|ulid', 'subscription_id' => 'required|ulid', 'observation_id' => 'required|ulid', 'ppp_username' => 'required|string|max:160|not_regex:/[\x00-\x1f\x7f]/'] : ['revision' => 'required|integer|min:1'];
        $d = app(ManageInstallations::class)->validate($input, array_keys($rules), $rules);
        if (! $match) {
            $d['revision'] = (int) $d['revision'];
        }
        ksort($d);

        return $d;
    }

    private function replay(OperatorContext $ctx, array $d, string $hash): ?NetworkAccount
    {
        $e = DB::table('network_account_events')->where('operator_id', $ctx->operatorId)->where('request_key', $d['request_key'])->first();
        if (! $e) {
            return null;
        }
        if (! hash_equals($e->request_hash, $hash)) {
            $this->invalid('request_key', 'Kunci permintaan sudah digunakan untuk isi berbeda.');
        }

        return NetworkAccount::where('operator_id', $ctx->operatorId)->findOrFail($e->network_account_id);
    }

    public function match(User $actor, OperatorContext $ctx, array $input): NetworkAccount
    {
        Gate::forUser($actor)->authorize('match', [NetworkAccount::class, $ctx]);
        $d = $this->validate($input, true);
        $hash = hash('sha256', json_encode([$actor->id, $ctx->operatorId, $d]));

        return DB::transaction(function () use ($actor, $ctx, $d, $hash) {
            // Satu urutan kunci per operator juga melindungi langganan lintas router.
            Operator::whereKey($ctx->operatorId)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('match', [NetworkAccount::class, $ctx]);
            if ($old = $this->replay($ctx, $d, $hash)) {
                return $old;
            }
            $r = Router::where('operator_id', $ctx->operatorId)->findOrFail($d['router_id']);
            app(RouterAccessGateway::class)->lock($ctx->operatorId, $r->network_connection_id, $r->connector_id);
            $r = Router::where('operator_id', $ctx->operatorId)->lockForUpdate()->findOrFail($r->id);
            $s = app(SubscriptionData::class)->networkTarget($actor, $ctx, $d['subscription_id'], true);
            if (! $s['eligible'] || NetworkAccount::where('subscription_id', $s['id'])->where('status', '<>', 'RELEASED')->exists()) {
                $this->invalid('subscription_id', 'Langganan tidak tersedia atau sudah mempunyai pemetaan aktif.');
            }
            if (NetworkAccount::where('router_id', $r->id)->where('ppp_username', $d['ppp_username'])->where('status', '<>', 'RELEASED')->exists()) {
                $this->invalid('ppp_username', 'Target ini sudah mempunyai pemetaan aktif.');
            }
            $e = app(NetworkAccountEvidence::class)->read($r);
            $target = app(NetworkAccountEvidence::class)->target($e, $d['ppp_username']);
            if (! $target['ready'] || $d['observation_id'] !== $e['observation_id']) {
                $this->invalid('observation_id', $target['reason'] ?? 'Pengamatan berubah. Muat ulang halaman.');
            }
            $m = NetworkAccount::create(['operator_id' => $ctx->operatorId, 'router_id' => $r->id, 'subscription_id' => $s['id'], 'subscription_revision' => $s['revision'], 'ppp_username' => $d['ppp_username'], 'observation_id' => $e['observation_id'], 'evidence_hash' => $target['hash'], 'managed_fields' => ['disabled'], 'reason' => $d['reason']]);
            $this->event($m, $actor, $d, $hash);

            return $m;
        });
    }

    public function transition(User $actor, OperatorContext $ctx, string $id, array $input): NetworkAccount
    {
        $d = $this->validate($input, false);
        Gate::forUser($actor)->authorize($d['action'], [NetworkAccount::class, $ctx]);
        $hash = hash('sha256', json_encode([$actor->id, $ctx->operatorId, $id, $d]));

        return DB::transaction(function () use ($actor, $ctx, $id, $d, $hash) {
            Operator::whereKey($ctx->operatorId)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize($d['action'], [NetworkAccount::class, $ctx]);
            if ($old = $this->replay($ctx, $d, $hash)) {
                return $old;
            }
            $m = NetworkAccount::where('operator_id', $ctx->operatorId)->findOrFail($id);
            $r = Router::where('operator_id', $ctx->operatorId)->findOrFail($m->router_id);
            if ($d['action'] !== 'release') {
                app(RouterAccessGateway::class)->lock($ctx->operatorId, $r->network_connection_id, $r->connector_id);
            }
            $r = Router::where('operator_id', $ctx->operatorId)->lockForUpdate()->findOrFail($r->id);
            $m = NetworkAccount::where('operator_id', $ctx->operatorId)->lockForUpdate()->findOrFail($id);
            if ($m->revision !== $d['revision']) {
                $this->invalid('revision', 'Pemetaan berubah. Muat ulang sebelum melanjutkan.');
            }
            if ($d['action'] === 'release' && NetworkJob::where('network_account_id', $m->id)->whereIn('status', NetworkJob::OPEN)->exists()) {
                $this->invalid('action', 'Tugas jaringan belum selesai. Batalkan sebelum menulis atau periksa hasilnya terlebih dahulu.');
            }
            $targetState = ['approve' => 'APPROVED', 'manage' => 'MANAGED', 'release' => 'RELEASED'][$d['action']];
            $allowed = ['MATCHED' => ['APPROVED', 'RELEASED'], 'APPROVED' => ['MANAGED', 'RELEASED'], 'MANAGED' => ['RELEASED'], 'RELEASED' => []];
            if (! in_array($targetState, $allowed[$m->status], true) || $m->is_example) {
                $this->invalid('action', 'Transisi ini tidak tersedia. Persetujuan diperlukan sebelum pengelolaan.');
            }
            if ($d['action'] !== 'release') {
                $s = app(SubscriptionData::class)->networkTarget($actor, $ctx, $m->subscription_id, true);
                if (! $s['eligible'] || $s['revision'] !== $m->subscription_revision) {
                    $this->invalid('subscription_id', 'Langganan berubah. Lepas pemetaan dan cocokkan kembali.');
                }
                $e = app(NetworkAccountEvidence::class)->read($r);
                $t = app(NetworkAccountEvidence::class)->target($e, $m->ppp_username);
                if (! $t['ready'] || $t['hash'] !== $m->evidence_hash) {
                    $this->invalid('observation_id', $t['reason'] ?? 'Target berubah. Lepas dan cocokkan kembali untuk persetujuan baru.');
                }
                $m->observation_id = $e['observation_id'];
            }
            if ($d['action'] === 'approve') {
                $m->approved_by = $actor->id;
                $m->approved_at = now();
            }
            $m->status = $targetState;
            $m->reason = $d['reason'];
            $m->revision++;
            $m->save();
            $this->event($m, $actor, $d, $hash);

            return $m;
        });
    }

    public function event(NetworkAccount $m, ?User $actor, array $d, string $hash): void
    {
        DB::table('network_account_events')->insert(['id' => (string) Str::ulid(), 'operator_id' => $m->operator_id, 'network_account_id' => $m->id, 'actor_id' => $actor?->id, 'request_key' => $d['request_key'], 'request_hash' => $hash, 'action' => $d['action'], 'revision' => $m->revision, 'status' => $m->status, 'reason' => $m->reason, 'created_at' => now()->toIso8601String()]);
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor?->id, 'effective_actor_id' => $actor?->id, 'impersonation_session_id' => null, 'source' => $actor ? 'web' : 'system', 'module' => 'RouterOperations', 'event' => 'network_account.'.$d['action'], 'subject_type' => 'network_account', 'subject_id' => $m->id, 'old_values' => '{}', 'new_values' => json_encode($m->only('router_id', 'subscription_id', 'ppp_username', 'status', 'revision', 'managed_fields', 'approved_by', 'reason', 'is_example')), 'context' => json_encode(['operator_id' => $m->operator_id, 'critical' => true]), 'created_at' => now()]);
    }
}
