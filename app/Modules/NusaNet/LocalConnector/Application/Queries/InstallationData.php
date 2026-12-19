<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Queries;

use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageInstallations;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class InstallationData
{
    public function present(User $actor, ?OperatorContext $ctx, Connector $c): array
    {
        app(ManageInstallations::class)->authorize($actor, $ctx, 'view');
        abort_if($ctx && $c->operator_id !== $ctx->operatorId, 404);

        return [...$c->only('id', 'operator_id', 'network_connection_id', 'name', 'installation_id', 'public_key_fingerprint', 'platform', 'version', 'protocol_version', 'health', 'revision'), 'status' => ConnectorCondition::state($c), 'minimum_version' => ConnectorCondition::MINIMUM_VERSION, 'router_state' => 'Belum diketahui', 'health_label' => $c->health === 'READY' ? 'Program siap mengirim sinyal' : ($c->health === 'DEGRADED' ? 'Program melaporkan gangguan' : 'Belum dilaporkan'), 'operator_name' => $c->operator_name, 'paired_at' => $c->paired_at->toIso8601String(), 'last_seen_at' => $c->last_seen_at?->toIso8601String(), 'last_reported_at' => $c->last_reported_at?->toIso8601String(), 'revoked_at' => $c->revoked_at?->toIso8601String(), 'state_label' => ConnectorCondition::label($c), 'can_revoke' => $c->revoked_at === null && Gate::forUser($actor)->allows($ctx ? 'tenantRevoke' : 'platformRevoke', $ctx ? [Connector::class, $ctx] : Connector::class)];
    }

    public function tokens(?OperatorContext $ctx): array
    {
        return DB::table('connector_pairing_tokens')->join('operators', 'operators.id', '=', 'connector_pairing_tokens.operator_id')->join('network_connections', 'network_connections.id', '=', 'connector_pairing_tokens.network_connection_id')->when($ctx, fn ($q) => $q->where('connector_pairing_tokens.operator_id', $ctx->operatorId))->orderByDesc('connector_pairing_tokens.created_at')->limit(20)->get(['connector_pairing_tokens.id', 'connector_pairing_tokens.operator_id', 'connector_pairing_tokens.network_connection_id', 'connector_pairing_tokens.name', 'connector_pairing_tokens.expires_at', 'connector_pairing_tokens.used_at', 'connector_pairing_tokens.revoked_at', 'connector_pairing_tokens.revision', 'network_connections.name as profile_name', 'operators.name as operator_name'])->map(function ($row) {
            foreach (['expires_at', 'used_at', 'revoked_at'] as $field) {
                if ($row->{$field} !== null) {
                    $row->{$field} = CarbonImmutable::parse($row->{$field})->toIso8601String();
                }
            }

            return $row;
        })->all();
    }
}
