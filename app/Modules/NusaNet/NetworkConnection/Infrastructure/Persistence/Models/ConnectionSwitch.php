<?php

namespace App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ConnectionSwitch extends Model
{
    use HasUlids;

    protected $guarded = ['id'];

    protected $hidden = ['request_hash'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return ['from_binding' => 'array', 'to_binding' => 'array', 'router_revision' => 'integer', 'expires_at' => 'immutable_datetime', 'applied_at' => 'immutable_datetime'];
    }
}
