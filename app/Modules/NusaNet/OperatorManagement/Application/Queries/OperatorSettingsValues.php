<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Queries;

use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorSettingsRegistry;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;

class OperatorSettingsValues
{
    public function read(User $actor, OperatorContext $context): array
    {
        Gate::forUser($actor)->authorize('viewAny', [OperatorSetting::class, $context]);
        $operator = Operator::findOrFail($context->operatorId);
        $definitions = app(OperatorSettingsRegistry::class)->definitions();
        $values = array_map(fn ($d) => $d['default'], $definitions);
        $rows = app(OperatorSettingsQuery::class)->for($actor, $context)->orderBy('key')->get();
        foreach ($rows as $row) {
            if (isset($definitions[$row->key]) && ! in_array($row->key, ['profile.name', 'profile.timezone'], true)) {
                $values[$row->key] = $row->value;
            }
        }
        $values['profile.name'] = $operator->name;
        $values['profile.timezone'] = $operator->timezone;
        $version = hash('sha256', json_encode([$operator->id, (int) $operator->revision, $operator->updated_at, $values, $rows->map->only(['id', 'key', 'type', 'updated_at'])->all()], JSON_THROW_ON_ERROR));

        return ['values' => $values, 'version' => $version];
    }
}
