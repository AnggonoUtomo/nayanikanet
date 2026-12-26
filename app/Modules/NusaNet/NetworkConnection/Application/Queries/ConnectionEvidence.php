<?php

namespace App\Modules\NusaNet\NetworkConnection\Application\Queries;

use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\DirectProvision;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\TunnelProvision;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;

class ConnectionEvidence
{
    public function ready(NetworkConnection $profile): bool
    {
        $v = $profile->verification;
        if ($profile->mode === 'direct_api_ssl') {
            $t = DirectProvision::where('operator_id', $profile->operator_id)->where('network_connection_id', $profile->id)->first();
            if (! $t || ! app(RouterAccessGateway::class)->directReady($profile, $t)) {
                return false;
            }
        }
        if ($profile->mode === 'secure_tunnel') {
            $t = TunnelProvision::where('operator_id', $profile->operator_id)->where('network_connection_id', $profile->id)->first();
            if (! $t || ! app(RouterAccessGateway::class)->tunnelReady($profile, $t)) {
                return false;
            }
        }

        return $profile->status === 'VERIFYING' && $v && $v->outcome === 'PASSED' && $v->operator_id === $profile->operator_id && $v->connection_id === $profile->id && $v->profile_revision === $profile->revision && hash_equals($profile->fingerprint(), $v->fingerprint) && $v->expires_at?->isFuture() && $v->observed_at->lte(now()->addSeconds(30));
    }
}
