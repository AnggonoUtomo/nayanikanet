<?php

namespace App\Modules\NusaNet\NetworkConnection\Infrastructure;

use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionTarget;
use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionVerifier;
use App\Modules\NusaNet\NetworkConnection\Domain\ReadOnlyRouterPolicy;
use App\Modules\NusaNet\NetworkConnection\Domain\VerificationResult;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\TunnelProvision;
use Carbon\CarbonImmutable;

class SecureTunnelConnectionVerifier implements ConnectionVerifier
{
    public function inspect(ConnectionTarget $target): VerificationResult
    {
        $unknown = new VerificationResult($target->operatorId, $target->connectionId, $target->fingerprint, 'UNKNOWN', [], CarbonImmutable::now());
        if ($target->mode !== 'secure_tunnel') {
            return $unknown;
        }
        $p = NetworkConnection::where('operator_id', $target->operatorId)->find($target->connectionId);
        $t = TunnelProvision::where('operator_id', $target->operatorId)->where('network_connection_id', $target->connectionId)->first();
        if (! $p || ! $t || $p->revision !== $target->profileRevision || ! hash_equals($p->fingerprint(), $target->fingerprint)) {
            return $unknown;
        }
        $r = app(TunnelRuntime::class)->inspect($p, $t);
        $o = $r['observation'] ?? [];
        $ready = ($r['code'] ?? null) === 'COMPLETED' && ($r['gateway_verified'] ?? false) === true && ReadOnlyRouterPolicy::allows($o['permissions'] ?? '');
        $checks = array_fill_keys(NetworkConnection::CHECKS['secure_tunnel'], $ready);

        return new VerificationResult($target->operatorId, $target->connectionId, $target->fingerprint, $ready ? 'PASSED' : 'UNKNOWN', $checks, CarbonImmutable::parse($r['observed_at']));
    }
}
