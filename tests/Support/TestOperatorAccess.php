<?php

namespace Tests\Support;

use App\Modules\NusaNet\OperatorManagement\Domain\Contracts\OperatorAccess;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

/** Hanya didaftarkan oleh pengujian, tidak oleh provider aplikasi. */
class TestOperatorAccess implements OperatorAccess
{
    public array $grants = [];

    public function roleFor(User $actor, Operator $operator): ?string
    {
        return $this->grants[$actor->id][$operator->id] ?? null;
    }
}
