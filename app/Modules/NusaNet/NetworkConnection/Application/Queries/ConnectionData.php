<?php

namespace App\Modules\NusaNet\NetworkConnection\Application\Queries;

use App\Modules\NusaNet\NetworkConnection\Infrastructure\DirectRegistry;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\ConnectionSwitch;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\DirectProvision;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\TunnelProvision;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\TunnelRegistry;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\RouterOperations\Application\Actions\NetworkJobs;
use App\Modules\NusaNet\RouterOperations\Infrastructure\NetworkWriterRegistry;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ConnectionData
{
    public function present(User $actor, ?OperatorContext $ctx, NetworkConnection $p, bool $details = false): array
    {
        Gate::forUser($actor)->authorize($ctx ? 'tenantView' : 'platformView', $ctx ? [NetworkConnection::class, $ctx] : NetworkConnection::class);
        if ($ctx) {
            abort_unless($p->operator_id === $ctx->operatorId, 404);
        }
        $v = $p->verification;
        $actions = [];
        $states = ['update' => ['DRAFT', 'REJECTED'], 'submit' => ['DRAFT', 'REJECTED'], 'approve' => ['PENDING_REVIEW'], 'reject' => ['PENDING_REVIEW'], 'prepare' => ['PROVISIONING', 'PAIRING', 'VERIFYING', 'DEGRADED', 'OFFLINE', 'DISABLED'], 'verify' => ['PAIRING', 'VERIFYING', 'DEGRADED', 'OFFLINE', 'ACTIVE'], 'activate' => ['VERIFYING'], 'disable' => array_diff(array_keys(NetworkConnection::STATUSES), ['DISABLED'])];
        foreach ($states as $action => $allowed) {
            if ($ctx && ! in_array($action, ['update', 'submit'], true) || ! $ctx && in_array($action, ['update', 'submit'], true)) {
                continue;
            }
            $ability = match ($action) {
                'update' => 'tenantUpdate','submit' => 'tenantSubmit','approve','reject' => 'review',default => $action
            };
            if (($action !== 'verify' || ! $p->attempt_id || $p->updated_at->lt(now()->subMinutes(2))) && in_array($p->status, $allowed, true) && Gate::forUser($actor)->allows($ability, $ctx ? [NetworkConnection::class, $ctx] : NetworkConnection::class) && ($action !== 'activate' || app(ConnectionEvidence::class)->ready($p))) {
                $actions[] = $action;
            }
        }
        $result = [...$p->only('id', 'operator_id', 'name', 'mode', 'status', 'revision'), 'operator_name' => $p->operator_name, 'operator_code' => $p->operator_code, 'verified_at' => $p->verified_at?->toIso8601String(), 'outcome' => $v?->outcome ?? 'UNKNOWN', 'actions' => $actions];
        if (! $details) {
            return $result;
        }

        $tunnel = null;
        $direct = null;
        $writers = [];
        if (! $ctx && Gate::forUser($actor)->allows('prepare', NetworkConnection::class)) {
            foreach (Router::where('operator_id', $p->operator_id)->where('network_connection_id', $p->id)->whereIn('transport', ['secure_tunnel', 'direct_api_ssl'])->get() as $r) {
                $writers[] = ['id' => $r->id, 'name' => $r->name, 'ready' => DB::table('network_write_access')->where('operator_id', $p->operator_id)->where('router_id', $r->id)->exists(), 'options' => app(NetworkWriterRegistry::class)->options($r)];
            }
        }
        $result['writers'] = $writers;
        $result['network_emergency'] = ! $ctx && Gate::forUser($actor)->allows('platform.network-emergency.manage') ? app(NetworkJobs::class)->emergencyEnabled() : null;
        $switches = ConnectionSwitch::where('operator_id', $p->operator_id)
            ->where(fn ($q) => $q->where('from_binding->network_connection_id', $p->id)->orWhere('to_binding->network_connection_id', $p->id))
            ->orderByDesc('id')->limit(30)->get();
        $routerNames = Router::where('operator_id', $p->operator_id)->whereIn('id', $switches->pluck('router_id'))->pluck('name', 'id');
        $profileNames = NetworkConnection::where('operator_id', $p->operator_id)->whereIn('id', $switches->flatMap(fn ($s) => [$s->from_binding['network_connection_id'], $s->to_binding['network_connection_id']])->unique())->pluck('name', 'id');
        $observations = DB::table('router_observations')->where('operator_id', $p->operator_id)->whereIn('id', $switches->flatMap(fn ($s) => [$s->source_observation_id, $s->candidate_observation_id])->filter()->unique())->get(['id', 'data', 'observed_at'])->keyBy('id');
        $summary = function (?string $id) use ($observations): ?array {
            $row = $id ? ($observations[$id] ?? null) : null;
            $o = $row?->data ? json_decode($row->data, true) : null;

            return $o ? ['device' => $o['model'].' / '.$o['version'], 'fingerprint' => substr($o['fingerprint'], 0, 12), 'profiles' => count($o['profiles']), 'accounts' => count($o['secrets']), 'sessions' => count($o['active']), 'observed_at' => CarbonImmutable::parse($row->observed_at)->toIso8601String()] : null;
        };
        $switches = $switches->map(fn ($s) => [...$s->only('id', 'router_id', 'status', 'reason', 'review_reason'), 'router_name' => $routerNames[$s->router_id] ?? 'Router',
            'from_name' => $profileNames[$s->from_binding['network_connection_id']] ?? 'Profil sebelumnya', 'to_name' => $profileNames[$s->to_binding['network_connection_id']] ?? 'Profil tujuan', 'source_summary' => $summary($s->source_observation_id), 'candidate_summary' => $summary($s->candidate_observation_id),
            'from_mode' => $s->from_binding['transport'], 'to_mode' => $s->to_binding['transport'], 'created_at' => $s->created_at->toIso8601String(), 'expires_at' => $s->expires_at->toIso8601String(), 'expired' => $s->expires_at->isPast(),
            'can_review' => ! $ctx && Gate::forUser($actor)->allows('review', NetworkConnection::class) && in_array($s->status, ['PENDING_READ', 'READY'], true),
            'can_cancel' => $ctx && Gate::forUser($actor)->allows('tenantCreate', [NetworkConnection::class, $ctx]) && in_array($s->status, ['PENDING_READ', 'READY'], true)])->all();
        if ($p->mode === 'direct_api_ssl') {
            $t = DirectProvision::where('operator_id', $p->operator_id)->where('network_connection_id', $p->id)->first();
            $can = ! $ctx && Gate::forUser($actor)->allows('prepare', NetworkConnection::class) && in_array($p->status, ['PROVISIONING', 'VERIFYING', 'DEGRADED', 'OFFLINE', 'DISABLED'], true);
            $direct = ['prepared' => (bool) $t, 'reader_key' => $t?->reader_key, 'target_key' => $t?->target_key, 'binding_revision' => $t?->binding_revision, 'can_prepare' => $can, 'options' => $can ? app(DirectRegistry::class)->options($p->operator_id, $p->id) : []];
        }
        if ($p->mode === 'secure_tunnel') {
            $t = TunnelProvision::where('operator_id', $p->operator_id)->where('network_connection_id', $p->id)->first();
            $can = ! $ctx && Gate::forUser($actor)->allows('prepare', NetworkConnection::class) && in_array($p->status, ['PROVISIONING', 'VERIFYING', 'DEGRADED', 'OFFLINE', 'DISABLED'], true);
            $tunnel = ['prepared' => (bool) $t, 'peer_id' => $t?->peer_id ?? $p->requirements['peer_identity'], 'gateway_key' => $t?->gateway_key, 'binding_revision' => $t?->binding_revision, 'can_prepare' => $can, 'options' => $can ? app(TunnelRegistry::class)->options($p->operator_id, $p->id, $p->requirements['peer_identity']) : []];
        }

        return [...$result, 'verification_pending' => $p->attempt_id !== null && $p->updated_at->gte(now()->subMinutes(2)), 'tunnel' => $tunnel, 'direct' => $direct, 'switches' => $switches, 'router_count' => Router::where('operator_id', $p->operator_id)->where('network_connection_id', $p->id)->count(), 'requirements' => $p->requirements, 'checklist' => $p->checklist, 'verification' => $v ? ['outcome' => $v->outcome, 'code' => $v->code, 'checks' => $v->checks, 'observed_at' => $v->observed_at->toIso8601String(), 'expires_at' => $v->expires_at?->toIso8601String()] : null,
            'events' => DB::table('connection_events')->where('operator_id', $p->operator_id)->where('connection_id', $p->id)->orderByDesc('revision')->limit(30)->get(['id', 'action', 'from_status', 'to_status', 'revision', 'reason', 'created_at'])->all(),
            'request_keys' => collect([...array_keys($states), 'create'])->mapWithKeys(fn ($key) => [$key => (string) Str::uuid()])->all()];
    }
}
