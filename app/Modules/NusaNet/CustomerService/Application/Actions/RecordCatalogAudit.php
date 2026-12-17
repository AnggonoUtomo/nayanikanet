<?php

namespace App\Modules\NusaNet\CustomerService\Application\Actions;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class RecordCatalogAudit
{
    public function execute(User $actor, string $event, Model $model, array $changed = [], array $details = []): void
    {
        app(RecordAudit::class)->execute([
            'id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'impersonation_session_id' => null,
            'source' => 'web', 'module' => 'CustomerService', 'event' => $event, 'subject_type' => $model->getTable(), 'subject_id' => $model->id,
            'old_values' => '{}', 'new_values' => json_encode($model->only('code', 'active', 'customer_id', 'status'), JSON_THROW_ON_ERROR),
            'context' => json_encode(['operator_id' => $model->operator_id, 'critical' => true, 'changed_fields' => $changed, ...$details], JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }
}
