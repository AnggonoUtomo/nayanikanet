<?php

namespace App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use HasUlids;

    protected $guarded = ['id', 'revision'];

    protected $attributes = ['revision' => 1, 'status' => 'PENDING'];

    public const STATUSES = ['PENDING' => 'Tertunda', 'ACTIVE' => 'Aktif', 'SUSPENDED' => 'Ditangguhkan', 'TERMINATED' => 'Diakhiri'];

    public const TRANSITIONS = ['PENDING' => ['ACTIVE', 'TERMINATED'], 'ACTIVE' => ['SUSPENDED', 'TERMINATED'], 'SUSPENDED' => ['ACTIVE', 'TERMINATED'], 'TERMINATED' => []];

    protected function casts(): array
    {
        return ['revision' => 'integer', 'monthly_price' => 'integer', 'billing_start_at' => 'immutable_date'];
    }

    protected static function booted(): void
    {
        static::updating(function (self $service): void {
            $service->revision = (int) $service->getOriginal('revision') + 1;
        });
    }
}
