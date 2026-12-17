<?php

namespace App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class InternetPackage extends Model
{
    use HasUlids;

    protected $guarded = ['id', 'revision'];

    protected $attributes = ['revision' => 1, 'active' => true];

    protected function casts(): array
    {
        return ['revision' => 'integer', 'monthly_price' => 'integer', 'active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::updating(function (self $package): void {
            $package->revision = (int) $package->getOriginal('revision') + 1;
        });
    }
}
