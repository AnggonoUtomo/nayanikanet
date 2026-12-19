<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Queries;

use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageConnectorJobs;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\ConnectorJob;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;

class ConnectorJobData
{
    public static function state(ConnectorJob $j): string
    {
        if (! in_array($j->status, ConnectorJob::OPEN, true) || $j->status === 'VERIFYING') {
            return $j->status;
        }
        if ($j->acknowledged_at && ($j->expires_at->isPast() || $j->leased_until?->isPast())) {
            return 'VERIFYING';
        }
        if ($j->expires_at->isPast()) {
            return 'FAILED';
        }
        if ($j->leased_until?->isPast()) {
            return 'PENDING_CONNECTION';
        }

        return $j->status;
    }

    public static function sql(): string
    {
        return "CASE WHEN connector_jobs.status IN ('SUCCEEDED','FAILED','CANCELLED','SUPERSEDED','VERIFYING') THEN connector_jobs.status WHEN connector_jobs.acknowledged_at IS NOT NULL AND (connector_jobs.expires_at < ? OR connector_jobs.leased_until < ?) THEN 'VERIFYING' WHEN connector_jobs.expires_at < ? THEN 'FAILED' WHEN connector_jobs.leased_until < ? THEN 'PENDING_CONNECTION' ELSE connector_jobs.status END";
    }

    public static function bindings(): array
    {
        return array_fill(0, 4, now()->toIso8601String());
    }

    public function present(User $actor, ?OperatorContext $ctx, ConnectorJob $j): array
    {
        app(ManageConnectorJobs::class)->authorize($actor, $ctx, 'viewAny');
        abort_if($ctx && $ctx->operatorId !== $j->operator_id, 404);
        $status = self::state($j);
        $code = $status !== $j->status ? ($status === 'VERIFYING' ? 'EXECUTION_UNKNOWN' : ($status === 'FAILED' ? 'JOB_EXPIRED' : 'LEASE_EXPIRED')) : $j->code;

        return [...$j->only('id', 'operator_id', 'network_connection_id', 'connector_id', 'type', 'reason', 'revision', 'attempts', 'observation'), 'operator_name' => $j->operator_name, 'connector_name' => $j->connector_name ?? 'Belum dipilih (contoh)', 'status' => $status, 'state_label' => ConnectorJob::LABELS[$status], 'code' => $code,
            ...collect(['created_at', 'expires_at', 'leased_until', 'acknowledged_at', 'finished_at'])->mapWithKeys(fn ($k) => [$k => $j->{$k}?->toIso8601String()])->all(),
            'attempt_history' => $j->attempt_history ?? [], 'router_state' => 'Belum diketahui',
            'can_cancel' => in_array($status, ['PENDING', 'PENDING_CONNECTION', 'VALIDATING'], true) && ! $j->acknowledged_at && Gate::forUser($actor)->allows('cancel', [ConnectorJob::class, $ctx]),
            'can_export' => in_array($code, ['COMPLETED', 'LOCAL_STORAGE_UNAVAILABLE', 'EXECUTION_UNKNOWN'], true) && Gate::forUser($actor)->allows('export', [ConnectorJob::class, $ctx])];
    }
}
