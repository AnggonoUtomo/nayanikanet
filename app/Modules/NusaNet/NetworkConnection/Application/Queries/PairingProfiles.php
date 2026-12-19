<?php

namespace App\Modules\NusaNet\NetworkConnection\Application\Queries;

use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use Illuminate\Validation\ValidationException;

class PairingProfiles
{
    public const STATES = ['PROVISIONING', 'PAIRING', 'VERIFYING', 'ACTIVE', 'DEGRADED', 'OFFLINE'];

    public function lock(string $operator, string $connection): NetworkConnection
    {
        $op = Operator::whereKey($operator)->lockForUpdate()->firstOrFail();
        $p = NetworkConnection::where('operator_id', $operator)->lockForUpdate()->findOrFail($connection);
        if ($op->status !== 'ACTIVE' || $p->mode !== 'local_connector' || ! in_array($p->status, self::STATES, true)) {
            throw ValidationException::withMessages(['connection_id' => 'Profil Local Connector harus disetujui pusat dan tidak dinonaktifkan.']);
        }

        return $p;
    }

    public function options(?string $operator): array
    {
        return NetworkConnection::join('operators', 'operators.id', '=', 'network_connections.operator_id')->where('operators.status', 'ACTIVE')->where('network_connections.mode', 'local_connector')->whereIn('network_connections.status', self::STATES)->when($operator, fn ($q) => $q->where('network_connections.operator_id', $operator))->orderBy('network_connections.name')->limit(200)->get(['network_connections.id', 'network_connections.operator_id', 'network_connections.name', 'network_connections.revision', 'operators.name as operator_name'])->toArray();
    }
}
