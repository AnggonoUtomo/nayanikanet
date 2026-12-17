<?php

namespace App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceLocation extends Model
{
    use HasUlids, SoftDeletes;

    protected $guarded = ['id', 'revision'];

    protected $attributes = ['revision' => 1];

    protected function casts(): array
    {
        return ['revision' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(function (self $location): void {
            $location->revision = (int) $location->getOriginal('revision') + 1;
        });
    }
}
