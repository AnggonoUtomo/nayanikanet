<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Actions;

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\UserManagement\Domain\BeforeUserAccessChange;
use Illuminate\Validation\ValidationException;

class ProtectOperatorOwners
{
    public function handle(BeforeUserAccessChange $event): void
    {
        if (! $event->user->is_active || $event->user->needsEmailVerification()) {
            return;
        }
        $ids = OperatorMembership::where('user_id', $event->user->id)->where('role_key', 'owner')->where('status', 'ACTIVE')->orderBy('operator_id')->pluck('operator_id');
        foreach ($ids as $id) {
            $op = Operator::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($op->status !== 'CLOSED' && ! OperatorMembership::activeOwners($id)->where('user_id', '!=', $event->user->id)->exists()) {
                throw ValidationException::withMessages(['is_active' => 'Akun ini adalah Owner aktif terakhir. Tetapkan Owner lain lebih dahulu.', 'email' => 'Akun Owner terakhir harus tetap dapat mengakses operator.']);
            }
        }
    }
}
