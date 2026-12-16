<?php

namespace App\Modules\NusaNet\OperatorManagement\Domain\Contracts;

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

interface OperatorAccess
{
    /** Peran dari bukti keanggotaan/sesi server yang masih aktif; null berarti ditolak. */
    public function roleFor(User $actor, Operator $operator): ?string;
}
