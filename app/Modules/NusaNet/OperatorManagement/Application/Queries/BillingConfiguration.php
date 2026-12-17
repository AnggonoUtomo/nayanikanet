<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Queries;

use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorSettingsRegistry;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class BillingConfiguration
{
    public function read(User $actor, OperatorContext $ctx): array
    {
        app(ResolveOperatorContext::class)->authorize($actor, $ctx);
        abort_unless(in_array($ctx->roleKey, ['owner', 'admin', 'cashier'], true), 403);
        $op = Operator::findOrFail($ctx->operatorId);
        $defs = app(OperatorSettingsRegistry::class)->definitions();
        $values = [];
        foreach ($defs as $key => $d) {
            if (in_array($d['group'], ['profile', 'billing', 'methods'], true)) {
                $values[$key] = $d['default'];
            }
        }
        foreach (OperatorSetting::where('operator_id', $op->id)->whereIn('key', array_keys($values))->get() as $row) {
            $values[$row->key] = $row->value;
        }
        $values['profile.name'] = $op->name;
        $values['profile.timezone'] = $op->timezone;

        return $values;
    }
}
