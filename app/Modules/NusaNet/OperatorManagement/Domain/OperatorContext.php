<?php

namespace App\Modules\NusaNet\OperatorManagement\Domain;

final readonly class OperatorContext
{
    public function __construct(public string $operatorId, public string $actorId, public string $roleKey) {}

    public function allowsRoles(string ...$roles): bool
    {
        return $this->roleKey === 'super-system' || in_array($this->roleKey, $roles, true);
    }
}
