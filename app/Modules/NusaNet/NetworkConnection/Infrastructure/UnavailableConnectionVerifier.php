<?php

namespace App\Modules\NusaNet\NetworkConnection\Infrastructure;

use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionTarget;
use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionVerifier;
use App\Modules\NusaNet\NetworkConnection\Domain\VerificationResult;
use Carbon\CarbonImmutable;

class UnavailableConnectionVerifier implements ConnectionVerifier
{
    public function inspect(ConnectionTarget $target): VerificationResult
    {
        return new VerificationResult($target->operatorId, $target->connectionId, $target->fingerprint, 'UNKNOWN', [], CarbonImmutable::now());
    }
}
