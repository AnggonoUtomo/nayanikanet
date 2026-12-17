<?php

namespace App\Modules\NusaNet\CustomerService\Application\Actions;

use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Str;

class RecordCustomerAudit
{
    public function execute(User $actor, string $operatorId, string $event, ?Customer $customer = null, array $details = []): void
    {
        $support = app(ImpersonationContext::class);
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $support->original?->id ?? $actor->id, 'effective_actor_id' => $actor->id, 'impersonation_session_id' => $support->session?->id, 'source' => 'web', 'module' => 'CustomerService', 'event' => $event, 'subject_type' => $customer ? 'customers' : 'customer_imports', 'subject_id' => $customer?->id ?? $operatorId, 'old_values' => '{}', 'new_values' => json_encode($customer?->only('customer_number', 'status') ?? [], JSON_THROW_ON_ERROR), 'context' => json_encode(['operator_id' => $operatorId, 'critical' => true, ...$details], JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
