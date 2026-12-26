<?php

namespace App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class NetworkJobAttempt extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return ['result' => 'array', 'leased_until' => 'immutable_datetime', 'permit_until' => 'immutable_datetime', 'acknowledged_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'finished_at' => 'immutable_datetime'];
    }
}
