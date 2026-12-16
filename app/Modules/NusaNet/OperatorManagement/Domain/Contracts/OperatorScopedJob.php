<?php

namespace App\Modules\NusaNet\OperatorManagement\Domain\Contracts;

interface OperatorScopedJob
{
    public function actorId(): string;

    public function operatorId(): string;
}
