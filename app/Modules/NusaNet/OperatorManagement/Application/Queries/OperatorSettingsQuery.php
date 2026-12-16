<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Queries;

use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class OperatorSettingsQuery
{
    public function for(User $actor, OperatorContext $context): Builder
    {
        Gate::forUser($actor)->authorize('viewAny', [OperatorSetting::class, $context]);

        return OperatorSetting::where('operator_id', $context->operatorId);
    }

    public function find(User $actor, OperatorContext $context, string $id): OperatorSetting
    {
        return $this->for($actor, $context)->whereKey($id)->firstOrFail();
    }
}
