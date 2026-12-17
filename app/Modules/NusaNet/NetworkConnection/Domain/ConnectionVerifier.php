<?php

namespace App\Modules\NusaNet\NetworkConnection\Domain;

interface ConnectionVerifier
{
    /** Hanya membaca target tepat; tidak menerima perintah bebas atau mengubah router. */
    public function inspect(ConnectionTarget $target): VerificationResult;
}
