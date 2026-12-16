<?php

namespace App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class OperatorMembership extends Model
{
    use HasUlids;

    protected $guarded = ['id'];

    public const ROLES = ['owner' => 'Owner', 'admin' => 'Admin', 'cashier' => 'Kasir', 'network-admin' => 'Admin Jaringan'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function operator()
    {
        return $this->belongsTo(Operator::class);
    }

    public static function activeOwners(string $operatorId)
    {
        return static::where('operator_id', $operatorId)->where('role_key', 'owner')->where('status', 'ACTIVE')
            ->whereHas('user', fn ($q) => $q->where('is_active', true)->where(fn ($q) => $q->where('email_verification_required', false)->orWhereNotNull('email_verified_at')));
    }
}
