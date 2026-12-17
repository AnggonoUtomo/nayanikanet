<?php

namespace App\Modules\System\Impersonation\Application\Actions;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\Impersonation\Policies\ImpersonationPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ForceEndImpersonation
{
    public function execute(User $actor, string $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            $fresh = User::findOrFail($actor->id);
            Gate::forUser($fresh)->authorize('viewAny', ImpersonationSession::class);
            $s = ImpersonationSession::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($s->original_actor_id === $fresh->id || $fresh->can(ImpersonationPolicy::STOP_ANY), 403);
            if ($s->ended_at) {
                return;
            }
            app(EndImpersonation::class)->execute($id, 'forced');
            app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $fresh->id, 'effective_actor_id' => $fresh->id, 'impersonation_session_id' => $s->id, 'source' => 'web', 'module' => 'Impersonation', 'event' => 'impersonation.force_stopped', 'subject_type' => 'impersonation_session', 'subject_id' => $s->id, 'old_values' => null, 'new_values' => '{}', 'context' => json_encode(['critical' => true, 'operator_id' => $s->client_context['operator_id'] ?? null, 'original_actor_id' => $s->original_actor_id, 'target_user_id' => $s->target_user_id]), 'created_at' => now()]);
        });
    }
}
