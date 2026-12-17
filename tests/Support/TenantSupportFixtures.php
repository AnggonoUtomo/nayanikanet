<?php

namespace Tests\Support;

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

trait TenantSupportFixtures
{
    private function tenantSupportInput(User|string $target): array
    {
        $id = $target instanceof User ? $target->id : $target;
        $member = OperatorMembership::where('user_id', $id)->first();
        if (! $member) {
            $op = Operator::factory()->create(['status' => 'ACTIVE']);
            $member = OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $id, 'role_key' => 'cashier', 'status' => 'ACTIVE']);
        }

        return ['operator_id' => $member->operator_id, 'duration' => max(1, min(15, (int) app(SettingsValues::class)->get('security.impersonation.max_minutes')))];
    }
}
