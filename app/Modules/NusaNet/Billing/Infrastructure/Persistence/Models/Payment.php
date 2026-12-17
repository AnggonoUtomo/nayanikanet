<?php

namespace App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasUlids;

    protected $guarded = ['id'];

    public const STATUSES = ['CONFIRMED' => 'Terkonfirmasi', 'VOIDED' => 'Dibatalkan'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'revision' => 'integer', 'paid_at' => 'immutable_date', 'receipt_snapshot' => 'array'];
    }
}
