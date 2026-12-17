<?php

namespace App\Modules\NusaNet\NetworkConnection\Domain;

use Carbon\CarbonImmutable;

final readonly class VerificationResult
{
    public function __construct(public string $operatorId, public string $connectionId, public string $fingerprint, public string $outcome, public array $checks, public CarbonImmutable $observedAt) {}
}
