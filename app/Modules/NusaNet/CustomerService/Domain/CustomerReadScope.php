<?php

namespace App\Modules\NusaNet\CustomerService\Domain;

/** Konteks internal dari akun terautentikasi; tidak dibangun dari ID kiriman klien. */
final readonly class CustomerReadScope
{
    public function __construct(public string $operatorId, public string $customerId) {}
}
