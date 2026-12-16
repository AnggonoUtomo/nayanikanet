<?php

namespace App\Modules\NusaNet\OperatorManagement\Infrastructure;

use App\Modules\NusaNet\OperatorManagement\Domain\Contracts\OperatorAccess;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class MembershipOperatorAccess implements OperatorAccess
{
    public function roleFor(User $actor, Operator $operator): ?string
    {
        return OperatorMembership::where('operator_id', $operator->id)->where('user_id', $actor->id)->where('status', 'ACTIVE')->value('role_key');
    }
}
