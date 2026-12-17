<?php

namespace App\Modules\NusaNet\NetworkConnection\Application\Queries;

use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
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
            if (in_array($p->status, $allowed, true) && Gate::forUser($actor)->allows($ability, $ctx ? [NetworkConnection::class, $ctx] : NetworkConnection::class) && ($action !== 'activate' || app(ConnectionEvidence::class)->ready($p))) {
                $actions[] = $action;
            }
        }
        $result = [...$p->only('id', 'operator_id', 'name', 'mode', 'status', 'revision'), 'operator_name' => $p->operator_name, 'operator_code' => $p->operator_code, 'verified_at' => $p->verified_at?->toIso8601String(), 'outcome' => $v?->outcome ?? 'UNKNOWN', 'actions' => $actions];
        if (! $details) {
            return $result;
        }

        return [...$result, 'requirements' => $p->requirements, 'checklist' => $p->checklist, 'verification' => $v ? ['outcome' => $v->outcome, 'code' => $v->code, 'checks' => $v->checks, 'observed_at' => $v->observed_at->toIso8601String(), 'expires_at' => $v->expires_at?->toIso8601String()] : null,
            'events' => DB::table('connection_events')->where('operator_id', $p->operator_id)->where('connection_id', $p->id)->orderByDesc('revision')->limit(30)->get(['id', 'action', 'from_status', 'to_status', 'revision', 'reason', 'created_at'])->all(),
            'request_keys' => collect([...array_keys($states), 'create'])->mapWithKeys(fn ($key) => [$key => (string) Str::uuid()])->all()];
    }
}
