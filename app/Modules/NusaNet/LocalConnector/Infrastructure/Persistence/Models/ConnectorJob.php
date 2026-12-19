<?php

namespace App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ConnectorJob extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['request_hash', 'result_hash'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    public const OPEN = ['PENDING', 'PENDING_CONNECTION', 'VALIDATING', 'RUNNING', 'VERIFYING'];

    public const LABELS = ['PENDING' => 'Tertunda', 'PENDING_CONNECTION' => 'Menunggu koneksi', 'VALIDATING' => 'Menunggu konfirmasi', 'RUNNING' => 'Berjalan', 'VERIFYING' => 'Perlu pemeriksaan', 'SUCCEEDED' => 'Selesai', 'FAILED' => 'Gagal', 'CANCELLED' => 'Dibatalkan', 'SUPERSEDED' => 'Digantikan'];

    protected function casts(): array
    {
        return ['revision' => 'integer', 'attempts' => 'integer', 'profile_revision' => 'integer', 'connector_revision' => 'integer', 'observation' => 'array', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime', 'leased_until' => 'immutable_datetime', 'acknowledged_at' => 'immutable_datetime', 'finished_at' => 'immutable_datetime'];
    }
}
