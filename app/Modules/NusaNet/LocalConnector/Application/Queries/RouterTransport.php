<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Queries;

use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\PairingProfiles;
use Illuminate\Support\Facades\DB;

class RouterTransport
{
    public function exampleTargets(): array
    {
        return Connector::join('operators as op', 'op.id', '=', 'connectors.operator_id')->whereIn('op.code', ['DEMO-NUSANET', 'PEMBANDING-NUSANET'])->whereNotNull('connectors.revoked_at')->orderBy('connectors.id')->get(['connectors.operator_id', 'connectors.network_connection_id', 'connectors.id as connector_id'])->unique('operator_id')->values()->toArray();
    }

    public function lock(string $operator, string $profile, string $id): array
    {
        abort_unless(DB::transactionLevel() > 0, 409);
        $p = app(PairingProfiles::class)->lock($operator, $profile);
        $c = Connector::where('operator_id', $operator)->where('network_connection_id', $profile)->lockForUpdate()->findOrFail($id);
        abort_unless($p->status === 'ACTIVE' && ! $c->revoked_at && preg_match('/^0[.]4[.](0|[1-9][0-9]*)$/D', $c->version), 409);

        return [$p, $c];
    }

    public function options(string $operator): array
    {
        return Connector::join('network_connections as p', 'p.id', '=', 'connectors.network_connection_id')->where('connectors.operator_id', $operator)->where('p.operator_id', $operator)->where('p.status', 'ACTIVE')->where('p.mode', 'local_connector')->whereNull('connectors.revoked_at')->whereRaw("connectors.version ~ '^0[.]4[.](0|[1-9][0-9]*)$'")->get(['connectors.id', 'connectors.name', 'connectors.network_connection_id'])->toArray();
    }
}
