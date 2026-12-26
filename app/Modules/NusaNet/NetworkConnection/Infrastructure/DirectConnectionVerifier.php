<?php

namespace App\Modules\NusaNet\NetworkConnection\Infrastructure;

use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionTarget;
use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionVerifier;
use App\Modules\NusaNet\NetworkConnection\Domain\ReadOnlyRouterPolicy;
use App\Modules\NusaNet\NetworkConnection\Domain\VerificationResult;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\DirectProvision;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use Carbon\CarbonImmutable;

class DirectConnectionVerifier implements ConnectionVerifier
{
    public function inspect(ConnectionTarget $target): VerificationResult
    {
        if ($target->mode !== 'direct_api_ssl') {
            return app(SecureTunnelConnectionVerifier::class)->inspect($target);
        }
        $unknown = new VerificationResult($target->operatorId, $target->connectionId, $target->fingerprint, 'UNKNOWN', [], CarbonImmutable::now());
        $p = NetworkConnection::where('operator_id', $target->operatorId)->find($target->connectionId);
        $t = DirectProvision::where('operator_id', $target->operatorId)->where('network_connection_id', $target->connectionId)->first();
        if (! $p || ! $t || $p->revision !== $target->profileRevision || ! hash_equals($p->fingerprint(), $target->fingerprint)) {
            return $unknown;
        }
        $r = app(DirectRuntime::class)->inspect($p, $t);
        $ready = ($r['code'] ?? null) === 'COMPLETED' && ($r['direct_verified'] ?? false) === true && ReadOnlyRouterPolicy::allows($r['observation']['permissions'] ?? '');

        return new VerificationResult($target->operatorId, $target->connectionId, $target->fingerprint, $ready ? 'PASSED' : 'UNKNOWN', array_fill_keys(NetworkConnection::CHECKS['direct_api_ssl'], $ready), CarbonImmutable::parse($r['observed_at']));
    }
}
