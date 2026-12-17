<?php

namespace App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasUlids, SoftDeletes;

    protected $guarded = ['id', 'revision'];

    protected $attributes = ['revision' => 1];

    protected function casts(): array
    {
        return ['revision' => 'integer'];
    }

    public const STATUSES = ['ACTIVE' => 'Aktif', 'ARCHIVED' => 'Diarsipkan'];

    protected static function booted(): void
    {
        static::updating(function (self $customer): void {
            $customer->revision = (int) $customer->getOriginal('revision') + 1;
        });
    }
}
