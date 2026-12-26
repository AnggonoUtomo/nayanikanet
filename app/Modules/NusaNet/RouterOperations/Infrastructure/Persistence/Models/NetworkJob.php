<?php

namespace App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class NetworkJob extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['request_hash'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    public const OPEN = ['PENDING', 'VALIDATING', 'RUNNING', 'VERIFYING', 'PENDING_CONNECTION'];

    public const LABELS = ['PENDING' => 'Menunggu', 'VALIDATING' => 'Memvalidasi', 'RUNNING' => 'Berjalan', 'VERIFYING' => 'Perlu pembacaan ulang', 'SUCCEEDED' => 'Terverifikasi', 'PENDING_CONNECTION' => 'Menunggu koneksi', 'FAILED' => 'Gagal/perlu ditinjau', 'CANCELLED' => 'Dibatalkan', 'SUPERSEDED' => 'Digantikan keputusan baru'];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'before' => 'array', 'after' => 'array', 'desired_disabled' => 'boolean', 'decision_revision' => 'integer', 'expires_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'finished_at' => 'immutable_datetime', 'verified_at' => 'immutable_datetime', 'not_before' => 'immutable_datetime'];
    }
}
