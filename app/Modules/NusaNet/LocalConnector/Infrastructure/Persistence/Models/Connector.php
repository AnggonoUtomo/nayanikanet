<?php

namespace App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Connector extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['credential_hash', 'public_key'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return ['revision' => 'integer', 'protocol_version' => 'integer', 'paired_at' => 'immutable_datetime', 'last_seen_at' => 'immutable_datetime', 'last_reported_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }
}
