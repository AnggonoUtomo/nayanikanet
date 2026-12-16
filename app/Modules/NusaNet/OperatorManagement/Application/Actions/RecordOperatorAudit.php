<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Actions;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Str;

class RecordOperatorAudit
{
    public function execute(User $actor, string $operatorId, string $event, array $before = [], array $after = [], array $extra = []): void
    {
        $support = app(ImpersonationContext::class);
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $support->original?->id ?? $actor->id, 'effective_actor_id' => $actor->id,
            'impersonation_session_id' => $support->session?->id, 'source' => 'web', 'module' => 'OperatorManagement', 'event' => $event, 'subject_type' => 'operators', 'subject_id' => $operatorId,
            'old_values' => json_encode($before, JSON_THROW_ON_ERROR), 'new_values' => json_encode($after, JSON_THROW_ON_ERROR),
            'context' => json_encode(['operator_id' => $operatorId, 'critical' => true, ...$extra], JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
