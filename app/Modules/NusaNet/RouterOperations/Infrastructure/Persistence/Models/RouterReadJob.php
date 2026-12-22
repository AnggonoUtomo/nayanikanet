<?php

namespace App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class RouterReadJob extends Model
{
    use HasUlids;

    protected $attributes = ['status' => 'PENDING', 'attempts' => 0];

    protected $guarded = ['id'];

    protected $hidden = ['request_hash', 'result_hash'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return ['router_revision' => 'integer', 'profile_revision' => 'integer', 'connector_revision' => 'integer', 'attempts' => 'integer', 'expires_at' => 'immutable_datetime', 'leased_until' => 'immutable_datetime', 'acknowledged_at' => 'immutable_datetime', 'finished_at' => 'immutable_datetime'];
    }
}
