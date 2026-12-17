<?php

namespace App\Modules\NusaNet\NetworkConnection\Application\Queries;

use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;

class ConnectionEvidence
{
    public function ready(NetworkConnection $profile): bool
    {
        $v = $profile->verification;

        return $profile->status === 'VERIFYING' && $v && $v->outcome === 'PASSED' && $v->operator_id === $profile->operator_id && $v->connection_id === $profile->id && $v->profile_revision === $profile->revision && hash_equals($profile->fingerprint(), $v->fingerprint) && $v->expires_at?->isFuture() && $v->observed_at->lte(now()->addSeconds(30));
    }
}
