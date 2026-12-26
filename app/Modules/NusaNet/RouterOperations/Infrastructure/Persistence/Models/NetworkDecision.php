<?php

namespace App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class NetworkDecision extends Model
{
    use HasUlids;

    protected $guarded = ['id'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return ['revision' => 'integer', 'desired_disabled' => 'boolean', 'observed' => 'array', 'observed_at' => 'immutable_datetime'];
    }
}
