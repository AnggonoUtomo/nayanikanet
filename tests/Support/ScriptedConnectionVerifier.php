<?php

namespace Tests\Support;

use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionTarget;
use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionVerifier;
use App\Modules\NusaNet\NetworkConnection\Domain\VerificationResult;

class ScriptedConnectionVerifier implements ConnectionVerifier
{
    public int $calls = 0;

    public function __construct(private \Closure $callback) {}

    public function inspect(ConnectionTarget $target): VerificationResult
    {
        $this->calls++;

        return ($this->callback)($target, $this->calls);
    }
}
