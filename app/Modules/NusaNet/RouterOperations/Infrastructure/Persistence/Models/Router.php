<?php

namespace App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Router extends Model
{
    use HasUlids;

    protected $attributes = ['revision' => 1, 'status' => 'UNTESTED'];

    protected $guarded = ['id'];

    protected $hidden = ['request_hash'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    public const LABELS = ['UNTESTED' => 'Belum diuji', 'SUPPORTED' => 'Pembacaan berhasil', 'LIMITED' => 'Terbatas', 'UNREACHABLE' => 'Tidak terjangkau', 'UNSUPPORTED' => 'Belum didukung', 'CONFLICT' => 'Konflik identitas'];

    protected function casts(): array
    {
        return ['revision' => 'integer', 'observed_at' => 'immutable_datetime'];
    }
}
