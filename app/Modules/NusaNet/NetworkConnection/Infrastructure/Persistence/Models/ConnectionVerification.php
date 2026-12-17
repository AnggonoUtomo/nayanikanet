<?php

namespace App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

class ConnectionVerification extends Model
{
    protected $guarded = ['id'];

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['checks' => 'array', 'profile_revision' => 'integer', 'observed_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime'];
    }
}
