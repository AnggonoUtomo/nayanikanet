<?php

namespace App\Modules\NusaNet\CustomerAccess\Application\Actions;

use App\Modules\NusaNet\CustomerAccess\Infrastructure\Persistence\Models\CustomerAccount;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Str;

class CustomerSecurityAudit
{
    public function record(string $event, ?CustomerAccount $account = null, ?User $staff = null): void
    {
        // Kolom actor adalah FK users; identitas pelanggan dicatat pada subjek/konteks terpisah.
        app(RecordAudit::class)->execute([
            'id' => (string) Str::ulid(), 'actor_id' => $staff?->id, 'effective_actor_id' => $staff?->id,
            'impersonation_session_id' => null, 'source' => $staff ? 'web' : 'api', 'module' => 'CustomerAccess',
            'event' => $event, 'subject_type' => 'customer_accounts', 'subject_id' => $account?->id ?? 'unidentified',
            'old_values' => null, 'new_values' => json_encode($account ? $account->only('is_active', 'revision') : [], JSON_THROW_ON_ERROR),
            'context' => json_encode(['critical' => true, 'operator_id' => $account?->operator_id,
                'customer_id' => $account?->customer_id, 'customer_account_id' => $staff ? null : $account?->id], JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }
}
