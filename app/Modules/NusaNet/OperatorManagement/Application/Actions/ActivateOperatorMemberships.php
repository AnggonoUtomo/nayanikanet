<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Actions;

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;

class ActivateOperatorMemberships
{
    public function handle(Verified $event): void
    {
        $user = User::find($event->user->id);
        if (! $user?->is_active || ! $user->hasVerifiedEmail()) {
            return;
        }
        $ids = OperatorMembership::where('user_id', $user->id)->where('status', 'PENDING_ACTIVATION')->orderBy('operator_id')->pluck('operator_id');
        foreach ($ids as $id) {
            DB::transaction(function () use ($id, $user) {
                $op = Operator::whereKey($id)->lockForUpdate()->firstOrFail();
                if ($op->status === 'CLOSED') {
                    return;
                }
                $member = OperatorMembership::where('operator_id', $id)->where('user_id', $user->id)->where('status', 'PENDING_ACTIVATION')->lockForUpdate()->first();
                if (! $member) {
                    return;
                } $member->update(['status' => 'ACTIVE']);
                app(RecordOperatorAudit::class)->execute($user, $id, 'operator.membership.activated', [], ['membership_id' => $member->id, 'role_key' => $member->role_key]);
                if ($op->status === 'PENDING_ACTIVATION' && $member->role_key === 'owner') {
                    $op->update(['status' => 'ACTIVE', 'activated_at' => now()]);
                    app(RecordOperatorAudit::class)->execute($user, $id, 'operator.activated', ['status' => 'PENDING_ACTIVATION'], ['status' => 'ACTIVE']);
                }
            });
        }
    }
}
