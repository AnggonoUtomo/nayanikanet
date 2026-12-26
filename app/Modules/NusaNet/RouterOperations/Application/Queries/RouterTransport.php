<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Queries;

use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\PairingProfiles;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\DirectRegistry;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\DirectProvision;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\TunnelProvision;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\TunnelRegistry;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;
use Illuminate\Support\Facades\DB;

class RouterTransport implements RouterAccessGateway
{
    public function exampleTargets(): array
    {
        return Connector::join('operators as op', 'op.id', '=', 'connectors.operator_id')->whereIn('op.code', ['DEMO-NUSANET', 'PEMBANDING-NUSANET'])->whereNotNull('connectors.revoked_at')->orderBy('connectors.id')->get(['connectors.operator_id', 'connectors.network_connection_id', 'connectors.id as connector_id'])->unique('operator_id')->values()->toArray();
    }

    public function lock(string $operator, string $profile, ?string $id): array
    {
        abort_unless(DB::transactionLevel() > 0, 409);
        $op = Operator::whereKey($operator)->lockForUpdate()->firstOrFail();
        $profileRow = NetworkConnection::where('operator_id', $operator)->lockForUpdate()->findOrFail($profile);
        if ($profileRow->mode === 'direct_api_ssl') {
            abort_unless($id === null && $op->status === 'ACTIVE' && $profileRow->status === 'ACTIVE', 409);
            $t = DirectProvision::where('operator_id', $operator)->where('network_connection_id', $profile)->lockForUpdate()->firstOrFail();
            abort_unless($this->directReady($profileRow, $t), 409);

            return [$profileRow, null, $t];
        }
        if ($profileRow->mode === 'secure_tunnel') {
            abort_unless($id === null && $op->status === 'ACTIVE' && $profileRow->status === 'ACTIVE', 409);
            $t = TunnelProvision::where('operator_id', $operator)->where('network_connection_id', $profile)->lockForUpdate()->firstOrFail();
            abort_unless($this->tunnelReady($profileRow, $t), 409);

            return [$profileRow, null, $t];
        }
        abort_unless($id !== null, 422);
        $p = app(PairingProfiles::class)->lock($operator, $profile);
        $c = Connector::where('operator_id', $operator)->where('network_connection_id', $profile)->lockForUpdate()->findOrFail($id);
        abort_unless($p->status === 'ACTIVE' && ! $c->revoked_at && preg_match('/^0[.][45][.](0|[1-9][0-9]*)$/D', $c->version), 409);

        return [$p, $c, null];
    }

    public function tunnelReady(NetworkConnection $p, TunnelProvision $t): bool
    {
        try {
            $peer = app(TunnelRegistry::class)->peer($t->gateway_key, $t->peer_id, $p->operator_id, $p->id);

            return $p->mode === 'secure_tunnel' && $t->operator_id === $p->operator_id && $t->network_connection_id === $p->id
                && ($p->requirements['peer_identity'] ?? null) === $t->peer_id && hash_equals($t->target_hash, TunnelRegistry::digest($peer));
        } catch (\Throwable) {
            return false;
        }
    }

    public function options(string $operator): array
    {
        $local = Connector::join('network_connections as p', 'p.id', '=', 'connectors.network_connection_id')->where('connectors.operator_id', $operator)->where('p.operator_id', $operator)->where('p.status', 'ACTIVE')->where('p.mode', 'local_connector')->whereNull('connectors.revoked_at')->whereRaw("connectors.version ~ '^0[.][45][.](0|[1-9][0-9]*)$'")->get(['connectors.id', 'connectors.name', 'connectors.network_connection_id'])->map(fn ($c) => [...$c->toArray(), 'connector_id' => $c->id, 'transport' => 'local_connector'])->all();
        $tunnel = [];
        foreach (NetworkConnection::where('operator_id', $operator)->where('mode', 'secure_tunnel')->where('status', 'ACTIVE')->get() as $p) {
            $t = TunnelProvision::where('operator_id', $operator)->where('network_connection_id', $p->id)->first();
            if ($t && $this->tunnelReady($p, $t)) {
                $tunnel[] = ['id' => $t->id, 'name' => $p->name.' (Secure Tunnel)', 'network_connection_id' => $p->id, 'connector_id' => null, 'transport' => 'secure_tunnel', 'peer_id' => $t->peer_id];
            }
        }

        foreach (NetworkConnection::where('operator_id', $operator)->where('mode', 'direct_api_ssl')->where('status', 'ACTIVE')->get() as $p) {
            $t = DirectProvision::where('operator_id', $operator)->where('network_connection_id', $p->id)->first();
            if ($t && $this->directReady($p, $t)) {
                $tunnel[] = ['id' => $t->id, 'name' => $p->name.' (Direct API-SSL)', 'network_connection_id' => $p->id, 'connector_id' => null, 'transport' => 'direct_api_ssl', 'peer_id' => $t->target_key];
            }
        }

        return [...$local, ...$tunnel];
    }

    public function directReady(NetworkConnection $p, DirectProvision $t): bool
    {
        try {
            $registry = app(DirectRegistry::class);
            $target = $registry->target($t->reader_key, $t->target_key, $p->operator_id, $p->id);

            return $p->mode === 'direct_api_ssl' && $t->operator_id === $p->operator_id && $t->network_connection_id === $p->id
                && hash_equals($t->target_hash, DirectRegistry::digest($target, $registry->reader($t->reader_key)));
        } catch (\Throwable) {
            return false;
        }
    }
}
