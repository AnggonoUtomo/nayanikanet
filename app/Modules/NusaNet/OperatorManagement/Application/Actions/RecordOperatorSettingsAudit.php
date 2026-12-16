<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Actions;

use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Str;

class RecordOperatorSettingsAudit
{
    public function execute(User $actor, OperatorContext $context, array $before, array $after): void
    {
        $support = app(ImpersonationContext::class);
        app(RecordAudit::class)->execute([
            'id' => (string) Str::ulid(), 'actor_id' => $support->original?->id ?? $actor->id, 'effective_actor_id' => $actor->id,
            'impersonation_session_id' => $support->session?->id, 'source' => 'web', 'module' => 'OperatorManagement',
            'event' => 'operator.settings.updated', 'subject_type' => 'operators', 'subject_id' => $context->operatorId,
            'old_values' => json_encode($before, JSON_THROW_ON_ERROR), 'new_values' => json_encode($after, JSON_THROW_ON_ERROR),
            'context' => json_encode(['operator_id' => $context->operatorId, 'critical' => true], JSON_THROW_ON_ERROR),
            'created_at' => now()->utc()->toIso8601String(),
        ]);
    }
}
