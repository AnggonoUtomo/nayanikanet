<?php

namespace App\Modules\NusaNet\NetworkConnection\Domain;

final readonly class ConnectionTarget
{
    public function __construct(public string $operatorId, public string $connectionId, public string $mode, public string $fingerprint, public array $requirements, public int $profileRevision = 0) {}
}
