<?php

namespace App\Modules\NusaNet\OperatorManagement\Infrastructure;

use App\Modules\NusaNet\OperatorManagement\Domain\Contracts\OperatorAccess;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class DenyOperatorAccess implements OperatorAccess
{
    public function roleFor(User $actor, Operator $operator): ?string
    {
        // Sambungan keanggotaan nyata mengikuti VS berikutnya; tidak ada bypass lokal.
        return null;
    }
}
