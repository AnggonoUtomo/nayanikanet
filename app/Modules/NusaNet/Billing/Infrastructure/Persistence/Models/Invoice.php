<?php

namespace App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasUlids;

    protected $guarded = ['id', 'revision'];

    public const STATUSES = ['DRAFT' => 'Draf', 'UNPAID' => 'Belum dibayar', 'PARTIAL' => 'Sebagian', 'PAID' => 'Lunas', 'VOID' => 'Dibatalkan'];

    protected function casts(): array
    {
        return ['period' => 'immutable_date', 'issue_at' => 'immutable_date', 'due_at' => 'immutable_date', 'grace_until' => 'immutable_date', 'published_at' => 'immutable_datetime', 'snapshot' => 'array', 'total' => 'integer', 'outstanding' => 'integer', 'revision' => 'integer'];
    }
}
